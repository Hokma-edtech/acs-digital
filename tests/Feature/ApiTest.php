<?php

namespace Tests\Feature;

use App\Models\AuditEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\CreatesActors;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use CreatesActors, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedReferences();
    }

    public function test_unauthenticated_requests_are_rejected(): void
    {
        $this->postJson('/api/v1/customers', [])->assertUnauthorized();
    }

    public function test_customer_and_order_lifecycle_through_api(): void
    {
        $commercial = $this->actor('commercial');
        Sanctum::actingAs($commercial);

        $customer = $this->postJson('/api/v1/customers', ['type' => 'morale', 'name' => 'Lagune Logistique'])
            ->assertCreated()->assertJsonPath('data.reference', 'ACS-CLI-000001')->json('data');

        $order = $this->postJson('/api/v1/insurance-orders', [
            'portfolio_id' => $customer['portfolios'][0]['id'],
            'branch_id' => $this->branch('TRANSPORT')->id,
            'type' => 'affaire_nouvelle',
            'channel' => 'email',
        ])->assertCreated()->assertJsonPath('data.status', 'enregistre')->json('data');

        $this->getJson("/api/v1/customers/{$customer['id']}/portfolio")
            ->assertOk()->assertJsonPath('data.orders.0.reference', $order['reference']);

        // Le commercial ne peut pas instruire.
        $this->postJson("/api/v1/insurance-orders/{$order['id']}/submit", ['version' => 1])->assertForbidden();

        $gestionnaire = $this->actor('gestionnaire_production');
        Sanctum::actingAs($gestionnaire);
        $this->postJson("/api/v1/insurance-orders/{$order['id']}/submit", ['version' => 1])->assertOk()->assertJsonPath('data.status', 'instruction');
        $this->postJson("/api/v1/insurance-orders/{$order['id']}/submit", ['version' => 1])->assertStatus(409);
        $this->postJson("/api/v1/insurance-orders/{$order['id']}/transition", ['to' => 'execute', 'version' => 2])->assertUnprocessable();
    }

    public function test_validation_errors_and_audit_access(): void
    {
        Sanctum::actingAs($this->actor('commercial'));
        $this->postJson('/api/v1/customers', ['type' => 'x'])->assertUnprocessable()->assertJsonValidationErrors(['type', 'name']);
        $this->getJson('/api/v1/audit/events')->assertForbidden();

        Sanctum::actingAs($this->actor('auditeur'));
        $this->getJson('/api/v1/audit/events')->assertOk();
        $this->assertTrue(AuditEvent::where('action', 'audit.exported')->exists());
    }

    public function test_request_id_is_returned(): void
    {
        $this->getJson('/up')->assertHeader('X-Request-Id');
    }
}
