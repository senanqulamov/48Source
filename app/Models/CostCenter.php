<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CostCenter extends Model
{
    use \App\Models\Concerns\LocalTimes;

    protected $fillable = ['code', 'name', 'owner_id', 'budget_cents', 'is_active'];

    protected $attributes = ['owner_id' => null, 'budget_cents' => null, 'is_active' => true];

    protected function casts(): array
    {
        return ['budget_cents' => 'integer', 'is_active' => 'boolean'];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }
}
