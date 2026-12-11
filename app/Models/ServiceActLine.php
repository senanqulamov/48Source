<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceActLine extends Model
{
    use \App\Models\Concerns\LocalTimes;

    protected $fillable = ['service_act_id', 'purchase_order_item_id', 'claimed_milli', 'accepted_milli'];

    protected $attributes = ['accepted_milli' => null];

    protected function casts(): array
    {
        return ['claimed_milli' => 'integer', 'accepted_milli' => 'integer'];
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrderItem::class, 'purchase_order_item_id');
    }
}
