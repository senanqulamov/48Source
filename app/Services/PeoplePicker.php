<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use App\Support\CompanyRoles;
use Illuminate\Support\Collection;

/**
 * Who can be chosen. Every list of people in the application comes from here, so that a person is never
 * offered for a job that is not theirs, and is always shown with position and department, not as a bare name.
 *
 * A person fits a job of a purchase when their role may be given that job, and they work for the company
 * that buys or for the holding above it. Heads and directors also fit what their own department does.
 */
final class PeoplePicker
{
    /** @var Collection<int, object>|null every company person with an active account, loaded once per request */
    private ?Collection $all = null;

    private ?int $groupId = null;

    /** The job behind a step of the line. An order that waits in its approval chain is a review, not the writing of the order. */
    public static function job(string $step, ?array $found = null): string
    {
        // Handing goods over is the job of whoever receives them; confirming is the job of whoever asks.
        $step = ['handover' => 'receipt', 'confirm' => 'need'][$step] ?? $step;

        return $step === 'order' && ($found['doer']['kind'] ?? '') === 'group' && ! empty($found['doer']['chain']) ? 'review' : $step;
    }

    /** @return Collection<int, object{id:int,user_id:int,name:string,position:string,department:string,dep_id:?int,company_id:?int,company:string,role_id:?int,code:?string,role:string,steps:array,head:bool}> */
    private function all(): Collection
    {
        if ($this->all !== null) {
            return $this->all;
        }
        $this->groupId = Company::where('is_group', true)->value('id');
        $roles = Role::all()->keyBy('id');
        $deps = Department::get(['id', 'name', 'company_id', 'head_id'])->keyBy('id');
        $companies = Company::pluck('name', 'id');
        $heads = $deps->pluck('head_id')->merge(Company::pluck('head_id'))->filter()->flip();

        return $this->all = User::whereIn('users.role', ['buyer', 'admin'])->where('users.status', 'active')
            ->leftJoin('employees', fn ($j) => $j->on('employees.user_id', '=', 'users.id')->where('employees.status', '!=', 'left'))->orderBy('users.name')
            ->get(['employees.id as employee_id', 'users.id as user_id', 'users.name', 'users.role', 'users.position as user_position', 'users.department as user_department', 'employees.position', 'employees.department', 'employees.department_id', 'users.role_id'])
            ->unique('user_id')->map(function ($e) use ($roles, $deps, $companies, $heads) {
                $dep = $deps[$e->department_id] ?? null;
                $role = $e->role === 'buyer' ? ($roles[$e->role_id] ?? null) : null;

                return (object) ['id' => $e->employee_id ? (int) $e->employee_id : null, 'user_id' => (int) $e->user_id, 'name' => (string) $e->name, 'position' => (string) ($e->position ?: $e->user_position),
                    'department' => (string) ($dep->name ?? ($e->department ?: $e->user_department)), 'dep_id' => $dep?->id, 'company_id' => $dep?->company_id, 'company' => (string) ($companies[$dep?->company_id] ?? ''),
                    'admin' => $e->role === 'admin', 'role_id' => $role?->id, 'code' => $role?->code, 'role' => $e->role === 'admin' ? 'Administrator' : (string) ($role->name ?? ''), 'steps' => (array) ($role->steps ?? []),
                    'head' => ($e->employee_id && isset($heads[$e->employee_id])) || in_array($role?->code, ['head', 'director'], true)];
            })->values();
    }

    private function inCompany(object $p, ?int $companyId): bool
    {
        // A person nobody placed in the structure yet is not held back by it.
        return ! $companyId || ! $p->company_id || $p->company_id === $companyId || $p->company_id === $this->groupId;
    }

    /**
     * The people who can be given a job on a purchase of this company.
     *
     * @return Collection<int, object> keyed by user id, the buying company first, heads first
     */
    public function fit(string $job, ?int $companyId = null): Collection
    {
        $all = $this->all();
        // What a department does: the jobs of the people in it. Its head fits them too.
        $does = [];
        foreach ($all as $p) {
            if ($p->dep_id) {
                foreach ($p->steps as $s) {
                    $does[$p->dep_id][$s] = true;
                }
            }
        }

        $fit = $all->filter(function ($p) use ($job, $companyId, $does) {
            // Administrators set the system up; the steps of a purchase belong to the people whose job they are.
            if ($p->admin || ! $this->inCompany($p, $companyId)) {
                return false;
            }
            // An account without a company role is an older one: it is not held back.
            return ! $p->role_id || $job === 'request' || in_array($job, $p->steps, true) || ($p->head && isset($does[$p->dep_id][$job]));
        })->sortBy(fn ($p) => [$companyId && $p->company_id !== $companyId ? 1 : 0, $p->department, $p->head ? 0 : 1, $p->name])->keyBy('user_id');

        // A company that has nobody for this job (a head office without a store) is served by the people of the other companies.
        return $fit->isEmpty() && $companyId ? $this->fit($job, null) : $fit;
    }

    public function fits(User $u, string $job, ?int $companyId = null): bool
    {
        return $this->fit($job, $companyId)->has($u->id);
    }

