<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\NetworkConnection;
use App\Models\NetworkEvent;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * The business network: the buyer's trading partners and the documents that flow between them.
 * Orders go out, invoices and quotations come in; the feed is read from those records so it is
 * always in step with the rest of the system, and connections are stored per supplier.
 */
class NetworkService
{
    /** Partner directory: every supplier with its connection status and a little activity. */
    public function directory(): Collection
    {
        $connections = NetworkConnection::get()->keyBy('supplier_id');

        return Supplier::query()->withCount(['purchaseOrders'])->orderBy('name')->get()->map(function (Supplier $s) use ($connections) {
            $c = $connections->get($s->id);

            return [
                'supplier' => $s,
                'status' => $c?->status ?? 'none',
                'since' => $c?->since,
                'orders' => $s->purchase_orders_count,
            ];
        });
    }

    /** The document exchange: orders sent, invoices and quotations received, most recent first. */
    public function feed(?int $supplierId = null, int $limit = 40): Collection
    {
        $po = PurchaseOrder::whereNotIn('status', ['draft', 'cancelled'])->when($supplierId, fn ($q) => $q->where('supplier_id', $supplierId))->with('supplier:id,name')->latest('issued_at')->limit($limit)->get()
            ->map(fn ($p) => ['kind' => 'order', 'direction' => 'out', 'ref' => $p->number, 'supplier' => $p->supplier->name, 'supplier_id' => $p->supplier_id, 'detail' => 'Purchase order issued', 'at' => $p->issued_at ?? $p->created_at]);

        $inv = Invoice::when($supplierId, fn ($q) => $q->where('supplier_id', $supplierId))->with('supplier:id,name')->latest('id')->limit($limit)->get()
            ->map(fn ($i) => ['kind' => 'invoice', 'direction' => 'in', 'ref' => $i->number, 'supplier' => $i->supplier?->name ?? '-', 'supplier_id' => $i->supplier_id, 'detail' => 'Invoice received', 'at' => $i->created_at]);

        return $po->concat($inv)->sortByDesc(fn ($e) => $e['at'])->take($limit)->values();
    }

    public function stats(): array
    {
        $byStatus = NetworkConnection::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
        $total = Supplier::count();

        return [
            'connected' => (int) ($byStatus['connected'] ?? 0),
            'invited' => (int) ($byStatus['invited'] ?? 0),
            'suspended' => (int) ($byStatus['suspended'] ?? 0),
            'offNetwork' => max(0, $total - (int) $byStatus->sum()),
            'total' => $total,
            'docs30' => PurchaseOrder::where('created_at', '>=', now()->subDays(30))->count() + Invoice::where('created_at', '>=', now()->subDays(30))->count(),
        ];
    }

    public function set(Supplier $supplier, string $status, User $actor): NetworkConnection
    {
        $status = in_array($status, ['invited', 'connected', 'suspended'], true) ? $status : 'invited';
        $c = NetworkConnection::updateOrCreate(['supplier_id' => $supplier->id], ['status' => $status, 'since' => $status === 'connected' ? now() : null, 'note' => null]);
        NetworkEvent::create(['supplier_id' => $supplier->id, 'kind' => 'message', 'direction' => 'out', 'ref' => null, 'detail' => 'Connection '.$status, 'created_at' => now()]);
        \App\Support\Audit::log('Network', ucfirst($status).' '.$supplier->name, $supplier);

        return $c;
    }
}
