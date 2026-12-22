<?php

namespace App\Livewire\Hcm;

use App\Exceptions\BusinessRule;
use App\Livewire\Concerns\Page;
use App\Models\Company;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Models\Role;
use App\Models\Site;
use App\Models\User;
use App\Services\ChecklistService;
use App\Services\PeoplePicker;
use App\Services\UserAccounts;
use App\Services\WorkforceService;
use App\Support\CompanyRoles;
use App\Support\Perm;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Workforce: add an employee in three steps. First the user account, then the job in the company
 * (company, department, position), then the access, which comes from the position and is only shown.
 */
#[Layout('components.layouts.app')]
#[Title('Add employee')]
class Create extends Component
{
    use Page;

    public int $step = 1;

    public array $f = ['name' => '', 'email' => '', 'phone' => '', 'personal_phone' => '', 'emergency_contact' => '', 'company_id' => '', 'position_id' => '', 'department_id' => '', 'manager_id' => '', 'site_id' => '',
        'employment' => 'full_permanent', 'join_date' => '', 'probation' => '', 'limit' => ''];

    public bool $checklist = true;

    public function mount(): void
    {
        $this->need('users', 'C');
        $this->f['join_date'] = today()->toDateString();
        $units = Company::orderByDesc('is_group')->orderBy('name')->pluck('id');
        if ($units->count() === 1) {
            $this->f['company_id'] = (string) $units[0];
        }
    }

    /** A change of company starts the job again: its departments, sites and people are others. */
    public function updatedFCompanyId(): void
    {
        $this->f = ['department_id' => '', 'position_id' => '', 'manager_id' => '', 'site_id' => ''] + $this->f;
    }

    /** The head of the department is the manager, until somebody else is chosen. */
    public function updatedFDepartmentId(): void
    {
        $dep = Department::find((int) $this->f['department_id']);
        $this->f['manager_id'] = (string) ($dep?->head_id ?: '');
        if ($this->f['position_id'] !== '' && ! $this->positions()->contains('id', (int) $this->f['position_id'])) {
            $this->f['position_id'] = '';
        }
    }

    /** The positions of the chosen department: the ones its people hold. A department nobody works in yet offers every position. */
    private function positions()
    {
        $dep = (int) $this->f['department_id'];
        $held = $dep ? Employee::where('department_id', $dep)->where('status', '!=', 'left')->whereNotNull('position_id')->distinct()->pluck('position_id') : collect();

        return Position::with('role')->when($held->isNotEmpty(), fn ($q) => $q->whereIn('id', $held))->orderBy('name')->get();
    }

    /** The account behind the email: a company account without a place in Workforce is taken; anything else stops the step. */
    private function account(): ?User
    {
        $email = mb_strtolower(trim((string) $this->f['email']));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new BusinessRule('An account needs the work email of the person.');
        }
        $u = User::where('email', $email)->first();
        if ($u && ! $u->isCompany()) {
            throw new BusinessRule('This email belongs to a user of a supplier or a store. An employee needs an email of their own.');
        }
        if ($u && Employee::where('user_id', $u->id)->exists()) {
            throw new BusinessRule('A user account with this email already exists and that person is already in Workforce.');
        }

