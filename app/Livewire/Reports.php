<?php

namespace App\Livewire;

use App\Livewire\Concerns\Page;
use App\Models\Category;
use App\Services\ReportService;
use App\Support\Chart;
use App\Support\Money;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Spend & reports')]
class Reports extends Component
{
    use Page;

    #[Url(except: 'spend')]
    public string $tab = 'spend';

    #[Url]
    public int $year = 0;

    /** KPI reports: how many months back. */
    #[Url(except: 12)]
    public int $period = 12;

    /** Which of the three pages this is: spend, savings or kpis. */
    public string $page = 'spend';

    public array $b = ['category_id' => '', 'amount' => '', 'currency' => ''];

    public function mount(string $page = 'spend'): void
    {
        $this->page = in_array($page, ['spend', 'savings', 'kpis'], true) ? $page : 'spend';
        $this->tab = $this->page === 'spend' ? (in_array($this->tab, ['spend', 'budgets', 'centres', 'rates'], true) ? $this->tab : 'spend') : $this->page;
        $this->need('spend');
        abort_unless($this->me()->isSourcing(), 403);
        $this->year = $this->year ?: (int) now()->format('Y');
    }

    public array $r = ['currency' => '', 'rate' => '', 'from' => ''];

    public array $lb = ['kind' => 'centre', 'id' => '', 'amount' => ''];

    public function saveRate(\App\Services\RateService $rates): void
    {
        $this->need('spend', 'E');
        if ($this->attempt(fn () => $rates->set($this->me(), (string) $this->r['currency'], $this->r['rate'], $this->r['from'] ?: null), 'Exchange rate saved.')) {
            $this->reset('r');
            $this->modal = null;
        }
    }

    public function baseCurrency(\App\Services\RateService $rates, string $code): void
    {
        $this->need('spend', 'E');
        $this->attempt(fn () => $rates->setBase($this->me(), $code), 'Base currency changed.');
    }

    public function lineBudget(string $kind): void
    {
        $this->need('spend', 'E');
        $this->lb = ['kind' => $kind === 'project' ? 'project' : 'centre', 'id' => '', 'amount' => ''];
        $this->modal = 'lbudget';
    }

    public function saveLineBudget(): void
    {
        $this->need('spend', 'E');
        if ($this->attempt(function () {
            try {
                $cents = trim((string) $this->lb['amount']) === '' ? null : Money::parse($this->lb['amount']);
            } catch (\InvalidArgumentException) {
                throw new \App\Exceptions\BusinessRule('The budget is not a valid amount.');
            }
            if (! (int) $this->lb['id']) {
                throw new \App\Exceptions\BusinessRule('Choose a cost centre or a project.');
            }
            $budgets = app(\App\Services\BudgetService::class);
            $this->lb['kind'] === 'project' ? $budgets->setProjectBudget((int) $this->lb['id'], $cents) : $budgets->setCentreBudget((int) $this->lb['id'], $cents);
        }, 'Budget saved.')) {
            $this->reset('lb');
            $this->modal = null;
        }
    }

    /** What happens when a document would go over a budget. */
    public function budgetMode(string $mode): void
    {
        $this->need('spend', 'E');
        $this->attempt(fn () => app(\App\Services\BudgetService::class)->setMode($mode), 'Budget control updated.');
    }

    public function saveBudget(ReportService $reports): void
    {
        $this->need('spend', 'E');
        if ($this->attempt(function () use ($reports) {
            try {
                $cents = Money::parse($this->b['amount']);
            } catch (\InvalidArgumentException) {
                throw new \App\Exceptions\BusinessRule('The budget is not a valid amount.');
            }
            $reports->setBudget($this->year, (int) $this->b['category_id'], $cents, (string) $this->b['currency']);
        }, 'Budget saved.')) {
            $this->reset('b');
            $this->modal = null;
        }
    }

    public function export(ReportService $reports)
    {
        $s = $reports->spend($this->me(), $this->year);
        $rows = $s['bySupplier']->map(fn ($r) => ['Supplier', $r['name'], $r['orders'], number_format($r['cents'] / 100, 2, '.', '')])->merge($s['byCategory']->map(fn ($r) => ['Category', $r['name'], $r['orders'], number_format($r['cents'] / 100, 2, '.', '')]))->all();

        return \App\Support\Sheet::download("spend-{$this->year}", ['Group', 'Name', 'Orders', 'Committed'], $rows, 'xlsx');
    }

