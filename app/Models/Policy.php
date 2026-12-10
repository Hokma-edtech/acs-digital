<?php

namespace App\Models;

use App\Domain\Shared\ImmutableRecordException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Policy extends Model
{
    protected $fillable = ['insurer_id', 'policy_number', 'customer_id', 'insurance_order_id', 'branch_id', 'insured_asset_id', 'risk_category', 'effective_date', 'expiry_date', 'status'];

    protected function casts(): array
    {
        return ['effective_date' => 'date', 'expiry_date' => 'date'];
    }

    protected static function booted(): void
    {
        static::deleting(fn () => throw new ImmutableRecordException('Une police ne peut pas être supprimée.'));
    }

    public function insurer(): BelongsTo
    {
        return $this->belongsTo(Insurer::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(InsuranceOrder::class, 'insurance_order_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(InsuranceBranch::class, 'branch_id');
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(InsuredAsset::class, 'insured_asset_id');
    }

    public function endorsements(): HasMany
    {
        return $this->hasMany(Endorsement::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }
}
