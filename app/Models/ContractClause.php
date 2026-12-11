<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContractClause extends Model
{
    use \App\Models\Concerns\LocalTimes;

    protected $fillable = ['category', 'title', 'body', 'is_active'];

    protected $attributes = ['category' => 'General', 'is_active' => true];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
