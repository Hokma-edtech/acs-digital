@props(['title' => null])
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Tableau de bord' }} · ACS Digital</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-fond font-sans text-slate-900 antialiased">
@php
    $nav = [
        ['Tableau de bord', 'dashboard', null],
        ['Clients', 'customers.index', 'customers.view'],
        ['Ordres', 'orders.index', 'orders.view'],
        ['Compagnies', 'insurers.index', 'insurers.view'],
        ['Contrôle / audit', 'audit.index', 'audit.view'],
    ];
    $later = ['Encaissements', 'Bordereaux', 'Commissions', 'Rapprochements', 'Sinistres', 'Documents', 'Rapports / BI'];
@endphp
<div class="flex min-h-screen">
    <aside class="hidden w-60 shrink-0 flex-col bg-nuit text-slate-200 md:flex">
        <div class="px-5 py-5">
            <div class="text-lg font-bold tracking-wide text-white">ACS <span class="text-petrole">Digital</span></div>
            <div class="text-xs text-slate-400">Assureurs Conseil Service</div>
        </div>
        <nav class="flex-1 space-y-1 px-3" aria-label="Navigation principale">
            @foreach ($nav as [$label, $route, $ability])
                @if (! $ability || auth()->user()->can($ability))
                    <a href="{{ route($route) }}"
                       @class(['block rounded-md px-3 py-2 text-sm', 'bg-bleu text-white' => request()->routeIs(explode('.', $route)[0].'*'), 'hover:bg-white/10' => ! request()->routeIs(explode('.', $route)[0].'*')])>{{ $label }}</a>
                @endif
            @endforeach
            <div class="mt-6 px-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Prochains sprints</div>
            @foreach ($later as $label)
                <span class="block cursor-not-allowed px-3 py-1.5 text-sm text-slate-500" title="Disponible dans un prochain sprint">{{ $label }}</span>
            @endforeach
        </nav>
        <div class="border-t border-white/10 px-5 py-4 text-xs">
            <div class="font-medium text-white">{{ auth()->user()->name }}</div>
            <div class="text-slate-400">{{ collect(auth()->user()->roleCodes())->map(fn ($r) => config("acs.roles.$r"))->join(', ') ?: 'Aucun rôle' }}</div>
            <form method="POST" action="{{ route('logout') }}" class="mt-2">@csrf<button class="text-slate-300 underline hover:text-white">Se déconnecter</button></form>
        </div>
    </aside>

    <main class="flex-1">
        <header class="flex items-center justify-between gap-4 border-b border-slate-200 bg-white px-6 py-3">
            <h1 class="text-lg font-semibold text-nuit">{{ $title ?? 'Tableau de bord' }}</h1>
            <form action="{{ route('customers.index') }}" method="GET" role="search">
                <label for="global-search" class="sr-only">Recherche</label>
                <input id="global-search" name="q" value="{{ request('q') }}" class="input w-72" placeholder="Client, police, immatriculation…">
            </form>
        </header>
        <div class="p-6">
            @if (session('status'))
                <div class="mb-4 rounded-md border border-petrole/30 bg-petrole/10 px-4 py-3 text-sm text-petrole" role="status">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="mb-4 rounded-md border border-alerte/30 bg-alerte/10 px-4 py-3 text-sm text-alerte" role="alert">
                    <ul class="list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                </div>
            @endif
            {{ $slot }}
        </div>
    </main>
</div>
@livewireScripts
</body>
</html>
