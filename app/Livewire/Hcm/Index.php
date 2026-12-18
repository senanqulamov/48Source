<?php

namespace App\Livewire\Hcm;

use App\Livewire\Concerns\Page;
use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeDocument;
use App\Services\TimeOffService;
use App\Services\WorkforceService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Workforce, overview: the figures of today and what needs somebody's attention. */
#[Layout('components.layouts.app')]
#[Title('Workforce')]
class Index extends Component
{
    use Page;

    public function mount(): void
    {
        $this->need('users');
    }

    public function seedFromUsers(WorkforceService $svc): void
    {
        $this->need('users', 'C');
        $n = $svc->seedFromUsers();
        $this->toast($n ? "{$n} employees added from staff accounts." : 'Every staff account already has an employee record.', $n ? 'check' : 'alert');
    }

    public function render(WorkforceService $svc, TimeOffService $time)
    {
        $this->need('users');
        $people = Employee::where('status', '!=', 'left');
        $head = (clone $people)->count();
        $away = $time->awayOn(today());
        $month = [today()->startOfMonth()->toDateString(), today()->endOfMonth()->toDateString()];
        $by = (clone $people)->selectRaw('department, count(*) as n')->groupBy('department')->orderByDesc('n')->limit(8)->pluck('n', 'department');
        $staff = \App\Models\User::where('status', 'active')->whereIn('role', ['admin', 'buyer', 'market_worker'])->whereDoesntHave('employee')->count();

        return view('livewire.hcm.index', [
            'head' => $head, 'departments' => Department::count(), 'away' => $away->unique('employee_id')->count(),
            'awayApprovers' => $away->unique('employee_id')->filter(fn ($r) => $time->approves($r->employee->user))->count(),
            'joining' => Employee::whereBetween('join_date', $month)->count(), 'leaving' => Employee::whereBetween('last_day', $month)->count(),
            'expiring' => EmployeeDocument::whereNotNull('valid_until')->whereDate('valid_until', '<=', today()->addDays(30))->whereHas('employee', fn ($q) => $q->where('status', '!=', 'left'))->count(),
            'attention' => $svc->attention($time), 'by' => $by, 'top' => max(1, (int) $by->max()), 'flow' => $svc->flow(), 'staff' => $staff,
            'awayList' => $away->unique('employee_id')->take(6),
        ]);
    }
}
