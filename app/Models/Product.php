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

    public function specs(): HasMany
    {
        return $this->hasMany(ProductAttribute::class)->orderBy('group')->orderBy('sort');
    }

    /** Specifications grouped and ordered for a spec sheet: [groupKey => [rows...]]. */
    public function specGroups(): array
    {
        $by = $this->specs->groupBy('group');
        $out = [];
        foreach (array_keys(ProductAttribute::GROUPS) as $g) {
            if ($by->has($g)) {
                $out[$g] = $by[$g]->sortBy('sort')->values();
            }
        }

        return $out;
    }
}
