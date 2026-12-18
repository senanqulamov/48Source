<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveRequest extends Model
{
    public const KINDS = ['annual' => 'Annual', 'sick' => 'Sick', 'unpaid' => 'Unpaid'];

    public const STATUSES = ['pending' => 'Waiting', 'approved' => 'Approved', 'declined' => 'Declined', 'cancelled' => 'Cancelled'];

    protected $fillable = ['employee_id', 'kind', 'from_on', 'to_on', 'status', 'note', 'leave_type_id', 'days', 'requested_by', 'decided_by', 'decided_at', 'decision_note', 'stand_in_id'];

    protected function casts(): array
    {
        return ['from_on' => 'date', 'to_on' => 'date', 'decided_at' => 'datetime', 'days' => 'integer'];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class, 'leave_type_id');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function standIn(): BelongsTo
    {
        return $this->belongsTo(User::class, 'stand_in_id');
    }

    /** Calendar days from the first to the last day. Working days are kept in "days". */
    public function days(): int
    {
        return $this->from_on && $this->to_on ? $this->from_on->diffInDays($this->to_on) + 1 : 0;
    }

    public function typeName(): string
    {
        return $this->type?->name ?? (self::KINDS[$this->kind] ?? ucfirst((string) $this->kind));
    }

    /** Approved and over, approved and running, approved and still to come: the words differ. */
    public function shown(): array
    {
        return match (true) {
            $this->status === 'approved' && $this->to_on->lt(today()) => ['ok', 'Taken'],
            $this->status === 'approved' && $this->from_on->lte(today()) => ['warn', 'Away now'],
            $this->status === 'approved' => ['ok', 'Approved'],
            $this->status === 'pending' => ['warn', 'Waiting'],
            $this->status === 'declined' => ['bad', 'Declined'],
            default => ['', 'Cancelled'],
        };
    }
}
