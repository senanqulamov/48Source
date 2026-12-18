<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One try to sign in: who, from where, on what, and how it ended. Never edited. */
class SignIn extends Model
{
    use \App\Models\Concerns\LocalTimes;

    public const UPDATED_AT = null;

    public const RESULTS = ['ok' => 'Signed in', 'failed' => 'Failed', 'blocked' => 'Blocked'];

    protected $fillable = ['user_id', 'email', 'result', 'reason', 'ip', 'device', 'new_device'];

    protected function casts(): array
    {
        return ['new_device' => 'boolean', 'created_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
