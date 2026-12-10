<?php

namespace App\Http\Controllers;

use App\Domain\Orders\OrderService;
use App\Models\Customer;
use App\Models\InsuranceBranch;
use App\Models\InsuranceOrder;
use App\Models\Insurer;
use App\Models\Portfolio;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public static function rules(): array
    {
        return [
            'branch_id' => 'required|exists:insurance_branches,id',
            'insured_asset_id' => 'nullable|exists:insured_assets,id',
            'type' => ['required', Rule::in(array_keys(config('acs.order_types')))],
            'channel' => ['required', Rule::in(array_keys(config('acs.channels')))],
            'received_at' => 'nullable|date|before_or_equal:now',
            'description' => 'nullable|string|max:5000',
            'assigned_to' => 'nullable|exists:users,id',
        ];
    }

    public function index()
    {
        $this->authorize('orders.view');

        return view('orders.index');
    }

    public function create(Customer $customer)
    {
        $this->authorize('orders.create');

        return view('orders.create', [
            'customer' => $customer->load('portfolios', 'assets'),
            'branches' => InsuranceBranch::where('is_active', true)->orderBy('name')->get(),
            'users' => User::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Customer $customer, Request $request, OrderService $orders)
    {
        $data = $request->validate(self::rules() + ['portfolio_id' => 'required|exists:portfolios,id']);
        $portfolio = Portfolio::where('customer_id', $customer->id)->findOrFail($data['portfolio_id']);
        if (isset($data['insured_asset_id']) && ! $customer->assets()->whereKey($data['insured_asset_id'])->exists()) {
            return back()->withErrors(['insured_asset_id' => "Ce bien n'appartient pas au client."]);
        }
        unset($data['portfolio_id']);
        $order = $orders->register($portfolio, $data, $request->user());

        return redirect()->route('orders.show', $order)->with('status', "Ordre {$order->reference} enregistré.");
    }

    public function show(InsuranceOrder $order, Request $request, OrderService $orders)
    {
        $this->authorize('orders.view');

        return view('orders.show', [
            'order' => $order->load('customer', 'portfolio', 'branch', 'asset', 'assignee', 'creator', 'events.user', 'policies.insurer'),
            'transitions' => $orders->availableTransitions($order, $request->user()),
            'insurers' => Insurer::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function transition(InsuranceOrder $order, Request $request, OrderService $orders)
    {
        $data = $request->validate([
            'to' => ['required', Rule::in(array_keys(config('acs.order_statuses')))],
            'comment' => 'nullable|string|max:1000',
            'version' => 'required|integer',
        ]);
        $orders->transition($order, $data['to'], $request->user(), $data['comment'] ?? null, (int) $data['version']);

        return redirect()->route('orders.show', $order)->with('status', 'Statut mis à jour : '.$order->statusLabel());
    }
}
