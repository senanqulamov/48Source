<?php

namespace App\Livewire\Hcm;

use App\Livewire\Concerns\Page;
use App\Models\Company;
use App\Models\CostCenter;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Models\Site;
use App\Models\User;
use App\Services\CompanyService;
use App\Services\StructureService;
use App\Services\WorkforceService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Workforce, structure: the holding, its companies, their sites and departments, and the people in them. */
#[Layout('components.layouts.app')]
#[Title('Structure')]
class Structure extends Component
{
    use Page;

    /** What is selected: "c:5" a company or the holding, "d:9" a department. */
    #[Url(except: '')]
    public string $sel = '';

    /** Companies whose departments are drawn in the chart. @var array<int, int> */
    public array $shown = [];

    public ?int $editId = null;

    public array $f = [];

    public function mount(StructureService $svc): void
    {
        $this->need('users');
        if ($this->sel === '') {
            $first = $svc->group() ?? Company::orderByDesc('is_default')->orderBy('name')->first();
            $this->sel = $first ? 'c:'.$first->id : '';
        }
        if (str_starts_with($this->sel, 'c:')) {
            $this->shown = [(int) substr($this->sel, 2)];
        }
    }

    public function pick(string $key): void
    {
        if (preg_match('/^[cd]:\d+$/', $key)) {
            $this->sel = $key;
        }
    }

    public function toggle(int $id): void
    {
        $this->shown = in_array($id, $this->shown, true) ? array_values(array_diff($this->shown, [$id])) : array_merge($this->shown, [$id]);
    }

    private function unit(): ?Company
    {
        return str_starts_with($this->sel, 'c:') ? Company::find((int) substr($this->sel, 2)) : null;
    }

    private function dep(): ?Department
    {
        return str_starts_with($this->sel, 'd:') ? Department::find((int) substr($this->sel, 2)) : null;
    }

    /* ---------- holding and companies ---------- */

    public function editGroup(StructureService $svc): void
    {
        $this->need('system', 'E');
        $g = $svc->group();
        $this->editId = $g?->id;
        $this->f = ['name' => (string) $g?->name, 'code' => (string) $g?->code, 'city' => (string) $g?->city, 'currency' => $g?->currency ?? (Company::where('is_default', true)->value('currency') ?? 'USD'), 'head_id' => (string) $g?->head_id, 'take' => true];
        $this->open('group');
    }

    public function saveGroup(StructureService $svc, CompanyService $companies): void
    {
        $this->need('system', 'E');
        $this->attempt(function () use ($svc, $companies) {
            $g = $svc->saveGroup($this->me(), $this->f, $companies);
            $this->sel = 'c:'.$g->id;
            $this->close();
        }, 'Holding saved.');
    }

    public function editCompany(?int $id = null): void
    {
        $this->need('system', 'E');
        $c = $id ? Company::where('is_group', false)->findOrFail($id) : null;
        $this->editId = $c?->id;
        $group = Company::where('is_group', true)->value('id');
        $this->f = ['name' => (string) $c?->name, 'code' => (string) $c?->code, 'tax_number' => (string) $c?->tax_number, 'address' => (string) $c?->address, 'city' => (string) $c?->city,
            'currency' => $c?->currency ?? (Company::where('is_default', true)->value('currency') ?? 'USD'), 'vat_payer' => $c ? $c->vat_payer : true,
            'parent_id' => (string) ($c ? $c->parent_id : $group), 'head_id' => (string) $c?->head_id];
        $this->open('company');
    }

    public function saveCompany(CompanyService $companies): void
    {
        $this->need('system', 'E');
        $this->attempt(function () use ($companies) {
            $c = $companies->saveCompany($this->me(), $this->f, $this->editId ? Company::findOrFail($this->editId) : null);
            $this->sel = 'c:'.$c->id;
            $this->close();
        }, 'Company saved.');
    }

    /* ---------- sites ---------- */

