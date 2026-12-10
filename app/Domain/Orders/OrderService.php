<?php

namespace App\Domain\Orders;

use App\Domain\Audit\AuditLogger;
use App\Domain\Shared\BusinessRuleException;
use App\Domain\Shared\ConcurrencyException;
use App\Domain\Shared\SegregationOfDutiesException;
use App\Domain\Shared\SequenceGenerator;
use App\Models\InsuranceOrder;
use App\Models\OrderEvent;
use App\Models\Portfolio;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/**
 * Enregistrement et workflow des ordres (section 02).
 * Un ordre reçoit sa référence ACS-ORD-AAAA-NNNNNN dès sa création et
 * apparaît immédiatement dans le portefeuille (T01).
 */
class OrderService
{
    public function __construct(private SequenceGenerator $sequences, private AuditLogger $audit) {}

    public function register(Portfolio $portfolio, array $data, User $by): InsuranceOrder
    {
        if (! $by->hasAbility('orders.create')) {
            $this->audit->denied('order.create', $portfolio, 'Droit orders.create manquant', $by);
            throw new AuthorizationException("Vous n'êtes pas autorisé à enregistrer un ordre.");
        }

        return DB::transaction(function () use ($portfolio, $data, $by) {
            $order = new InsuranceOrder($data);
            $order->received_at ??= now();
            $order->reference = $this->sequences->next('order', $order->received_at);
            $order->customer_id = $portfolio->customer_id;
            $order->portfolio_id = $portfolio->id;
            $order->created_by = $by->id;
            $order->assigned_to ??= $by->id;
            $order->status = 'enregistre';
            $order->version = 1;
            $order->save();

            OrderEvent::create([
                'insurance_order_id' => $order->id,
                'from_status' => null,
                'to_status' => 'enregistre',
                'user_id' => $by->id,
                'comment' => 'Ordre enregistré',
                'created_at' => now(),
            ]);
            $this->audit->record('order.registered', $order, after: $order->only(['reference', 'type', 'channel', 'customer_id', 'portfolio_id']), user: $by);

            return $order;
        });
    }

    /** Transitions possibles pour l'utilisateur (pour l'affichage des boutons). */
    public function availableTransitions(InsuranceOrder $order, User $user): array
    {
        $out = [];
        foreach (config("acs.order_workflow.{$order->status}", []) as $to => $ability) {
            if ($user->hasAbility($ability) && ! $this->violatesSegregation($order, $to, $user)) {
                $out[$to] = config('acs.order_actions')[$to] ?? config('acs.order_statuses')[$to];
            }
        }

        return $out;
    }

    public function transition(InsuranceOrder $order, string $to, User $by, ?string $comment = null, ?int $expectedVersion = null): InsuranceOrder
    {
        try {
            return $this->doTransition($order, $to, $by, $comment, $expectedVersion);
        } catch (AuthorizationException|BusinessRuleException $e) {
            // Journalisé hors de la transaction annulée : les refus restent tracés.
            $this->audit->denied('order.transition', $order, "{$order->status} → $to : ".$e->getMessage(), $by);
            throw $e;
        }
    }

    private function doTransition(InsuranceOrder $order, string $to, User $by, ?string $comment, ?int $expectedVersion): InsuranceOrder
    {
        return DB::transaction(function () use ($order, $to, $by, $comment, $expectedVersion) {
            /** @var InsuranceOrder $locked */
            $locked = InsuranceOrder::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($expectedVersion !== null && $locked->version !== $expectedVersion) {
                throw new ConcurrencyException("L'ordre a été modifié entre-temps (version {$locked->version}). Rechargez la page.");
            }

            $workflow = config('acs.order_workflow');
            $from = $locked->status;
            if (! array_key_exists($to, $workflow[$from] ?? [])) {
                throw new BusinessRuleException(sprintf('Transition impossible : %s → %s.',
                    config("acs.order_statuses.$from"), config("acs.order_statuses.$to", $to)));
            }

            $ability = $workflow[$from][$to];
            if (! $by->hasAbility($ability)) {
                throw new AuthorizationException("Vous n'avez pas le droit d'effectuer cette transition.");
            }

            if ($this->violatesSegregation($locked, $to, $by)) {
                throw new SegregationOfDutiesException("Le visa doit être donné par une personne différente de l'initiateur et du chargé de dossier.");
            }

            if (in_array($to, config('acs.order_reason_required'), true) && blank($comment)) {
                throw new BusinessRuleException('Un motif est obligatoire pour cette action.');
            }

            if ($to === 'execute' && ! $locked->policies()->exists()) {
                throw new BusinessRuleException("Un ordre ne peut être exécuté qu'une fois la police rattachée.");
            }

            $locked->status = $to;
            $locked->version++;
            $locked->save();

            OrderEvent::create([
                'insurance_order_id' => $locked->id,
                'from_status' => $from,
                'to_status' => $to,
                'user_id' => $by->id,
                'comment' => $comment,
                'created_at' => now(),
            ]);
            $this->audit->record('order.transition', $locked, ['status' => $from], ['status' => $to], reason: $comment, user: $by);

            $order->setRawAttributes($locked->getAttributes(), true);

            return $order;
        });
    }

    private function violatesSegregation(InsuranceOrder $order, string $to, User $user): bool
    {
        return in_array($to, config('acs.order_independent_transitions'), true)
            && in_array($user->id, [$order->created_by, $order->assigned_to], true);
    }
}
