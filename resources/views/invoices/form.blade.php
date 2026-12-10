<x-app-layout title="Préparer une facture">
    <p class="mb-4 text-sm text-slate-600">Police <span class="font-semibold">{{ $policy->policy_number }}</span> · {{ $policy->insurer->name }} · {{ $policy->customer->displayName() }}. Montants en francs CFA entiers. Le total TTC et la commission sont calculés par le système.</p>
    <form method="POST" action="{{ route('invoices.store', $policy) }}" class="card max-w-2xl space-y-4"
          x-data="{ c: { @foreach (array_keys(config('acs.invoice_components')) as $k) {{ $k }}: {{ (int) old('components.'.$k, 0) }}, @endforeach }, rate: {{ old('commission_rate', 0) }} }">
        @csrf
        <div class="grid gap-4 sm:grid-cols-2">
            @foreach (config('acs.invoice_components') as $k => $label)
                <div><label class="label" for="c-{{ $k }}">{{ $label }}</label><input class="input text-right tabular-nums" type="number" min="0" step="1" id="c-{{ $k }}" name="components[{{ $k }}]" x-model.number="c.{{ $k }}" @if ($k === 'prime_nette') required @endif></div>
            @endforeach
            <div><label class="label" for="commission_rate">Taux de commission (%)</label><input class="input text-right" type="number" min="0" max="100" step="0.01" id="commission_rate" name="commission_rate" x-model.number="rate" required></div>
            <div><label class="label" for="due_date">Échéance de paiement</label><input class="input" type="date" id="due_date" name="due_date" value="{{ old('due_date', $policy->effective_date->format('Y-m-d')) }}"></div>
        </div>
        <div class="rounded-md bg-fond p-3 text-sm">
            Aperçu : Prime TTC <span class="font-semibold tabular-nums" x-text="Object.values(c).reduce((a, b) => a + (b || 0), 0).toLocaleString('fr-FR') + ' F'"></span>
            · Commission <span class="font-semibold tabular-nums" x-text="Math.round((c.prime_nette || 0) * rate / 100).toLocaleString('fr-FR') + ' F'"></span>
            <span class="text-xs text-slate-500">(recalculés côté serveur)</span>
        </div>
        <div class="flex justify-end gap-2"><a href="{{ route('policies.show', $policy) }}" class="btn-secondary">Annuler</a><button class="btn-primary">Enregistrer le brouillon</button></div>
    </form>
</x-app-layout>
