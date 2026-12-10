<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StorageBin extends Model
{
    public const TYPES = ['receiving' => 'Receiving', 'picking' => 'Picking', 'bulk' => 'Bulk', 'shipping' => 'Shipping'];

    protected $fillable = ['warehouse_id', 'code', 'bin_type', 'capacity_milli', 'used_milli', 'note'];

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function utilization(): int
    {
        return $this->capacity_milli > 0 ? (int) min(100, intdiv((int) $this->used_milli * 100, (int) $this->capacity_milli)) : 0;
    }
}
