<?php

namespace App\Http\Controllers;

use App\Domain\Billing\InvoiceService;
use App\Models\Invoice;
use App\Models\Policy;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    private function componentRules(): array
    {
        $rules = ['commission_rate' => 'required|numeric|min:0|max:100', 'due_date' => 'nullable|date'];
        foreach (array_keys(config('acs.invoice_components')) as $c) {
            $rules["components.$c"] = ($c === 'prime_nette' ? 'required' : 'nullable').'|integer|min:0';
        }

        return $rules;
    }

    private function components(array $data): array
    {
        return array_map('intval', array_filter($data['components'] ?? [], fn ($v) => $v !== null && $v !== ''));
    }

    private function rateBp(array $data): int
    {
        return (int) round(((float) $data['commission_rate']) * 100);
    }

    public function create(Policy $policy)
    {
        $this->authorize('invoices.draft');

        return view('invoices.form', ['policy' => $policy->load('customer', 'insurer'), 'invoice' => null]);
    }

    public function store(Policy $policy, Request $request, InvoiceService $service)
    {
        $data = $request->validate($this->componentRules());
        $invoice = $service->createDraft($policy, $this->components($data), $this->rateBp($data), $request->user(), $data['due_date'] ?? null);

        return redirect()->route('invoices.show', $invoice)->with('status', 'Brouillon de facture créé.');
    }

    public function show(Invoice $invoice)
    {
        $this->authorize('invoices.view');

        return view('invoices.show', ['invoice' => $invoice->load('lines', 'customer', 'insurer', 'policy', 'creditedInvoice')]);
    }

    public function issue(Invoice $invoice, Request $request, InvoiceService $service)
    {
        $service->issue($invoice, $request->user());

        return redirect()->route('invoices.show', $invoice)->with('status', "Facture {$invoice->number} émise.");
    }

    public function credit(Invoice $invoice, Request $request, InvoiceService $service)
    {
        $data = $request->validate(['reason' => 'required|string|max:1000']);
        $credit = $service->credit($invoice, $data['reason'], $request->user());

        return redirect()->route('invoices.show', $credit)->with('status', "Avoir {$credit->number} émis.");
    }
}
