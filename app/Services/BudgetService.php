<?php

namespace App\Services;

use App\Exceptions\BusinessRule;
use App\Models\Budget;
use App\Models\Category;
use App\Models\PurchaseOrder;
use App\Support\Money;
use App\Support\Notifier;
use App\Support\Setting;
use Illuminate\Support\Collection;

/**
 * Yearly budgets by category, and what they do when a document would go over them.
 *
 * A budget covers its category and every category under it. Committed spend is the value of
 * purchase orders that are issued or later, in the currency of the budget, of everyone in the company.
 */
class BudgetService
{
    public const MODES = ['off' => 'Only show the figures', 'warn' => 'Warn, and let it through', 'block' => 'Refuse until the budget is raised'];

    /** @var array<int, array<int, int>>|null children by parent id */
    private ?array $tree = null;

    public function mode(): string
    {
        $mode = (string) Setting::get('budget.mode', 'warn');

        return isset(self::MODES[$mode]) ? $mode : 'warn';
    }

    public function setMode(string $mode): void
    {
        if (! isset(self::MODES[$mode])) {
            throw new BusinessRule('Choose what happens when a budget would be exceeded.');
        }
        Setting::set('budget.mode', $mode);
        \App\Support\Audit::log('Budget', 'Budget control set to: '.self::MODES[$mode]);
    }

    /** The category with every category under it. */
    public function family(int $categoryId): array
    {
        if ($this->tree === null) {
            $this->tree = [];
            foreach (Category::query()->get(['id', 'parent_id']) as $c) {
                $this->tree[(int) $c->parent_id][] = $c->id;
            }
        }
        $ids = [$categoryId];
        for ($i = 0; $i < count($ids); $i++) {
            foreach ($this->tree[$ids[$i]] ?? [] as $child) {
                if (! in_array($child, $ids, true)) {
                    $ids[] = $child;
                }
            }
        }

        return $ids;
    }

    /** The budget that covers a category: its own, or the one of the nearest category above it. */
    public function budgetFor(?int $categoryId, int $year, ?string $currency = null): ?Budget
    {
        for ($guard = 0; $categoryId && $guard < 12; $guard++) {
            $budget = Budget::where('year', $year)->where('category_id', $categoryId)->when($currency, fn ($q) => $q->where('currency', $currency))->first();
            if ($budget) {
                return $budget;
            }
            $categoryId = Category::whereKey($categoryId)->value('parent_id');
        }

        return null;
    }

    /** Committed spend against a budget, in cents of its currency. Orders in other currencies count at the exchange rate. */
    public function used(Budget $budget, ?int $exceptOrderId = null): int
    {
        return $this->usedWith($budget, $exceptOrderId)['total'];
    }

    /** @return array{total:int,missing:array<int,string>} the currencies that have no rate are left out and named */
    public function usedWith(Budget $budget, ?int $exceptOrderId = null): array
    {
        $by = $this->orders($budget)->when($exceptOrderId, fn ($q) => $q->where('id', '!=', $exceptOrderId))
            ->selectRaw('currency, sum(total_cents) as s')->groupBy('currency')->pluck('s', 'currency')->map(fn ($s) => (int) $s);

        return app(RateService::class)->sum($by, $budget->currency);
    }

    private function orders(Budget $budget)
    {
        $family = $this->family($budget->category_id);

        return PurchaseOrder::query()->whereNotIn('status', ['draft', 'cancelled'])->whereYear('created_at', $budget->year)
            ->where(fn ($w) => $w->whereHas('rfq', fn ($r) => $r->whereIn('category_id', $family))
                // A release order has no request: it takes the category of the request its contract came from.
                ->orWhere(fn ($o) => $o->whereNull('rfq_id')->whereHas('contract.rfq', fn ($r) => $r->whereIn('category_id', $family))));
    }

    /** One line per budget of the year, fullest first. */
    public function rows(int $year): Collection
    {
        return Budget::where('year', $year)->with('category:id,name,parent_id')->get()->map(function (Budget $b) {
            $with = $this->usedWith($b);
            $used = $with['total'];

            return ['missing' => $with['missing'], 'budget' => $b, 'name' => $b->category->name, 'currency' => $b->currency, 'amount' => $b->amount_cents, 'used' => $used, 'left' => $b->amount_cents - $used,
                'pct' => $b->amount_cents > 0 ? (int) min(999, intdiv($used * 100, $b->amount_cents)) : 0, 'under' => count($this->family($b->category_id)) - 1];
        })->sortByDesc('pct')->values();
    }

