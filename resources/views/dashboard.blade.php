<x-app-layout title="Tableau de bord">
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($kpis as $label => $value)
            <div class="card">
                <div class="text-sm text-slate-500">{{ $label }}</div>
                <div class="mt-1 text-2xl font-semibold text-nuit tabular-nums">{{ in_array($label, $moneyKpis) ? fcfa($value) : number_format($value, 0, ',', ' ') }}</div>
            </div>
        @endforeach
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <div class="card">
            <h2 class="mb-3 font-semibold text-nuit">Ordres sans suite depuis plus de 7 jours</h2>
            @forelse ($stalled as $o)
                <a href="{{ route('orders.show', $o) }}" class="flex items-center justify-between border-b border-slate-100 py-2 text-sm hover:bg-slate-50">
                    <span><span class="font-medium">{{ $o->reference }}</span> · {{ $o->customer->displayName() }}</span>
                    <span class="flex items-center gap-2"><x-status :status="$o->status" /><span class="text-xs text-vigilance">{{ $o->updated_at->diffForHumans() }}</span></span>
                </a>
            @empty
                <p class="text-sm text-slate-500">Aucun ordre en souffrance.</p>
            @endforelse
        </div>
        <div class="card">
            <h2 class="mb-3 font-semibold text-nuit">Factures en attente de visa</h2>
            @forelse ($drafts as $i)
                <a href="{{ route('invoices.show', $i) }}" class="flex items-center justify-between border-b border-slate-100 py-2 text-sm hover:bg-slate-50">
                    <span>{{ $i->customer->displayName() }}</span><span class="amount">{{ fcfa($i->total_ttc) }}</span>
                </a>
            @empty
                <p class="text-sm text-slate-500">Aucun brouillon.</p>
            @endforelse
        </div>
        <div class="card lg:col-span-2">
            <h2 class="mb-3 font-semibold text-nuit">Derniers ordres</h2>
            <table class="table">
                <thead><tr><th>Référence</th><th>Client</th><th>Reçu le</th><th>Statut</th></tr></thead>
                <tbody>
                @forelse ($recent as $o)
                    <tr><td><a class="font-medium text-bleu hover:underline" href="{{ route('orders.show', $o) }}">{{ $o->reference }}</a></td><td>{{ $o->customer->displayName() }}</td><td>{{ local_date($o->received_at) }}</td><td><x-status :status="$o->status" /></td></tr>
                @empty
                    <tr><td colspan="4" class="text-slate-500">Aucun ordre pour l'instant.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>
