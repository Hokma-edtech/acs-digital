<?php

namespace App\Http\Controllers\Api;

use App\Domain\Audit\AuditLogger;
use App\Domain\Customers\CustomerService;
use App\Domain\Orders\OrderService;
use App\Http\Controllers\Controller;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\OrderController;
use App\Models\AuditEvent;
use App\Models\Customer;
use App\Models\InsuranceOrder;
use App\Models\Portfolio;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * API REST v1 (section 12). Commandes métier explicites : aucun CRUD
 * générique sur les états validés.
 */
class V1Controller extends Controller
{
    public function storeCustomer(Request $request, CustomerService $service): JsonResponse
    {
        $this->authorize('customers.manage');
        $customer = $service->create($request->validate(CustomerController::rules()), $request->user());

        return response()->json(['data' => $customer->load('portfolios')], 201);
    }

    public function portfolio(Customer $customer): JsonResponse
    {
        $this->authorize('customers.view');

        return response()->json(['data' => [
            'customer' => $customer->only(['id', 'reference', 'type', 'name', 'first_name']),
            'portfolios' => $customer->portfolios()->get(['id', 'reference', 'name']),
            'orders' => $customer->orders()->latest('id')->get(['id', 'reference', 'type', 'status', 'received_at', 'version']),
            'policies' => $customer->policies()->with('insurer:id,code,name')->get(['id', 'insurer_id', 'policy_number', 'effective_date', 'expiry_date', 'status']),
            'invoices' => $customer->invoices()->latest('id')->get(['id', 'number', 'kind', 'status', 'total_ttc', 'commission_amount', 'invoice_date', 'due_date']),
        ]]);
    }

    public function storeOrder(Request $request, OrderService $orders): JsonResponse
    {
        $data = $request->validate(OrderController::rules() + ['portfolio_id' => 'required|exists:portfolios,id']);
        $portfolio = Portfolio::findOrFail($data['portfolio_id']);
        unset($data['portfolio_id']);
        $order = $orders->register($portfolio, $data, $request->user());

        return response()->json(['data' => $order->fresh()], 201);
    }

    public function transitionOrder(InsuranceOrder $order, Request $request, OrderService $orders, ?string $to = null): JsonResponse
    {
        $data = $request->validate([
            'to' => [$to ? 'nullable' : 'required', Rule::in(array_keys(config('acs.order_statuses')))],
            'comment' => 'nullable|string|max:1000',
            'version' => 'required|integer',
        ]);
        $orders->transition($order, $to ?? $data['to'], $request->user(), $data['comment'] ?? null, (int) $data['version']);

        return response()->json(['data' => $order->fresh()]);
    }

    public function submitOrder(InsuranceOrder $order, Request $request, OrderService $orders): JsonResponse
    {
        return $this->transitionOrder($order, $request, $orders, 'instruction');
    }

    public function approveOrder(InsuranceOrder $order, Request $request, OrderService $orders): JsonResponse
    {
        return $this->transitionOrder($order, $request, $orders, 'production_autorisee');
    }

    public function auditEvents(Request $request, AuditLogger $audit): JsonResponse
    {
        $this->authorize('audit.view');
        $audit->record('audit.exported', reason: 'API audit/events');

        return response()->json(AuditEvent::orderByDesc('id')->paginate(min(200, (int) $request->query('per_page', 50))));
    }
}