    /** Company people for a place in the structure (a head, a manager, a keeper): the people of that company and of the holding. */
    public function ofCompany(?int $companyId = null, ?int $exceptEmployee = null, ?int $exceptUser = null): Collection
    {
        return $this->all()->filter(fn ($p) => $this->inCompany($p, $companyId) && ($exceptEmployee === null || $p->id !== $exceptEmployee) && $p->user_id !== $exceptUser)
            ->sortBy(fn ($p) => [$companyId && $p->company_id !== $companyId ? 1 : 0, $p->department, $p->name])->values();
    }

    /**
     * Everyone in Workforce for a place in the structure, as "id => name - position, department": the people of the company
     * and of the holding first-hand, never a bare list of names. Keyed by the id of the employee.
     */
    public function staff(?int $companyId = null, ?int $except = null): Collection
    {
        $this->all();
        $deps = Department::get(['id', 'name', 'company_id'])->keyBy('id');
        $companies = Company::pluck('name', 'id');

        return Employee::where('status', '!=', 'left')->when($except, fn ($q) => $q->where('id', '!=', $except))->orderBy('name')->get(['id', 'name', 'position', 'department', 'department_id'])
            ->filter(function ($e) use ($deps, $companyId) {
                $co = $deps[$e->department_id]->company_id ?? null;

                return ! $companyId || ! $co || $co === $companyId || $co === $this->groupId;
            })->sortBy(fn ($e) => [$companyId && ($deps[$e->department_id]->company_id ?? null) !== $companyId ? 1 : 0, $e->name])
            ->mapWithKeys(function ($e) use ($deps, $companies, $companyId) {
                $dep = $deps[$e->department_id] ?? null;
                $sub = implode(', ', array_filter([$e->position, $dep->name ?? $e->department, $dep && $companyId && $dep->company_id !== $companyId ? ($companies[$dep->company_id] ?? '') : '']));

                return [$e->id => $e->name.($sub ? ' - '.$sub : '')];
            });
    }

    /** The same people as rows for the person select: the name, and under it the position and the department. Keyed by the id of the employee. */
    public function staffRows(?int $companyId = null, ?int $except = null): array
    {
        $this->all();
        $deps = Department::get(['id', 'name', 'company_id'])->keyBy('id');
        $companies = Company::pluck('name', 'id');

        return Employee::where('status', '!=', 'left')->when($except, fn ($q) => $q->where('id', '!=', $except))->orderBy('name')->get(['id', 'name', 'position', 'department', 'department_id'])
            ->filter(function ($e) use ($deps, $companyId) {
                $co = $deps[$e->department_id]->company_id ?? null;

                return ! $companyId || ! $co || $co === $companyId || $co === $this->groupId;
            })->sortBy(fn ($e) => [$companyId && ($deps[$e->department_id]->company_id ?? null) !== $companyId ? 1 : 0, (string) ($deps[$e->department_id]->name ?? $e->department), $e->name])
            ->map(function ($e) use ($deps, $companies) {
                $dep = $deps[$e->department_id] ?? null;
                $company = (string) ($companies[$dep?->company_id] ?? '');

                return ['id' => $e->id, 'name' => $e->name, 'sub' => implode(' · ', array_filter([$e->position, $dep->name ?? $e->department])), 'tag' => '',
                    'cap' => trim((string) ($dep->name ?? $e->department).($company ? ' · '.$company : ''), ' ·')];
            })->values()->all();
    }

    /** How many company people there are in all, to say "6 of 159 fit". */
    public function total(): int
    {
        return $this->all()->where('admin', false)->count();
    }

    /** What stands under the name: position, department and, when it is not the company in question, the company. */
    public static function sub(object $p, ?int $companyId = null): string
    {
        return implode(' · ', array_filter([$p->position, $p->department, $companyId && $p->company_id === $companyId ? '' : $p->company]));
    }

    /** Rows for the person select: id, name, what stands under it, the role, and the caption of the group. */
    public function rows(Collection $people, string $key = 'user_id', ?int $companyId = null): array
    {
        return $people->filter(fn ($p) => $p->{$key})->map(fn ($p) => ['id' => $p->{$key}, 'name' => $p->name, 'sub' => self::sub($p, $companyId), 'tag' => $p->role,
            'cap' => trim($p->department.($p->company ? ' · '.$p->company : ''), ' ·')])->values()->all();
    }

    /** The same as plain "id => text" for an ordinary select: the name with position and department. */
    public function labels(Collection $people, string $key = 'user_id', ?int $companyId = null): Collection
    {
        return $people->filter(fn ($p) => $p->{$key})->mapWithKeys(fn ($p) => [$p->{$key} => $p->name.(($s = self::sub($p, $companyId)) ? ' - '.$s : '')]);
    }

    /**
     * Why these people and not others, for the lines under the list.
     *
     * @return array{shown:int,total:int,roles:array<int,string>,company:string,own:bool}
     */
    public function why(string $job, ?int $companyId, int $shown): array
    {
        $company = $companyId ? (string) Company::whereKey($companyId)->value('name') : '';
        $roles = Role::whereNotNull('steps')->orderBy('name')->get()->filter(fn ($r) => $r->does($job))->pluck('name')->values()->all();
        // False when the company has nobody for the job and the people of the other companies are offered instead.
        $own = ! $companyId || $this->fit($job, $companyId)->contains(fn ($p) => $p->company_id === $companyId || $p->company_id === $this->groupId || ! $p->company_id);

        return ['shown' => $shown, 'total' => $this->total(), 'roles' => $roles, 'company' => $company, 'own' => $own];
    }
}
