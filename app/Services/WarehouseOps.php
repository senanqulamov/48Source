<?php

namespace App\Services;

use App\Models\StockMove;
use App\Models\StorageBin;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseTask;
use Illuminate\Support\Collection;

/**
 * Extended warehouse management: storage bins and the tasks that move stock through them -
 * put away on receipt, pick for despatch, internal moves and counts.
 */
class WarehouseOps
{
    public function metrics(): array
    {
        $open = WarehouseTask::where('status', 'open');

        return [
            'bins' => StorageBin::count(),
            'open' => (clone $open)->count(),
            'putaway' => (clone $open)->where('kind', 'putaway')->count(),
            'pick' => (clone $open)->where('kind', 'pick')->count(),
            'utilisation' => (int) round(StorageBin::where('capacity_milli', '>', 0)->get()->avg(fn ($b) => $b->utilization()) ?: 0),
        ];
    }

    public function tasks(?string $kind = null, string $status = 'open'): Collection
    {
        return WarehouseTask::when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($kind, fn ($q) => $q->where('kind', $kind))
            ->with('warehouse:id,name,code,store_id', 'warehouse.store:id,name', 'offer.product:id,name', 'assignee:id,name', 'binTo:id,code')
            ->orderByRaw("CASE status WHEN 'open' THEN 0 ELSE 1 END")->orderByDesc('created_at')->limit(100)->get();
    }

    public function bins(?int $warehouseId = null): Collection
    {
        return StorageBin::when($warehouseId, fn ($q) => $q->where('warehouse_id', $warehouseId))
            ->with('warehouse:id,name,code,store_id', 'warehouse.store:id,name')->orderBy('warehouse_id')->orderBy('bin_type')->orderBy('code')->get();
    }

    /** Create a put-away task for each recent receipt that does not have one yet. */
    public function generatePutaway(User $user): int
    {
        $receipts = StockMove::where('type', 'receipt')->where('created_at', '>=', now()->subDays(14))
            ->with('warehouse')->latest('id')->limit(100)->get();
        $made = 0;
        foreach ($receipts as $r) {
            $ref = 'PUT-'.$r->id;
            if (WarehouseTask::where('reference', $ref)->exists()) {
                continue;
            }
            $bin = StorageBin::where('warehouse_id', $r->warehouse_id)->whereIn('bin_type', ['picking', 'bulk'])->first();
            WarehouseTask::create([
                'warehouse_id' => $r->warehouse_id, 'kind' => 'putaway', 'offer_id' => $r->offer_id,
                'bin_to_id' => $bin?->id, 'qty_milli' => abs((int) $r->quantity_milli), 'status' => 'open', 'reference' => $ref,
            ]);
            $made++;
        }

        return $made;
    }

    public function activeWarehouses(): Collection
    {
        return Warehouse::where('status', 'active')->with('store:id,name')->orderBy('name')->get(['id', 'name', 'code', 'store_id']);
    }

    /** A distinguishing label, since many warehouses are named the same ("Main warehouse"). */
    public static function label(Warehouse $w): string
    {
        $store = $w->relationLoaded('store') ? $w->store?->name : null;
        $code = $w->code ? ' ('.$w->code.')' : '';

        return $store ? $store.$code : ($w->name.$code);
    }

    private function unitCost(?\App\Models\Offer $offer): int
    {
        return (int) ($offer?->avg_cost_cents ?: $offer?->price_cents ?: 0);
    }

    /** One row per warehouse: bins, utilisation, open tasks, stock lines and value. */
    public function overview(): Collection
    {
        $binsByWh = StorageBin::get()->groupBy('warehouse_id');
        $openByWh = WarehouseTask::where('status', 'open')->selectRaw('warehouse_id, count(*) n')->groupBy('warehouse_id')->pluck('n', 'warehouse_id');
        $stock = \App\Models\StockLevel::with('offer:id,price_cents,avg_cost_cents')->where('on_hand_milli', '>', 0)->get()->groupBy('warehouse_id');

        return Warehouse::where('status', 'active')->with('store:id,name')->orderBy('name')->get()->map(function (Warehouse $w) use ($binsByWh, $openByWh, $stock) {
            $bins = $binsByWh->get($w->id, collect());
            $withCap = $bins->where('capacity_milli', '>', 0);
            $lines = $stock->get($w->id, collect());
            $value = (int) $lines->sum(fn ($l) => intdiv(max(0, (int) $l->on_hand_milli) * $this->unitCost($l->offer), 1000));

            return [
                'id' => $w->id, 'label' => self::label($w), 'code' => $w->code, 'keeper' => $w->keeper,
                'bins' => $bins->count(), 'occupied' => $bins->where('used_milli', '>', 0)->count(),
                'utilisation' => (int) round($withCap->avg(fn ($b) => $b->utilization()) ?: 0),
                'open' => (int) ($openByWh[$w->id] ?? 0), 'lines' => $lines->count(), 'value' => $value,
            ];
        });
    }

    /** Detail for one warehouse: its bins, open tasks and the stock it holds. */
    public function warehouseDetail(int $id): ?array
    {
        $w = Warehouse::with('store:id,name')->find($id);
        if (! $w) {
            return null;
        }
        $bins = StorageBin::where('warehouse_id', $id)->orderBy('bin_type')->orderBy('code')->get();
        $tasks = WarehouseTask::where('warehouse_id', $id)->where('status', 'open')->with('offer.product:id,name', 'binTo:id,code', 'assignee:id,name')->orderBy('created_at')->get();
        $stock = \App\Models\StockLevel::with('offer.product:id,name')->where('warehouse_id', $id)->where('on_hand_milli', '>', 0)->get()
            ->map(fn ($l) => ['name' => $l->offer?->product?->name ?? 'Item '.$l->offer_id, 'on_hand' => (int) $l->on_hand_milli, 'value' => intdiv(max(0, (int) $l->on_hand_milli) * $this->unitCost($l->offer), 1000)])
            ->sortByDesc('value')->take(12)->values();

        return ['warehouse' => $w, 'label' => self::label($w), 'bins' => $bins, 'tasks' => $tasks, 'stock' => $stock,
            'value' => (int) $stock->sum('value'), 'binsByType' => $bins->groupBy('bin_type')->map->count()];
    }
}
