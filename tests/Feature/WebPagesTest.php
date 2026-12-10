<?php

namespace Tests\Feature;

use App\Domain\Orders\OrderService;
use App\Models\Customer;
use App\Models\InsuranceOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesActors;
use Tests\TestCase;

class WebPagesTest extends TestCase
{
    use CreatesActors, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seedReferences();
    }

    public function test_guest_is_redirected_to_login_and_login_page_renders(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('Connexion');
    }

    public function test_mfa_is_enforced_before_any_business_page(): void
    {
        $user = $this->actor('commercial');
        $this->actingAs($user)->get('/clients')->assertRedirect(route('mfa.setup'));
        $this->actingAs($user)->get(route('mfa.setup'))->assertOk()->assertSee('Clé secrète');
    }

    public function test_t16_deactivated_user_loses_access(): void
    {
        config(['acs.mfa_required' => false]);
        $user = $this->actor('commercial');
        $this->actingAs($user)->get('/')->assertOk();

        $user->forceFill(['is_active' => false])->save();
        $this->actingAs($user->fresh())->get('/')->assertForbidden();
    }

    public function test_login_with_valid_credentials_and_inactive_refused(): void
    {
        $user = $this->actor('commercial');
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect(route('dashboard'));
        $this->post('/logout');

        $user->forceFill(['is_active' => false])->save();
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
    }

    public function test_main_pages_render_through_the_full_flow(): void
    {
        config(['acs.mfa_required' => false]);
        $commercial = $this->actor('commercial');
        $gestionnaire = $this->actor('gestionnaire_production');
        $responsable = $this->actor('responsable_production');
        $controleur = $this->actor('controleur_interne');
        $insurer = $this->insurer();

        $this->actingAs($commercial)->get('/clients')->assertOk();
        $this->actingAs($commercial)->get('/clients/nouveau')->assertOk();
        $this->actingAs($commercial)->post('/clients', ['type' => 'physique', 'name' => 'YAO', 'first_name' => 'Koffi'])->assertRedirect();
        $customer = Customer::where('name', 'YAO')->firstOrFail();

        $this->actingAs($commercial)->get(route('orders.create', $customer))->assertOk();
        $this->actingAs($commercial)->post(route('orders.store', $customer), [
            'portfolio_id' => $customer->portfolios()->value('id'),
            'type' => 'affaire_nouvelle', 'channel' => 'agence', 'branch_id' => $this->branch()->id,
        ])->assertRedirect();
        $order = InsuranceOrder::firstOrFail();

        $this->actingAs($commercial)->get(route('customers.show', $customer).'?tab=ordres')->assertOk()->assertSee($order->reference);
        $this->actingAs($gestionnaire)->get(route('orders.show', $order))->assertOk()->assertSee('Mettre en instruction');

        // Transition via le formulaire, puis version obsolète → message d'erreur.
        $this->actingAs($gestionnaire)->post(route('orders.transition', $order), ['to' => 'instruction', 'version' => 1])->assertRedirect(route('orders.show', $order));
        $this->actingAs($gestionnaire)->from(route('orders.show', $order))->post(route('orders.transition', $order), ['to' => 'cotation', 'version' => 1])
            ->assertRedirect(route('orders.show', $order))->assertSessionHasErrors('business');

        $orders = app(OrderService::class);
        $orders->transition($order->fresh(), 'cotation', $gestionnaire);
        $orders->transition($order->fresh(), 'offre_acceptee', $gestionnaire);
        $orders->transition($order->fresh(), 'production_autorisee', $responsable);

        $this->actingAs($gestionnaire)->post(route('orders.policy.store', $order), [
            'insurer_id' => $insurer->id, 'policy_number' => 'AUTO-123', 'effective_date' => '2026-12-15', 'expiry_date' => '2027-12-14',
        ])->assertRedirect();
        $policy = $order->fresh()->policies()->firstOrFail();

        $this->actingAs($gestionnaire)->get(route('invoices.create', $policy))->assertOk();
        $this->actingAs($gestionnaire)->post(route('invoices.store', $policy), [
            'components' => ['prime_nette' => 200000, 'taxes' => 29000, 'accessoires_acs' => 5000], 'commission_rate' => 15,
        ])->assertRedirect();
        $invoice = $policy->invoices()->firstOrFail();
        $this->assertSame(234000, $invoice->total_ttc);
        $this->assertSame(30000, $invoice->commission_amount);

        $this->actingAs($gestionnaire)->post(route('invoices.issue', $invoice))->assertForbidden();
        $this->actingAs($responsable)->post(route('invoices.issue', $invoice))->assertRedirect();
        $this->actingAs($responsable)->get(route('invoices.show', $invoice))->assertOk()->assertSee($invoice->fresh()->number);
        $this->actingAs($responsable)->get(route('policies.show', $policy))->assertOk();
        $this->actingAs($responsable)->get('/')->assertOk();
        $this->actingAs($commercial)->get('/ordres')->assertOk();
        $this->actingAs($commercial)->get('/compagnies')->assertOk();

        $this->actingAs($commercial)->get('/controle/audit')->assertForbidden();
        $this->actingAs($controleur)->get('/controle/audit?verify=1')->assertOk()->assertSee('Chaîne intègre');
    }
}
