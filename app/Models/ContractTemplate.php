<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** An ordered set of clauses that becomes the text of a contract. */
class ContractTemplate extends Model
{
    use \App\Models\Concerns\LocalTimes;

    protected $fillable = ['name', 'description', 'clause_ids', 'is_active'];

    protected $attributes = ['description' => null, 'is_active' => true];

    protected function casts(): array
    {
        return ['clause_ids' => 'array', 'is_active' => 'boolean'];
    }
}
