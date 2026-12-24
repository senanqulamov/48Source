<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Goods of one order handed over by the keeper of a site to the person who asked, waiting for that person to confirm. */
class Handover extends Model
{
    use \App\Models\Concerns\LocalTimes;

    public const STATUSES = ['open' => 'Waiting for confirmation', 'confirmed' => 'Confirmed', 'returned' => 'Sent back'];

    protected $fillable = ['number', 'purchase_order_id', 'site_id', 'given_by', 'receiver_id', 'status', 'note', 'return_note', 'confirmed_at', 'returned_at'];

    protected $attributes = ['status' => 'open', 'site_id' => null, 'note' => null, 'return_note' => null];

    protected function casts(): array
    {
        return ['confirmed_at' => 'datetime', 'returned_at' => 'datetime'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'purchase_order_id');
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function giver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'given_by');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'receiver_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(HandoverItem::class);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
