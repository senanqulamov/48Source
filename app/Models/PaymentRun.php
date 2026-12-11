<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Approved invoices paid together on one day. */
class PaymentRun extends Model
{
    use \App\Models\Concerns\LocalTimes;

    public const STATUSES = ['draft' => 'Draft', 'approved' => 'Approved', 'paid' => 'Paid', 'cancelled' => 'Cancelled'];

    protected $attributes = ['status' => 'draft', 'total_cents' => 0, 'discount_cents' => 0, 'approved_by' => null, 'approved_at' => null, 'exported_at' => null, 'paid_at' => null];

    protected $fillable = ['number', 'status', 'pay_on', 'currency', 'total_cents', 'discount_cents', 'created_by', 'approved_by', 'approved_at', 'exported_at', 'paid_at'];

    protected function casts(): array
    {
        return ['pay_on' => 'date', 'total_cents' => 'integer', 'discount_cents' => 'integer', 'approved_at' => 'datetime', 'exported_at' => 'datetime', 'paid_at' => 'datetime'];
    }

    public function getRouteKeyName(): string
    {
        return 'number';
    }

    public function items(): HasMany
    {
        return $this->hasMany(PaymentRunItem::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status];
    }

    /** What actually leaves the bank: the invoices less the early-payment discounts. */
    public function payCents(): int
    {
        return $this->total_cents - $this->discount_cents;
    }
}
