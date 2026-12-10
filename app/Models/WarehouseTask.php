<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WarehouseTask extends Model
{
    public const KINDS = ['putaway' => 'Put away', 'pick' => 'Pick', 'move' => 'Move', 'count' => 'Count'];

    protected $fillable = ['warehouse_id', 'kind', 'offer_id', 'bin_from_id', 'bin_to_id', 'qty_milli', 'status', 'assignee_id', 'reference', 'done_at'];

    protected function casts(): array
    {
        return ['done_at' => 'datetime'];
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function offer(): BelongsTo
    {
        return $this->belongsTo(Offer::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function binTo(): BelongsTo
    {
        return $this->belongsTo(StorageBin::class, 'bin_to_id');
    }
}
