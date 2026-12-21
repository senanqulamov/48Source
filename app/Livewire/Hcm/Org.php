<?php

namespace App\Livewire\Hcm;

use App\Livewire\Concerns\Page;
use App\Models\CostCenter;
use App\Models\Department;
use App\Models\Employee;
use App\Services\TimeOffService;
use App\Services\WorkforceService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Workforce, org chart: the reporting lines as a tree, and the departments. */
#[Layout('components.layouts.app')]
#[Title('Org chart')]
class Org extends Component
{
    use Page;

    /** People whose direct reports are shown. @var array<int, int> */
    public array $shown = [];

    public ?int $depId = null;

    public array $d = ['name' => '', 'company_id' => '', 'parent_id' => '', 'head_id' => '', 'cost_center_id' => ''];

    public function mount(WorkforceService $svc): void
    {
        $this->need('users');
        // The first two levels are open: the top and the people who report to it.
        $tops = Employee::where('status', '!=', 'left')->whereNull('manager_id')->whereHas('reports', fn ($q) => $q->where('status', '!=', 'left'))->pluck('id');
        $this->shown = $tops->all();
    }

    public function toggle(int $id): void
    {
        $this->shown = in_array($id, $this->shown, true) ? array_values(array_diff($this->shown, [$id])) : array_merge($this->shown, [$id]);
    }

    public function openAll(): void
    {
        $this->shown = Employee::where('status', '!=', 'left')->whereHas('reports', fn ($q) => $q->where('status', '!=', 'left'))->limit(400)->pluck('id')->all();
    }

    public function closeAll(): void
    {
        $this->shown = [];
    }

    public function editDepartment(?int $id = null): void
    {
        $this->need('users', 'E');
        $dep = $id ? Department::findOrFail($id) : null;
        $this->depId = $dep?->id;
        $this->d = ['name' => (string) $dep?->name, 'company_id' => (string) $dep?->company_id, 'parent_id' => (string) $dep?->parent_id, 'head_id' => (string) $dep?->head_id, 'cost_center_id' => (string) $dep?->cost_center_id];
        $this->open('department');
    }

    public function saveDepartment(WorkforceService $svc): void
    {
        $this->need('users', 'E');
        if ($this->attempt(fn () => $svc->saveDepartment($this->me(), $this->d, $this->depId ? Department::findOrFail($this->depId) : null), 'Department saved.')) {
            $this->close();
        }
    }

    public function removeDepartment(WorkforceService $svc): void
    {
        $this->need('users', 'D');
        if ($this->depId && $this->attempt(fn () => $svc->removeDepartment(Department::findOrFail($this->depId)), 'Department deleted.')) {
            $this->close();
        }
    }

    public function render(WorkforceService $svc, TimeOffService $time)
    {
        $this->need('users');
        $away = $time->awayIds();
        $counts = Employee::where('status', '!=', 'left')->selectRaw('department_id, count(*) as n')->groupBy('department_id')->pluck('n', 'department_id');
        $awayBy = $away ? Employee::whereIn('id', $away)->selectRaw('department_id, count(*) as n')->groupBy('department_id')->pluck('n', 'department_id') : collect();

        return view('livewire.hcm.org', [
            'tree' => $svc->tree($this->shown), 'away' => $away, 'people' => Employee::where('status', '!=', 'left')->count(),
            'departments' => Department::with(['parent', 'head', 'costCenter', 'company:id,name'])->orderBy('name')->get(),
            'companies' => $this->modal === 'department' ? \App\Models\Company::orderByDesc('is_group')->orderBy('name')->pluck('name', 'id') : collect(), 'counts' => $counts, 'awayBy' => $awayBy,
            'parents' => $this->modal === 'department' ? Department::when($this->depId, fn ($q) => $q->where('id', '!=', $this->depId))->orderBy('name')->pluck('name', 'id') : collect(),
            'heads' => $this->modal === 'department' ? Employee::where('status', '!=', 'left')->orderBy('name')->pluck('name', 'id') : collect(),
            'centres' => $this->modal === 'department' ? CostCenter::where('is_active', true)->orderBy('code')->get(['id', 'code', 'name']) : collect(),
        ]);
    }
}
