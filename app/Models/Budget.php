<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Budget extends Model
{
    use \App\Models\Concerns\LocalTimes;

    protected $attributes = ['currency' => 'USD'];

    protected $fillable = ['year', 'category_id', 'amount_cents', 'currency'];

    protected function casts(): array
    {
        return ['amount_cents' => 'integer', 'year' => 'integer'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
