<?php

namespace App\Domain\Shared;

use App\Models\Sequence;
use Illuminate\Support\Facades\DB;

/**
 * Numérotation officielle continue. Le compteur est verrouillé
 * (SELECT ... FOR UPDATE) dans la transaction appelante : en cas
 * d'annulation de la transaction, le numéro n'est pas consommé.
 */
class SequenceGenerator
{
    public function next(string $type, ?\DateTimeInterface $date = null): string
    {
        $pattern = config("acs.numbering.$type") ?? throw new \InvalidArgumentException("Numérotation inconnue : $type");
        $year = ($date ?? now())->format('Y');
        $key = str_contains($pattern, '{Y}') ? "$type-$year" : $type;

        if (DB::transactionLevel() === 0) {
            throw new \LogicException('La numérotation doit être appelée dans une transaction.');
        }

        Sequence::query()->insertOrIgnore(['key' => $key, 'last_value' => 0, 'created_at' => now(), 'updated_at' => now()]);
        $seq = Sequence::query()->where('key', $key)->lockForUpdate()->firstOrFail();
        $seq->last_value++;
        $seq->save();

        return preg_replace_callback('/\{N:(\d+)\}/', fn ($m) => str_pad((string) $seq->last_value, (int) $m[1], '0', STR_PAD_LEFT),
            str_replace('{Y}', $year, $pattern));
    }
}
