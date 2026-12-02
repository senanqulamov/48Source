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

    /** Committed spend against a budget, in cents of its currency. */
    public function used(Budget $budget, ?int $exceptOrderId = null): int
    {
        return (int) $this->orders($budget)->when($exceptOrderId, fn ($q) => $q->where('id', '!=', $exceptOrderId))->sum('total_cents');
    }

    private function orders(Budget $budget)
    {
        $family = $this->family($budget->category_id);

        return PurchaseOrder::query()->whereNotIn('status', ['draft', 'cancelled'])->whereYear('created_at', $budget->year)->where('currency', $budget->currency)
            ->where(fn ($w) => $w->whereHas('rfq', fn ($r) => $r->whereIn('category_id', $family))
                // A release order has no request: it takes the category of the request its contract came from.
                ->orWhere(fn ($o) => $o->whereNull('rfq_id')->whereHas('contract.rfq', fn ($r) => $r->whereIn('category_id', $family))));
    }

    /** One line per budget of the year, fullest first. */
    public function rows(int $year): Collection
    {
        return Budget::where('year', $year)->with('category:id,name,parent_id')->get()->map(function (Budget $b) {
            $used = $this->used($b);

            return ['budget' => $b, 'name' => $b->category->name, 'currency' => $b->currency, 'amount' => $b->amount_cents, 'used' => $used, 'left' => $b->amount_cents - $used,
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
        $budget = $this->budgetFor($categoryId, $year ?? (int) now()->format('Y'), $currency);
        if (! $budget) {
            return null;
        }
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
