<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** While an approver is away, a stand-in decides in their place. */
class ApprovalDelegation extends Model
{
    use \App\Models\Concerns\LocalTimes;

    protected $fillable = ['user_id', 'delegate_id', 'starts_on', 'ends_on', 'reason'];

    protected $attributes = ['reason' => null];

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function delegate(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delegate_id');
    }

    public function scopeCurrent(Builder $q): Builder
    {
        return $q->whereDate('starts_on', '<=', \App\Support\UserTime::today())->whereDate('ends_on', '>=', \App\Support\UserTime::today());
    }
}
