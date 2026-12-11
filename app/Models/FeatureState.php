<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One module, submodule or table the owner has turned off. Absent means on. */
class FeatureState extends Model
{
    use \App\Models\Concerns\LocalTimes;

    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = ['key', 'enabled', 'updated_at'];

    protected function casts(): array
    {
        return ['enabled' => 'boolean', 'updated_at' => 'datetime'];
    }
}
