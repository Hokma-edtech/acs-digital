<?php

namespace App\Domain\Billing;

use App\Domain\Audit\AuditLogger;
use App\Domain\Shared\BusinessRuleException;
use App\Domain\Shared\ConcurrencyException;
use App\Domain\Shared\SegregationOfDutiesException;
use App\Domain\Shared\SequenceGenerator;
use App\Models\Invoice;
use App\Models\Policy;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/**
 * Facturation (section 03). Montants en francs CFA entiers (XOF n'a pas
 * de subdivision) : aucun float. Le total TTC et la commission sont
 * toujours calculés, jamais saisis.
 */
class InvoiceService
{
    /** Bénéficiaire de chaque composante (hypothèse à valider avec ACS). */
    public const BENEFICIARIES = [
        'prime_nette' => 'compagnie',
        'accessoires_compagnie' => 'compagnie',
        'accessoires_acs' => 'acs',
        'taxes' => 'compagnie',
        'fga' => 'compagnie',
        'carte_brune' => 'compagnie',
    ];

    public function __construct(private SequenceGenerator $sequences, private AuditLogger $audit) {}

    /**
     * @param  array<string,int>  $components  composante => montant XOF
     */
    public function createDraft(Policy $policy, array $components, int $commissionRateBp, User $by, ?string $dueDate = null): Invoice
    {
        $this->authorize($by, 'invoices.draft');
        $components = $this->validateComponents($components);

        return DB::transaction(function () use ($policy, $components, $commissionRateBp, $by, $dueDate) {
            $invoice = new Invoice([
                'customer_id' => $policy->customer_id,
                'policy_id' => $policy->id,
                'insurer_id' => $policy->insurer_id,
                'due_date' => $dueDate ?? $policy->effective_date,
                'commission_rate_bp' => $commissionRateBp,
            ]);
            $invoice->kind = 'facture';
            $invoice->status = 'brouillon';
            $invoice->created_by = $by->id;
            $invoice->save();

            $this->writeLines($invoice, $components);
            $this->audit->record('invoice.drafted', $invoice, after: ['components' => $components, 'total_ttc' => $invoice->total_ttc], user: $by);

            return $invoice->load('lines');
        });
    }

    public function updateDraft(Invoice $invoice, array $components, int $commissionRateBp, User $by, int $expectedVersion): Invoice
    {
        $this->authorize($by, 'invoices.draft');
        $components = $this->validateComponents($components);

        return DB::transaction(function () use ($invoice, $components, $commissionRateBp, $by, $expectedVersion) {
            $locked = Invoice::query()->whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            if (! $locked->isDraft()) {
                throw new BusinessRuleException('Seul un brouillon peut être modifié.');
            }
            if ($locked->version !== $expectedVersion) {
                throw new ConcurrencyException('Le brouillon a été modifié entre-temps. Rechargez la page.');
            }
            $before = ['lines' => $locked->lines->pluck('amount', 'component')->all(), 'rate' => $locked->commission_rate_bp];
            $locked->lines()->delete();
            $locked->commission_rate_bp = $commissionRateBp;
            $locked->version++;
            $this->writeLines($locked, $components);
            $this->audit->record('invoice.draft_updated', $locked, $before, ['lines' => $components, 'rate' => $commissionRateBp], user: $by);

            return $locked->load('lines');
        });
    }

    /** Émission : numéro officiel, pièce figée, visa différent du rédacteur. */
    public function issue(Invoice $invoice, User $by): Invoice
    {
        $this->authorize($by, 'invoices.issue');

        return $this->tracingRefusals('invoice.issue', $invoice, $by, fn () => DB::transaction(function () use ($invoice, $by) {
            $locked = Invoice::query()->whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            if (! $locked->isDraft()) {
                throw new BusinessRuleException('Cette facture est déjà émise ou annulée.');
            }
            if ($locked->created_by === $by->id) {
                throw new SegregationOfDutiesException("L'émission doit être validée par une autre personne que le rédacteur.");
            }
            if ($locked->total_ttc <= 0) {
                throw new BusinessRuleException('Le montant TTC doit être positif.');
            }

            $locked->number = $this->sequences->next('invoice');
            $locked->invoice_date = now()->toDateString();
            $locked->status = 'emise';
            $locked->issued_by = $by->id;
            $locked->issued_at = now();
            $locked->version++;
            $locked->save();
            $this->audit->record('invoice.issued', $locked, ['status' => 'brouillon'], ['status' => 'emise', 'number' => $locked->number, 'total_ttc' => $locked->total_ttc], user: $by);

            $invoice->setRawAttributes($locked->getAttributes(), true);

            return $invoice->load('lines');
        }));
    }

