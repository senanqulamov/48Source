<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Offer extends Model
{
    use \App\Models\Concerns\LocalTimes;

    protected $fillable = ['product_id', 'store_id', 'price_cents', 'currency', 'moq_milli', 'stock_milli', 'avg_cost_cents', 'lead_days', 'status', 'per_pack_milli', 'per_pack_unit'];

    protected $attributes = ['status' => 'active', 'currency' => 'USD', 'moq_milli' => 1000, 'stock_milli' => 0, 'avg_cost_cents' => null, 'lead_days' => 1];

    protected function casts(): array
    {
        return ['price_cents' => 'integer', 'moq_milli' => 'integer', 'stock_milli' => 'integer', 'avg_cost_cents' => 'integer', 'lead_days' => 'integer'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    protected static function booted(): void
    {
        // A stock number written onto the offer becomes a stock movement; see StockService::mirror().
        static::saved(fn (Offer $offer) => \App\Services\StockService::mirror($offer));
    }

    public function levels(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(StockLevel::class);
    }

    /** Offers a buyer can order from right now. */
    public function scopeLive(Builder $q): Builder
    {
        return $q->where('offers.status', 'active')->where('stock_milli', '>', 0)->whereHas('store', fn ($s) => $s->where('status', 'active'))->whereHas('product', fn ($p) => $p->where('status', 'active'));
    }
}
