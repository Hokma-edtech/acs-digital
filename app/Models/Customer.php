<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use HasFactory;

    protected $fillable = ['type', 'name', 'first_name', 'tax_id', 'phone', 'email', 'address', 'city', 'manager_id', 'status'];

    public function displayName(): string
    {
        return trim(($this->type === 'physique' ? $this->first_name.' ' : '').$this->name);
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class);
    }

    public function portfolios(): HasMany
    {
        return $this->hasMany(Portfolio::class);
    }

    public function assets(): HasMany
    {
        return $this->hasMany(InsuredAsset::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(InsuranceOrder::class);
    }

    public function policies(): HasMany
    {
        return $this->hasMany(Policy::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }
}
