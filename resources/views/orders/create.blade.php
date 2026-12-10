<x-app-layout title="Nouvel ordre">
    <p class="mb-4 text-sm text-slate-600">Client : <span class="font-semibold">{{ $customer->displayName() }}</span> ({{ $customer->reference }}). L'ordre reçoit sa référence ACS-ORD dès l'enregistrement et apparaît aussitôt dans le portefeuille.</p>
    <form method="POST" action="{{ route('orders.store', $customer) }}" class="card max-w-3xl space-y-4">
        @csrf
        <div class="grid gap-4 sm:grid-cols-2">
            <div><label class="label" for="portfolio_id">Portefeuille</label><select class="input" id="portfolio_id" name="portfolio_id">@foreach ($customer->portfolios as $p)<option value="{{ $p->id }}">{{ $p->reference }} · {{ $p->name }}</option>@endforeach</select></div>
            <div><label class="label" for="type">Type d'ordre</label><select class="input" id="type" name="type">@foreach (config('acs.order_types') as $k => $v)<option value="{{ $k }}" @selected(old('type') === $k)>{{ $v }}</option>@endforeach</select></div>
            <div><label class="label" for="branch_id">Branche</label><select class="input" id="branch_id" name="branch_id">@foreach ($branches as $b)<option value="{{ $b->id }}" @selected(old('branch_id') == $b->id)>{{ $b->name }}</option>@endforeach</select></div>
            <div><label class="label" for="insured_asset_id">Bien / risque</label><select class="input" id="insured_asset_id" name="insured_asset_id"><option value="">—</option>@foreach ($customer->assets as $a)<option value="{{ $a->id }}">{{ ucfirst($a->type) }} {{ $a->identifier }}</option>@endforeach</select></div>
            <div><label class="label" for="channel">Canal de réception</label><select class="input" id="channel" name="channel">@foreach (config('acs.channels') as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
            <div><label class="label" for="received_at">Reçu le</label><input class="input" type="datetime-local" id="received_at" name="received_at" value="{{ old('received_at', now()->format('Y-m-d\TH:i')) }}"></div>
            <div><label class="label" for="assigned_to">Chargé de dossier</label><select class="input" id="assigned_to" name="assigned_to"><option value="">Moi-même</option>@foreach ($users as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</select></div>
            <div class="sm:col-span-2"><label class="label" for="description">Demande du client</label><textarea class="input" id="description" name="description" rows="4">{{ old('description') }}</textarea></div>
        </div>
        <div class="flex justify-end gap-2"><a href="{{ route('customers.show', $customer) }}" class="btn-secondary">Annuler</a><button class="btn-primary">Enregistrer l'ordre</button></div>
    </form>
</x-app-layout>
