<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CreditNoteLine extends Model
{
    use \App\Models\Concerns\LocalTimes;

    protected $fillable = ['credit_note_id', 'invoice_item_id', 'quantity_milli', 'unit_price_cents', 'total_cents', 'tax_cents'];

    protected $attributes = ['tax_cents' => 0];

    protected function casts(): array
    {
        return ['quantity_milli' => 'integer', 'unit_price_cents' => 'integer', 'total_cents' => 'integer', 'tax_cents' => 'integer'];
    }

    public function invoiceItem(): BelongsTo
    {
        return $this->belongsTo(InvoiceItem::class);
    }
}
