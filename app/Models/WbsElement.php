<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WbsElement extends Model
{
    protected $fillable = ['project_id', 'code', 'name', 'budget_cents', 'progress', 'sort'];

    protected function casts(): array
    {
        return ['budget_cents' => 'integer', 'progress' => 'integer', 'sort' => 'integer'];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
