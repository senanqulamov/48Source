<?php

namespace App\Livewire\Projects;

use App\Livewire\Concerns\Page;
use App\Models\Project;
use App\Models\ProjectMilestone;
use App\Models\WbsElement;
use App\Services\ControlService;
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

    public array $wf = ['code' => '', 'name' => '', 'budget' => '', 'progress' => 0];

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
        $this->poId = 0;
        $p = Project::find($id);
        $this->budget = $p?->budget_cents ? Money::input($p->budget_cents) : '';
        $this->ms = ['title' => '', 'due_on' => now()->addDays(30)->toDateString()];
        $this->wf = ['code' => '', 'name' => '', 'budget' => '', 'progress' => 0];
        $this->modal = 'project';
    }

    /** Drill into one order's detail, in the same drawer. */
    public int $poId = 0;

    public function openPo(int $id): void
    {
        $this->poId = $id;
    }

    public function backToProject(): void
    {
        $this->poId = 0;
    }

    public function saveBudget(\App\Services\BudgetService $budgets): void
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
        }
    }

    public function addWbs(): void
    {
        $this->need('spend', 'E');
        if ($this->sel && $this->attempt(function () {
            if (trim($this->wf['code']) === '' || trim($this->wf['name']) === '') {
                throw new \App\Exceptions\BusinessRule('A WBS element needs a code and a name.');
            }
            $budget = trim((string) $this->wf['budget']) === '' ? 0 : (Money::parse($this->wf['budget']) ?? 0);
            WbsElement::create(['project_id' => $this->sel, 'code' => trim($this->wf['code']), 'name' => trim($this->wf['name']), 'budget_cents' => $budget, 'progress' => max(0, min(100, (int) $this->wf['progress'])), 'sort' => (int) WbsElement::where('project_id', $this->sel)->max('sort') + 1]);
        }, 'WBS element added.')) {
            $this->wf = ['code' => '', 'name' => '', 'budget' => '', 'progress' => 0];
        }
    }

    public function setWbsProgress(int $id, int $pct): void
    {
        $this->need('spend', 'E');
        WbsElement::where('id', $id)->update(['progress' => max(0, min(100, $pct))]);
    }

    public function deleteWbs(int $id): void
    {
        $this->need('spend', 'E');
        WbsElement::where('id', $id)->delete();
        $this->toast('WBS element removed.');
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

    /** Earned value: progress from the WBS (budget-weighted) or milestones, against the committed cost. */
    public static function evm(Project $p, int $committed, $wbs, $milestones): array
    {
        $budget = (int) $p->budget_cents;
        if ($wbs->count() && $wbs->sum('budget_cents') > 0) {
            $progress = (int) round($wbs->sum(fn ($w) => $w->budget_cents * $w->progress) / max(1, $wbs->sum('budget_cents')));
        } elseif ($milestones->count()) {
            $progress = (int) round($milestones->where('status', 'done')->count() * 100 / $milestones->count());
        } else {
            $progress = 0;
        }
        $ev = (int) round($budget * $progress / 100);
        $cpi = $committed > 0 ? round($ev / $committed, 2) : null;

        return ['progress' => $progress, 'ev' => $ev, 'ac' => $committed, 'cpi' => $cpi];
    }

    public function export(ControlService $svc)
    {
        $rows = $svc->projects($this->year)->map(fn ($r) => [$r['code'], $r['name'], number_format($r['budget'] / 100, 2, '.', ''), number_format($r['committed'] / 100, 2, '.', ''), number_format($r['available'] / 100, 2, '.', ''), $r['pct'].'%'])->all();

        return Sheet::download("projects-{$this->year}", ['Code', 'Project', 'Budget', 'Committed', 'Available', 'Used'], $rows, 'xlsx');
    }

    public function render(ControlService $svc)
    {
        $projects = $svc->projects($this->year);
        $cur = $svc->base();
        $fmt = fn ($c) => Money::format((int) $c, $cur, false);
        $dueSoon = ProjectMilestone::where('status', 'open')->whereNotNull('due_on')->whereDate('due_on', '<=', now()->addDays(30))->count();
        $strip = [
            ['l' => 'Projects', 'v' => Project::where('is_active', true)->count(), 's' => $projects->count().' with a budget'],
            ['l' => 'Budgeted', 'v' => $fmt((int) $projects->sum('budget')), 's' => (string) $this->year],
            ['l' => 'Committed', 'v' => $fmt((int) $projects->sum('committed')), 's' => 'against projects'],
            ['l' => 'Actual', 'v' => $fmt((int) $projects->sum('actual')), 's' => 'received or invoiced'],
            ['l' => 'Milestones due', 'v' => $dueSoon, 's' => 'in the next 30 days', 'c' => $dueSoon ? 'warn' : ''],
        ];

        $drawer = null;
        if ($this->modal === 'project' && $this->sel && $p = Project::find($this->sel)) {
            $wbs = WbsElement::where('project_id', $p->id)->orderBy('sort')->get();
            $milestones = ProjectMilestone::where('project_id', $p->id)->orderByRaw("status = 'done'")->orderBy('due_on')->get();
            $row = $projects->firstWhere('id', $p->id);
            $orders = \App\Models\PurchaseOrderItem::query()->join('purchase_orders', 'purchase_orders.id', '=', 'purchase_order_items.purchase_order_id')
                ->whereNotIn('purchase_orders.status', ['draft', 'cancelled'])->whereYear('purchase_orders.created_at', $this->year)
                ->where('purchase_order_items.project_id', $p->id)
                ->selectRaw('purchase_orders.number, purchase_orders.id, sum(purchase_order_items.total_cents) as s')
                ->groupBy('purchase_orders.number', 'purchase_orders.id')->orderByDesc('s')->limit(20)->get();
            $drawer = ['project' => $p, 'row' => $row, 'orders' => $orders, 'wbs' => $wbs, 'milestones' => $milestones,
                'evm' => self::evm($p, (int) ($row['committed'] ?? 0), $wbs, $milestones)];
        }

        $po = $this->modal === 'project' && $this->poId
            ? \App\Models\PurchaseOrder::visibleTo($this->me())->with(['items', 'supplier', 'buyer', 'rfq.category'])->whereKey($this->poId)->first()
            : null;

        return view('livewire.projects.index', compact('projects', 'strip', 'fmt', 'drawer', 'cur', 'po'));
    }
}
