<?php

namespace App\Domain\Policies;

use App\Domain\Audit\AuditLogger;
use App\Domain\Orders\OrderService;
use App\Domain\Shared\BusinessRuleException;
use App\Models\InsuranceOrder;
use App\Models\Policy;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class PolicyService
{
    public function __construct(private AuditLogger $audit, private OrderService $orders) {}

    /**
     * Enregistre la police reçue de la compagnie. Si elle est rattachée à
     * un ordre dont la production est autorisée, l'ordre passe à « police reçue ».
     */
    public function register(array $data, User $by, ?InsuranceOrder $order = null): Policy
    {
        if (! $by->hasAbility('policies.manage')) {
            throw new AuthorizationException("Vous n'êtes pas autorisé à enregistrer une police.");
        }

        return DB::transaction(function () use ($data, $by, $order) {
            if ($order) {
                if (! in_array($order->status, ['production_autorisee', 'police_recue'], true)) {
                    throw new BusinessRuleException("La production de cet ordre n'est pas encore autorisée.");
                }
                $data['customer_id'] = $order->customer_id;
                $data['insurance_order_id'] = $order->id;
                $data['branch_id'] ??= $order->branch_id;
                $data['insured_asset_id'] ??= $order->insured_asset_id;
            }

            $exists = Policy::query()->where('insurer_id', $data['insurer_id'])->where('policy_number', $data['policy_number'])->exists();
            if ($exists) {
                throw new BusinessRuleException('Ce numéro de police existe déjà pour cette compagnie.');
            }
            if ($data['expiry_date'] <= $data['effective_date']) {
                throw new BusinessRuleException("L'échéance doit être postérieure à la date d'effet.");
            }

            $policy = new Policy($data);
            $policy->created_by = $by->id;
            $policy->save();
            $this->audit->record('policy.registered', $policy, after: $policy->only(['insurer_id', 'policy_number', 'customer_id', 'effective_date', 'expiry_date']), user: $by);

            if ($order && $order->status === 'production_autorisee') {
                $this->orders->transition($order, 'police_recue', $by, "Police {$policy->policy_number} reçue");
            }

            return $policy;
        });
    }
}
