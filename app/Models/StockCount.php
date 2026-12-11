<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockCount extends Model
{
    use \App\Models\Concerns\LocalTimes;

    public const STATUSES = ['counting' => 'Counting', 'posted' => 'Posted', 'cancelled' => 'Cancelled'];

    protected $fillable = ['number', 'store_id', 'warehouse_id', 'status', 'started_by', 'posted_by', 'posted_at'];

    protected $attributes = ['status' => 'counting', 'started_by' => null, 'posted_by' => null, 'posted_at' => null];

    protected function casts(): array
    {
        return ['posted_at' => 'datetime'];
    }

    public function getRouteKeyName(): string
    {
        return 'number';
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(StockCountLine::class);
    }

    public function starter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'started_by');
    }
}
