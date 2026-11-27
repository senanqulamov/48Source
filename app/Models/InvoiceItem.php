<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceItem extends Model
{
    protected $fillable = ['invoice_id', 'purchase_order_item_id', 'quantity_milli', 'unit_price_cents', 'total_cents', 'tax_code_id', 'tax_rate_bp', 'tax_kind', 'tax_cents'];

    protected $attributes = ['tax_code_id' => null, 'tax_rate_bp' => 0, 'tax_kind' => null, 'tax_cents' => 0];

    protected function casts(): array
    {
        return ['quantity_milli' => 'integer', 'unit_price_cents' => 'integer', 'total_cents' => 'integer', 'tax_rate_bp' => 'integer', 'tax_cents' => 'integer'];
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrderItem::class, 'purchase_order_item_id');
    }
}
