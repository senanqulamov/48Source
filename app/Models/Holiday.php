<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Days nobody works. They are not counted in time off. */
class Holiday extends Model
{
    protected $fillable = ['from_on', 'to_on', 'name'];

    protected function casts(): array
    {
        return ['from_on' => 'date', 'to_on' => 'date'];
    }
}
