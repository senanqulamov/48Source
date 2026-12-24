<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HandoverItem extends Model
{
    protected $fillable = ['handover_id', 'purchase_order_item_id', 'quantity_milli'];

    protected function casts(): array
    {
        return ['quantity_milli' => 'integer'];
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrderItem::class, 'purchase_order_item_id');
    }
}