    /** Annulation par avoir : l'original est conservé, l'avoir le compense (aucun écrasement). */
    public function credit(Invoice $invoice, string $reason, User $by): Invoice
    {
        $this->authorize($by, 'invoices.credit');
        if (blank($reason)) {
            throw new BusinessRuleException('Un motif est obligatoire pour un avoir.');
        }

        return $this->tracingRefusals('invoice.credit', $invoice, $by, fn () => DB::transaction(function () use ($invoice, $reason, $by) {
            $locked = Invoice::query()->whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'emise' || $locked->kind !== 'facture') {
                throw new BusinessRuleException('Seule une facture émise et non annulée peut faire l\'objet d\'un avoir.');
            }
            if ($locked->issued_by === $by->id || $locked->created_by === $by->id) {
                throw new SegregationOfDutiesException("L'avoir doit être validé par une personne indépendante de la facture d'origine.");
            }

            $credit = new Invoice($locked->only(['customer_id', 'policy_id', 'endorsement_id', 'insurer_id', 'commission_rate_bp']));
            $credit->kind = 'avoir';
            $credit->credited_invoice_id = $locked->id;
            $credit->status = 'brouillon';
            $credit->created_by = $by->id;
            $credit->due_date = now()->toDateString();
            $credit->save();
            $this->writeLines($credit, $locked->lines->mapWithKeys(fn ($l) => [$l->component => -$l->amount])->all());

            $credit->number = $this->sequences->next('credit_note');
            $credit->invoice_date = now()->toDateString();
            $credit->status = 'emise';
            $credit->issued_by = $by->id;
            $credit->issued_at = now();
            $credit->save();

            $locked->status = 'annulee';
            $locked->version++;
            $locked->save();

            $this->audit->record('invoice.credited', $locked, ['status' => 'emise'], ['status' => 'annulee', 'credit_note' => $credit->number], reason: $reason, user: $by);

            return $credit->load('lines');
        }));
    }

    private function tracingRefusals(string $action, Invoice $invoice, User $by, \Closure $fn): Invoice
    {
        try {
            return $fn();
        } catch (BusinessRuleException $e) {
            $this->audit->denied($action, $invoice, $e->getMessage(), $by);
            throw $e;
        }
    }

    private function writeLines(Invoice $invoice, array $components): void
    {
        foreach ($components as $component => $amount) {
            if ($amount === 0) {
                continue;
            }
            $invoice->lines()->create([
                'component' => $component,
                'amount' => $amount,
                'beneficiary' => self::BENEFICIARIES[$component],
            ]);
        }
        $invoice->total_ttc = array_sum($components);
        $invoice->commission_amount = self::commission($components['prime_nette'] ?? 0, $invoice->commission_rate_bp);
        $invoice->save();
    }

    /** Commission = prime nette × taux, arrondi au franc le plus proche (règle à valider). */
    public static function commission(int $netPremium, int $rateBp): int
    {
        return intdiv($netPremium * $rateBp + ($netPremium >= 0 ? 5000 : -5000), 10000);
    }

    private function validateComponents(array $components): array
    {
        $known = array_keys(config('acs.invoice_components'));
        $unknown = array_diff(array_keys($components), $known);
        if ($unknown) {
            throw new BusinessRuleException('Composante inconnue : '.implode(', ', $unknown));
        }
        $out = [];
        foreach ($known as $key) {
            $value = $components[$key] ?? 0;
            if (! is_int($value) && ! (is_string($value) && ctype_digit($value))) {
                throw new BusinessRuleException("Montant invalide pour $key : entier en francs CFA attendu.");
            }
            $out[$key] = (int) $value;
            if ($out[$key] < 0) {
                throw new BusinessRuleException("Montant négatif interdit pour $key.");
            }
        }
        if ($out['prime_nette'] <= 0) {
            throw new BusinessRuleException('La prime nette est obligatoire.');
        }

        return $out;
    }

    private function authorize(User $user, string $ability): void
    {
        if (! $user->hasAbility($ability)) {
            $this->audit->denied($ability, null, "Droit $ability manquant", $user);
            throw new AuthorizationException("Vous n'êtes pas autorisé à effectuer cette action.");
        }
    }
}
