<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NetworkConnection extends Model
{
    public const STATUSES = ['invited' => 'Invited', 'connected' => 'Connected', 'suspended' => 'Suspended'];

    protected $fillable = ['supplier_id', 'status', 'since', 'note'];

    protected function casts(): array
    {
        return ['since' => 'datetime'];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }
}
