@props(['status'])
@php
    $colors = [
        'enregistre' => 'bg-slate-100 text-slate-700', 'instruction' => 'bg-blue-50 text-bleu', 'cotation' => 'bg-blue-50 text-bleu',
        'offre_acceptee' => 'bg-amber-50 text-vigilance', 'production_autorisee' => 'bg-teal-50 text-petrole', 'police_recue' => 'bg-teal-50 text-petrole',
        'execute' => 'bg-petrole text-white', 'annule' => 'bg-red-50 text-alerte', 'abandonne' => 'bg-red-50 text-alerte',
        'brouillon' => 'bg-amber-50 text-vigilance', 'emise' => 'bg-teal-50 text-petrole', 'annulee' => 'bg-red-50 text-alerte',
        'active' => 'bg-teal-50 text-petrole', 'denied' => 'bg-red-50 text-alerte', 'success' => 'bg-teal-50 text-petrole',
    ];
    $labels = config('acs.order_statuses') + ['brouillon' => 'Brouillon', 'emise' => 'Émise', 'annulee' => 'Annulée', 'active' => 'Active', 'denied' => 'Refusé', 'success' => 'OK'];
@endphp
<span {{ $attributes->class(['badge', $colors[$status] ?? 'bg-slate-100 text-slate-700']) }}>{{ $labels[$status] ?? $status }}</span>
