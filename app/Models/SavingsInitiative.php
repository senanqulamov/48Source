<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SavingsInitiative extends Model
{
    public const LEVERS = ['consolidate' => 'Consolidate', 'negotiate' => 'Negotiate', 'substitute' => 'Substitute', 'demand' => 'Demand management'];

    public const STAGES = ['identified' => 'Identified', 'in_progress' => 'In progress', 'realized' => 'Realized'];

    protected $fillable = ['category_id', 'title', 'lever', 'target_cents', 'stage', 'owner_id', 'note'];

    protected function casts(): array
    {
        return ['target_cents' => 'integer'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }
}