    /**
     * What an amount would do to the budget of its category.
     *
     * @return array{budget:Budget,name:string,currency:string,amount:int,used:int,this:int,left:int,after:int,over:bool,pct:int}|null null when no budget covers it
     */
    public function look(?int $categoryId, int $cents, string $currency, ?int $year = null, ?int $exceptOrderId = null): ?array
    {
        // The budget of the category in any currency: the amount is brought into the budget's currency.
        $budget = $this->budgetFor($categoryId, $year ?? (int) now()->format('Y'));
        $cents = $budget ? app(RateService::class)->convert($cents, $currency, $budget->currency) : null;
        if (! $budget || $cents === null) {
            return null;
        }
        $currency = $budget->currency;
        $used = $this->used($budget, $exceptOrderId);
        $after = $budget->amount_cents - $used - $cents;

        return ['budget' => $budget, 'name' => (string) $budget->category->name, 'currency' => $budget->currency, 'amount' => $budget->amount_cents, 'used' => $used, 'this' => $cents,
            'left' => $budget->amount_cents - $used, 'after' => $after, 'over' => $after < 0, 'pct' => $budget->amount_cents > 0 ? (int) min(999, intdiv(($used + $cents) * 100, $budget->amount_cents)) : 0];
    }

    /**
     * Called before a document commits money. In "block" mode an overrun is refused;
     * in "warn" mode the warning is returned so the page can show it.
     */
    public function guard(?int $categoryId, int $cents, string $currency, string $what, ?int $exceptOrderId = null): ?string
    {
        $mode = $this->mode();
        $look = $mode === 'off' ? null : $this->look($categoryId, $cents, $currency, null, $exceptOrderId);
        if (! $look || ! $look['over']) {
            return null;
        }
        [$cents, $currency] = [$look['this'], $look['currency']];
        $text = "{$what} of ".Money::format($cents, $currency)." goes over the {$look['budget']->year} budget for {$look['name']}: "
            .($look['left'] > 0 ? Money::format($look['left'], $currency).' is left' : 'nothing is left').' of '.Money::format($look['amount'], $currency).'.';
        if ($mode === 'block') {
            throw new BusinessRule($text.' Ask the budget owner to raise the budget, or lower the amount.');
        }

        return $text;
    }

    /** After money is committed: tell the people who look after budgets when one passes 80% or 100%, once for each mark. */
    public function alert(?int $categoryId, string $currency): void
    {
        $budget = $this->budgetFor($categoryId, (int) now()->format('Y'), $currency);
        if (! $budget || $budget->amount_cents <= 0) {
            return;
        }
        $pct = intdiv($this->used($budget) * 100, $budget->amount_cents);
        foreach ([100, 80] as $mark) {
            $key = "budget.alert.{$budget->id}.{$mark}";
            if ($pct >= $mark && ! Setting::get($key)) {
                Setting::set($key, 1);
                Notifier::admins($mark === 100
                    ? "The {$budget->year} budget for {$budget->category->name} is used up: {$pct}% committed."
                    : "The {$budget->year} budget for {$budget->category->name} is {$pct}% committed.", route('spend.index', ['tab' => 'budgets']), 'Budget');
                break;
            }
        }
    }

