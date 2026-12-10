<x-app-layout title="Compagnies">
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="card overflow-x-auto p-0 lg:col-span-2">
            <table class="table">
                <thead><tr><th>Code</th><th>Compagnie</th><th>Contact</th><th class="text-right">Polices</th></tr></thead>
                <tbody>@forelse ($insurers as $i)
                    <tr><td class="font-medium">{{ $i->code }}</td><td>{{ $i->name }}</td><td>{{ $i->email }} {{ $i->phone }}</td><td class="amount">{{ $i->policies_count }}</td></tr>
                @empty<tr><td colspan="4" class="text-slate-500">Aucune compagnie.</td></tr>@endforelse</tbody>
            </table>
        </div>
        @can('insurers.manage')
        <form method="POST" action="{{ route('insurers.store') }}" class="card space-y-3">
            @csrf
            <h2 class="font-semibold text-nuit">Ajouter une compagnie</h2>
            <div><label class="label" for="code">Code</label><input class="input" id="code" name="code" required></div>
            <div><label class="label" for="name">Raison sociale</label><input class="input" id="name" name="name" required></div>
            <div><label class="label" for="email">E-mail</label><input class="input" id="email" name="email" type="email"></div>
            <div><label class="label" for="phone">Téléphone</label><input class="input" id="phone" name="phone"></div>
            <button class="btn-primary w-full justify-center">Ajouter</button>
        </form>
        @endcan
    </div>
</x-app-layout>
