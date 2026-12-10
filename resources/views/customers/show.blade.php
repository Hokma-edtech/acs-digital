<x-app-layout :title="$customer->displayName()">
    <div class="mb-4 flex flex-wrap items-start justify-between gap-4">
        <div class="text-sm text-slate-600">
            <span class="font-semibold text-nuit">{{ $customer->reference }}</span> ·
            {{ $customer->type === 'morale' ? 'Personne morale' : 'Personne physique' }} ·
            {{ $customer->phone ?? 'sans téléphone' }} · {{ $customer->city ?? '' }} ·
            Gestionnaire : {{ $customer->manager?->name ?? '—' }}
        </div>
        @can('orders.create')<a href="{{ route('orders.create', $customer) }}" class="btn-primary">Créer un ordre</a>@endcan
    </div>

    <div class="mb-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($summary as $label => $value)
            <div class="card"><div class="text-sm text-slate-500">{{ $label }}</div><div class="mt-1 text-xl font-semibold tabular-nums text-nuit">{{ fcfa($value) }}</div></div>
        @endforeach
    </div>
    <p class="mb-4 text-xs text-slate-500">Les règlements et avances seront alimentés au sprint 2 (encaissements et affectations).</p>

    @php $tabs = ['synthese' => 'Synthèse', 'ordres' => 'Ordres ('.$orders->count().')', 'contrats' => 'Contrats ('.$policies->count().')', 'factures' => 'Factures ('.$invoices->count().')']; @endphp
    <nav class="mb-4 flex gap-1 border-b border-slate-200" aria-label="Onglets">
        @foreach ($tabs as $key => $label)
            <a href="?tab={{ $key }}" @class(['-mb-px border-b-2 px-4 py-2 text-sm', 'border-bleu font-semibold text-bleu' => $tab === $key, 'border-transparent text-slate-600 hover:text-nuit' => $tab !== $key])>{{ $label }}</a>
        @endforeach
    </nav>

    @if ($tab === 'synthese')
        <div class="grid gap-6 lg:grid-cols-2">
            <div class="card">
                <h2 class="mb-3 font-semibold text-nuit">Portefeuilles</h2>
                <ul class="text-sm">@foreach ($customer->portfolios as $p)<li class="py-1">{{ $p->reference }} · {{ $p->name }}</li>@endforeach</ul>
            </div>
            <div class="card">
                <h2 class="mb-3 font-semibold text-nuit">Biens et risques</h2>
                <ul class="mb-3 text-sm">
                    @forelse ($customer->assets as $a)<li class="py-1">{{ ucfirst($a->type) }} · <span class="font-medium">{{ $a->identifier ?? '—' }}</span> {{ $a->description }}</li>
                    @empty<li class="text-slate-500">Aucun bien enregistré.</li>@endforelse
                </ul>
                @can('customers.manage')
                <form method="POST" action="{{ route('customers.assets.store', $customer) }}" class="grid gap-2 sm:grid-cols-4">
                    @csrf
                    <select name="type" class="input" aria-label="Type de bien"><option value="vehicule">Véhicule</option><option value="batiment">Bâtiment</option><option value="personne">Personne</option><option value="marchandise">Marchandise</option><option value="autre">Autre</option></select>
                    <input name="identifier" class="input" placeholder="Immat. / n° assuré" aria-label="Identifiant">
                    <input name="description" class="input" placeholder="Description" aria-label="Description">
                    <button class="btn-secondary justify-center">Ajouter</button>
                </form>
                @endcan
            </div>
        </div>
    @elseif ($tab === 'ordres')
        <div class="card overflow-x-auto p-0"><table class="table">
            <thead><tr><th>Référence</th><th>Type</th><th>Branche</th><th>Reçu le</th><th>Statut</th></tr></thead>
            <tbody>@forelse ($orders as $o)
                <tr><td><a href="{{ route('orders.show', $o) }}" class="font-medium text-bleu hover:underline">{{ $o->reference }}</a></td><td>{{ config('acs.order_types.'.$o->type) }}</td><td>{{ $o->branch->name }}</td><td>{{ local_date($o->received_at) }}</td><td><x-status :status="$o->status" /></td></tr>
            @empty<tr><td colspan="5" class="text-slate-500">Aucun ordre.</td></tr>@endforelse</tbody>
        </table></div>
    @elseif ($tab === 'contrats')
        <div class="card overflow-x-auto p-0"><table class="table">
            <thead><tr><th>Compagnie</th><th>Police</th><th>Risque</th><th>Immat.</th><th>Effet</th><th>Échéance</th><th>Statut</th></tr></thead>
            <tbody>@forelse ($policies as $p)
                <tr><td>{{ $p->insurer->name }}</td><td><a href="{{ route('policies.show', $p) }}" class="font-medium text-bleu hover:underline">{{ $p->policy_number }}</a></td><td>{{ $p->branch->name }} {{ $p->risk_category }}</td><td>{{ $p->asset?->identifier ?? '—' }}</td><td>{{ local_date($p->effective_date) }}</td><td>{{ local_date($p->expiry_date) }}</td><td><x-status :status="$p->status" /></td></tr>
            @empty<tr><td colspan="7" class="text-slate-500">Aucune police.</td></tr>@endforelse</tbody>
        </table></div>
    @else
        <div class="card overflow-x-auto p-0"><table class="table">
            <thead><tr><th>N°</th><th>Type</th><th>Compagnie</th><th>Police</th><th>Date</th><th class="text-right">Prime TTC</th><th>Statut</th></tr></thead>
            <tbody>@forelse ($invoices as $i)
                <tr><td><a href="{{ route('invoices.show', $i) }}" class="font-medium text-bleu hover:underline">{{ $i->number ?? 'Brouillon #'.$i->id }}</a></td><td>{{ ucfirst($i->kind) }}</td><td>{{ $i->insurer->name }}</td><td>{{ $i->policy->policy_number }}</td><td>{{ local_date($i->invoice_date) }}</td><td class="amount">{{ fcfa($i->total_ttc) }}</td><td><x-status :status="$i->status" /></td></tr>
            @empty<tr><td colspan="7" class="text-slate-500">Aucune facture.</td></tr>@endforelse</tbody>
        </table></div>
    @endif
</x-app-layout>
