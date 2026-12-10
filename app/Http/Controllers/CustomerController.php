<?php

namespace App\Http\Controllers;

use App\Domain\Customers\CustomerService;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public static function rules(): array
    {
        return [
            'type' => 'required|in:physique,morale',
            'name' => 'required|string|max:255',
            'first_name' => 'nullable|required_if:type,physique|string|max:255',
            'tax_id' => 'nullable|string|max:50',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:100',
            'manager_id' => 'nullable|exists:users,id',
        ];
    }

    public function index()
    {
        $this->authorize('customers.view');

        return view('customers.index');
    }

    public function create()
    {
        $this->authorize('customers.manage');

        return view('customers.create', ['managers' => User::where('is_active', true)->orderBy('name')->get()]);
    }

    public function store(Request $request, CustomerService $service)
    {
        $this->authorize('customers.manage');
        $customer = $service->create($request->validate(self::rules()), $request->user());

        return redirect()->route('customers.show', $customer)->with('status', "Client {$customer->reference} créé.");
    }

    public function show(Customer $customer, Request $request)
    {
        $this->authorize('customers.view');
        $customer->load(['portfolios', 'assets', 'manager', 'contacts']);
        $invoices = $customer->invoices()->with('insurer', 'policy')->latest('id')->get();
        $issued = $invoices->where('status', '!=', 'brouillon');

        return view('customers.show', [
            'customer' => $customer,
            'tab' => $request->query('tab', 'synthese'),
            'orders' => $customer->orders()->with('branch')->latest('id')->get(),
            'policies' => $customer->policies()->with('insurer', 'branch', 'asset')->latest('id')->get(),
            'invoices' => $invoices,
            'summary' => [
                'Primes facturées' => (int) $issued->sum('total_ttc'),
                'Règlements affectés' => 0, // sprint 2 : encaissements
                'Reste à régler' => (int) $issued->sum('total_ttc'),
                'Avance non affectée' => 0,
            ],
        ]);
    }

    public function storeAsset(Customer $customer, Request $request)
    {
        $this->authorize('customers.manage');
        $customer->assets()->create($request->validate([
            'type' => 'required|in:vehicule,batiment,personne,marchandise,autre',
            'identifier' => 'nullable|string|max:100',
            'description' => 'nullable|string|max:255',
        ]));

        return back()->with('status', 'Bien / risque ajouté.');
    }
}
