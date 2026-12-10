<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Contact extends Model
{
    protected $fillable = ['name', 'role', 'phone', 'email'];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
