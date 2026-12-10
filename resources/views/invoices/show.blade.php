<x-app-layout :title="($invoice->kind === 'avoir' ? 'Avoir ' : 'Facture ').($invoice->number ?? 'brouillon #'.$invoice->id)">
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="card lg:col-span-2">
            <div class="mb-4 flex items-center justify-between">
                <div class="text-sm text-slate-600">{{ $invoice->customer->displayName() }} · {{ $invoice->insurer->name }} · police <a class="text-bleu hover:underline" href="{{ route('policies.show', $invoice->policy) }}">{{ $invoice->policy->policy_number }}</a></div>
                <x-status :status="$invoice->status" />
            </div>
            @if ($invoice->creditedInvoice)<p class="mb-3 text-sm">Avoir sur la facture <a class="text-bleu hover:underline" href="{{ route('invoices.show', $invoice->creditedInvoice) }}">{{ $invoice->creditedInvoice->number }}</a>.</p>@endif
            <table class="table">
                <thead><tr><th>Composante</th><th>Bénéficiaire</th><th class="text-right">Montant</th></tr></thead>
                <tbody>
                @foreach ($invoice->lines as $l)
                    <tr><td>{{ config('acs.invoice_components.'.$l->component) }}</td><td>{{ ucfirst($l->beneficiary) }}</td><td class="amount">{{ fcfa($l->amount) }}</td></tr>
                @endforeach
                <tr class="font-semibold"><td colspan="2">Prime TTC</td><td class="amount">{{ fcfa($invoice->total_ttc) }}</td></tr>
                <tr><td colspan="2">Commission théorique ({{ number_format($invoice->commission_rate_bp / 100, 2, ',', ' ') }} %)</td><td class="amount">{{ fcfa($invoice->commission_amount) }}</td></tr>
                </tbody>
            </table>
            <p class="mt-3 text-xs text-slate-500">Date : {{ local_date($invoice->invoice_date) }} · Échéance : {{ local_date($invoice->due_date) }} · Devise : {{ $invoice->currency }}</p>
        </div>
        <div class="space-y-6">
            @if ($invoice->isDraft() && auth()->user()->can('invoices.issue'))
                <form method="POST" action="{{ route('invoices.issue', $invoice) }}" class="card space-y-3">
                    @csrf
                    <h2 class="font-semibold text-nuit">Visa et émission</h2>
                    <p class="text-sm text-slate-600">L'émission attribue le numéro officiel et fige la pièce. Elle doit être faite par une autre personne que le rédacteur.</p>
                    <button class="btn-success w-full justify-center">Émettre la facture</button>
                </form>
            @endif
            @if ($invoice->status === 'emise' && $invoice->kind === 'facture' && auth()->user()->can('invoices.credit'))
                <form method="POST" action="{{ route('invoices.credit', $invoice) }}" class="card space-y-3">
                    @csrf
                    <h2 class="font-semibold text-nuit">Annuler par avoir</h2>
                    <p class="text-sm text-slate-600">La facture d'origine reste conservée ; un avoir la compense.</p>
                    <label class="label" for="reason">Motif</label><textarea class="input" id="reason" name="reason" rows="3" required></textarea>
                    <button class="btn-danger w-full justify-center">Émettre l'avoir</button>
                </form>
            @endif
        </div>
    </div>
</x-app-layout>
