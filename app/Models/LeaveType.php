<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A kind of time off: how many working days a year, whether it is paid and whether somebody has to approve it. */
class LeaveType extends Model
{
    protected $fillable = ['code', 'name', 'days_per_year', 'paid', 'needs_approval', 'carry_over_days', 'is_active'];

    protected $attributes = ['paid' => true, 'needs_approval' => true, 'carry_over_days' => 0, 'is_active' => true];

    protected function casts(): array
    {
        return ['days_per_year' => 'integer', 'paid' => 'boolean', 'needs_approval' => 'boolean', 'carry_over_days' => 'integer', 'is_active' => 'boolean'];
    }
}
