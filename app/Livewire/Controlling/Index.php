<?php

namespace App\Livewire\Controlling;

use App\Livewire\Concerns\Page;
use App\Models\CostCenter;
use App\Services\BudgetService;
use App\Services\ControlService;
use App\Support\Chart;
use App\Support\Money;
use App\Support\Sheet;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Controlling')]
class Index extends Component
{
    use Page;

    #[Url]
    public int $year = 0;

    public ?int $sel = null;

    public string $budget = '';

    public array $nc = ['code' => '', 'name' => ''];

    public function mount(): void
    {
        $this->need('spend');
        abort_unless($this->me()->isSourcing(), 403);
        $this->year = $this->year ?: (int) now()->format('Y');
    }

    public function openCentre(int $id): void
    {
        $this->sel = $id;
        $this->poId = 0;
        $c = CostCenter::find($id);
        $this->budget = $c?->budget_cents ? Money::input($c->budget_cents) : '';
        $this->modal = 'centre';
    }

    /** Drill into one order's detail, in the same drawer. */
    public int $poId = 0;

    public function openPo(int $id): void
    {
        $this->poId = $id;
    }

    public function backToCentre(): void
    {
        $this->poId = 0;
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
            $budgets->setCentreBudget($this->sel, $cents);
        }, 'Cost centre budget saved.')) {
            // keep the drawer open to see the effect
        }
    }

    public function addCentre(): void
    {
        $this->need('spend', 'E');
        if ($this->attempt(function () {
            if (trim($this->nc['code']) === '' || trim($this->nc['name']) === '') {
                throw new \App\Exceptions\BusinessRule('A cost centre needs a code and a name.');
            }
            if (CostCenter::where('code', trim($this->nc['code']))->exists()) {
                throw new \App\Exceptions\BusinessRule('That code is already used.');
            }
            CostCenter::create(['code' => trim($this->nc['code']), 'name' => trim($this->nc['name']), 'is_active' => true]);
            \App\Support\Audit::log('Budget', 'Added a cost centre');
        }, 'Cost centre added.')) {
            $this->nc = ['code' => '', 'name' => ''];
            $this->modal = null;
        }
    }

    public function export(ControlService $svc)
    {
        $rows = $svc->centres($this->year)->map(fn ($r) => [$r['code'], $r['name'], number_format($r['budget'] / 100, 2, '.', ''), number_format($r['open'] / 100, 2, '.', ''), number_format($r['actual'] / 100, 2, '.', ''), number_format($r['available'] / 100, 2, '.', ''), $r['pct'].'%'])->all();

        return Sheet::download("controlling-{$this->year}", ['Code', 'Cost centre', 'Budget', 'Commitment', 'Actual', 'Available', 'Used'], $rows, 'xlsx');
    }

    public function render(ControlService $svc)
    {
        $centres = $svc->centres($this->year);
        $cur = $svc->base();
        $fmt = fn ($c) => Money::format((int) $c, $cur, false);
        $totalBudget = (int) $centres->sum('budget');
        $totalCommitted = (int) $centres->sum('committed');
        $totalActual = (int) $centres->sum('actual');
        $strip = [
            ['l' => 'Cost centres', 'v' => CostCenter::where('is_active', true)->count(), 's' => $centres->count().' with a budget'],
            ['l' => 'Budgeted', 'v' => $fmt($totalBudget), 's' => (string) $this->year],
            ['l' => 'Commitment', 'v' => $fmt((int) $centres->sum('open')), 's' => 'ordered, not yet received'],
            ['l' => 'Actual', 'v' => $fmt($totalActual), 's' => 'received or invoiced'],
            ['l' => 'Available', 'v' => $fmt($totalBudget - $totalCommitted), 's' => $totalBudget ? round(($totalBudget - $totalCommitted) * 100 / $totalBudget).'% of budget left' : 'no budget set', 'c' => $totalCommitted > $totalBudget && $totalBudget ? 'bad' : ''],
        ];

        $drawer = null;
        if ($this->modal === 'centre' && $this->sel && $c = CostCenter::find($this->sel)) {
            $months = $svc->monthly('cost_center_id', $c->id, $this->year);
            $orders = \App\Models\PurchaseOrderItem::query()->join('purchase_orders', 'purchase_orders.id', '=', 'purchase_order_items.purchase_order_id')
                ->whereNotIn('purchase_orders.status', ['draft', 'cancelled'])->whereYear('purchase_orders.created_at', $this->year)
                ->where('purchase_order_items.cost_center_id', $c->id)
                ->selectRaw('purchase_orders.number, purchase_orders.id, sum(purchase_order_items.total_cents) as s')
                ->groupBy('purchase_orders.number', 'purchase_orders.id')->orderByDesc('s')->limit(20)->get();
            $drawer = ['centre' => $c, 'row' => $centres->firstWhere('id', $c->id), 'orders' => $orders,
                'byCategory' => $svc->byCategory('cost_center_id', $c->id, $this->year)->take(6),
                'trend' => Chart::area(['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'], array_map(fn ($x) => intdiv((int) $x, 100), array_values($months)), '')];
        }

        $po = $this->modal === 'centre' && $this->poId
            ? \App\Models\PurchaseOrder::visibleTo($this->me())->with(['items', 'supplier', 'buyer', 'rfq.category'])->whereKey($this->poId)->first()
            : null;

        return view('livewire.controlling.index', compact('centres', 'strip', 'fmt', 'drawer', 'cur', 'po'));
    }
}
