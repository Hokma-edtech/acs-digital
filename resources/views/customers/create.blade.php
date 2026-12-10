<x-app-layout title="Nouveau client">
    <form method="POST" action="{{ route('customers.store') }}" class="card max-w-3xl space-y-4" x-data="{ type: '{{ old('type', 'physique') }}' }">
        @csrf
        <fieldset>
            <legend class="label">Type de client</legend>
            <div class="flex gap-6 text-sm">
                <label class="flex items-center gap-2"><input type="radio" name="type" value="physique" x-model="type"> Personne physique</label>
                <label class="flex items-center gap-2"><input type="radio" name="type" value="morale" x-model="type"> Personne morale</label>
            </div>
        </fieldset>
        <div class="grid gap-4 sm:grid-cols-2">
            <div><label class="label" for="name" x-text="type === 'morale' ? 'Raison sociale' : 'Nom'">Nom</label><input class="input" id="name" name="name" value="{{ old('name') }}" required></div>
            <div x-show="type === 'physique'"><label class="label" for="first_name">Prénoms</label><input class="input" id="first_name" name="first_name" value="{{ old('first_name') }}"></div>
            <div><label class="label" for="tax_id">N° contribuable / RCCM</label><input class="input" id="tax_id" name="tax_id" value="{{ old('tax_id') }}"></div>
            <div><label class="label" for="phone">Téléphone</label><input class="input" id="phone" name="phone" value="{{ old('phone') }}"></div>
            <div><label class="label" for="email">E-mail</label><input class="input" id="email" type="email" name="email" value="{{ old('email') }}"></div>
            <div><label class="label" for="city">Ville</label><input class="input" id="city" name="city" value="{{ old('city', 'Abidjan') }}"></div>
            <div class="sm:col-span-2"><label class="label" for="address">Adresse</label><input class="input" id="address" name="address" value="{{ old('address') }}"></div>
            <div><label class="label" for="manager_id">Gestionnaire</label>
                <select class="input" id="manager_id" name="manager_id"><option value="">Moi-même</option>@foreach ($managers as $m)<option value="{{ $m->id }}" @selected(old('manager_id') == $m->id)>{{ $m->name }}</option>@endforeach</select>
            </div>
        </div>
        <div class="flex justify-end gap-2"><a href="{{ route('customers.index') }}" class="btn-secondary">Annuler</a><button class="btn-primary">Créer le client</button></div>
    </form>
</x-app-layout>
