<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Warehouse extends Model
{
    use \App\Models\Concerns\LocalTimes;

    protected $fillable = ['store_id', 'code', 'name', 'address', 'keeper', 'is_default', 'status'];

    protected $attributes = ['address' => null, 'keeper' => null, 'is_default' => false, 'status' => 'active'];

    protected function casts(): array
    {
        return ['is_default' => 'boolean'];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function levels(): HasMany
    {
        return $this->hasMany(StockLevel::class);
    }
}
