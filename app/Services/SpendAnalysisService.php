<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Spend analysis on top of the committed-spend figures the ReportService already computes:
 * contract coverage, tail spend, supplier concentration, classification and savings leakage,
 * plus a breakdown by whichever dimension the page asks for.
 */
class SpendAnalysisService
{
    public function __construct(private ReportService $reports) {}

    /** @return array<string, mixed> */
    public function overview(User $user, int $year, string $dimension = 'category'): array
    {
        $an = $this->reports->analysis($user, $year);
        $total = (int) $an['total'];
        $covered = (int) $an['covered'];
        $off = max(0, $total - $covered);

        $bySupplier = $an['bySupplier'];
        $byCategory = $an['byCategory'];
        $top5 = (int) $bySupplier->take(5)->sum('cents');
        $noCategory = (int) ($byCategory->firstWhere('name', 'No category')['cents'] ?? 0);
        $classified = max(0, $total - $noCategory);

        // Tail spend: the suppliers that make up the last fifth of spend, where most maverick buying hides.
        $tail = $this->tail($bySupplier, $total);

        $savings = $this->reports->savings($user, $year);
        $leakage = (int) abs($savings['rows']->sum(fn ($r) => ($r['vsAverage'] ?? 0) < 0 ? $r['vsAverage'] : 0));

        $dim = match ($dimension) {
            'supplier' => $bySupplier,
            'department' => $an['byDepartment'],
            'month' => $this->months($an['months']),
            default => $byCategory,
        };

        return [
            'year' => $year, 'dimension' => $dimension, 'total' => $total, 'count' => (int) $an['count'],
            'covered' => $covered, 'off' => $off,
            'coveredPct' => $total ? round($covered * 100 / $total) : 0,
            'offPct' => $total ? round($off * 100 / $total) : 0,
            'top5' => $top5, 'top5Pct' => $total ? round($top5 * 100 / $total) : 0,
            'classifiedPct' => $total ? round($classified * 100 / $total) : 0,
            'unclassified' => $noCategory,
            'tailCount' => $tail['count'], 'tailSpend' => $tail['spend'], 'tailSuppliers' => $tail['suppliers'],
            'leakage' => $leakage, 'savingsVsAverage' => (int) $savings['vsAverage'], 'savingsVsBudget' => (int) $savings['vsBudget'],
            'months' => $an['months'], 'rows' => $dim, 'suppliers' => $bySupplier->count(),
        ];
    }

    /** The long tail: least-spend suppliers that together carry the final 20% of spend. */
    private function tail(Collection $bySupplier, int $total): array
    {
        if ($total <= 0) {
            return ['count' => 0, 'spend' => 0, 'suppliers' => collect()];
        }
        $threshold = $total * 0.8;
        $cum = 0;
        $headCount = 0;
        foreach ($bySupplier as $row) {
            $cum += $row['cents'];
            $headCount++;
            if ($cum >= $threshold) {
                break;
            }
        }
        $tail = $bySupplier->slice($headCount)->values();

        return ['count' => $tail->count(), 'spend' => (int) $tail->sum('cents'), 'suppliers' => $tail];
    }

    private function months(array $months): Collection
    {
        $names = ['', 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];

        return collect($months)->map(fn ($cents, $m) => ['name' => $names[$m] ?? (string) $m, 'cents' => (int) $cents, 'orders' => 0])->values();
    }
}