    /**
     * Budgets of cost centres and projects against the order lines booked on them this year, in the base currency.
     *
     * @return array{centres:Collection,projects:Collection,currency:string}
     */
    public function lines(int $year, ?int $exceptOrderId = null): array
    {
        $rates = app(RateService::class);
        $base = $rates->base();
        $used = function (string $column) use ($year, $rates, $base, $exceptOrderId) {
            $out = [];
            $rows = \App\Models\PurchaseOrderItem::query()->join('purchase_orders', 'purchase_orders.id', '=', 'purchase_order_items.purchase_order_id')
                ->whereNotIn('purchase_orders.status', ['draft', 'cancelled'])->whereYear('purchase_orders.created_at', $year)->whereNotNull("purchase_order_items.{$column}")
                ->when($exceptOrderId, fn ($q) => $q->where('purchase_orders.id', '!=', $exceptOrderId))
                ->selectRaw("purchase_order_items.{$column} as k, purchase_orders.currency as c, sum(purchase_order_items.total_cents) as s")->groupBy('k', 'c')->get();
            foreach ($rows as $r) {
                $out[(int) $r->k] = ($out[(int) $r->k] ?? 0) + (int) ($rates->convert((int) $r->s, (string) $r->c, $base) ?? 0);
            }

            return $out;
        };
        $row = fn ($m, array $u) => ['id' => $m->id, 'code' => $m->code, 'name' => $m->name, 'amount' => (int) $m->budget_cents, 'used' => (int) ($u[$m->id] ?? 0), 'left' => (int) $m->budget_cents - (int) ($u[$m->id] ?? 0),
            'pct' => $m->budget_cents > 0 ? (int) min(999, intdiv((int) ($u[$m->id] ?? 0) * 100, $m->budget_cents)) : 0];
        $cc = $used('cost_center_id');
        $pr = $used('project_id');

        return ['currency' => $base,
            'centres' => \App\Models\CostCenter::whereNotNull('budget_cents')->where('budget_cents', '>', 0)->orderBy('code')->get()->map(fn ($m) => $row($m, $cc))->sortByDesc('pct')->values(),
            'projects' => \App\Models\Project::whereNotNull('budget_cents')->where('budget_cents', '>', 0)->orderBy('code')->get()->map(fn ($m) => $row($m, $pr))->sortByDesc('pct')->values()];
    }

    /** The same control as for categories, for the cost centres and projects on the lines of an order that is about to be issued. */
    public function guardLines(PurchaseOrder $po): ?string
    {
        $mode = $this->mode();
        if ($mode === 'off') {
            return null;
        }
        $rates = app(RateService::class);
        $lines = $this->lines((int) now()->format('Y'), $po->id);
        $warn = null;
        foreach (['cost_center_id' => ['centres', 'cost centre'], 'project_id' => ['projects', 'project']] as $column => [$key, $word]) {
            foreach ($po->items()->whereNotNull($column)->selectRaw("{$column} as k, sum(total_cents) as s")->groupBy('k')->pluck('s', 'k') as $id => $sum) {
                $row = $lines[$key]->firstWhere('id', (int) $id);
                $add = $rates->convert((int) $sum, $po->currency, $lines['currency']);
                if (! $row || $add === null || $row['amount'] >= $row['used'] + $add) {
                    continue;
                }
                $text = "Order {$po->number} goes over the budget of {$word} {$row['code']}: ".($row['left'] > 0 ? Money::format($row['left'], $lines['currency']).' is left' : 'nothing is left').' of '.Money::format($row['amount'], $lines['currency']).'.';
                if ($mode === 'block') {
                    throw new BusinessRule($text.' Ask the budget owner to raise the budget, or lower the amount.');
                }
                $warn ??= $text;
            }
        }

        return $warn;
    }

    public function setProjectBudget(int $projectId, ?int $cents): void
    {
        $project = \App\Models\Project::findOrFail($projectId);
        if ($cents !== null && $cents < 0) {
            throw new BusinessRule('Enter a budget of zero or more.');
        }
        $project->update(['budget_cents' => $cents ?: null]);
        \App\Support\Audit::log('Budget', "Set the budget of project {$project->code}");
    }

    public function setCentreBudget(int $centreId, ?int $cents): void
    {
        $centre = \App\Models\CostCenter::findOrFail($centreId);
        if ($cents !== null && $cents < 0) {
            throw new BusinessRule('Enter a budget of zero or more.');
        }
        $centre->update(['budget_cents' => $cents ?: null]);
        \App\Support\Audit::log('Budget', "Set the budget of cost centre {$centre->code}");
    }

    public function set(int $year, int $categoryId, ?int $cents, string $currency): Budget
    {
        if ($year < 2000 || $year > 2100 || ! Category::whereKey($categoryId)->exists()) {
            throw new BusinessRule('Choose a category and a year.');
        }
        if ($cents === null || $cents <= 0) {
            throw new BusinessRule('Enter a budget above zero.');
        }
        if (! \App\Models\Currency::where('code', $currency)->where('active', true)->exists()) {
            throw new BusinessRule('Choose the currency of the budget.');
        }
        $budget = Budget::updateOrCreate(['year' => $year, 'category_id' => $categoryId], ['amount_cents' => $cents, 'currency' => $currency]);
        // A raised budget can be passed again later, so its marks start over.
        foreach ([80, 100] as $mark) {
            Setting::set("budget.alert.{$budget->id}.{$mark}", 0);
        }
        \App\Support\Audit::log('Budget', "Set {$year} budget for category #{$categoryId}");

        return $budget;
    }
}
