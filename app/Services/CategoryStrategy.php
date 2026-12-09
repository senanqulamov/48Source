<?php

namespace App\Services;

use App\Models\Category;
use App\Models\CategoryPlan;
use App\Models\PurchaseOrder;
use Illuminate\Support\Collection;

/**
 * Category management: each spend category placed on the Kraljic grid from how much it spends
 * (impact) and how many suppliers serve it (supply risk), with a strategy and savings target.
 */
class CategoryStrategy
{
    public const QUADRANTS = [
        'strategic' => ['Strategic', 'High spend, few suppliers. Partner closely and secure supply.'],
        'leverage' => ['Leverage', 'High spend, many suppliers. Compete hard and consolidate for price.'],
        'bottleneck' => ['Bottleneck', 'Low spend, few suppliers. Secure supply and find alternatives.'],
        'routine' => ['Routine', 'Low spend, many suppliers. Automate and spend little effort.'],
    ];

    /** Spend committed to each category this year, keyed by category id. */
    private function spendByCategory(int $year): array
    {
        return PurchaseOrder::query()->join('rfqs', 'rfqs.id', '=', 'purchase_orders.rfq_id')
            ->whereNotIn('purchase_orders.status', ['draft', 'cancelled'])->whereYear('purchase_orders.created_at', $year)
            ->whereNotNull('rfqs.category_id')
            ->selectRaw('rfqs.category_id as k, sum(purchase_orders.total_cents) as s')->groupBy('k')->pluck('s', 'k')
            ->map(fn ($v) => (int) $v)->all();
    }

    public function quadrant(int $spend, int $suppliers, int $avgSpend): string
    {
        $highImpact = $spend >= max(1, $avgSpend);
        $highRisk = $suppliers <= 1;

        return match (true) {
            $highImpact && $highRisk => 'strategic',
            $highImpact && ! $highRisk => 'leverage',
            ! $highImpact && $highRisk => 'bottleneck',
            default => 'routine',
        };
    }

    public function rows(int $year): Collection
    {
        $spend = $this->spendByCategory($year);
        $avg = $spend ? (int) (array_sum($spend) / max(1, count(array_filter($spend)))) : 0;
        $plans = CategoryPlan::get()->keyBy('category_id');

        return Category::withCount('suppliers')->orderBy('name')->get()->map(function (Category $c) use ($spend, $avg, $plans) {
            $s = (int) ($spend[$c->id] ?? 0);
            $plan = $plans->get($c->id);
            $auto = $this->quadrant($s, $c->suppliers_count, $avg);

            return [
                'category' => $c, 'spend' => $s, 'suppliers' => $c->suppliers_count,
                'quadrant' => $plan?->strategy ?? $auto, 'auto' => $auto, 'plan' => $plan,
            ];
        })->sortByDesc('spend')->values();
    }

    public function savePlan(int $categoryId, array $data): CategoryPlan
    {
        $plan = CategoryPlan::firstOrNew(['category_id' => $categoryId]);
        $plan->fill([
            'strategy' => array_key_exists($data['strategy'] ?? '', self::QUADRANTS) ? $data['strategy'] : 'routine',
            'target_saving_cents' => $data['target_saving_cents'] ?? null,
            'lead_id' => $data['lead_id'] ?? null,
            'review_on' => $data['review_on'] ?? null,
            'note' => $data['note'] ?? null,
        ])->save();
        \App\Support\Audit::log('Category', 'Set the strategy for a category');

        return $plan;
    }
}
