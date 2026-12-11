<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Project extends Model
{
    use \App\Models\Concerns\LocalTimes;

    protected $fillable = ['code', 'name', 'manager_id', 'ends_on', 'budget_cents', 'is_active'];

    protected $attributes = ['manager_id' => null, 'ends_on' => null, 'is_active' => true, 'budget_cents' => null];

    protected function casts(): array
    {
        return ['ends_on' => 'date', 'is_active' => 'boolean', 'budget_cents' => 'integer'];
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }
}
