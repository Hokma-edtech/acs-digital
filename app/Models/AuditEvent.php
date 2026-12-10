<?php

namespace App\Models;

use App\Domain\Shared\ImmutableRecordException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Événement d'audit append-only. Toute modification ou suppression
 * via l'application est refusée ; la chaîne de hash permet de détecter
 * une altération faite directement en base.
 */
class AuditEvent extends Model
{
    public $timestamps = false;

    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'immutable_datetime',
            'before' => 'array',
            'after' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new ImmutableRecordException("Un événement d'audit ne peut pas être modifié."));
        static::deleting(fn () => throw new ImmutableRecordException("Un événement d'audit ne peut pas être supprimé."));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