    public function editSite(?int $id = null): void
    {
        $this->need('system', 'E');
        $s = $id ? Site::findOrFail($id) : null;
        $this->editId = $s?->id;
        $this->f = ['company_id' => (string) ($s?->company_id ?? $this->unit()?->id), 'code' => (string) $s?->code, 'name' => (string) $s?->name, 'type' => $s?->type ?? 'warehouse', 'address' => (string) $s?->address,
            'contact_name' => (string) $s?->contact_name, 'contact_phone' => (string) $s?->contact_phone, 'receiving_hours' => (string) $s?->receiving_hours, 'keeper_id' => (string) $s?->keeper_id];
        $this->open('site');
    }

    public function saveSite(CompanyService $companies): void
    {
        $this->need('system', 'E');
        if ($this->attempt(fn () => $companies->saveSite($this->me(), $this->f, $this->editId ? Site::findOrFail($this->editId) : null), 'Site saved.')) {
            $this->close();
        }
    }

    /* ---------- departments ---------- */

    public function editDepartment(?int $id = null): void
    {
        $this->need('users', 'E');
        $d = $id ? Department::findOrFail($id) : null;
        $this->editId = $d?->id;
        $in = $this->dep();
        $this->f = ['name' => (string) $d?->name, 'company_id' => (string) ($d ? $d->company_id : ($in?->company_id ?? $this->unit()?->id)), 'parent_id' => (string) ($d ? $d->parent_id : $in?->id),
            'head_id' => (string) $d?->head_id, 'cost_center_id' => (string) $d?->cost_center_id];
        $this->open('department');
    }

    public function saveDepartment(WorkforceService $svc): void
    {
        $this->need('users', 'E');
        if ($this->attempt(fn () => $svc->saveDepartment($this->me(), $this->f, $this->editId ? Department::findOrFail($this->editId) : null), 'Department saved.')) {
            $this->close();
        }
    }

    public function removeDepartment(WorkforceService $svc): void
    {
        $this->need('users', 'D');
        $this->attempt(function () use ($svc) {
            $d = Department::findOrFail($this->editId);
            $svc->removeDepartment($d);
            if ($this->sel === 'd:'.$d->id) {
                $this->sel = $d->company_id ? 'c:'.$d->company_id : '';
            }
            $this->close();
        }, 'Department deleted.');
    }

    /* ---------- people ---------- */

    public function editPerson(int $id): void
    {
        $this->need('users', 'E');
        $e = Employee::findOrFail($id);
        $this->editId = $e->id;
        $this->f = ['name' => $e->name, 'department_id' => (string) $e->department_id, 'position_id' => (string) $e->position_id, 'site_id' => (string) $e->site_id];
        $this->open('person');
    }

    public function addPerson(): void
    {
        $this->need('users', 'E');
        $this->editId = null;
        $this->f = ['employee_id' => '', 'department_id' => (string) $this->dep()?->id, 'position_id' => '', 'site_id' => ''];
        $this->open('person');
    }

    /** Another department in the person window: a position nobody holds there, or a site of another company, is dropped. */
    public function updatedFDepartmentId(): void
    {
        if ($this->modal !== 'person') {
            return;
        }
        $dep = (int) ($this->f['department_id'] ?? 0) ?: null;
        $keep = $this->editId ? Employee::whereKey($this->editId)->value('position_id') : null;
        if (($this->f['position_id'] ?? '') !== '' && ! \App\Support\JobOptions::positions($dep, $keep)->has((int) $this->f['position_id'])) {
            $this->f['position_id'] = '';
        }
        $company = \App\Support\JobOptions::companyOf($dep);
        if (($this->f['site_id'] ?? '') !== '' && $company && (int) Site::whereKey((int) $this->f['site_id'])->value('company_id') !== $company) {
            $this->f['site_id'] = '';
        }
    }

