<div>
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <label class="sr-only" for="customer-search">Rechercher</label>
        <input id="customer-search" wire:model.live.debounce.300ms="search" class="input max-w-md" placeholder="Nom, référence, téléphone, immatriculation, police…">
        @can('customers.manage')<a href="{{ route('customers.create') }}" class="btn-primary">Nouveau client</a>@endcan
    </div>
    <div class="card overflow-x-auto p-0">
        <table class="table">
            <thead><tr><th>Référence</th><th>Client</th><th>Type</th><th>Téléphone</th><th>Gestionnaire</th><th class="text-right">Ordres</th><th class="text-right">Polices</th></tr></thead>
            <tbody>
            @forelse ($customers as $c)
                <tr>
                    <td><a href="{{ route('customers.show', $c) }}" class="font-medium text-bleu hover:underline">{{ $c->reference }}</a></td>
                    <td>{{ $c->displayName() }}</td>
                    <td>{{ $c->type === 'morale' ? 'Personne morale' : 'Personne physique' }}</td>
                    <td>{{ $c->phone ?? '—' }}</td>
                    <td>{{ $c->manager?->name ?? '—' }}</td>
                    <td class="amount">{{ $c->orders_count }}</td>
                    <td class="amount">{{ $c->policies_count }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="py-6 text-center text-slate-500">Aucun client ne correspond à la recherche.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $customers->links() }}</div>
</div>
