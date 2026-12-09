<?php

namespace App\Services;

use App\Models\StockLevel;
use App\Models\StockMove;
use App\Models\Warehouse;
use Illuminate\Support\Collection;

/**
 * Inventory management across every warehouse: what it is worth, what to reorder and what moved.
 * Value uses the average cost held on each offer, or its price when no cost is recorded.
 */
class InventoryService
{
    private function unitCost($offer): int
    {
        return (int) ($offer?->avg_cost_cents ?: $offer?->price_cents ?: 0);
    }

    public function overview(): array
    {
        $levels = StockLevel::with('offer:id,product_id,price_cents,avg_cost_cents', 'offer.product:id,name,sku')->get();
        $value = 0;
        $skus = 0;
        $below = 0;
        foreach ($levels as $l) {
            $onHand = max(0, (int) $l->on_hand_milli);
            if ($onHand > 0) {
                $skus++;
            }
            $value += intdiv($onHand * $this->unitCost($l->offer), 1000);
            if ($l->reorder_milli !== null && ($onHand - (int) $l->reserved_milli) < (int) $l->reorder_milli) {
                $below++;
            }
        }

        return ['value' => $value, 'skus' => $skus, 'below' => $below, 'warehouses' => Warehouse::where('status', 'active')->count()];
    }

    /** Lines at or below their reorder point, worst shortfall first. */
    public function reorderWorklist(int $limit = 50): Collection
    {
        return StockLevel::whereNotNull('reorder_milli')
            ->whereRaw('on_hand_milli - reserved_milli < reorder_milli')
            ->with('offer.product:id,name,sku', 'warehouse:id,name', 'store:id,name')
            ->get()
            ->map(fn ($l) => [
                'level' => $l,
                'name' => $l->offer?->product?->name ?? 'Item',
                'warehouse' => $l->warehouse?->name ?? '-',
                'available' => (int) $l->on_hand_milli - (int) $l->reserved_milli,
                'reorder' => (int) $l->reorder_milli,
                'shortfall' => (int) $l->reorder_milli - ((int) $l->on_hand_milli - (int) $l->reserved_milli),
            ])
            ->sortByDesc('shortfall')->take($limit)->values();
    }

    public function byWarehouse(): Collection
    {
        $levels = StockLevel::with('offer:id,price_cents,avg_cost_cents', 'warehouse:id,name')->get();

        return $levels->groupBy('warehouse_id')->map(function ($g) {
            $value = $g->sum(fn ($l) => intdiv(max(0, (int) $l->on_hand_milli) * $this->unitCost($l->offer), 1000));

            return ['warehouse' => $g->first()->warehouse?->name ?? '-', 'skus' => $g->where('on_hand_milli', '>', 0)->count(), 'value' => (int) $value];
        })->sortByDesc('value')->values();
    }

    public function movements(int $limit = 30): Collection
    {
        return StockMove::with('offer.product:id,name', 'warehouse:id,name')->latest('id')->limit($limit)->get();
    }
}
