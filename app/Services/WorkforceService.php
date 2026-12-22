<?php

namespace App\Services;

use App\Exceptions\BusinessRule;
use App\Models\ActivityLog;
use App\Models\ChecklistItem;
use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeDocument;
use App\Models\LeaveRequest;
use App\Models\Position;
use App\Models\User;
use App\Support\Audit;
use App\Support\Money;
use App\Support\Setting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The workforce: employees with their department, position and reporting line, what they may approve,
 * and the people who join and leave. Time off is in TimeOffService, checklists in ChecklistService.
 */
class WorkforceService
{
    public function metrics(): array
    {
        $today = now()->toDateString();

        return [
            'headcount' => Employee::where('status', '!=', 'left')->count(),
            'departments' => Department::count(),
            'onLeave' => LeaveRequest::where('status', 'approved')->whereDate('from_on', '<=', $today)->whereDate('to_on', '>=', $today)->distinct('employee_id')->count('employee_id'),
            'pending' => LeaveRequest::where('status', 'pending')->count(),
        ];
    }

    public function directory(?string $department = null): Collection
    {
        return Employee::where('status', '!=', 'left')->when($department, fn ($q) => $q->where('department', $department))->with('manager:id,name')->orderBy('department')->orderBy('name')->get();
    }

    public function byDepartment(): Collection
    {
        return Employee::where('status', '!=', 'left')->get()->groupBy(fn ($e) => $e->department ?: 'Unassigned')
            ->map(fn ($g, $dept) => ['department' => $dept, 'count' => $g->count(), 'limit' => (int) $g->max('approval_limit_cents')])->sortByDesc('count')->values();
    }

    public function departments(): array
    {
        return Department::orderBy('name')->pluck('name')->all();
    }

    public function pendingLeave(): Collection
    {
        return LeaveRequest::where('status', 'pending')->with('employee:id,name,department')->orderBy('from_on')->get();
    }

    /** Create an employee for each active staff user that does not have one yet. */
    /** Roles that work for the organisation. Suppliers and their people, sellers and the staff of their stores are outside it. */
    public const OUTSIDE = ['owner', 'supplier', 'supplier_worker', 'seller', 'market_worker'];

    /** A person of the organisation is a user first: this gives the account its place in Workforce, once. */
    public function ensure(User $u): ?Employee
    {
        if (in_array($u->role, self::OUTSIDE, true)) {
            return null;
        }

        return Employee::where('user_id', $u->id)->first()
            ?? Employee::create(['user_id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'phone' => $u->phone, 'department' => $u->department, 'position' => $u->position ?: ($u->isAdmin() ? 'Administrator' : null),
                'status' => 'active', 'join_date' => $u->created_at ?? now()]);
    }

