<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** The supplier's report of work done on service lines of an order, accepted in full or in part by the buyer. */
class ServiceAct extends Model
{
    use \App\Models\Concerns\LocalTimes;

    public const STATUSES = ['submitted' => 'Waiting for acceptance', 'accepted' => 'Accepted', 'partly' => 'Partly accepted', 'rejected' => 'Rejected'];

    protected $fillable = ['number', 'purchase_order_id', 'supplier_id', 'status', 'period_from', 'period_to', 'note', 'path', 'original_name', 'submitted_by', 'decided_by', 'decided_at', 'decision_note'];

    protected $attributes = ['status' => 'submitted', 'period_from' => null, 'period_to' => null, 'note' => null, 'path' => null, 'original_name' => null, 'submitted_by' => null, 'decided_by' => null, 'decided_at' => null, 'decision_note' => null];

    protected function casts(): array
    {
        return ['period_from' => 'date', 'period_to' => 'date', 'decided_at' => 'datetime'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'purchase_order_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(ServiceActLine::class);
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function scopeVisibleTo(Builder $q, User $user): Builder
    {
        return $q->whereHas('order', fn ($o) => $o->visibleTo($user));
    }
}
