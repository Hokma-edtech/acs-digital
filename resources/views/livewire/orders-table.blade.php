<div>
    <div class="mb-4 flex flex-wrap items-center gap-3">
        <label class="sr-only" for="order-search">Rechercher</label>
        <input id="order-search" wire:model.live.debounce.300ms="search" class="input max-w-xs" placeholder="Référence ordre ou client…">
        <label class="sr-only" for="order-status">Statut</label>
        <select id="order-status" wire:model.live="status" class="input max-w-xs">
            <option value="">Tous les statuts</option>
            @foreach (config('acs.order_statuses') as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
        </select>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model.live="mine"> Mes dossiers</label>
    </div>
    <div class="card overflow-x-auto p-0">
        <table class="table">
            <thead><tr><th>Référence</th><th>Client</th><th>Type</th><th>Branche</th><th>Reçu le</th><th>Chargé</th><th>Statut</th></tr></thead>
            <tbody>
            @forelse ($orders as $o)
                <tr>
                    <td><a href="{{ route('orders.show', $o) }}" class="font-medium text-bleu hover:underline">{{ $o->reference }}</a></td>
                    <td><a href="{{ route('customers.show', $o->customer) }}" class="hover:underline">{{ $o->customer->displayName() }}</a></td>
                    <td>{{ config('acs.order_types.'.$o->type) }}</td>
                    <td>{{ $o->branch->name }}</td>
                    <td>{{ local_date($o->received_at) }}</td>
                    <td>{{ $o->assignee?->name ?? '—' }}</td>
                    <td><x-status :status="$o->status" /></td>
                </tr>
            @empty
                <tr><td colspan="7" class="py-6 text-center text-slate-500">Aucun ordre.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $orders->links() }}</div>
</div>
