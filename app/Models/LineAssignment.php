<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One step of one purchase given to a named person, instead of whoever the rule names. */
class LineAssignment extends Model
{
    protected $fillable = ['subject_type', 'subject_id', 'step', 'user_id', 'assigned_by', 'note'];

    protected $attributes = ['assigned_by' => null, 'note' => null];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function giver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }
}
