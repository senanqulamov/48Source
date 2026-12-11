<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TaxCode extends Model
{
    use \App\Models\Concerns\LocalTimes;

    public const KINDS = ['standard' => 'Added to the price', 'zero' => 'Zero rate', 'exempt' => 'Exempt', 'reverse' => 'Reverse charge'];

    protected $fillable = ['code', 'name', 'rate_bp', 'kind', 'is_active'];

    protected $attributes = ['rate_bp' => 0, 'kind' => 'standard', 'is_active' => true];

    protected function casts(): array
    {
        return ['rate_bp' => 'integer', 'is_active' => 'boolean'];
    }

    /** "18%" or "7.5%". */
    public function rateLabel(): string
    {
        return \App\Support\Tax::percent($this->rate_bp);
    }
}
