<?php

namespace App\Models;

use App\Domain\Shared\ImmutableRecordException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceLine extends Model
{
    protected $fillable = ['component', 'amount', 'beneficiary'];

    protected static function booted(): void
    {
        $guard = function (InvoiceLine $line) {
            if ($line->invoice && ! $line->invoice->isDraft()) {
                throw new ImmutableRecordException("Les lignes d'une facture émise sont figées.");
            }
        };
        static::creating($guard);
        static::updating($guard);
        static::deleting($guard);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
