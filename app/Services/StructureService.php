<?php

namespace App\Services;

use App\Exceptions\BusinessRule;
use App\Models\Company;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Models\Site;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Collection;

/**
 * The structure of the organisation as one tree: the holding, its companies, the sites and the departments
 * of each, and the people in them. It only reads and places; companies, sites and departments are saved
 * by the services that own them.
 */
class StructureService
{
    /** The holding, or null while the companies stand alone. */
    public function group(): ?Company
    {
        return Company::where('is_group', true)->with('head:id,name,user_id,position')->first();
    }

    /**
     * Every unit with its head and its numbers, the holding first.
     *
     * @return array{group:?Company,units:Collection<int,Company>,loose:int,people:array<int,int>,unplaced:int}
     */
    public function tree(): array
    {
        $units = Company::with(['head:id,name,user_id,position', 'sites' => fn ($q) => $q->orderBy('name'), 'sites.keeper:id,name', 'departments' => fn ($q) => $q->orderBy('name'), 'departments.head:id,name,user_id,position'])
            ->orderByDesc('is_group')->orderBy('name')->get();
        $group = $units->firstWhere('is_group', true);
        $byDep = Employee::where('status', '!=', 'left')->whereNotNull('department_id')->selectRaw('department_id, count(*) as n')->groupBy('department_id')->pluck('n', 'department_id');
        $people = [];
        foreach ($units as $u) {
            $people[$u->id] = (int) $u->departments->sum(fn (Department $d) => $byDep[$d->id] ?? 0);
            $u->setRelation('departments', $u->departments->each(fn (Department $d) => $d->setAttribute('people', (int) ($byDep[$d->id] ?? 0))));
        }

        return ['group' => $group, 'units' => $units, 'people' => $people,
            'loose' => $group ? $units->where('is_group', false)->whereNull('parent_id')->count() : 0,
            'unplaced' => Department::whereNull('company_id')->count()];
    }

    /** The departments of one unit as a tree of rows: [department, depth]. @return array<int, array{0:Department,1:int}> */
    public function departments(Collection $departments): array
    {
        $by = $departments->groupBy(fn (Department $d) => $d->parent_id && $departments->contains('id', $d->parent_id) ? $d->parent_id : 0);
        $rows = [];
        $walk = function (int $parent, int $depth) use (&$walk, &$rows, $by) {
            foreach ($by[$parent] ?? [] as $d) {
                $rows[] = [$d, $depth];
                if ($depth < 12) {
                    $walk($d->id, $depth + 1);
                }
            }
        };
        $walk(0, 0);

        return $rows;
    }

    /** The people of a company (through its departments) or of one department. */
    public function people(?Company $unit, ?Department $dep, int $limit = 60): Collection
    {
        $ids = $dep ? [$dep->id] : ($unit ? $unit->departments()->pluck('id')->all() : []);

        return Employee::whereIn('department_id', $ids)->where('status', '!=', 'left')->with('user:id,name,role,status', 'manager:id,name')->orderBy('name')->limit($limit)->get();
    }

    /** Make the holding, or rename it. A new holding takes the companies that stand alone. */
    public function saveGroup(User $by, array $data, CompanyService $companies): Company
    {
        $group = $this->group();
        $saved = $companies->saveCompany($by, ['name' => $data['name'] ?? '', 'code' => $data['code'] ?? ($group?->code ?? ''), 'currency' => $data['currency'] ?? ($group?->currency ?? 'USD'),
            'tax_number' => $group?->tax_number ?? '', 'address' => $group?->address ?? '', 'city' => $data['city'] ?? ($group?->city ?? ''), 'vat_payer' => $group?->vat_payer ?? true,
            'is_group' => true, 'head_id' => $data['head_id'] ?? $group?->head_id], $group);
        if (! $group && ! empty($data['take'])) {
            Company::where('is_group', false)->whereNull('parent_id')->whereKeyNot($saved->id)->update(['parent_id' => $saved->id]);
        }

        return $saved;
    }

    /** Put a person into a department and a position. The texts on the person and the account follow. */
    public function place(User $by, Employee $e, array $data): Employee
    {
        if (! $by->allowed('users', 'E')) {
            throw new BusinessRule('Your role is not allowed to move people.');
        }
        $dep = ($id = (int) ($data['department_id'] ?? 0)) ? Department::find($id) : null;
        if ($id && ! $dep) {
            throw new BusinessRule('Choose a department from the list.');
        }
        $pos = ($pid = (int) ($data['position_id'] ?? 0)) ? Position::find($pid) : null;
        if ($pid && ! $pos) {
            throw new BusinessRule('Choose a position from the list.');
        }
        $site = ($sid = (int) ($data['site_id'] ?? 0)) ? Site::find($sid) : null;
        if ($sid && ! $site) {
            throw new BusinessRule('Choose a site from the list.');
        }
        $e->update(['department_id' => $dep?->id, 'department' => $dep?->name, 'position_id' => $pos?->id, 'position' => $pos?->name ?? ($pid ? null : $e->position), 'site_id' => $site?->id]);
        if ($e->user_id) {
            User::whereKey($e->user_id)->update(['department' => $dep?->name, 'position' => $pos?->name ?? $e->position]);
        }
        Audit::log('Workforce', 'Placed '.$e->name.' in the structure', null, ($dep?->name ?? 'No department').($pos ? ', '.$pos->name : ''));

        return $e->fresh();
    }
}
