<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** How much of one product a store holds in one warehouse. */
class StockLevel extends Model
{
    use \App\Models\Concerns\LocalTimes;

    public const STATES = ['out' => 'Out of stock', 'low' => 'Low', 'ok' => 'In stock', 'over' => 'Overstock'];

    protected $fillable = ['offer_id', 'warehouse_id', 'store_id', 'on_hand_milli', 'reserved_milli', 'reorder_milli', 'target_milli'];

    protected $attributes = ['on_hand_milli' => 0, 'reserved_milli' => 0, 'reorder_milli' => null, 'target_milli' => null];

    protected function casts(): array
    {
        return ['on_hand_milli' => 'integer', 'reserved_milli' => 'integer', 'reorder_milli' => 'integer', 'target_milli' => 'integer'];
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

    public function available(): int
    {
        return $this->on_hand_milli - $this->reserved_milli;
    }

    /** out, low, ok or over: read from what is free to sell against the reorder level and the fill-up level. */
    public function state(): string
    {
        $free = $this->available();

        return match (true) {
            $free <= 0 => 'out',
            $this->reorder_milli !== null && $free < $this->reorder_milli => 'low',
            $this->target_milli !== null && $this->on_hand_milli > $this->target_milli => 'over',
            default => 'ok',
        };
    }

    /** Quantity to order to fill the warehouse up again; zero when nothing is needed. */
    public function suggested(): int
    {
        if ($this->reorder_milli === null || $this->available() >= $this->reorder_milli) {
            return 0;
        }

        return max(0, ($this->target_milli ?? $this->reorder_milli) - $this->available());
    }
}
