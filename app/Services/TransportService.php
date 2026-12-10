<?php

namespace App\Services;

use App\Models\Carrier;
use App\Models\PurchaseOrder;
use App\Models\Shipment;
use App\Models\Sequence;
use Illuminate\Support\Collection;

/**
 * Transportation management: shipments built from inbound purchase orders, assigned to a carrier
 * and tracked to delivery, with carrier on-time performance and freight spend.
 */
class TransportService
{
    public function metrics(): array
    {
        $delivered = Shipment::where('status', 'delivered')->get();
        $onTime = $delivered->filter(fn ($s) => $s->onTime() === true)->count();
        $rated = $delivered->filter(fn ($s) => $s->onTime() !== null)->count();

        return [
            'planned' => Shipment::where('status', 'planned')->count(),
            'inTransit' => Shipment::where('status', 'in_transit')->count(),
            'delivered' => $delivered->count(),
            'onTimePct' => $rated ? (int) round($onTime * 100 / $rated) : null,
            'freight' => (int) Shipment::whereIn('status', ['in_transit', 'delivered'])->sum('freight_cents'),
        ];
    }

    public function shipments(?string $status = null): Collection
    {
        return Shipment::when($status, fn ($q) => $q->where('status', $status))
            ->with('carrier:id,name', 'orders:id,number')->withCount('orders')->latest('id')->limit(80)->get();
    }

    public function carrierScores(): Collection
    {
        return Carrier::withCount('shipments')->orderBy('name')->get()->map(function (Carrier $c) {
            $delivered = $c->shipments()->where('status', 'delivered')->get();
            $rated = $delivered->filter(fn ($s) => $s->onTime() !== null);
            $onTime = $rated->filter(fn ($s) => $s->onTime() === true)->count();

            return [
                'carrier' => $c, 'shipments' => $c->shipments_count,
                'onTimePct' => $rated->count() ? (int) round($onTime * 100 / $rated->count()) : null,
                'freight' => (int) $c->shipments()->sum('freight_cents'),
            ];
        });
    }

    /** Inbound purchase orders that are on the way but not yet on a shipment. */
    public function unassignedInbound(): Collection
    {
        return PurchaseOrder::whereIn('status', ['issued', 'acknowledged', 'in_transit'])
            ->whereDoesntHave('shipments')->with('supplier:id,name')->latest('issued_at')->limit(50)->get();
    }

    public function create(array $data, array $orderIds): Shipment
    {
        $shipment = Shipment::create([
            'reference' => Sequence::next('SHP'),
            'carrier_id' => $data['carrier_id'] ?? null,
            'mode' => $data['mode'] ?? 'road',
            'origin' => $data['origin'] ?? null,
            'destination' => $data['destination'] ?? null,
            'status' => 'planned',
            'planned_pickup' => $data['planned_pickup'] ?? null,
            'planned_delivery' => $data['planned_delivery'] ?? null,
            'freight_cents' => $data['freight_cents'] ?? 0,
        ]);
        if ($orderIds) {
            $shipment->orders()->sync(array_values(array_filter($orderIds)));
        }
        \App\Support\Audit::log('Transport', 'Created shipment '.$shipment->reference);

        return $shipment;
    }

    public function advance(Shipment $s): void
    {
        $next = ['planned' => 'in_transit', 'in_transit' => 'delivered', 'delivered' => 'delivered'][$s->status] ?? $s->status;
        $s->update(['status' => $next, 'delivered_at' => $next === 'delivered' ? now() : $s->delivered_at]);
        if ($next === 'in_transit') {
            $s->orders()->update(['status' => 'in_transit']);
        }
        \App\Support\Audit::log('Transport', $s->reference.' is now '.Shipment::STATUSES[$next]);
    }
}