    public function seedFromUsers(): int
    {
        $made = 0;
        foreach (User::whereIn('status', ['active', 'invited'])->whereNotIn('role', self::OUTSIDE)->whereDoesntHave('employee')->get() as $u) {
            if (! Employee::where('user_id', $u->id)->exists()) {
                Employee::create(['user_id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'department' => $u->department, 'position' => $u->position ?: ($u->isAdmin() ? 'Administrator' : null), 'status' => 'active', 'join_date' => $u->created_at?->toDateString()]);
                $made++;
            }
        }

        return $made;
    }

    /** The next free employee number: the prefix from the settings and four digits. */
    public static function nextNumber(): string
    {
        $prefix = (string) (Setting::get('workforce.number_prefix', 'E-') ?? 'E-');
        $max = 0;
        foreach (Employee::where('number', 'like', $prefix.'%')->pluck('number') as $n) {
            $max = max($max, (int) preg_replace('~\D~', '', substr((string) $n, strlen($prefix))));
        }

        return $prefix.str_pad((string) ($max + 1), 4, '0', STR_PAD_LEFT);
    }

    /**
     * Adds an employee or changes one. Changes of position, department, manager and limit go to the history.
     *
     * @param  array<string, mixed>  $d
     */
    public function save(User $by, array $d, ?Employee $e = null): Employee
    {
        $name = trim((string) ($d['name'] ?? ''));
        if (mb_strlen($name) < 2) {
            throw new BusinessRule('An employee needs a name.');
        }
        $email = mb_strtolower(trim((string) ($d['email'] ?? ''))) ?: null;
        if ($email && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new BusinessRule('The work email is not a valid address.');
        }
        if ($email && Employee::where('email', $email)->when($e, fn ($q) => $q->where('id', '!=', $e->id))->where('status', '!=', 'left')->exists()) {
            throw new BusinessRule('Another employee already has this work email.');
        }
        $managerId = ((int) ($d['manager_id'] ?? 0)) ?: null;
        if ($managerId) {
            $this->checkManager($e, $managerId);
        }
        try {
            $limit = trim((string) ($d['limit'] ?? '')) === '' ? null : Money::parse((string) $d['limit']);
        } catch (\InvalidArgumentException) {
            throw new BusinessRule('The approval limit is not a valid amount.');
        }
        $date = function (string $key, string $what) use ($d): ?string {
            $v = trim((string) ($d[$key] ?? ''));
            if ($v === '') {
                return null;
            }
            if (! strtotime($v)) {
                throw new BusinessRule("The {$what} is not a valid date.");
            }

            return date('Y-m-d', strtotime($v));
        };
        $join = $date('join_date', 'first day') ?? ($e?->join_date?->toDateString() ?? today()->toDateString());
        $probation = $date('probation_until', 'end of probation');
        if ($probation && $probation < $join) {
            throw new BusinessRule('Probation cannot end before the first day.');
        }
        $id = fn (string $key, string $model) => ($v = (int) ($d[$key] ?? 0)) && $model::whereKey($v)->exists() ? $v : null;
        $data = ['name' => $name, 'email' => $email, 'manager_id' => $managerId, 'approval_limit_cents' => $limit, 'join_date' => $join, 'probation_until' => $probation,
            'department_id' => $id('department_id', Department::class), 'position_id' => $id('position_id', Position::class), 'site_id' => $id('site_id', \App\Models\Site::class),
            'employment' => isset(Employee::EMPLOYMENT[$d['employment'] ?? '']) ? $d['employment'] : 'full_permanent',
            'phone' => $this->short($d['phone'] ?? null, 40), 'personal_phone' => $this->short($d['personal_phone'] ?? null, 40), 'emergency_contact' => $this->short($d['emergency_contact'] ?? null, 160)];

        return DB::transaction(function () use ($e, $data, $by) {
            if (! $e) {
                $e = Employee::create($data + ['status' => 'active']);
                Audit::log('Workforce', 'Joined'.($e->position ? ' as '.$e->position : '').($e->department ? ' in '.$e->department : ''), $e, $e->name);

                return $e;
            }
            $was = ['position' => $e->position, 'department' => $e->department, 'manager' => $e->manager?->name, 'limit' => $e->approval_limit_cents];
            $e->update($data);
            $e->refresh();
            foreach (['position' => 'Position', 'department' => 'Department'] as $key => $label) {
                if ($was[$key] !== $e->{$key}) {
                    Audit::log('Workforce', "{$label} changed to ".($e->{$key} ?: 'none').($was[$key] ? ', was '.$was[$key] : ''), $e, $e->name);
                }
            }
            if ($was['manager'] !== $e->manager?->name) {
                Audit::log('Workforce', 'Manager changed to '.($e->manager?->name ?: 'nobody').($was['manager'] ? ', was '.$was['manager'] : ''), $e, $e->name);
            }
            if ($was['limit'] !== $e->approval_limit_cents) {
                Audit::log('Workforce', 'Own approval limit set to '.($e->approval_limit_cents !== null ? Money::input($e->approval_limit_cents) : 'none'), $e, $e->name);
            }
            if ($e->user) {
                $e->user->forceFill(['department' => $e->department, 'position' => $e->position])->save();
            }

            return $e;
        });
    }

    private function short(mixed $v, int $max): ?string
    {
        return mb_substr(trim((string) $v), 0, $max) ?: null;
    }

    /** A person cannot report to themselves, to somebody below them, or to somebody who has left. */
    private function checkManager(?Employee $e, int $managerId): void
    {
        $m = Employee::find($managerId);
        if (! $m || $m->status === 'left') {
            throw new BusinessRule('Choose a manager who works here.');
        }
        for ($i = 0, $up = $m; $e && $up && $i < 50; $i++, $up = $up->manager) {
            if ($up->id === $e->id) {
                throw new BusinessRule('This would make a circle: the manager you chose reports to this person.');
            }
        }
    }

    /** Records that a person leaves. Until the last day has passed they stay active. */
    public function depart(User $by, Employee $e, string $lastDay, string $reason): void
    {
        if ($e->status === 'left') {
            throw new BusinessRule('This person has already left.');
        }
        $day = strtotime($lastDay);
        if (! $day || ($e->join_date && date('Y-m-d', $day) < $e->join_date->toDateString())) {
            throw new BusinessRule('Give the last working day. It cannot be before the first day.');
        }
        if (mb_strlen(trim($reason)) < 3) {
            throw new BusinessRule('Say why the person leaves.');
        }
        $e->update(['last_day' => date('Y-m-d', $day), 'leaving_reason' => mb_substr(trim($reason), 0, 120)]);
        Audit::log('Workforce', 'Leaving on '.date('j M Y', $day).': '.mb_substr(trim($reason), 0, 120), $e, $e->name);
        app(ChecklistService::class)->start($by, $e, 'leaving');
        LeaveRequest::where('employee_id', $e->id)->whereIn('status', ['pending', 'approved'])->whereDate('from_on', '>', $e->last_day)->update(['status' => 'cancelled']);
        if ($e->last_day->lt(today())) {
            $this->finish($e);
        }
    }

    /** The person stays after all. */
    public function stay(User $by, Employee $e): void
    {
        if ($e->status === 'left' || ! $e->last_day) {
            throw new BusinessRule('No departure is recorded for this person.');
        }
        $e->update(['last_day' => null, 'leaving_reason' => null]);
        $e->checklists()->where('kind', 'leaving')->whereNull('closed_at')->delete();
        Audit::log('Workforce', 'Departure cancelled', $e, $e->name);
    }

    /** The last day has passed: the person is no longer part of the workforce. */
    public function finish(Employee $e): void
    {
        $e->update(['status' => 'left']);
        Department::where('head_id', $e->id)->update(['head_id' => null]);
        Audit::log('Workforce', 'Left the organisation', $e, $e->name);
    }

    public function history(Employee $e): Collection
    {
        return ActivityLog::where('subject_type', $e->getMorphClass())->where('subject_id', $e->id)->latest('created_at')->orderByDesc('id')->limit(80)->get();
    }

    /** Employees whose manager is missing: nobody set, or the manager has left. People at the top who lead others are not counted. */
    public function withoutManager()
    {
        return Employee::where('status', '!=', 'left')->where(fn ($q) => $q->where(fn ($a) => $a->whereNull('manager_id')->whereDoesntHave('reports', fn ($r) => $r->where('status', '!=', 'left')))
            ->orWhereHas('manager', fn ($m) => $m->where('status', 'left')));
    }

    /**
     * What an administrator should look at, most urgent first. Only lines with something behind them are returned.
     *
     * @return array<int, array{icon:string,warn:bool,n:int,title:string,text:string,href:string,act:string}>
     */
    public function attention(TimeOffService $time): array
    {
        $out = [];
        $add = function (int $n, string $icon, bool $warn, string $title, string $text, string $href, string $act) use (&$out) {
            if ($n > 0) {
                $out[] = compact('icon', 'warn', 'n', 'title', 'text', 'href', 'act');
            }
        };
        $f = $time->figures();
        $add($f['waiting'], 'cal', true, 'Time-off requests waiting for a decision', 'Decide them so people can plan.', route('hcm.timeoff'), 'Open');
        $add($time->unattended()->count(), 'alert', true, 'Approvers away with no stand-in', 'Documents wait until somebody stands in for them.', route('hcm.positions'), 'Set stand-ins');
        $add(Employee::where('status', '!=', 'left')->whereNull('user_id')->count(), 'user', false, 'Employees without a user account', 'They cannot sign in or approve documents.', route('hcm.people', ['f' => ['st' => ['noaccount']]]), 'Show');
        $add($this->withoutManager()->count(), 'users', false, 'Employees without a manager', 'Their time-off requests go to an administrator.', route('hcm.people', ['f' => ['st' => ['nomanager']]]), 'Show');
        $add(EmployeeDocument::whereNotNull('valid_until')->whereDate('valid_until', '<=', today()->addDays(30))->whereHas('employee', fn ($q) => $q->where('status', '!=', 'left'))->count(), 'file', false,
            'Documents expiring within 30 days, or expired', 'Open the person to add the new document.', route('hcm.people', ['f' => ['st' => ['expiring']]]), 'Show');
        $add(Employee::where('status', '!=', 'left')->whereNotNull('probation_until')->whereBetween('probation_until', [today()->toDateString(), today()->addDays(14)->toDateString()])->count(), 'clock', false,
            'Probation ending within 14 days', 'Review them with the manager.', route('hcm.people', ['f' => ['st' => ['probation']]]), 'Show');
        $add(ChecklistItem::whereNull('done_at')->whereNotNull('due_on')->whereDate('due_on', '<', today())->whereHas('checklist', fn ($q) => $q->whereNull('closed_at'))->count(), 'check', true,
            'Joining and leaving steps overdue', 'Open the checklists to see who is waited for.', route('hcm.joining'), 'Open');

        return $out;
    }

    /** People who joined and left in each of the last six months. @return array<int, array{0:string,1:int,2:int}> */
    public function flow(): array
    {
        $out = [];
        for ($i = 5; $i >= 0; $i--) {
            $m = today()->startOfMonth()->subMonths($i);
            $range = [$m->toDateString(), $m->copy()->endOfMonth()->toDateString()];
            $out[] = [$m->format('M'), Employee::whereBetween('join_date', $range)->count(), Employee::whereBetween('last_day', $range)->count()];
        }

        return $out;
    }

    /**
     * The reporting lines as a tree. Children of a person are loaded only when the person is open.
     *
     * @param  array<int, int>  $open
     * @return array{roots:array<int,array<string,mixed>>,loose:int}
     */
    public function tree(array $open): array
    {
        $all = Employee::where('status', '!=', 'left')->orderBy('name')->get(['id', 'name', 'position', 'department', 'manager_id']);
        $ids = $all->pluck('id')->flip();
        $kids = $all->filter(fn ($e) => $e->manager_id && isset($ids[$e->manager_id]))->groupBy('manager_id');
        $size = [];
        $count = function (int $id) use (&$count, &$size, $kids): int {
            return $size[$id] ??= ($kids[$id] ?? collect())->sum(fn ($k) => 1 + $count($k->id));
        };
        $node = function (Employee $e, int $depth) use (&$node, $kids, $count, $open): array {
            $below = $kids[$e->id] ?? collect();
            $isOpen = $below->isNotEmpty() && in_array($e->id, $open, true) && $depth < 12;

            return ['e' => $e, 'below' => $count($e->id), 'direct' => $below->count(), 'open' => $isOpen, 'kids' => $isOpen ? $below->map(fn ($k) => $node($k, $depth + 1))->all() : []];
        };
        $top = $all->filter(fn ($e) => ! $e->manager_id || ! isset($ids[$e->manager_id]));

        return ['roots' => $top->filter(fn ($e) => isset($kids[$e->id]))->map(fn ($e) => $node($e, 0))->values()->all(), 'loose' => $top->filter(fn ($e) => ! isset($kids[$e->id]))->count()];
    }

    /** @param array{name?:mixed,parent_id?:mixed,head_id?:mixed,cost_center_id?:mixed} $d */
    public function saveDepartment(User $by, array $d, ?Department $dep = null): Department
    {
        $name = mb_substr(trim((string) ($d['name'] ?? '')), 0, 80);
        if (mb_strlen($name) < 2) {
            throw new BusinessRule('Give the department a name.');
        }
        $parent = ((int) ($d['parent_id'] ?? 0)) ?: null;
        // A department sits in the holding or in one company. Inside another department it follows that one.
        $company = array_key_exists('company_id', $d) ? ((int) $d['company_id'] ?: null) : $dep?->company_id;
        if ($parent && ($up = Department::find($parent))) {
            $company = $up->company_id;
        }
        if ($company && ! \App\Models\Company::whereKey($company)->exists()) {
            throw new BusinessRule('Choose the company from the list.');
        }
        if (Department::where('name', $name)->where('company_id', $company)->when($dep, fn ($q) => $q->where('id', '!=', $dep->id))->exists()) {
            throw new BusinessRule('A department with this name already exists.');
        }
        for ($i = 0, $up = $parent ? Department::find($parent) : null; $dep && $up && $i < 30; $i++, $up = $up->parent) {
            if ($up->id === $dep->id) {
                throw new BusinessRule('A department cannot be part of itself.');
            }
        }
        $data = ['name' => $name, 'company_id' => $company, 'parent_id' => $parent && Department::whereKey($parent)->exists() ? $parent : null,
            'head_id' => ($h = (int) ($d['head_id'] ?? 0)) && Employee::whereKey($h)->where('status', '!=', 'left')->exists() ? $h : null,
            'cost_center_id' => ($c = (int) ($d['cost_center_id'] ?? 0)) && \App\Models\CostCenter::whereKey($c)->exists() ? $c : null];
        if ($dep) {
            $renamed = $dep->name !== $name;
            $dep->update($data);
            if ($renamed) {
                Employee::where('department_id', $dep->id)->update(['department' => $name]);
                User::whereIn('id', Employee::where('department_id', $dep->id)->whereNotNull('user_id')->pluck('user_id'))->update(['department' => $name]);
            }
            // The departments inside it move with it to the same company.
            for ($ids = [$dep->id], $i = 0; $ids && $i < 30; $i++) {
                $ids = Department::whereIn('parent_id', $ids)->pluck('id')->all();
                Department::whereIn('id', $ids)->update(['company_id' => $company]);
            }
        } else {
            $dep = Department::create($data);
        }
        Audit::log('Workforce', 'Saved the department '.$name);

        return $dep;
    }

    public function removeDepartment(Department $dep): void
    {
        if (Employee::where('department_id', $dep->id)->where('status', '!=', 'left')->exists()) {
            throw new BusinessRule('People still work in this department. Move them first.');
        }
        if (Department::where('parent_id', $dep->id)->exists()) {
            throw new BusinessRule('Other departments are part of this one. Move them first.');
        }
        Audit::log('Workforce', 'Deleted the department '.$dep->name);
        $dep->delete();
    }

    /** @param array{name?:mixed,grade?:mixed,limit?:mixed,no_limit?:mixed} $d */
    public function savePosition(User $by, array $d, ?Position $pos = null): Position
    {
        $name = mb_substr(trim((string) ($d['name'] ?? '')), 0, 80);
        if (mb_strlen($name) < 2) {
            throw new BusinessRule('Give the position a name.');
        }
        if (Position::where('name', $name)->when($pos, fn ($q) => $q->where('id', '!=', $pos->id))->exists()) {
            throw new BusinessRule('A position with this name already exists.');
        }
        $grade = trim((string) ($d['grade'] ?? '')) === '' ? null : (int) $d['grade'];
        if ($grade !== null && ($grade < 1 || $grade > 20)) {
            throw new BusinessRule('The grade is a number from 1 to 20.');
        }
        $unlimited = ! empty($d['no_limit']);
        try {
            $limit = $unlimited || trim((string) ($d['limit'] ?? '')) === '' ? null : Money::parse((string) $d['limit']);
        } catch (\InvalidArgumentException) {
            throw new BusinessRule('The approval limit is not a valid amount.');
        }
        $data = ['name' => $name, 'grade' => $grade, 'approval_limit_cents' => $limit, 'no_limit' => $unlimited];
        // The role of the position: the one chosen, else the one it has, else what its name stands for.
        $guess = \App\Support\CompanyRoles::id(\App\Support\CompanyRoles::guess($name));
        $roleId = ((int) ($d['role_id'] ?? 0)) ?: (array_key_exists('role_id', $d) ? $guess : ($pos?->role_id ?: $guess));
        if ($roleId && ! \App\Models\Role::whereKey($roleId)->where('base', 'buyer')->exists()) {
            throw new BusinessRule('Choose a company role for the position.');
        }
        $data['role_id'] = $roleId;
        if ($pos) {
            $roleChanged = (int) $pos->role_id !== (int) $roleId;
            $renamed = $pos->name !== $name;
            $changed = $pos->approval_limit_cents !== $limit || $pos->no_limit !== $unlimited;
            $pos->update($data);
            if ($renamed) {
                Employee::where('position_id', $pos->id)->update(['position' => $name]);
                User::whereIn('id', Employee::where('position_id', $pos->id)->whereNotNull('user_id')->pluck('user_id'))->update(['position' => $name]);
            }
            if ($roleChanged && $roleId) {
                User::whereIn('id', Employee::where('position_id', $pos->id)->whereNotNull('user_id')->pluck('user_id'))->where('role', 'buyer')->update(['role_id' => $roleId]);
                \App\Support\Perm::flush();
                Audit::log('Workforce', 'Role of the position '.$name.' set to '.\App\Models\Role::whereKey($roleId)->value('name'));
            }
            if ($changed) {
                Audit::log('Workforce', 'Approval limit of the position '.$name.' set to '.($unlimited ? 'no limit' : ($limit !== null ? Money::input($limit) : 'none')));
            }
        } else {
            $pos = Position::create($data);
            Audit::log('Workforce', 'Added the position '.$name);
        }

        return $pos;
    }

    public function removePosition(Position $pos): void
    {
        if (Employee::where('position_id', $pos->id)->where('status', '!=', 'left')->exists()) {
            throw new BusinessRule('People still hold this position. Give them another one first.');
        }
        Audit::log('Workforce', 'Deleted the position '.$pos->name);
        $pos->delete();
    }
}
