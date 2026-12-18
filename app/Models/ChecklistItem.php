<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChecklistItem extends Model
{
    public const OWNERS = ['hr' => 'HR', 'it' => 'IT', 'manager' => 'Manager', 'person' => 'The person', 'system' => 'System'];

    protected $fillable = ['checklist_id', 'text', 'owner', 'auto', 'due_on', 'done_at', 'done_by', 'position'];

    protected function casts(): array
    {
        return ['due_on' => 'date', 'done_at' => 'datetime'];
    }

    public function checklist(): BelongsTo
    {
        return $this->belongsTo(Checklist::class);
    }

    public function doer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'done_by');
    }
}