    public function savePerson(StructureService $svc): void
    {
        $this->need('users', 'E');
        $this->attempt(function () use ($svc) {
            $e = Employee::find($this->editId ?: (int) ($this->f['employee_id'] ?? 0));
            if (! $e) {
                throw new \App\Exceptions\BusinessRule('Choose a person.');
            }
            // Somebody added from the list keeps their position and site unless one is chosen here.
            $data = $this->f;
            if (! $this->editId) {
                $data['position_id'] = $data['position_id'] ?: $e->position_id;
                $data['site_id'] = $data['site_id'] ?: $e->site_id;
            }
            $svc->place($this->me(), $e, $data);
            $this->close();
        }, 'Saved.');
    }

    public function render(StructureService $svc)
    {
        $this->need('users');
        $tree = $svc->tree();
        $unit = $this->unit();
        $dep = $this->dep();
        $unit = $unit ? $tree['units']->firstWhere('id', $unit->id) : null;
        $home = $dep?->company_id ? $tree['units']->firstWhere('id', $dep->company_id) : null;
        $m = $this->modal;
        $depCompany = (int) ($this->f['company_id'] ?? 0) ?: null;
        // In the person window the department decides which positions and sites are offered.
        $pd = $m === 'person' ? ((int) ($this->f['department_id'] ?? 0) ?: null) : null;

        return view('livewire.hcm.structure', $tree + ['svc' => $svc, 'unit' => $unit, 'dep' => $dep?->load('head:id,name,user_id,position', 'parent:id,name', 'costCenter:id,code,name'), 'home' => $home,
            'staff' => $svc->people($unit, $dep), 'subs' => $dep ? Department::where('parent_id', $dep->id)->with('head:id,name')->orderBy('name')->get() : collect(),
            'depPeople' => $dep ? Employee::where('department_id', $dep->id)->where('status', '!=', 'left')->count() : 0,
            'canUnits' => $this->me()->allowed('system', 'E'), 'canPeople' => $this->me()->allowed('users', 'E'), 'isAdmin' => $this->me()->isAdmin(),
            'heads' => in_array($m, ['group', 'company', 'department'], true) ? app(\App\Services\PeoplePicker::class)->staff($m === 'department' ? $depCompany : ($m === 'company' && $this->editId ? (int) $this->editId : null)) : collect(),
            'keepers' => $m === 'site' ? app(\App\Services\PeoplePicker::class)->labels(app(\App\Services\PeoplePicker::class)->fit('receipt', $depCompany), 'user_id', $depCompany) : collect(),
            'companies' => in_array($m, ['site', 'department'], true) ? Company::orderByDesc('is_group')->orderBy('name')->pluck('name', 'id') : collect(),
            'parents' => $m === 'department' ? Department::where('company_id', $depCompany)->when($this->editId, fn ($q) => $q->where('id', '!=', $this->editId))->orderBy('name')->pluck('name', 'id') : collect(),
            'centres' => $m === 'department' ? CostCenter::where('is_active', true)->orderBy('code')->get(['id', 'code', 'name']) : collect(),
            'allDeps' => $m === 'person' ? Department::with('company:id,name')->orderBy('name')->get(['id', 'name', 'company_id']) : collect(),
            'positions' => $m === 'person' ? \App\Support\JobOptions::positions($pd, $this->editId ? Employee::whereKey($this->editId)->value('position_id') : null) : collect(),
            'sites' => $m === 'person' ? Site::where('is_active', true)->when(\App\Support\JobOptions::companyOf($pd), fn ($q, $c) => $q->where('company_id', $c))->orderBy('name')->pluck('name', 'id') : collect(),
            'others' => $m === 'person' && ! $this->editId ? Employee::where('status', '!=', 'left')->when($dep, fn ($q) => $q->where(fn ($w) => $w->whereNull('department_id')->orWhere('department_id', '!=', $dep->id)))->orderBy('name')->pluck('id')->pipe(fn ($ids) => app(\App\Services\PeoplePicker::class)->staff()->only($ids->all())) : collect(),
        ]);
    }
}
