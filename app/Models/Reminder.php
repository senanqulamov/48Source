<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Reminder extends Model
{
    use \App\Models\Concerns\LocalTimes;

    protected $fillable = ['key'];

    protected function casts(): array
    {
        return [];
    }
}
