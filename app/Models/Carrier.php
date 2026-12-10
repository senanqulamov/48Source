<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Carrier extends Model
{
    public const MODES = ['road' => 'Road', 'air' => 'Air', 'sea' => 'Sea', 'rail' => 'Rail'];

    protected $fillable = ['name', 'code', 'mode', 'rating_tenths', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class);
    }
}
