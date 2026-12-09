<?php

namespace App\Services;

use App\Models\StockLevel;
use App\Models\StockMove;
use App\Models\Warehouse;
use Illuminate\Support\Collection;

/**
 * Inventory management across every warehouse: value, ABC classification, turnover and days of
 * cover, the reorder worklist with a suggested quantity, slow-moving and dead stock, and movements.
 * Value uses the average cost held on each offer, or its price when no cost is recorded.
 */
class InventoryService
{
    private function unitCost($offer): int
    {
        return (int) ($offer?->avg_cost_cents ?: $offer?->price_cents ?: 0);
    }

    /** All stock levels with their current value, the base for most of the figures below. */
    private function valued(): Collection
    {
        return StockLevel::with('offer:id,product_id,price_cents,avg_cost_cents', 'offer.product:id,name,sku', 'warehouse:id,name')
            ->get()->map(function ($l) {
                $onHand = max(0, (int) $l->on_hand_milli);
                $l->setAttribute('_value', intdiv($onHand * $this->unitCost($l->offer), 1000));

                return $l;
            });
    }

    /** Units sold in the window, keyed by offer id, and the total cost of those sales. */
    private function sold(int $days): array
    {
        $rows = StockMove::where('type', 'sale')->where('created_at', '>=', now()->subDays($days))
            ->selectRaw('offer_id, sum(-quantity_milli) as q, sum(-quantity_milli * coalesce(unit_cost_cents,0)) as c')->groupBy('offer_id')->get();
        $units = [];
        $cost = 0;
        foreach ($rows as $r) {
            $units[(int) $r->offer_id] = (int) $r->q;
            $cost += intdiv((int) $r->c, 1000);
        }

        return ['units' => $units, 'cost' => $cost];
    }

    public function overview(): array
    {
        $levels = $this->valued();
        $value = (int) $levels->sum('_value');
        $skus = $levels->where('on_hand_milli', '>', 0)->count();
        $below = $levels->filter(fn ($l) => $l->reorder_milli !== null && ((int) $l->on_hand_milli - (int) $l->reserved_milli) < (int) $l->reorder_milli)->count();
        $sold90 = $this->sold(90);
        $cogsYear = (int) ($sold90['cost'] * 365 / 90);
        $turnover = $value > 0 ? round($cogsYear / $value, 1) : 0;
        $daysCover = $cogsYear > 0 ? (int) round($value / ($cogsYear / 365)) : 0;
        // Dead stock: on hand but not sold in the last 180 days.
        $sold180 = array_keys($this->sold(180)['units']);
        $dead = (int) $levels->filter(fn ($l) => (int) $l->on_hand_milli > 0 && ! in_array((int) $l->offer_id, $sold180, true))->sum('_value');
        $excess = (int) $levels->filter(fn ($l) => $l->target_milli !== null && (int) $l->on_hand_milli > (int) $l->target_milli)->sum('_value');

        return [
            'value' => $value, 'skus' => $skus, 'below' => $below,
            'warehouses' => Warehouse::where('status', 'active')->count(),
            'turnover' => $turnover, 'daysCover' => $daysCover, 'dead' => $dead, 'excess' => $excess,
        ];
    }

    /** ABC classification by value: A are the few lines that hold most of the value. */
    public function abc(): array
    {
        $levels = $this->valued()->where('on_hand_milli', '>', 0)->sortByDesc('_value')->values();
        $total = max(1, (int) $levels->sum('_value'));
        $cum = 0;
        $class = ['A' => ['n' => 0, 'v' => 0], 'B' => ['n' => 0, 'v' => 0], 'C' => ['n' => 0, 'v' => 0]];
        foreach ($levels as $l) {
            // Class by the cumulative value BEFORE this line, so the item that crosses a threshold
            // stays in the higher class and a single dominant item is always class A.
            $share = $cum / $total;
            $c = $share < 0.8 ? 'A' : ($share < 0.95 ? 'B' : 'C');
            $class[$c]['n']++;
            $class[$c]['v'] += (int) $l->_value;
            $cum += (int) $l->_value;
        }

        return $class;
    }

    public function reorderWorklist(int $limit = 50): Collection
    {
        return StockLevel::whereNotNull('reorder_milli')
            ->whereRaw('on_hand_milli - reserved_milli < reorder_milli')
            ->with('offer.product:id,name,sku', 'warehouse:id,name', 'store:id,name')
            ->get()
            ->map(function ($l) {
                $available = (int) $l->on_hand_milli - (int) $l->reserved_milli;
                $target = (int) ($l->target_milli ?: (int) $l->reorder_milli * 2);

                return [
                    'level' => $l, 'name' => $l->offer?->product?->name ?? 'Item', 'warehouse' => $l->warehouse?->name ?? '-',
                    'available' => $available, 'reorder' => (int) $l->reorder_milli,
                    'shortfall' => (int) $l->reorder_milli - $available, 'suggest' => max(0, $target - $available),
                ];
            })
            ->sortByDesc('shortfall')->take($limit)->values();
    }

    /** On hand but not sold recently: candidates to clear or write down. */
    public function slowMoving(int $days = 180, int $limit = 50): Collection
    {
        $sold = array_keys($this->sold($days)['units']);

        return $this->valued()->where('on_hand_milli', '>', 0)
            ->filter(fn ($l) => ! in_array((int) $l->offer_id, $sold, true))
            ->sortByDesc('_value')->take($limit)
            ->map(fn ($l) => ['level' => $l, 'name' => $l->offer?->product?->name ?? 'Item', 'warehouse' => $l->warehouse?->name ?? '-', 'onHand' => (int) $l->on_hand_milli, 'value' => (int) $l->_value])
            ->values();
    }

    public function byWarehouse(): Collection
    {
        return $this->valued()->groupBy('warehouse_id')->map(fn ($g) => [
            'warehouse' => $g->first()->warehouse?->name ?? '-',
            'skus' => $g->where('on_hand_milli', '>', 0)->count(),
            'value' => (int) $g->sum('_value'),
        ])->sortByDesc('value')->values();
    }

    public function movements(int $limit = 30): Collection
    {
        return StockMove::with('offer.product:id,name', 'warehouse:id,name')->latest('id')->limit($limit)->get();
    }
}
