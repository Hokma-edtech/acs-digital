<?php

namespace Tests\Feature;

use App\Domain\Billing\InvoiceService;
use App\Domain\Policies\PolicyService;
use App\Domain\Shared\BusinessRuleException;
use App\Domain\Shared\ImmutableRecordException;
use App\Domain\Shared\SegregationOfDutiesException;
use App\Models\Invoice;
use App\Models\Policy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesActors;
use Tests\TestCase;

class InvoiceTest extends TestCase
{
    use CreatesActors, RefreshDatabase;

    private InvoiceService $invoices;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedReferences();
        $this->invoices = app(InvoiceService::class);
    }

    private function policy($by): Policy
    {
        return app(PolicyService::class)->register([
            'insurer_id' => $this->insurer()->id,
            'customer_id' => $this->customerFor($by)->id,
            'branch_id' => $this->branch()->id,
            'policy_number' => 'POL-'.uniqid(),
            'effective_date' => '2026-12-01',
            'expiry_date' => '2027-11-30',
        ], $by);
    }

    private const COMPONENTS = [
        'prime_nette' => 1_000_000,
        'accessoires_compagnie' => 5_000,
        'accessoires_acs' => 2_500,
        'taxes' => 145_000,
        'fga' => 20_000,
        'carte_brune' => 3_000,
    ];

    public function test_draft_computes_total_and_commission(): void
    {
        $gestionnaire = $this->actor('gestionnaire_production');
        $invoice = $this->invoices->createDraft($this->policy($gestionnaire), self::COMPONENTS, 1500, $gestionnaire);

        $this->assertSame(1_175_500, $invoice->total_ttc);
        $this->assertSame(150_000, $invoice->commission_amount); // 1 000 000 × 15 %
        $this->assertNull($invoice->number);
        $this->assertSame('acs', $invoice->lines->firstWhere('component', 'accessoires_acs')->beneficiary);
    }

    public function test_issue_requires_independent_validator(): void
    {
        $responsable = $this->actor('responsable_production');
        $invoice = $this->invoices->createDraft($this->policy($responsable), self::COMPONENTS, 1500, $responsable);

        $this->expectException(SegregationOfDutiesException::class);
        $this->invoices->issue($invoice, $responsable);
    }

    public function test_issue_assigns_official_number(): void
    {
        $gestionnaire = $this->actor('gestionnaire_production');
        $responsable = $this->actor('responsable_production');
        $invoice = $this->invoices->createDraft($this->policy($gestionnaire), self::COMPONENTS, 1500, $gestionnaire);
        $this->invoices->issue($invoice, $responsable);

        $this->assertMatchesRegularExpression('/^FAC-\d{4}-000001$/', $invoice->number);
        $this->assertSame('emise', $invoice->status);
    }

    public function test_t10_issued_invoice_cannot_be_modified_or_deleted(): void
    {
        $gestionnaire = $this->actor('gestionnaire_production');
        $responsable = $this->actor('responsable_production');
        $invoice = $this->invoices->createDraft($this->policy($gestionnaire), self::COMPONENTS, 1500, $gestionnaire);
        $this->invoices->issue($invoice, $responsable);

        $fresh = Invoice::find($invoice->id);
        try {
            $fresh->total_ttc = 1;
            $fresh->save();
            $this->fail('Modification acceptée');
        } catch (ImmutableRecordException) {
        }
        try {
            $fresh->refresh()->delete();
            $this->fail('Suppression acceptée');
        } catch (ImmutableRecordException) {
        }
        try {
            $fresh->lines->first()->update(['amount' => 1]);
            $this->fail('Modification de ligne acceptée');
        } catch (ImmutableRecordException) {
        }

        $this->assertSame(1_175_500, Invoice::find($invoice->id)->total_ttc);
    }

    public function test_t11_credit_note_compensates_without_erasing_original(): void
    {
        $gestionnaire = $this->actor('gestionnaire_production');
        $responsable = $this->actor('responsable_production');
        $financier = $this->actor('responsable_financier');
        $invoice = $this->invoices->createDraft($this->policy($gestionnaire), self::COMPONENTS, 1500, $gestionnaire);
        $this->invoices->issue($invoice, $responsable);

        $credit = $this->invoices->credit($invoice, 'Erreur de garantie', $financier);

        $this->assertSame('avoir', $credit->kind);
        $this->assertSame(-1_175_500, $credit->total_ttc);
        $this->assertSame(-150_000, $credit->commission_amount);
        $this->assertSame('annulee', $invoice->fresh()->status);
        $this->assertSame(1_175_500, $invoice->fresh()->total_ttc);
        $this->assertSame(0, Invoice::where('customer_id', $invoice->customer_id)->sum('total_ttc') + 0);
    }

    public function test_amounts_must_be_whole_francs(): void
    {
        $gestionnaire = $this->actor('gestionnaire_production');

        $this->expectException(BusinessRuleException::class);
        $this->invoices->createDraft($this->policy($gestionnaire), ['prime_nette' => 1000.5], 1500, $gestionnaire);
    }

    public function test_commission_rounding(): void
    {
        $this->assertSame(150_000, InvoiceService::commission(1_000_000, 1500));
        $this->assertSame(1_875, InvoiceService::commission(12_499, 1500)); // 1874,85 → 1875
        $this->assertSame(-1_875, InvoiceService::commission(-12_499, 1500));
    }
}
