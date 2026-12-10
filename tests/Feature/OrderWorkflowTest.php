<?php

namespace Tests\Feature;

use App\Domain\Orders\OrderService;
use App\Domain\Policies\PolicyService;
use App\Domain\Shared\BusinessRuleException;
use App\Domain\Shared\ConcurrencyException;
use App\Domain\Shared\SegregationOfDutiesException;
use App\Models\AuditEvent;
use App\Models\InsuranceOrder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesActors;
use Tests\TestCase;

class OrderWorkflowTest extends TestCase
{
    use CreatesActors, RefreshDatabase;

    private OrderService $orders;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedReferences();
        $this->orders = app(OrderService::class);
    }

    private function newOrder($by, $assignee = null): InsuranceOrder
    {
        $customer = $this->customerFor($by);

        return $this->orders->register($customer->portfolios()->first(), [
            'branch_id' => $this->branch()->id,
            'type' => 'affaire_nouvelle',
            'channel' => 'agence',
            'assigned_to' => $assignee?->id,
        ], $by);
    }

    public function test_t01_order_is_referenced_and_visible_in_portfolio_immediately(): void
    {
        $commercial = $this->actor('commercial');
        $order = $this->newOrder($commercial);

        $this->assertMatchesRegularExpression('/^ACS-ORD-\d{4}-\d{6}$/', $order->reference);
        $this->assertSame('enregistre', $order->status);
        $this->assertTrue($order->portfolio->orders()->whereKey($order->id)->exists());
        $this->assertCount(1, $order->events);
    }

    public function test_full_workflow_until_execution(): void
    {
        $commercial = $this->actor('commercial');
        $gestionnaire = $this->actor('gestionnaire_production');
        $responsable = $this->actor('responsable_production');
        $order = $this->newOrder($commercial, $gestionnaire);

        foreach (['instruction', 'cotation', 'offre_acceptee'] as $step) {
            $this->orders->transition($order, $step, $gestionnaire);
        }
        $this->orders->transition($order, 'production_autorisee', $responsable, 'Visa technique');

        app(PolicyService::class)->register([
            'insurer_id' => $this->insurer()->id,
            'policy_number' => 'POL-001',
            'effective_date' => '2026-12-15',
            'expiry_date' => '2027-12-14',
        ], $gestionnaire, $order->fresh());

        $this->assertSame('police_recue', $order->fresh()->status);
        $this->orders->transition($order->fresh(), 'execute', $gestionnaire);
        $this->assertSame('execute', $order->fresh()->status);
        $this->assertCount(7, $order->fresh()->events);
    }

    public function test_t09_self_approval_is_refused_and_audited(): void
    {
        // Un responsable production qui a lui-même initié l'ordre ne peut pas le viser.
        $responsable = $this->actor('responsable_production', 'commercial');
        $order = $this->newOrder($responsable);
        foreach (['instruction', 'cotation', 'offre_acceptee'] as $step) {
            $this->orders->transition($order, $step, $responsable);
        }

        try {
            $this->orders->transition($order, 'production_autorisee', $responsable);
            $this->fail('Auto-validation acceptée');
        } catch (SegregationOfDutiesException) {
        }

        $this->assertSame('offre_acceptee', $order->fresh()->status);
        $this->assertTrue(AuditEvent::where('action', 'order.transition')->where('outcome', 'denied')->exists());
        $this->assertArrayNotHasKey('production_autorisee', $this->orders->availableTransitions($order->fresh(), $responsable));
    }

    public function test_assignee_cannot_approve_either(): void
    {
        $commercial = $this->actor('commercial');
        $responsable = $this->actor('responsable_production');
        $order = $this->newOrder($commercial, $responsable);
        foreach (['instruction', 'cotation', 'offre_acceptee'] as $step) {
            $this->orders->transition($order, $step, $responsable);
        }

        $this->expectException(SegregationOfDutiesException::class);
        $this->orders->transition($order, 'production_autorisee', $responsable);
    }

    public function test_commercial_cannot_instruct(): void
    {
        $commercial = $this->actor('commercial');
        $order = $this->newOrder($commercial);

        $this->expectException(AuthorizationException::class);
        $this->orders->transition($order, 'instruction', $commercial);
    }

    public function test_invalid_transition_is_rejected(): void
    {
        $gestionnaire = $this->actor('gestionnaire_production', 'commercial');
        $order = $this->newOrder($gestionnaire);

        $this->expectException(BusinessRuleException::class);
        $this->orders->transition($order, 'execute', $gestionnaire);
    }

    public function test_cancellation_requires_reason_and_order_is_never_deleted(): void
    {
        $commercial = $this->actor('commercial');
        $responsable = $this->actor('responsable_production');
        $order = $this->newOrder($commercial);

        try {
            $this->orders->transition($order, 'annule', $responsable);
            $this->fail('Annulation sans motif acceptée');
        } catch (BusinessRuleException) {
        }

        $this->orders->transition($order, 'annule', $responsable, 'Client injoignable');
        $this->assertSame('annule', $order->fresh()->status);

        $this->expectException(BusinessRuleException::class);
        $order->fresh()->delete();
    }

    public function test_stale_version_returns_conflict(): void
    {
        $gestionnaire = $this->actor('gestionnaire_production', 'commercial');
        $order = $this->newOrder($gestionnaire);
        $this->orders->transition($order, 'instruction', $gestionnaire, expectedVersion: 1);

        $this->expectException(ConcurrencyException::class);
        $this->orders->transition($order, 'cotation', $gestionnaire, expectedVersion: 1);
    }

    public function test_duplicate_policy_number_per_insurer_is_refused(): void
    {
        $gestionnaire = $this->actor('gestionnaire_production');
        $customer = $this->customerFor($gestionnaire);
        $data = [
            'insurer_id' => $this->insurer()->id, 'customer_id' => $customer->id, 'branch_id' => $this->branch()->id,
            'policy_number' => 'POL-9', 'effective_date' => '2026-01-01', 'expiry_date' => '2026-12-31',
        ];
        app(PolicyService::class)->register($data, $gestionnaire);

        $this->expectException(BusinessRuleException::class);
        app(PolicyService::class)->register($data, $gestionnaire);
    }
}
