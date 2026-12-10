<?php

namespace App\Livewire\Hcm;

use App\Livewire\Concerns\Page;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Services\WorkforceService;
use App\Support\Money;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Workforce')]
class Index extends Component
{
    use Page;

    public string $tab = 'directory';

    #[Url(except: '')]
    public string $dept = '';

    public ?int $sel = null;

    public array $e = ['name' => '', 'department' => '', 'position' => '', 'manager_id' => '', 'limit' => ''];

    public array $lv = ['kind' => 'annual', 'from_on' => '', 'to_on' => ''];

    public bool $creating = false;

    public function mount(): void
    {
        $this->need('users');
        abort_unless($this->me()->isAdmin() || $this->me()->isOwner(), 403);
    }

    public function seedFromUsers(WorkforceService $svc): void
    {
        $this->need('users', 'E');
        $this->attempt(function () use ($svc) {
            $n = $svc->seedFromUsers();
            if (! $n) {
                throw new \App\Exceptions\BusinessRule('Every staff account already has an employee record.');
            }
            session()->flash('toast', "{$n} employees added from staff accounts.");
        }, 'Employees added.');
    }

    public function newEmployee(): void
    {
        $this->need('users', 'E');
        $this->creating = true;
        $this->sel = null;
        $this->e = ['name' => '', 'department' => '', 'position' => '', 'manager_id' => '', 'limit' => ''];
        $this->modal = 'employee';
    }

    public function openEmployee(int $id): void
    {
        $this->creating = false;
        $this->sel = $id;
        $emp = Employee::find($id);
        $this->e = [
            'name' => $emp->name, 'department' => (string) $emp->department, 'position' => (string) $emp->position,
            'manager_id' => $emp->manager_id ?? '', 'limit' => $emp->approval_limit_cents !== null ? Money::input($emp->approval_limit_cents) : '',
        ];
        $this->lv = ['kind' => 'annual', 'from_on' => now()->toDateString(), 'to_on' => now()->addDays(5)->toDateString()];
        $this->modal = 'employee';
    }

    public function saveEmployee(): void
    {
        $this->need('users', 'E');
        if ($this->attempt(function () {
            if (trim($this->e['name']) === '') {
                throw new \App\Exceptions\BusinessRule('An employee needs a name.');
            }
            try {
                $limit = trim((string) $this->e['limit']) === '' ? null : Money::parse($this->e['limit']);
            } catch (\InvalidArgumentException) {
                throw new \App\Exceptions\BusinessRule('The approval limit is not a valid amount.');
            }
            $data = [
                'name' => trim($this->e['name']), 'department' => trim($this->e['department']) ?: null,
                'position' => trim($this->e['position']) ?: null, 'manager_id' => $this->e['manager_id'] ?: null,
                'approval_limit_cents' => $limit,
            ];
            if ($this->creating) {
                Employee::create($data + ['status' => 'active', 'join_date' => now()->toDateString()]);
            } else {
                Employee::where('id', $this->sel)->update($data);
            }
        }, 'Employee saved.')) {
            if ($this->creating) {
                $this->modal = null;
                $this->creating = false;
            }
        }
    }

    public function addLeave(): void
    {
        $this->need('users', 'E');
        if ($this->sel && $this->attempt(function () {
            if (! $this->lv['from_on'] || ! $this->lv['to_on']) {
                throw new \App\Exceptions\BusinessRule('Leave needs a start and end date.');
            }
            LeaveRequest::create(['employee_id' => $this->sel, 'kind' => $this->lv['kind'], 'from_on' => $this->lv['from_on'], 'to_on' => $this->lv['to_on'], 'status' => 'pending']);
        }, 'Leave requested.')) {
            $this->lv = ['kind' => 'annual', 'from_on' => now()->toDateString(), 'to_on' => now()->addDays(5)->toDateString()];
        }
    }

    public function decideLeave(int $id, string $decision): void
    {
        $this->need('users', 'E');
        $status = $decision === 'approve' ? 'approved' : 'declined';
        if ($lv = LeaveRequest::find($id)) {
            $lv->update(['status' => $status]);
            if ($status === 'approved') {
                $today = now()->toDateString();
                if ($lv->from_on->toDateString() <= $today && $lv->to_on->toDateString() >= $today) {
                    Employee::where('id', $lv->employee_id)->update(['status' => 'on_leave']);
                }
            }
            $this->toast('Leave '.$status.'.');
        }
    }

    public function render(WorkforceService $svc)
    {
        $m = $svc->metrics();
        $fmt = fn ($c) => Money::format((int) $c, 'USD', false);
        $strip = [
            ['l' => 'Headcount', 'v' => $m['headcount'], 's' => 'active employees'],
            ['l' => 'Departments', 'v' => $m['departments'], 's' => 'org units'],
            ['l' => 'On leave today', 'v' => $m['onLeave'], 's' => 'away now'],
            ['l' => 'Pending leave', 'v' => $m['pending'], 's' => 'to approve', 'c' => $m['pending'] ? 'warn' : ''],
        ];

        $drawer = null;
        if ($this->modal === 'employee' && ! $this->creating && $this->sel && $emp = Employee::with('manager:id,name')->find($this->sel)) {
            $drawer = ['employee' => $emp, 'leave' => LeaveRequest::where('employee_id', $emp->id)->latest('id')->limit(8)->get()];
        }

        return view('livewire.hcm.index', [
            'strip' => $strip, 'fmt' => $fmt, 'drawer' => $drawer, 'creating' => $this->creating,
            'directory' => $this->tab === 'directory' ? $svc->directory($this->dept ?: null) : collect(),
            'orgUnits' => $this->tab === 'org' ? $svc->byDepartment() : collect(),
            'pending' => $this->tab === 'leave' ? $svc->pendingLeave() : collect(),
            'departments' => $svc->departments(),
            'managers' => $this->modal === 'employee' ? Employee::where('status', '!=', 'left')->when($this->sel, fn ($q) => $q->where('id', '!=', $this->sel))->orderBy('name')->get(['id', 'name']) : collect(),
        ]);
    }
}
