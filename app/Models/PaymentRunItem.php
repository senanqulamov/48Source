<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentRunItem extends Model
{
    use \App\Models\Concerns\LocalTimes;

    protected $table = 'payment_run_items';

    protected $fillable = ['payment_run_id', 'invoice_id', 'supplier_id', 'amount_cents', 'discount_cents'];

    protected function casts(): array
    {
        return ['amount_cents' => 'integer', 'discount_cents' => 'integer'];
    }

    protected $attributes = ['discount_cents' => 0];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }
}
