<x-app-layout :title="'Ordre '.$order->reference">
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="card lg:col-span-2">
            <div class="mb-4 flex items-center justify-between"><h2 class="font-semibold text-nuit">Dossier</h2><x-status :status="$order->status" /></div>
            <dl class="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                <div><dt class="text-slate-500">Client</dt><dd><a class="text-bleu hover:underline" href="{{ route('customers.show', $order->customer) }}">{{ $order->customer->displayName() }}</a> ({{ $order->customer->reference }})</dd></div>
                <div><dt class="text-slate-500">Portefeuille</dt><dd>{{ $order->portfolio->reference }}</dd></div>
                <div><dt class="text-slate-500">Type</dt><dd>{{ config('acs.order_types.'.$order->type) }}</dd></div>
                <div><dt class="text-slate-500">Branche</dt><dd>{{ $order->branch->name }}</dd></div>
                <div><dt class="text-slate-500">Bien / risque</dt><dd>{{ $order->asset ? ucfirst($order->asset->type).' '.$order->asset->identifier : '—' }}</dd></div>
                <div><dt class="text-slate-500">Reçu le</dt><dd>{{ local_date($order->received_at, 'd/m/Y H:i') }} · {{ config('acs.channels.'.$order->channel) }}</dd></div>
                <div><dt class="text-slate-500">Initié par</dt><dd>{{ $order->creator->name }}</dd></div>
                <div><dt class="text-slate-500">Chargé de dossier</dt><dd>{{ $order->assignee?->name ?? '—' }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-slate-500">Demande</dt><dd class="whitespace-pre-line">{{ $order->description ?? '—' }}</dd></div>
            </dl>

            @if ($order->policies->isNotEmpty())
                <h3 class="mt-6 mb-2 font-semibold text-nuit">Polices</h3>
                <ul class="text-sm">@foreach ($order->policies as $p)<li><a class="text-bleu hover:underline" href="{{ route('policies.show', $p) }}">{{ $p->insurer->name }} · {{ $p->policy_number }}</a> ({{ local_date($p->effective_date) }} → {{ local_date($p->expiry_date) }})</li>@endforeach</ul>
            @endif
        </div>

        <div class="space-y-6">
            <div class="card">
                <h2 class="mb-3 font-semibold text-nuit">Actions</h2>
                @forelse ($transitions as $to => $label)
                    <form method="POST" action="{{ route('orders.transition', $order) }}" class="mb-3 space-y-2">
                        @csrf
                        <input type="hidden" name="to" value="{{ $to }}"><input type="hidden" name="version" value="{{ $order->version }}">
                        @if (in_array($to, config('acs.order_reason_required')))
                            <input name="comment" class="input" placeholder="Motif (obligatoire)" required aria-label="Motif">
                            <button class="btn-danger w-full justify-center">{{ $label }}</button>
                        @else
                            <input name="comment" class="input" placeholder="Commentaire (facultatif)" aria-label="Commentaire">
                            <button class="btn-primary w-full justify-center">{{ $label }}</button>
                        @endif
                    </form>
                @empty
                    <p class="text-sm text-slate-500">Aucune action disponible pour vous à cette étape.@if ($order->status === 'offre_acceptee') Le visa doit être donné par un responsable qui n'a ni initié ni instruit le dossier.@endif</p>
                @endforelse
            </div>

            @if (in_array($order->status, ['production_autorisee', 'police_recue']) && auth()->user()->can('policies.manage'))
                <form method="POST" action="{{ route('orders.policy.store', $order) }}" class="card space-y-3">
                    @csrf
                    <h2 class="font-semibold text-nuit">Enregistrer la police reçue</h2>
                    <div><label class="label" for="insurer_id">Compagnie</label><select class="input" id="insurer_id" name="insurer_id">@foreach ($insurers as $i)<option value="{{ $i->id }}">{{ $i->name }}</option>@endforeach</select></div>
                    <div><label class="label" for="policy_number">N° de police</label><input class="input" id="policy_number" name="policy_number" required></div>
                    <div><label class="label" for="risk_category">Catégorie</label><input class="input" id="risk_category" name="risk_category"></div>
                    <div class="grid grid-cols-2 gap-2">
                        <div><label class="label" for="effective_date">Effet</label><input class="input" type="date" id="effective_date" name="effective_date" required></div>
                        <div><label class="label" for="expiry_date">Échéance</label><input class="input" type="date" id="expiry_date" name="expiry_date" required></div>
                    </div>
                    <button class="btn-success w-full justify-center">Enregistrer la police</button>
                </form>
            @endif

            <div class="card">
                <h2 class="mb-3 font-semibold text-nuit">Historique</h2>
                <ol class="space-y-3 text-sm">
                    @foreach ($order->events as $e)
                        <li class="border-l-2 border-bleu pl-3">
                            <div class="font-medium">{{ config('acs.order_statuses.'.$e->to_status) }}</div>
                            <div class="text-xs text-slate-500">{{ local_date($e->created_at, 'd/m/Y H:i') }} · {{ $e->user->name }}</div>
                            @if ($e->comment)<div class="text-slate-600">{{ $e->comment }}</div>@endif
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>
    </div>
</x-app-layout>
