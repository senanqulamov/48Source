<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use \App\Models\Concerns\LocalTimes;

    protected $fillable = ['sku', 'name', 'category_id', 'unit', 'description', 'status', 'per_pack_milli', 'per_pack_unit'];
    protected $attributes = ['status' => 'active', 'description' => null, 'category_id' => null];

    protected function casts(): array
    {
        return [];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function offers(): HasMany
    {
        return $this->hasMany(Offer::class);
    }
}
