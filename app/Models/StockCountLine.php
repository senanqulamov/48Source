<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockCountLine extends Model
{
    use \App\Models\Concerns\LocalTimes;

    protected $fillable = ['stock_count_id', 'offer_id', 'system_milli', 'counted_milli'];

    protected $attributes = ['counted_milli' => null];

    protected function casts(): array
    {
        return ['system_milli' => 'integer', 'counted_milli' => 'integer'];
    }

    public function offer(): BelongsTo
    {
        return $this->belongsTo(Offer::class);
    }

    public function difference(): ?int
    {
        return $this->counted_milli === null ? null : $this->counted_milli - $this->system_milli;
    }
}
