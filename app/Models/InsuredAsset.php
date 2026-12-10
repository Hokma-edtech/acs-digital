<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InsuredAsset extends Model
{
    protected $fillable = ['customer_id', 'type', 'identifier', 'description', 'attributes'];

    protected function casts(): array
    {
        return ['attributes' => 'array'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
