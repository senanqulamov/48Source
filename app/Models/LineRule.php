<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Who does one step of a purchase and who checks it. Without a company the rule is for every company. */
class LineRule extends Model
{
    protected $fillable = ['company_id', 'step', 'category_id', 'min_cents', 'doer', 'doer_id', 'checker', 'checker_id', 'days', 'is_active'];

    protected $attributes = ['company_id' => null, 'category_id' => null, 'min_cents' => 0, 'doer_id' => null, 'checker' => null, 'checker_id' => null, 'days' => null, 'is_active' => true];

    protected function casts(): array
    {
        return ['min_cents' => 'integer', 'days' => 'integer', 'is_active' => 'boolean'];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
