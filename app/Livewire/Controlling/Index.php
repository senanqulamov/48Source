<?php

namespace App\Livewire\Controlling;

use App\Livewire\Concerns\Page;
use App\Models\CostCenter;
use App\Models\PurchaseOrderItem;
use App\Services\BudgetService;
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
        $c = CostCenter::find($id);
        $this->budget = $c?->budget_cents ? Money::input($c->budget_cents) : '';
        $this->modal = 'centre';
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
            $this->modal = null;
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

    public function export(BudgetService $budgets)
    {
        $rows = $budgets->lines($this->year)['centres']->map(fn ($r) => [$r['code'], $r['name'], number_format($r['amount'] / 100, 2, '.', ''), number_format($r['used'] / 100, 2, '.', ''), number_format($r['left'] / 100, 2, '.', ''), $r['pct'].'%'])->all();

        return Sheet::download("controlling-{$this->year}", ['Code', 'Cost centre', 'Budget', 'Committed', 'Left', 'Used'], $rows, 'xlsx');
    }

    public function render(BudgetService $budgets)
    {
        $data = $budgets->lines($this->year);
        $centres = $data['centres'];
        $cur = $data['currency'];
        $fmt = fn ($c) => Money::format((int) $c, $cur, false);
        $totalBudget = (int) $centres->sum('amount');
        $totalUsed = (int) $centres->sum('used');
        $strip = [
            ['l' => 'Cost centres', 'v' => CostCenter::where('is_active', true)->count(), 's' => $centres->count().' with a budget'],
            ['l' => 'Budgeted', 'v' => $fmt($totalBudget), 's' => $this->year],
            ['l' => 'Committed', 'v' => $fmt($totalUsed), 's' => $totalBudget ? round($totalUsed * 100 / $totalBudget).'% of budget' : 'no budget set', 'c' => $totalUsed > $totalBudget && $totalBudget ? 'bad' : ''],
            ['l' => 'Over budget', 'v' => $centres->where('pct', '>', 100)->count(), 's' => 'cost centres', 'c' => $centres->where('pct', '>', 100)->count() ? 'bad' : ''],
        ];

        $drawer = null;
        if ($this->modal === 'centre' && $this->sel && $c = CostCenter::find($this->sel)) {
            $orders = PurchaseOrderItem::query()->join('purchase_orders', 'purchase_orders.id', '=', 'purchase_order_items.purchase_order_id')
                ->whereNotIn('purchase_orders.status', ['draft', 'cancelled'])->whereYear('purchase_orders.created_at', $this->year)
                ->where('purchase_order_items.cost_center_id', $c->id)
                ->selectRaw('purchase_orders.number, purchase_orders.id, sum(purchase_order_items.total_cents) as s')
                ->groupBy('purchase_orders.number', 'purchase_orders.id')->orderByDesc('s')->limit(30)->get();
            $drawer = ['centre' => $c, 'row' => $centres->firstWhere('id', $c->id), 'orders' => $orders];
        }

        return view('livewire.controlling.index', compact('centres', 'strip', 'fmt', 'drawer', 'cur'));
    }
}
