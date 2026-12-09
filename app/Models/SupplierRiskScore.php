<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplierRiskScore extends Model
{
    public const BANDS = ['low' => 'Low', 'medium' => 'Medium', 'high' => 'High'];

    protected $fillable = ['supplier_id', 'financial', 'delivery', 'quality', 'compliance', 'concentration', 'total', 'band', 'detail', 'computed_at'];

    protected function casts(): array
    {
        return ['detail' => 'array', 'computed_at' => 'datetime'];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /** The colour of the status badge for a band: high risk is bad, medium is a warning. */
    public function tone(): string
    {
        return ['high' => 'bad', 'medium' => 'warn', 'low' => 'ok'][$this->band] ?? 'ok';
    }
}
