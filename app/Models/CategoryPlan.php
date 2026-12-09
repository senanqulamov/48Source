<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CategoryPlan extends Model
{
    /** The Kraljic quadrants: what the category needs from sourcing. */
    public const STRATEGIES = ['strategic' => 'Strategic', 'leverage' => 'Leverage', 'bottleneck' => 'Bottleneck', 'routine' => 'Routine'];

    protected $fillable = ['category_id', 'strategy', 'target_saving_cents', 'lead_id', 'review_on', 'note'];

    protected function casts(): array
    {
        return ['target_saving_cents' => 'integer', 'review_on' => 'date'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lead_id');
    }
}
