<?php

use Illuminate\Support\Carbon;

if (! function_exists('fcfa')) {
    /** Montant XOF formaté à la française : 1 500 000 F. */
    function fcfa(?int $amount): string
    {
        return number_format((int) $amount, 0, ',', "\u{202F}").' F';
    }
}

if (! function_exists('local_date')) {
    function local_date($date, string $format = 'd/m/Y'): string
    {
        return $date ? Carbon::parse($date)->timezone(config('acs.timezone'))->format($format) : '—';
    }
}
