<?php

namespace App\Models;

use App\Domain\Shared\ImmutableRecordException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Facture ou avoir. Une pièce émise est figée : seuls le passage au
 * statut « annulee » (via avoir) est permis, et jamais la suppression.
 */
class Invoice extends Model
{
    protected $fillable = ['customer_id', 'policy_id', 'endorsement_id', 'insurer_id', 'due_date', 'commission_rate_bp'];

    protected function casts(): array
    {
        return ['invoice_date' => 'date', 'due_date' => 'date', 'issued_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::updating(function (Invoice $invoice) {
            if ($invoice->getOriginal('status') === 'brouillon') {
                return;
            }
            $dirty = array_keys($invoice->getDirty());
            $allowed = ['status', 'updated_at', 'version'];
            if (array_diff($dirty, $allowed) || $invoice->status !== 'annulee') {
                throw new ImmutableRecordException('Une facture émise ne peut pas être modifiée : émettre un avoir.');
            }
        });
        static::deleting(fn () => throw new ImmutableRecordException('Une facture ne peut pas être supprimée.'));
    }

    public function isDraft(): bool
    {
        return $this->status === 'brouillon';
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function policy(): BelongsTo
    {
        return $this->belongsTo(Policy::class);
    }

    public function insurer(): BelongsTo
    {
        return $this->belongsTo(Insurer::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(InvoiceLine::class);
    }

    public function creditedInvoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'credited_invoice_id');
    }

    public function amount(string $component): int
    {
        return (int) ($this->lines->firstWhere('component', $component)?->amount ?? 0);
    }
}
