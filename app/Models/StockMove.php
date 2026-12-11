<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One line of the stock ledger. Rows are only ever added. */
class StockMove extends Model
{
    use \App\Models\Concerns\LocalTimes;

    public const TYPES = [
        'opening' => 'Opening stock', 'receipt' => 'Receipt', 'sale' => 'Sale', 'reserve' => 'Reserved', 'release' => 'Released',
        'transfer_in' => 'Transfer in', 'transfer_out' => 'Transfer out', 'adjust' => 'Adjustment', 'write_off' => 'Write-off', 'count' => 'Count difference',
    ];

    protected $fillable = ['store_id', 'offer_id', 'warehouse_id', 'type', 'quantity_milli', 'reserved_milli', 'balance_milli', 'unit_cost_cents', 'reference', 'reason', 'market_order_id', 'stock_count_id', 'user_id'];

    protected $attributes = ['quantity_milli' => 0, 'reserved_milli' => 0, 'balance_milli' => 0, 'unit_cost_cents' => null, 'reference' => null, 'reason' => null, 'market_order_id' => null, 'stock_count_id' => null, 'user_id' => null];

    protected function casts(): array
    {
        return ['quantity_milli' => 'integer', 'reserved_milli' => 'integer', 'balance_milli' => 'integer', 'unit_cost_cents' => 'integer'];
    }

    public function offer(): BelongsTo
    {
        return $this->belongsTo(Offer::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(MarketOrder::class, 'market_order_id');
    }

    public function label(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }
}
