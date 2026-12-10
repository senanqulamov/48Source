<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employee extends Model
{
    public const STATUSES = ['active' => 'Active', 'on_leave' => 'On leave', 'left' => 'Left'];

    protected $fillable = ['user_id', 'name', 'email', 'department', 'position', 'manager_id', 'approval_limit_cents', 'join_date', 'status'];

    protected function casts(): array
    {
        return ['approval_limit_cents' => 'integer', 'join_date' => 'date'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'manager_id');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Employee::class, 'manager_id');
    }

    public function leave(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }
}