        return $u;
    }

    private function check(int $step): void
    {
        if ($step === 1) {
            if (mb_strlen(trim((string) $this->f['name'])) < 2) {
                throw new BusinessRule('An employee needs a name.');
            }
            $this->account();
        }
        if ($step === 2 && Company::exists() && ! Company::whereKey((int) $this->f['company_id'])->exists()) {
            throw new BusinessRule('Choose the company the person works for.');
        }
    }

    /** Go to a step. Going forward checks every step before it. */
    public function go(int $to): void
    {
        $to = max(1, min(3, $to));
        $this->attempt(function () use ($to) {
            for ($s = 1; $s < $to; $s++) {
                $this->step = $s;
                $this->check($s);
            }
            $this->step = $to;
        });
    }

    /** The role the person gets: the one of the position; without a position, the plain employee. */
    private function role(): ?Role
    {
        $pos = $this->f['position_id'] ? Position::find((int) $this->f['position_id']) : null;

        return Role::find($pos?->role_id ?: CompanyRoles::id('employee'));
    }

    public function save(WorkforceService $svc, UserAccounts $accounts, ChecklistService $lists)
    {
        $this->need('users', 'C');
        $e = null;
        $ok = $this->attempt(function () use ($svc, $accounts, $lists, &$e) {
            foreach ([1, 2] as $s) {
                $this->step = $s;
                $this->check($s);
            }
            $this->step = 3;
            $existing = $this->account();
            $role = $this->role();
            $months = (int) $this->f['probation'];
            $start = strtotime((string) $this->f['join_date']) ?: time();
            DB::transaction(function () use ($svc, $accounts, $lists, $existing, $role, $months, $start, &$e) {
                $e = $svc->save($this->me(), $this->f + ['probation_until' => $months > 0 ? date('Y-m-d', strtotime("+{$months} months", $start)) : '']);
                // The user first: a new account with an invitation, or the company account that already has this email.
                $u = $existing ?? $accounts->invite($this->me(), ['name' => $e->name, 'email' => $e->email, 'role' => 'buyer', 'role_id' => $role?->id, 'phone' => $e->phone,
                    'department' => $e->department, 'position' => $e->position, 'employee' => false, 'send' => date('Y-m-d', $start) <= today()->toDateString()]);
                if ($existing && $existing->role === 'buyer' && $role) {
                    $existing->forceFill(['role_id' => $role->id, 'department' => $e->department, 'position' => $e->position])->save();
                }
                $e->update(['user_id' => $u->id]);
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

    public function render(PeoplePicker $picker)
    {
        $this->need('users', 'C');
        $company = $this->f['company_id'] ? Company::find((int) $this->f['company_id']) : null;
        $positions = $this->step === 2 ? $this->positions() : collect();
        $pos = $this->f['position_id'] ? Position::find((int) $this->f['position_id']) : null;
        $role = $this->role();
        $matrix = $role ? (Perm::matrix()[$role->key()] ?? []) : [];
        $months = (int) $this->f['probation'];
        $start = strtotime((string) $this->f['join_date']);
        $email = mb_strtolower(trim((string) $this->f['email']));
        $known = $email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) ? User::where('email', $email)->first() : null;

        return view('livewire.hcm.create', [
            'companies' => Company::orderByDesc('is_group')->orderBy('name')->get(['id', 'name', 'is_group']), 'company' => $company,
            'departments' => $this->step === 2 ? Department::when($company, fn ($q) => $q->where('company_id', $company->id))->orderBy('name')->pluck('name', 'id') : collect(),
            'positions' => $positions, 'allPositions' => $this->step === 2 && $positions->count() === Position::count(),
            'sites' => $this->step === 2 ? Site::when($company, fn ($q) => $q->where('company_id', $company->id))->orderBy('name')->pluck('name', 'id') : collect(),
            'managers' => $this->step === 2 ? $picker->rows($picker->ofCompany($company?->id), 'id', $company?->id) : [],
            'pos' => $pos, 'role' => $role, 'number' => WorkforceService::nextNumber(), 'later' => $start && date('Y-m-d', $start) > today()->toDateString(),
            'probationEnds' => $months > 0 && $start ? date('j M Y', strtotime("+{$months} months", $start)) : null,
            'manager' => $this->f['manager_id'] ? Employee::whereKey((int) $this->f['manager_id'])->value('name') : null,
            'department' => $this->f['department_id'] ? Department::whereKey((int) $this->f['department_id'])->value('name') : null,
            'works' => array_values(array_intersect_key(Perm::MODULES, array_filter($matrix, fn ($a) => str_contains((string) $a, 'V')))),
            'approves' => array_values(array_intersect_key(Perm::MODULES, array_filter($matrix, fn ($a) => str_contains((string) $a, 'A')))),
            'jobs' => array_values(array_intersect_key(CompanyRoles::JOBS, array_flip((array) $role?->steps))),
            'known' => $known && $known->isCompany() && ! Employee::where('user_id', $known->id)->exists(),
            'steps' => count(ChecklistService::SYSTEM['joining']) + count(app(ChecklistService::class)->steps('joining')),
        ]);
    }
}
