<?php

namespace App\Http\Controllers;

use App\Models\InsuranceOrder;
use App\Models\Invoice;
use App\Models\Policy;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $open = array_diff(array_keys(config('acs.order_statuses')), ['execute', 'annule', 'abandonne']);
        $year = now()->year;

        return view('dashboard', [
            'kpis' => [
                'Ordres en cours' => InsuranceOrder::whereIn('status', $open)->count(),
                'Polices actives' => Policy::where('status', 'active')->whereDate('expiry_date', '>=', now())->count(),
                "Primes facturées $year" => (int) Invoice::where('status', '!=', 'brouillon')->whereYear('invoice_date', $year)->sum('total_ttc'),
                "Commissions théoriques $year" => (int) Invoice::where('status', '!=', 'brouillon')->whereYear('invoice_date', $year)->sum('commission_amount'),
            ],
            'moneyKpis' => ["Primes facturées $year", "Commissions théoriques $year"],
            'stalled' => InsuranceOrder::with('customer')->whereIn('status', $open)
                ->where('updated_at', '<', now()->subDays(7))->orderBy('updated_at')->limit(10)->get(),
            'recent' => InsuranceOrder::with('customer')->latest('id')->limit(10)->get(),
            'drafts' => Invoice::with('customer')->where('status', 'brouillon')->latest('id')->limit(10)->get(),
        ]);
    }
}
