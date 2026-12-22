<?php

namespace App\Livewire\Hcm;

use App\Livewire\Concerns\Page;
use App\Livewire\Concerns\WithTable;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Models\Site;
use App\Services\TimeOffService;
use App\Services\WorkforceService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Workforce, people: every employee with position, department and manager. */
#[Layout('components.layouts.app')]
#[Title('People')]
class People extends Component
{
    use Page, WithTable;

    public const STATES = ['active' => 'Active', 'away' => 'Away today', 'probation' => 'On probation', 'starting' => 'Not started yet', 'leaving' => 'Leaving', 'left' => 'Left',
        'noaccount' => 'No user account', 'nomanager' => 'No manager', 'expiring' => 'Documents expiring'];

    protected function sortable(): array
    {
        return ['name', 'number', 'position', 'department', 'join_date'];
    }

    protected function exportData(): array
    {
        $rows = $this->scope()->with(['manager', 'site'])->orderBy('name')->limit(5000)->get()
            ->map(fn (Employee $e) => [$e->number, $e->name, $e->email, $e->position, $e->department, $e->manager?->name, $e->site?->name, Employee::EMPLOYMENT[$e->employment] ?? $e->employment, $e->join_date?->format('Y-m-d'), $e->last_day?->format('Y-m-d'), $e->shown()[1]]);

        return ['employees', ['Number', 'Name', 'Work email', 'Position', 'Department', 'Manager', 'Site', 'Employment', 'First day', 'Last day', 'Status'], $rows];
    }

    private function scope()
    {
        $st = $this->facet('st', array_keys(self::STATES));
        $away = app(TimeOffService::class)->awayIds();
        $q = Employee::query();
        if (! in_array('left', $st, true)) {
            $q->where('status', '!=', 'left');
        }
        if ($st) {
            $q->where(function ($w) use ($st, $away) {
                foreach ($st as $s) {
                    match ($s) {
                        'active' => $w->orWhere(fn ($x) => $x->where('status', '!=', 'left')->whereNull('last_day')),
                        'away' => $w->orWhereIn('id', $away),
                        'probation' => $w->orWhere(fn ($x) => $x->where('status', '!=', 'left')->whereDate('probation_until', '>=', today())),
                        'starting' => $w->orWhere(fn ($x) => $x->where('status', '!=', 'left')->whereDate('join_date', '>', today())),
                        'leaving' => $w->orWhere(fn ($x) => $x->where('status', '!=', 'left')->whereNotNull('last_day')),
                        'left' => $w->orWhere('status', 'left'),
                        'noaccount' => $w->orWhere(fn ($x) => $x->where('status', '!=', 'left')->whereNull('user_id')),
                        'nomanager' => $w->orWhereIn('id', app(WorkforceService::class)->withoutManager()->select('id')),
                        'expiring' => $w->orWhereHas('documents', fn ($d) => $d->whereNotNull('valid_until')->whereDate('valid_until', '<=', today()->addDays(30))),
                        default => null,
                    };
                }
            });
        }

        return $q->when($this->facet('dep', Department::pluck('id')->map(fn ($i) => (string) $i)->all()), fn ($x, $v) => $x->whereIn('department_id', $v))
            ->when($this->facet('pos', Position::pluck('id')->map(fn ($i) => (string) $i)->all()), fn ($x, $v) => $x->whereIn('position_id', $v))
            ->when($this->facet('site', Site::pluck('id')->map(fn ($i) => (string) $i)->all()), fn ($x, $v) => $x->whereIn('site_id', $v))
            ->when($this->facet('emp', array_keys(Employee::EMPLOYMENT)), fn ($x, $v) => $x->whereIn('employment', $v))
            ->when($this->q !== '', fn ($x) => $x->where(fn ($w) => $w->where('name', 'like', "%{$this->q}%")->orWhere('email', 'like', "%{$this->q}%")->orWhere('position', 'like', "%{$this->q}%")->orWhere('number', 'like', "%{$this->q}%")->orWhere('department', 'like', "%{$this->q}%")));
    }

    public function render(TimeOffService $time)
    {
        $this->need('users');

        return view('livewire.hcm.people', [
            'rows' => $this->scope()->with(['manager', 'site', 'user.customRole'])->orderBy($this->sortCol('name'), $this->sort === '' ? 'asc' : $this->sortDir())->orderBy('id')->paginate($this->perPage()),
            'all' => Employee::where('status', '!=', 'left')->count(), 'away' => $time->awayIds(),
            'facets' => array_filter([
                'dep' => ['Department', Department::with('company:id,name')->orderBy('name')->get()->mapWithKeys(fn ($d) => [$d->id => $d->name.($d->company ? ' · '.$d->company->name : '')])->all()], 'pos' => ['Position', Position::orderBy('name')->pluck('name', 'id')->all()],
                'site' => ['Site', Site::orderBy('name')->pluck('name', 'id')->all()], 'emp' => ['Employment', Employee::EMPLOYMENT], 'st' => ['Status', self::STATES],
            ], fn ($f) => $f[1] !== []),
        ]);
    }
}
