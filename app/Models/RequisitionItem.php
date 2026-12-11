<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RequisitionItem extends Model
{
    use \App\Models\Concerns\LocalTimes;
    use \App\Models\Concerns\HasPackMeasure;

    protected $fillable = ['requisition_id', 'name', 'quantity_milli', 'unit', 'est_price_cents', 'total_cents', 'cost_center_id', 'project_id', 'kind', 'per_pack_milli', 'per_pack_unit', 'total_measure_milli'];

    protected $attributes = ['est_price_cents' => null, 'total_cents' => 0, 'cost_center_id' => null, 'project_id' => null, 'kind' => 'goods'];

    public function costCenter(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(CostCenter::class);
    }

    public function project(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    protected function casts(): array
    {
        return ['quantity_milli' => 'integer', 'est_price_cents' => 'integer', 'total_cents' => 'integer'];
    }

    public function requisition(): BelongsTo
    {
        return $this->belongsTo(Requisition::class);
    }
}
