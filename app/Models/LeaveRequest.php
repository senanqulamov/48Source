<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveRequest extends Model
{
    public const KINDS = ['annual' => 'Annual', 'sick' => 'Sick', 'unpaid' => 'Unpaid'];

    protected $fillable = ['employee_id', 'kind', 'from_on', 'to_on', 'status', 'note'];

    protected function casts(): array
    {
        return ['from_on' => 'date', 'to_on' => 'date'];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function days(): int
    {
        return $this->from_on && $this->to_on ? $this->from_on->diffInDays($this->to_on) + 1 : 0;
    }
}
