<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseOrder extends Model
{
    use \App\Models\Concerns\LocalTimes;

    use HasFactory;

    public const STATUSES = ['draft' => 'Draft', 'issued' => 'Issued', 'acknowledged' => 'Acknowledged', 'in_transit' => 'In transit', 'delivered' => 'Delivered', 'invoiced' => 'Invoiced', 'cancelled' => 'Cancelled'];

    public const FLOW = ['draft', 'issued', 'acknowledged', 'in_transit', 'delivered', 'invoiced'];

    /** Who moves the order out of each status: buyer side or supplier side. */
    public const NEXT = [
        'draft' => ['to' => 'issued', 'side' => 'buyer', 'label' => 'Issue to supplier', 'stamp' => 'issued_at'],
        'issued' => ['to' => 'acknowledged', 'side' => 'supplier', 'label' => 'Acknowledge order', 'stamp' => 'acknowledged_at'],
        'acknowledged' => ['to' => 'in_transit', 'side' => 'supplier', 'label' => 'Mark as in transit', 'stamp' => 'shipped_at'],
        'in_transit' => ['to' => 'delivered', 'side' => 'buyer', 'label' => 'Confirm delivery', 'stamp' => 'delivered_at'],
        'delivered' => ['to' => 'invoiced', 'side' => 'supplier', 'label' => 'Mark as invoiced', 'stamp' => 'invoiced_at'],
    ];

    /** Database defaults, mirrored so a fresh model has them before it is reloaded. */
    protected $attributes = ['status' => 'draft', 'currency' => 'USD', 'total_cents' => 0, 'tax_cents' => 0, 'reverse_tax_cents' => 0, 'company_id' => null, 'site_id' => null, 'external_ref' => null, 'synced_at' => null, 'rfq_id' => null, 'quote_id' => null, 'contract_id' => null, 'contract_release_id' => null];

    protected $fillable = ['contract_id', 'contract_release_id', 'number', 'rfq_id', 'supplier_id', 'quote_id', 'buyer_id', 'status', 'currency', 'total_cents', 'tax_cents', 'reverse_tax_cents', 'payment_terms', 'delivery_location', 'expected_at', 'award_justification', 'issued_at', 'acknowledged_at', 'shipped_at', 'delivered_at', 'invoiced_at', 'cancelled_at', 'company_id', 'site_id', 'external_ref', 'synced_at'];

    protected function casts(): array
    {
        return ['expected_at' => 'date', 'issued_at' => 'datetime', 'acknowledged_at' => 'datetime', 'shipped_at' => 'datetime', 'delivered_at' => 'datetime', 'invoiced_at' => 'datetime', 'cancelled_at' => 'datetime'];
    }

    /** Net amount plus the tax that is paid to the supplier. */
    public function payableCents(): int
    {
        return (int) $this->total_cents + (int) $this->tax_cents;
    }

    public function getRouteKeyName(): string
    {
        return 'number';
    }

    public function rfq(): BelongsTo
    {
        return $this->belongsTo(Rfq::class)->withTrashed();
    }

    /** The contract a release order was placed on; empty for orders that came from a request. */
    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    public function release(): BelongsTo
    {
        return $this->belongsTo(ContractRelease::class, 'contract_release_id');
    }

    /** What the order is for: the title of its request, or of its contract. */
    public function subject(): string
    {
        return (string) ($this->rfq?->title ?? $this->contract?->title ?? $this->number);
    }

    /** The number of the document the order came from. */
    public function sourceNumber(): string
    {
        return (string) ($this->rfq?->number ?? $this->release?->number ?? '-');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class)->withTrashed();
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function scopeVisibleTo(Builder $q, User $user): Builder
    {
        return match (true) {
            $user->role === 'admin' => $q,
            // Their own orders, and those whose goods pass through their hands: the site they keep, the request they made, a hand-over to them.
            $user->role === 'buyer' => $q->where(fn ($w) => $w->where('buyer_id', $user->id)
                ->orWhereIn('site_id', Site::where('keeper_id', $user->id)->select('id'))
                ->orWhereIn('rfq_id', Requisition::where('requester_id', $user->id)->whereNotNull('rfq_id')->select('rfq_id'))
                ->orWhereIn('id', Handover::where('receiver_id', $user->id)->select('purchase_order_id'))),
            $user->role === 'supplier' && $user->supplier_id !== null => $q->where('supplier_id', $user->supplier_id)->where('status', '!=', 'draft'),
            default => $q->whereRaw('1 = 0'),
        };
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(GoodsReceipt::class);
    }

    public function handovers(): HasMany
    {
        return $this->hasMany(Handover::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function company(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function site(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function shipments(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Shipment::class);
    }
}
