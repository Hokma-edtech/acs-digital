<x-app-layout :title="'Police '.$policy->policy_number">
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="card">
            <dl class="space-y-2 text-sm">
                <div><dt class="text-slate-500">Compagnie</dt><dd>{{ $policy->insurer->name }}</dd></div>
                <div><dt class="text-slate-500">Assuré</dt><dd><a class="text-bleu hover:underline" href="{{ route('customers.show', $policy->customer) }}">{{ $policy->customer->displayName() }}</a></dd></div>
                <div><dt class="text-slate-500">Risque</dt><dd>{{ $policy->branch->name }} {{ $policy->risk_category }}</dd></div>
                <div><dt class="text-slate-500">Immat. / n° assuré</dt><dd>{{ $policy->asset?->identifier ?? '—' }}</dd></div>
                <div><dt class="text-slate-500">Période</dt><dd>{{ local_date($policy->effective_date) }} → {{ local_date($policy->expiry_date) }}</dd></div>
                <div><dt class="text-slate-500">Ordre d'origine</dt><dd>@if ($policy->order)<a class="text-bleu hover:underline" href="{{ route('orders.show', $policy->order) }}">{{ $policy->order->reference }}</a>@else — @endif</dd></div>
            </dl>
        </div>
        <div class="card lg:col-span-2">
            <div class="mb-3 flex items-center justify-between">
                <h2 class="font-semibold text-nuit">Factures et avoirs</h2>
                @can('invoices.draft')<a href="{{ route('invoices.create', $policy) }}" class="btn-primary">Préparer une facture</a>@endcan
            </div>
            <table class="table">
                <thead><tr><th>N°</th><th>Type</th><th>Date</th><th class="text-right">Prime TTC</th><th class="text-right">Commission</th><th>Statut</th></tr></thead>
                <tbody>@forelse ($policy->invoices as $i)
                    <tr><td><a href="{{ route('invoices.show', $i) }}" class="font-medium text-bleu hover:underline">{{ $i->number ?? 'Brouillon #'.$i->id }}</a></td><td>{{ ucfirst($i->kind) }}</td><td>{{ local_date($i->invoice_date) }}</td><td class="amount">{{ fcfa($i->total_ttc) }}</td><td class="amount">{{ fcfa($i->commission_amount) }}</td><td><x-status :status="$i->status" /></td></tr>
                @empty<tr><td colspan="6" class="text-slate-500">Aucune facture.</td></tr>@endforelse</tbody>
            </table>
        </div>
    </div>
</x-app-layout>
