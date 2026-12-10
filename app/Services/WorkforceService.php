<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * The workforce: the procurement team as employees, their department and reporting line,
 * their approval authority, and leave. Employees can be seeded from the staff user accounts.
 */
class WorkforceService
{
    public function metrics(): array
    {
        $today = now()->toDateString();

        return [
            'headcount' => Employee::where('status', '!=', 'left')->count(),
            'departments' => Employee::whereNotNull('department')->distinct('department')->count('department'),
            'onLeave' => LeaveRequest::where('status', 'approved')->whereDate('from_on', '<=', $today)->whereDate('to_on', '>=', $today)->distinct('employee_id')->count('employee_id'),
            'pending' => LeaveRequest::where('status', 'pending')->count(),
        ];
    }

    public function directory(?string $department = null): Collection
    {
        return Employee::where('status', '!=', 'left')
            ->when($department, fn ($q) => $q->where('department', $department))
            ->with('manager:id,name')->orderBy('department')->orderBy('name')->get();
    }

    public function byDepartment(): Collection
    {
        return Employee::where('status', '!=', 'left')->get()
            ->groupBy(fn ($e) => $e->department ?: 'Unassigned')
            ->map(fn ($g, $dept) => ['department' => $dept, 'count' => $g->count(), 'limit' => (int) $g->max('approval_limit_cents')])
            ->sortByDesc('count')->values();
    }

    public function departments(): array
    {
        return Employee::whereNotNull('department')->distinct()->orderBy('department')->pluck('department')->all();
    }

    public function pendingLeave(): Collection
    {
        return LeaveRequest::where('status', 'pending')->with('employee:id,name,department')->orderBy('from_on')->get();
    }

    /** Create an employee for each active staff user that does not have one yet. */
    public function seedFromUsers(): int
    {
        $staff = User::where('status', 'active')->whereIn('role', ['admin', 'buyer', 'market_worker'])->get();
        $made = 0;
        foreach ($staff as $u) {
            if (Employee::where('user_id', $u->id)->exists()) {
                continue;
            }
            Employee::create([
                'user_id' => $u->id, 'name' => $u->name, 'email' => $u->email,
                'department' => $u->department, 'position' => ucfirst($u->role),
                'status' => 'active', 'join_date' => $u->created_at?->toDateString(),
            ]);
            $made++;
        }

        return $made;
    }
}
