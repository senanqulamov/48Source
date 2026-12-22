<?php

namespace App\Livewire\Hcm;

use App\Exceptions\BusinessRule;
use App\Livewire\Concerns\Page;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Models\Site;
use App\Models\User;
use App\Services\ChecklistService;
use App\Services\RoleService;
use App\Services\UserAccounts;
use App\Services\WorkforceService;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Workforce: add an employee - the person, the job, the account they sign in with, and a joining checklist. Every person is a user. */
#[Layout('components.layouts.app')]
#[Title('Add employee')]
class Create extends Component
{
    use Page;

    public array $f = ['name' => '', 'email' => '', 'phone' => '', 'personal_phone' => '', 'emergency_contact' => '', 'position_id' => '', 'department_id' => '', 'manager_id' => '', 'site_id' => '',
        'employment' => 'full_permanent', 'join_date' => '', 'probation' => '', 'limit' => ''];

    /** A person in Workforce always has an account. */
    public bool $account = true;

    public string $role = 'buyer';

    public bool $checklist = true;

    public function mount(): void
    {
        $this->need('users', 'C');
        $this->f['join_date'] = today()->toDateString();
    }

    /** Roles an employee can get: the ones that work on the buying side or in a store. */
    private function roles(): array
    {
        return array_filter(app(RoleService::class)->all(), fn ($r) => ! in_array($r['base'], ['supplier', 'supplier_worker', 'seller'], true));
    }

    public function save(WorkforceService $svc, UserAccounts $accounts, ChecklistService $lists)
    {
        $this->need('users', 'C');
        $e = null;
        $ok = $this->attempt(function () use ($svc, $accounts, $lists, &$e) {
            $roles = $this->roles();
            $email = mb_strtolower(trim((string) $this->f['email']));
            $this->account = true;
            if ($this->account) {
                if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    throw new BusinessRule('An account needs the work email of the person.');
                }
                if (User::where('email', $email)->exists()) {
                    throw new BusinessRule('A user account with this email already exists. That person is already in Workforce, or gets there from the Users page.');
                }
                if (! isset($roles[$this->role])) {
                    throw new BusinessRule('Choose the role of the account.');
                }
            }
            $months = (int) $this->f['probation'];
            $start = strtotime((string) $this->f['join_date']) ?: time();
            DB::transaction(function () use ($svc, $accounts, $lists, $roles, $months, $start, &$e) {
                $e = $svc->save($this->me(), $this->f + ['probation_until' => $months > 0 ? date('Y-m-d', strtotime("+{$months} months", $start)) : '']);
                if ($this->account) {
                    $u = $accounts->invite($this->me(), ['name' => $e->name, 'email' => $e->email, 'role' => $roles[$this->role]['base'], 'role_id' => $roles[$this->role]['id'], 'phone' => $e->phone,
                        'department' => $e->department, 'position' => $e->position, 'employee' => false, 'send' => date('Y-m-d', $start) <= today()->toDateString()]);
                    $e->update(['user_id' => $u->id]);
                }
                if ($this->checklist) {
                    $lists->start($this->me(), $e, 'joining');
                }
            });
        });
        if ($ok && $e) {
            session()->flash('toast', "{$e->name} was added.");

            return $this->redirectRoute('hcm.show', ['employee' => $e->id], navigate: true);
        }

        return null;
    }

    public function render()
    {
        $this->need('users', 'C');
        $pos = $this->f['position_id'] ? Position::find((int) $this->f['position_id']) : null;
        $months = (int) $this->f['probation'];
        $start = strtotime((string) $this->f['join_date']);

        return view('livewire.hcm.create', [
            'positions' => Position::orderBy('name')->get(), 'departments' => Department::orderBy('name')->pluck('name', 'id'), 'sites' => Site::orderBy('name')->pluck('name', 'id'),
            'managers' => Employee::where('status', '!=', 'left')->orderBy('name')->pluck('name', 'id'), 'roles' => array_map(fn ($r) => $r['name'], $this->roles()),
            'pos' => $pos, 'number' => WorkforceService::nextNumber(), 'later' => $start && date('Y-m-d', $start) > today()->toDateString(),
            'probationEnds' => $months > 0 && $start ? date('j M Y', strtotime("+{$months} months", $start)) : null,
            'manager' => $this->f['manager_id'] ? Employee::whereKey((int) $this->f['manager_id'])->value('name') : null,
            'department' => $this->f['department_id'] ? Department::whereKey((int) $this->f['department_id'])->value('name') : null,
            'steps' => count(ChecklistService::SYSTEM['joining']) + count(app(ChecklistService::class)->steps('joining')),
        ]);
    }
}
