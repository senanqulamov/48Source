<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryScheduleLine extends Model
{
    use \App\Models\Concerns\LocalTimes;

    protected $table = 'delivery_schedule_lines';

    protected $fillable = ['purchase_order_id', 'purchase_order_item_id', 'due_on', 'quantity_milli', 'reminded_at', 'late_notified_at'];

    protected function casts(): array
    {
        return ['due_on' => 'date', 'quantity_milli' => 'integer', 'reminded_at' => 'datetime', 'late_notified_at' => 'datetime'];
    }

    protected $attributes = ['reminded_at' => null, 'late_notified_at' => null];

    public function item(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrderItem::class, 'purchase_order_item_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'purchase_order_id');
    }
}
