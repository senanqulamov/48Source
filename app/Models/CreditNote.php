<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A correction of an invoice that was too high. Once applied it reduces what is paid. */
class CreditNote extends Model
{
    use \App\Models\Concerns\LocalTimes;

    public const STATUSES = ['requested' => 'Requested', 'submitted' => 'Sent by the supplier', 'applied' => 'Applied', 'cancelled' => 'Cancelled'];

    protected $fillable = ['number', 'invoice_id', 'purchase_order_id', 'supplier_id', 'status', 'supplier_ref', 'issued_on', 'reason', 'currency', 'total_cents', 'tax_cents', 'requested_by', 'submitted_by', 'applied_by', 'applied_at'];

    protected $attributes = ['status' => 'requested', 'supplier_ref' => null, 'issued_on' => null, 'currency' => 'USD', 'total_cents' => 0, 'tax_cents' => 0, 'requested_by' => null, 'submitted_by' => null, 'applied_by' => null, 'applied_at' => null];

    protected function casts(): array
    {
        return ['issued_on' => 'date', 'applied_at' => 'datetime', 'total_cents' => 'integer', 'tax_cents' => 'integer'];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(CreditNoteLine::class);
    }

    public function grossCents(): int
    {
        return $this->total_cents + $this->tax_cents;
    }

    public function scopeVisibleTo(Builder $q, User $user): Builder
    {
        return $q->whereHas('invoice', fn ($i) => $i->visibleTo($user));
    }
}
