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

    /** How many distinct suppliers actually serve each category: its real supply base. */
    private function suppliersByCategory(int $year): array
    {
        $awarded = PurchaseOrder::query()->join('rfqs', 'rfqs.id', '=', 'purchase_orders.rfq_id')
            ->whereNotIn('purchase_orders.status', ['draft', 'cancelled'])->whereYear('purchase_orders.created_at', $year)
            ->whereNotNull('rfqs.category_id')
            ->selectRaw('rfqs.category_id as k, count(distinct purchase_orders.supplier_id) as n')->groupBy('k')->pluck('n', 'k')
            ->map(fn ($v) => (int) $v)->all();
        // Fall back to suppliers tagged to the category where there is no order history.
        $tagged = \App\Models\Supplier::whereNotNull('category_id')->selectRaw('category_id as k, count(*) as n')->groupBy('k')->pluck('n', 'k')->map(fn ($v) => (int) $v)->all();
        $out = $tagged;
        foreach ($awarded as $k => $n) {
            $out[$k] = max($n, $tagged[$k] ?? 0);
        }

        return $out;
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
        $suppliers = $this->suppliersByCategory($year);
        $avg = $spend ? (int) (array_sum($spend) / max(1, count(array_filter($spend)))) : 0;
        $plans = CategoryPlan::get()->keyBy('category_id');

        return Category::orderBy('name')->get()->map(function (Category $c) use ($spend, $suppliers, $avg, $plans) {
            $s = (int) ($spend[$c->id] ?? 0);
            $n = (int) ($suppliers[$c->id] ?? 0);
            $plan = $plans->get($c->id);
            $auto = $this->quadrant($s, $n, $avg);

            return [
                'category' => $c, 'spend' => $s, 'suppliers' => $n,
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

    /** Supply risk 0..1 for a category: fewer suppliers means higher risk. */
    public function riskScore(int $suppliers): float
    {
        return max(0.08, min(1.0, 1.0 - $suppliers / 6));
    }

    /** The Kraljic portfolio matrix as an SVG: spend impact up the side, supply risk across. */
    public function matrixSvg(\Illuminate\Support\Collection $rows): string
    {
        $e = fn ($t) => htmlspecialchars((string) $t, ENT_QUOTES);
        $w = 560; $h = 380; $pl = 46; $pr = 16; $pt = 16; $pb = 40;
        $x0 = $pl; $x1 = $w - $pr; $y0 = $pt; $y1 = $h - $pb;
        $mx = ($x0 + $x1) / 2; $my = ($y0 + $y1) / 2;
        $maxSpend = max(1, (int) $rows->max('spend'));
        $quad = [
            ['Leverage', $x0 + 10, $y0 + 22, 'start'], ['Strategic', $x1 - 10, $y0 + 22, 'end'],
            ['Routine', $x0 + 10, $y1 - 12, 'start'], ['Bottleneck', $x1 - 10, $y1 - 12, 'end'],
        ];
        $svg = '<svg viewBox="0 0 '.$w.' '.$h.'" role="img" aria-label="Kraljic matrix" style="width:100%;height:auto">';
        $svg .= '<rect x="'.$x0.'" y="'.$y0.'" width="'.($mx - $x0).'" height="'.($my - $y0).'" fill="var(--ok)" opacity="0.07"/>';
        $svg .= '<rect x="'.$mx.'" y="'.$y0.'" width="'.($x1 - $mx).'" height="'.($my - $y0).'" fill="var(--bad)" opacity="0.07"/>';
        $svg .= '<rect x="'.$x0.'" y="'.$my.'" width="'.($mx - $x0).'" height="'.($y1 - $my).'" fill="var(--line)" opacity="0.12"/>';
        $svg .= '<rect x="'.$mx.'" y="'.$my.'" width="'.($x1 - $mx).'" height="'.($y1 - $my).'" fill="var(--warn)" opacity="0.07"/>';
        $svg .= '<line x1="'.$mx.'" y1="'.$y0.'" x2="'.$mx.'" y2="'.$y1.'" stroke="var(--line)"/><line x1="'.$x0.'" y1="'.$my.'" x2="'.$x1.'" y2="'.$my.'" stroke="var(--line)"/>';
        $svg .= '<rect x="'.$x0.'" y="'.$y0.'" width="'.($x1 - $x0).'" height="'.($y1 - $y0).'" fill="none" stroke="var(--line-2)"/>';
        foreach ($quad as [$label, $lx, $ly, $anchor]) {
            $svg .= '<text x="'.$lx.'" y="'.$ly.'" text-anchor="'.$anchor.'" fill="var(--text-3)" font-size="11" font-weight="600">'.$e($label).'</text>';
        }
        $svg .= '<text x="'.($mx).'" y="'.($h - 8).'" text-anchor="middle" fill="var(--text-3)" font-size="11">Supply risk &#8594;</text>';
        $svg .= '<text x="14" y="'.($my).'" text-anchor="middle" fill="var(--text-3)" font-size="11" transform="rotate(-90 14 '.$my.')">Spend impact &#8594;</text>';
        $colors = ['strategic' => 'var(--bad)', 'leverage' => 'var(--ok)', 'bottleneck' => 'var(--warn)', 'routine' => 'var(--text-3)'];
        foreach ($rows->take(16) as $r) {
            $risk = $this->riskScore((int) $r['suppliers']);
            $impact = $r['spend'] / $maxSpend;
            $cx = $x0 + ($x1 - $x0) * $risk;
            $cy = $y1 - ($y1 - $y0) * $impact;
            $rad = 5 + 13 * sqrt($impact);
            $col = $colors[$r['quadrant']] ?? 'var(--text-3)';
            $svg .= '<circle cx="'.round($cx, 1).'" cy="'.round($cy, 1).'" r="'.round($rad, 1).'" fill="'.$col.'" opacity="0.6" stroke="'.$col.'"><title>'.$e($r['category']->name).'</title></circle>';
        }

        return $svg.'</svg>';
    }
}
