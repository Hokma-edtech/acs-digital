<x-app-layout title="Journal d'audit">
    <div class="mb-4 flex flex-wrap items-center gap-3">
        <form class="flex gap-2" method="GET">
            <select name="outcome" class="input w-40" aria-label="Résultat"><option value="">Tous</option><option value="success" @selected(request('outcome') === 'success')>Réussis</option><option value="denied" @selected(request('outcome') === 'denied')>Refusés</option></select>
            <input name="action" value="{{ request('action') }}" class="input w-48" placeholder="Action (ex. order.)" aria-label="Action">
            <button class="btn-secondary">Filtrer</button>
        </form>
        <a href="?verify=1" class="btn-secondary">Vérifier la chaîne de hash</a>
        @if (! is_null($brokenAt))
            @if ($brokenAt === 0)
                <span class="badge bg-teal-50 text-petrole">Chaîne intègre</span>
            @else
                <span class="badge bg-red-50 text-alerte">Rupture détectée à l'événement #{{ $brokenAt }}</span>
            @endif
        @endif
    </div>
    <div class="card overflow-x-auto p-0">
        <table class="table">
            <thead><tr><th>#</th><th>Horodatage</th><th>Acteur</th><th>Action</th><th>Objet</th><th>Résultat</th><th>Motif</th></tr></thead>
            <tbody>@foreach ($events as $e)
                <tr><td class="tabular-nums">{{ $e->id }}</td><td class="whitespace-nowrap">{{ local_date($e->occurred_at, 'd/m/Y H:i:s') }}</td><td>{{ $e->user?->name ?? 'système' }}</td><td class="font-mono text-xs">{{ $e->action }}</td><td>{{ $e->subject_type }} {{ $e->subject_id }}</td><td><x-status :status="$e->outcome" /></td><td class="max-w-md text-slate-600">{{ $e->reason }}</td></tr>
            @endforeach</tbody>
        </table>
    </div>
    <div class="mt-4">{{ $events->links() }}</div>
</x-app-layout>
