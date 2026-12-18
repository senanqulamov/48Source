<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A job in the organisation. It carries a grade and how much its holder may approve on one document. */
class Position extends Model
{
    protected $fillable = ['name', 'grade', 'approval_limit_cents', 'no_limit'];

    protected $attributes = ['no_limit' => false];

    protected function casts(): array
    {
        return ['grade' => 'integer', 'approval_limit_cents' => 'integer', 'no_limit' => 'boolean'];
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }
}
