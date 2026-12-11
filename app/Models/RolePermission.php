<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RolePermission extends Model
{
    use \App\Models\Concerns\LocalTimes;

    protected $fillable = ['role', 'module', 'abilities'];
}
