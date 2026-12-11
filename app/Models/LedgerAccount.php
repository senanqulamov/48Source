<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LedgerAccount extends Model
{
    use \App\Models\Concerns\LocalTimes;

    public const TYPES = ['expense' => 'Expense', 'asset' => 'Asset', 'tax' => 'Tax'];

    protected $fillable = ['code', 'name', 'type', 'is_active'];

    protected $attributes = ['type' => 'expense', 'is_active' => true];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
