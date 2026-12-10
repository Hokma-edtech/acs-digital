<?php

namespace App\Http\Controllers;

use App\Domain\Policies\PolicyService;
use App\Models\InsuranceOrder;
use App\Models\Policy;
use Illuminate\Http\Request;

class PolicyController extends Controller
{
    public function storeForOrder(InsuranceOrder $order, Request $request, PolicyService $policies)
    {
        $data = $request->validate([
            'insurer_id' => 'required|exists:insurers,id',
            'policy_number' => 'required|string|max:60',
            'risk_category' => 'nullable|string|max:50',
            'effective_date' => 'required|date',
            'expiry_date' => 'required|date|after:effective_date',
        ]);
        $policy = $policies->register($data, $request->user(), $order);

        return redirect()->route('policies.show', $policy)->with('status', "Police {$policy->policy_number} enregistrée.");
    }

    public function show(Policy $policy)
    {
        $this->authorize('policies.view');

        return view('policies.show', [
            'policy' => $policy->load('insurer', 'customer', 'branch', 'asset', 'order', 'invoices.lines'),
        ]);
    }
}
