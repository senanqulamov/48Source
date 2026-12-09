<?php

namespace App\Livewire\Projects;

use App\Livewire\Concerns\Page;
use App\Models\Project;
use App\Models\ProjectMilestone;
use App\Models\PurchaseOrderItem;
use App\Services\BudgetService;
use App\Support\Money;
use App\Support\Sheet;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Project system')]
class Index extends Component
{
    use Page;

    #[Url]
    public int $year = 0;

    public ?int $sel = null;

    public string $budget = '';

    public array $ms = ['title' => '', 'due_on' => ''];

    public array $np = ['code' => '', 'name' => ''];

    public function mount(): void
    {
        $this->need('spend');
        abort_unless($this->me()->isSourcing(), 403);
        $this->year = $this->year ?: (int) now()->format('Y');
    }

    public function openProject(int $id): void
    {
        $this->sel = $id;
        $p = Project::find($id);
        $this->budget = $p?->budget_cents ? Money::input($p->budget_cents) : '';
        $this->ms = ['title' => '', 'due_on' => now()->addDays(30)->toDateString()];
        $this->modal = 'project';
    }

    public function saveBudget(BudgetService $budgets): void
    {
        $this->need('spend', 'E');
        if ($this->sel && $this->attempt(function () use ($budgets) {
            try {
                $cents = trim($this->budget) === '' ? null : Money::parse($this->budget);
            } catch (\InvalidArgumentException) {
                throw new \App\Exceptions\BusinessRule('The budget is not a valid amount.');
            }
            $budgets->setProjectBudget($this->sel, $cents);
        }, 'Project budget saved.')) {
            // keep the drawer open
        }
    }

    public function addMilestone(): void
    {
        $this->need('spend', 'E');
        if ($this->sel && $this->attempt(function () {
            if (trim($this->ms['title']) === '') {
                throw new \App\Exceptions\BusinessRule('A milestone needs a title.');
            }
            ProjectMilestone::create(['project_id' => $this->sel, 'title' => trim($this->ms['title']), 'due_on' => $this->ms['due_on'] ?: null, 'status' => 'open']);
        }, 'Milestone added.')) {
            $this->ms = ['title' => '', 'due_on' => now()->addDays(30)->toDateString()];
        }
    }

    public function completeMilestone(int $id): void
    {
        $this->need('spend', 'E');
        ProjectMilestone::where('id', $id)->update(['status' => 'done', 'done_at' => now()]);
        $this->toast('Milestone completed.');
    }

    public function addProject(): void
    {
        $this->need('spend', 'E');
        if ($this->attempt(function () {
            if (trim($this->np['code']) === '' || trim($this->np['name']) === '') {
                throw new \App\Exceptions\BusinessRule('A project needs a code and a name.');
            }
            if (Project::where('code', trim($this->np['code']))->exists()) {
                throw new \App\Exceptions\BusinessRule('That code is already used.');
            }
            Project::create(['code' => trim($this->np['code']), 'name' => trim($this->np['name']), 'is_active' => true]);
            \App\Support\Audit::log('Budget', 'Added a project');
        }, 'Project added.')) {
            $this->np = ['code' => '', 'name' => ''];
            $this->modal = null;
        }
    }

    public function export(BudgetService $budgets)
    {
        $rows = $budgets->lines($this->year)['projects']->map(fn ($r) => [$r['code'], $r['name'], number_format($r['amount'] / 100, 2, '.', ''), number_format($r['used'] / 100, 2, '.', ''), number_format($r['left'] / 100, 2, '.', ''), $r['pct'].'%'])->all();

        return Sheet::download("projects-{$this->year}", ['Code', 'Project', 'Budget', 'Committed', 'Left', 'Used'], $rows, 'xlsx');
    }

    public function render(BudgetService $budgets)
    {
        $data = $budgets->lines($this->year);
        $projects = $data['projects'];
        $cur = $data['currency'];
        $fmt = fn ($c) => Money::format((int) $c, $cur, false);
        $dueSoon = ProjectMilestone::where('status', 'open')->whereNotNull('due_on')->whereDate('due_on', '<=', now()->addDays(30))->count();
        $strip = [
            ['l' => 'Projects', 'v' => Project::where('is_active', true)->count(), 's' => $projects->count().' with a budget'],
            ['l' => 'Budgeted', 'v' => $fmt((int) $projects->sum('amount')), 's' => $this->year],
            ['l' => 'Committed', 'v' => $fmt((int) $projects->sum('used')), 's' => 'against projects'],
            ['l' => 'Milestones due', 'v' => $dueSoon, 's' => 'in the next 30 days', 'c' => $dueSoon ? 'warn' : ''],
        ];

        $drawer = null;
        if ($this->modal === 'project' && $this->sel && $p = Project::find($this->sel)) {
            $orders = PurchaseOrderItem::query()->join('purchase_orders', 'purchase_orders.id', '=', 'purchase_order_items.purchase_order_id')
                ->whereNotIn('purchase_orders.status', ['draft', 'cancelled'])->whereYear('purchase_orders.created_at', $this->year)
                ->where('purchase_order_items.project_id', $p->id)
                ->selectRaw('purchase_orders.number, purchase_orders.id, sum(purchase_order_items.total_cents) as s')
                ->groupBy('purchase_orders.number', 'purchase_orders.id')->orderByDesc('s')->limit(30)->get();
            $drawer = ['project' => $p, 'row' => $projects->firstWhere('id', $p->id), 'orders' => $orders,
                'milestones' => ProjectMilestone::where('project_id', $p->id)->orderByRaw("status = 'done'")->orderBy('due_on')->get()];
        }

        return view('livewire.projects.index', compact('projects', 'strip', 'fmt', 'drawer', 'cur'));
    }
}
