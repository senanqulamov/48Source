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

    public function tasks(?string $kind = null): Collection
    {
        return WarehouseTask::where('status', 'open')
            ->when($kind, fn ($q) => $q->where('kind', $kind))
            ->with('warehouse:id,name', 'offer.product:id,name', 'assignee:id,name', 'binTo:id,code')
            ->orderBy('created_at')->limit(100)->get();
    }

    public function bins(?int $warehouseId = null): Collection
    {
        return StorageBin::when($warehouseId, fn ($q) => $q->where('warehouse_id', $warehouseId))
            ->with('warehouse:id,name')->orderBy('warehouse_id')->orderBy('code')->get();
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
        return Warehouse::where('status', 'active')->orderBy('name')->get(['id', 'name']);
    }
}
