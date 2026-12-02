<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExchangeRate extends Model
{
    protected $table = 'exchange_rates';

    protected $fillable = ['currency', 'rate_micro', 'valid_from', 'created_by'];

    protected function casts(): array
    {
        return ['rate_micro' => 'integer', 'valid_from' => 'date'];
    }
}
