<?php

namespace App\Services;

use App\Models\CostCenter;
use App\Models\Project;
use App\Models\PurchaseOrderItem;
use Illuminate\Support\Collection;

/**
 * Controlling depth: for each cost centre and project, the budget against open commitment
 * (ordered, not yet received) and actual (received or invoiced), with what is left and the variance.
 * All amounts are converted to the base currency, like the rest of the budget figures.
 */
class ControlService
{
    public const OPEN = ['issued', 'acknowledged', 'in_transit'];

    public const ACTUAL = ['delivered', 'invoiced'];

    private function split(string $column, int $year): array
    {
        $rates = app(RateService::class);
        $base = $rates->base();
        $rows = PurchaseOrderItem::query()->join('purchase_orders', 'purchase_orders.id', '=', 'purchase_order_items.purchase_order_id')
            ->whereNotIn('purchase_orders.status', ['draft', 'cancelled'])->whereYear('purchase_orders.created_at', $year)
            ->whereNotNull("purchase_order_items.{$column}")
            ->selectRaw("purchase_order_items.{$column} as k, purchase_orders.status as st, purchase_orders.currency as c, sum(purchase_order_items.total_cents) as s")
            ->groupBy('k', 'st', 'c')->get();
        $out = [];
        foreach ($rows as $r) {
            $id = (int) $r->k;
            $cents = (int) ($rates->convert((int) $r->s, (string) $r->c, $base) ?? 0);
            $out[$id] ??= ['open' => 0, 'actual' => 0];
            if (in_array($r->st, self::ACTUAL, true)) {
                $out[$id]['actual'] += $cents;
            } else {
                $out[$id]['open'] += $cents;
            }
        }

        return $out;
    }

    private function row($m, array $u): array
    {
        $open = (int) ($u[$m->id]['open'] ?? 0);
        $actual = (int) ($u[$m->id]['actual'] ?? 0);
        $committed = $open + $actual;
        $budget = (int) $m->budget_cents;

        return ['id' => $m->id, 'code' => $m->code, 'name' => $m->name, 'budget' => $budget,
            'open' => $open, 'actual' => $actual, 'committed' => $committed,
            'available' => $budget - $committed, 'pct' => $budget > 0 ? (int) min(999, intdiv($committed * 100, $budget)) : 0,
            'variance' => $budget - $committed];
    }

    public function centres(int $year): Collection
    {
        $u = $this->split('cost_center_id', $year);

        return CostCenter::whereNotNull('budget_cents')->where('budget_cents', '>', 0)->orderBy('code')->get()
            ->map(fn ($m) => $this->row($m, $u))->sortByDesc('pct')->values();
    }

    public function projects(int $year): Collection
    {
        $u = $this->split('project_id', $year);

        return Project::whereNotNull('budget_cents')->where('budget_cents', '>', 0)->orderBy('code')->get()
            ->map(fn ($m) => $this->row($m, $u))->sortByDesc('pct')->values();
    }

    public function base(): string
    {
        return app(RateService::class)->base();
    }

    /** Twelve months of committed spend for one cost centre or project. */
    public function monthly(string $column, int $id, int $year): array
    {
        $rates = app(RateService::class);
        $base = $rates->base();
        $months = array_fill(1, 12, 0);
        $rows = PurchaseOrderItem::query()->join('purchase_orders', 'purchase_orders.id', '=', 'purchase_order_items.purchase_order_id')
            ->whereNotIn('purchase_orders.status', ['draft', 'cancelled'])->whereYear('purchase_orders.created_at', $year)
            ->where("purchase_order_items.{$column}", $id)
            ->selectRaw('purchase_orders.created_at as d, purchase_orders.currency as c, purchase_order_items.total_cents as s')->get();
        foreach ($rows as $r) {
            $m = (int) \Illuminate\Support\Carbon::parse($r->d)->format('n');
            $months[$m] += (int) ($rates->convert((int) $r->s, (string) $r->c, $base) ?? 0);
        }

        return $months;
    }

    /** Committed spend by category inside one cost centre or project. */
    public function byCategory(string $column, int $id, int $year): Collection
    {
        $rates = app(RateService::class);
        $base = $rates->base();

        return PurchaseOrderItem::query()->join('purchase_orders', 'purchase_orders.id', '=', 'purchase_order_items.purchase_order_id')
            ->join('rfqs', 'rfqs.id', '=', 'purchase_orders.rfq_id')->leftJoin('categories', 'categories.id', '=', 'rfqs.category_id')
            ->whereNotIn('purchase_orders.status', ['draft', 'cancelled'])->whereYear('purchase_orders.created_at', $year)
            ->where("purchase_order_items.{$column}", $id)
            ->selectRaw('categories.name as cname, purchase_orders.currency as c, sum(purchase_order_items.total_cents) as s')
            ->groupBy('categories.name', 'purchase_orders.currency')->get()
            ->groupBy(fn ($r) => $r->cname ?? 'No category')
            ->map(fn ($g, $name) => ['name' => $name, 'cents' => (int) $g->sum(fn ($r) => $rates->convert((int) $r->s, (string) $r->c, $base) ?? 0)])
            ->sortByDesc('cents')->values();
    }
}