    /** Savings page: open one awarded request's savings detail in a drawer, in place. */
    public int $rfqId = 0;

    public function openRfq(int $id): void
    {
        $this->rfqId = $id;
        $this->modal = 'saving';
    }

    public function render(ReportService $reports)
    {
        $u = $this->me();
        $savingRfq = null;
        if ($this->modal === 'saving' && $this->rfqId) {
            $r = \App\Models\Rfq::visibleTo($u)->with(['items', 'category', 'quotes.supplier', 'quotes.items', 'purchaseOrders'])->whereKey($this->rfqId)->first();
            if ($r) {
                $awarded = (int) $r->purchaseOrders->where('status', '!=', 'cancelled')->sum('total_cents');
                $full = $r->quotes->whereIn('status', ['won', 'lost', 'submitted'])->filter(fn ($q) => $q->coverage() === $r->items->count());
                $avg = $full->count() ? intdiv((int) $full->sum('total_cents'), $full->count()) : null;
                $savingRfq = ['rfq' => $r, 'awarded' => $awarded, 'budget' => $r->budget_cents, 'vsBudget' => $r->budget_cents ? $r->budget_cents - $awarded : null,
                    'average' => $avg, 'vsAverage' => $avg !== null ? $avg - $awarded : null, 'quotes' => $full];
            }
        }
        $spend = $reports->spend($u, $this->year);
        $rank = fn ($rows) => Chart::rank($rows->take(6)->map(fn ($r) => [$r['name'], $r['cents'], Money::format($r['cents'], 'USD', false)])->all());

        $an = $this->page === 'spend' ? $reports->analysis($u, $this->year) : null;
        $allBudgets = $this->page === 'spend' ? $reports->budgets($u, $this->year) : collect();

        return view('livewire.reports', [
            'kr' => $this->tab === 'kpis' ? $reports->kpiReport($u, $this->period) : null,
            'an' => $an, 'over' => $allBudgets->filter(fn ($b) => $b['used'] > $b['amount'])->count(), 'budgetCount' => $allBudgets->count(),
            'spend' => $spend, 'area' => Chart::area(['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'], array_map(fn ($c) => intdiv($c, 100), array_values($spend['months'])), '$'),
            'bySupplier' => $rank($spend['bySupplier']), 'byCategory' => $rank($spend['byCategory']),
            'budgets' => $this->tab === 'budgets' ? $reports->budgets($u, $this->year) : collect(), 'savings' => $this->tab === 'savings' ? $reports->savings($u, $this->year) : null,
            'kpis' => $this->tab === 'kpis' ? $reports->kpis($u, $this->year) : [], 'categories' => $this->modal === 'budget' ? Category::options() : [], 'currencies' => $this->modal === 'budget' ? \App\Models\Currency::where('active', true)->orderBy('code')->pluck('code')->all() : [],
            'budgetMode' => app(\App\Services\BudgetService::class)->mode(),
            'lines' => $this->tab === 'centres' ? app(\App\Services\BudgetService::class)->lines($this->year) : null,
            'rateRows' => $this->tab === 'rates' ? app(\App\Services\RateService::class)->table() : collect(), 'baseCurrency' => app(\App\Services\RateService::class)->base(),
            'centreOptions' => $this->modal === 'lbudget' ? \App\Models\CostCenter::where('is_active', true)->orderBy('code')->get(['id', 'code', 'name']) : collect(),
            'projectOptions' => $this->modal === 'lbudget' ? \App\Models\Project::where('is_active', true)->orderBy('code')->get(['id', 'code', 'name']) : collect(),
            'allCurrencies' => $this->modal === 'rate' ? \App\Models\Currency::where('active', true)->orderBy('code')->pluck('code')->all() : [],
            'years' => range((int) now()->format('Y'), (int) now()->format('Y') - 3),
            'savingRfq' => $savingRfq,
        ]);
    }
}
