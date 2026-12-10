<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Shipment extends Model
{
    public const STATUSES = ['planned' => 'Planned', 'in_transit' => 'In transit', 'delivered' => 'Delivered', 'cancelled' => 'Cancelled'];

    protected $fillable = ['reference', 'carrier_id', 'mode', 'origin', 'destination', 'status', 'planned_pickup', 'planned_delivery', 'delivered_at', 'freight_cents', 'note'];

    protected function casts(): array
    {
        return ['planned_pickup' => 'date', 'planned_delivery' => 'date', 'delivered_at' => 'datetime', 'freight_cents' => 'integer'];
    }

    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Carrier::class);
    }

    public function orders(): BelongsToMany
    {
        return $this->belongsToMany(PurchaseOrder::class);
    }

    /** On time when delivered on or before the planned date. */
    public function onTime(): ?bool
    {
        if ($this->status !== 'delivered' || ! $this->planned_delivery || ! $this->delivered_at) {
            return null;
        }

        return $this->delivered_at->lte($this->planned_delivery->copy()->endOfDay());
    }

    public function tone(): string
    {
        return ['delivered' => 'ok', 'in_transit' => 'info', 'planned' => 'warn', 'cancelled' => 'bad'][$this->status] ?? 'info';
    }
}
