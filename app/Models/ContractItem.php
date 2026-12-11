<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContractItem extends Model
{
    use \App\Models\Concerns\LocalTimes;

    protected $fillable = ['contract_id', 'name', 'unit', 'unit_price_cents'];

    protected function casts(): array
    {
        return ['unit_price_cents' => 'integer'];
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }
}
