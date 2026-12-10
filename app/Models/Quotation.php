<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Quotation extends Model
{
    protected $fillable = ['insurer_id', 'version', 'status', 'net_premium', 'total_premium', 'guarantees'];

    public function order(): BelongsTo
    {
        return $this->belongsTo(InsuranceOrder::class, 'insurance_order_id');
    }

    public function insurer(): BelongsTo
    {
        return $this->belongsTo(Insurer::class);
    }
}
