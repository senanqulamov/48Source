<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContractReleaseItem extends Model
{
    use \App\Models\Concerns\LocalTimes;

    protected $fillable = ['contract_release_id', 'contract_item_id', 'name', 'unit', 'quantity_milli', 'unit_price_cents', 'total_cents'];

    protected function casts(): array
    {
        return ['quantity_milli' => 'integer', 'unit_price_cents' => 'integer', 'total_cents' => 'integer'];
    }
}
