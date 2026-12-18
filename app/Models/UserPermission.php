<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One permission that a person has on top of the role, or that is taken away from it, with the reason. */
class UserPermission extends Model
{
    protected $fillable = ['user_id', 'module', 'ability', 'granted', 'reason', 'until', 'created_by'];

    protected function casts(): array
    {
        return ['granted' => 'boolean', 'until' => 'date'];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function inForce(): bool
    {
        return $this->until === null || $this->until->endOfDay()->isFuture();
    }
}
