<?php

namespace App\Models;

use App\Domain\Shared\ImmutableRecordException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Ordre d'assurance. Le statut ne se modifie que via OrderWorkflow
 * (jamais par CRUD) ; un ordre n'est jamais supprimé.
 */
class InsuranceOrder extends Model
{
    protected $fillable = ['branch_id', 'insured_asset_id', 'type', 'channel', 'received_at', 'description', 'assigned_to'];

    protected function casts(): array
    {
        return ['received_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::deleting(fn () => throw new ImmutableRecordException('Un ordre ne peut pas être supprimé : utiliser annulation ou abandon.'));
    }

    public function statusLabel(): string
    {
        return config("acs.order_statuses.{$this->status}", $this->status);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function portfolio(): BelongsTo
    {
        return $this->belongsTo(Portfolio::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(InsuranceBranch::class, 'branch_id');
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(InsuredAsset::class, 'insured_asset_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function events(): HasMany
    {
        return $this->hasMany(OrderEvent::class)->orderBy('id');
    }

    public function quotations(): HasMany
    {
        return $this->hasMany(Quotation::class);
    }

    public function policies(): HasMany
    {
        return $this->hasMany(Policy::class);
    }
}
