<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SavedView extends Model
{
    protected $fillable = ['user_id', 'page', 'name', 'state', 'is_default'];

    protected $attributes = ['is_default' => false];

    protected function casts(): array
    {
        return ['state' => 'array', 'is_default' => 'boolean'];
    }
}
