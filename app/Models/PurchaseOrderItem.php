<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseOrderItem extends Model
{
    use \App\Models\Concerns\LocalTimes;
    use \App\Models\Concerns\HasPackMeasure;

    protected $fillable = ['purchase_order_id', 'rfq_item_id', 'name', 'quantity_milli', 'unit', 'unit_price_cents', 'total_cents', 'tax_code_id', 'tax_rate_bp', 'tax_kind', 'tax_cents', 'cost_center_id', 'project_id', 'ledger_account_id', 'kind', 'per_pack_milli', 'per_pack_unit', 'total_measure_milli'];

    protected $attributes = ['tax_code_id' => null, 'tax_rate_bp' => 0, 'tax_kind' => null, 'tax_cents' => 0, 'cost_center_id' => null, 'project_id' => null, 'ledger_account_id' => null, 'kind' => 'goods'];

    public function taxCode(): BelongsTo
    {
        return $this->belongsTo(TaxCode::class);
    }

    public function costCenter(): BelongsTo
    {
        return $this->belongsTo(CostCenter::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function ledgerAccount(): BelongsTo
    {
        return $this->belongsTo(LedgerAccount::class);
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }
}
