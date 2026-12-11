<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A key another system signs in with. Only a hash of the key is stored. */
class ApiKey extends Model
{
    use \App\Models\Concerns\LocalTimes;

    protected $fillable = ['name', 'prefix', 'token_hash', 'can_write', 'calls', 'last_used_at', 'last_ip', 'expires_at', 'revoked_at', 'created_by'];

    protected $attributes = ['can_write' => false, 'calls' => 0, 'last_used_at' => null, 'last_ip' => null, 'expires_at' => null, 'revoked_at' => null, 'created_by' => null];

    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return ['can_write' => 'boolean', 'calls' => 'integer', 'last_used_at' => 'datetime', 'expires_at' => 'datetime', 'revoked_at' => 'datetime'];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function state(): string
    {
        return $this->revoked_at ? 'revoked' : ($this->expires_at && $this->expires_at->isPast() ? 'expired' : 'active');
    }
}
