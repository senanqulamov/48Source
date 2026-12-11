<?php

namespace App\Services;

use App\Exceptions\BusinessRule;
use App\Models\DeliveryScheduleLine;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Support\Audit;
use App\Support\Money;
use App\Support\Notifier;
use Illuminate\Support\Facades\DB;

/**
 * Several delivery dates for one order line. What has been received is counted against the dates in order,
 * so each date is delivered, due or late on its own.
 */
class ScheduleService
{
    public function canEdit(PurchaseOrder $po, User $user): bool
    {
        return in_array($po->status, ['draft', 'issued', 'acknowledged', 'in_transit'], true) && $user->allowed('orders', 'E')
            && ($user->isAdmin() || ($user->role === 'buyer' && $po->buyer_id === $user->id));
    }

    /** @param array<int|string, array<int, array{due_on:?string,quantity:?string}>> $plan order item id => its dates */
    public function save(PurchaseOrder $po, User $user, array $plan): void
    {
        if (! $this->canEdit($po, $user)) {
            throw new BusinessRule('You cannot change the delivery schedule of this order.');
        }
        $rows = [];
        foreach ($po->items as $item) {
            $sum = 0;
            foreach ($plan[$item->id] ?? [] as $line) {
                if (trim((string) ($line['due_on'] ?? '')) === '' && trim((string) ($line['quantity'] ?? '')) === '') {
                    continue;
                }
                try {
                    $qty = Money::parseQty($line['quantity'] ?? null);
                    $day = \Illuminate\Support\Carbon::parse((string) $line['due_on'])->toDateString();
                } catch (\Throwable) {
                    throw new BusinessRule("Give every delivery of \"{$item->name}\" a date and a quantity.");
                }
                if (! $qty || $qty <= 0) {
                    throw new BusinessRule("Give every delivery of \"{$item->name}\" a quantity above zero.");
                }
                $sum += $qty;
                $rows[] = ['purchase_order_id' => $po->id, 'purchase_order_item_id' => $item->id, 'due_on' => $day, 'quantity_milli' => $qty];
            }
            if ($sum !== 0 && $sum !== $item->quantity_milli) {
                throw new BusinessRule("The deliveries of \"{$item->name}\" add up to ".Money::qty($sum)." {$item->unit}, but ".Money::qty($item->quantity_milli)." {$item->unit} are ordered.");
            }
        }
        DB::transaction(function () use ($po, $rows) {
            DeliveryScheduleLine::where('purchase_order_id', $po->id)->delete();
            foreach ($rows as $row) {
                DeliveryScheduleLine::create($row);
            }
            // The order's own delivery day is the last date of the schedule.
            if ($rows) {
                $po->update(['expected_at' => max(array_column($rows, 'due_on'))]);
            }
            Audit::log('Order', $rows ? 'Delivery schedule set: '.count($rows).' deliveries' : 'Delivery schedule removed', $po, $po->number, supplierId: $po->supplier_id);
        });
        if ($rows && ! in_array($po->status, ['draft'], true)) {
            Notifier::supplier($po->supplier_id, "The delivery schedule of {$po->number} was changed.", route('orders.show', $po), 'Order');
        }
    }

    /**
     * The schedule with what has arrived against each date.
     *
     * @return array<int, array{item:string,unit:string,due_on:\Illuminate\Support\Carbon,quantity:int,received:int,state:string,days:int,id:int}>
     */
    public function lines(PurchaseOrder $po): array
    {
        $got = app(ReceiptService::class)->received($po);
        $out = [];
        $closed = in_array($po->status, ['cancelled'], true);
        foreach (DeliveryScheduleLine::where('purchase_order_id', $po->id)->with('item:id,name,unit')->orderBy('due_on')->orderBy('id')->get()->groupBy('purchase_order_item_id') as $itemId => $lines) {
            $left = (int) ($got[$itemId] ?? 0);
            foreach ($lines as $l) {
                $here = min($left, $l->quantity_milli);
                $left -= $here;
                $late = ! $closed && $here < $l->quantity_milli && $l->due_on->isPast() && ! $l->due_on->isToday();
                $out[] = ['id' => $l->id, 'item' => $l->item->name, 'unit' => $l->item->unit, 'due_on' => $l->due_on, 'quantity' => $l->quantity_milli, 'received' => $here,
                    'state' => $here >= $l->quantity_milli ? 'done' : ($late ? 'late' : ($here > 0 ? 'part' : 'due')), 'days' => $late ? -\App\Support\UserTime::daysFromToday($l->due_on) : 0];
            }
        }
        usort($out, fn ($a, $b) => [$a['due_on']->toDateString(), $a['id']] <=> [$b['due_on']->toDateString(), $b['id']]);

        return $out;
    }

    /** Run by the scheduler: the supplier is reminded three days before a date, the buyer is told when a date is missed. */
    public function remind(): int
    {
        // Run by the scheduler: calendar days are counted in the organisation's zone.
        if (! \App\Support\UserTime::chosen()) {
            return \App\Support\UserTime::with((string) config('app.user_timezone', \App\Support\UserTime::FALLBACK), fn () => $this->remind());
        }
        $sent = 0;
        $orders = PurchaseOrder::whereIn('status', ['issued', 'acknowledged', 'in_transit'])->whereIn('id', DeliveryScheduleLine::query()
            ->where(fn ($w) => $w->where(fn ($a) => $a->whereNull('reminded_at')->whereBetween('due_on', [\App\Support\UserTime::today(), \App\Support\UserTime::now()->addDays(3)->toDateString()]))
                ->orWhere(fn ($b) => $b->whereNull('late_notified_at')->where('due_on', '<', \App\Support\UserTime::today())))->select('purchase_order_id'))->with('buyer', 'items')->get();
        foreach ($orders as $po) {
            foreach ($this->lines($po) as $line) {
                $row = DeliveryScheduleLine::find($line['id']);
                $what = Money::qty($line['quantity']).' '.$line['unit'].' of '.$line['item'];
                if (in_array($line['state'], ['due', 'part'], true) && ! $row->reminded_at && $line['due_on']->lte(now()->addDays(3))) {
                    Notifier::supplier($po->supplier_id, "Delivery due on {$line['due_on']->format('j M Y')} for {$po->number}: {$what}.", route('orders.show', $po), 'Order');
                    $row->update(['reminded_at' => now()]);
                    $sent++;
                } elseif ($line['state'] === 'late' && ! $row->late_notified_at) {
                    Notifier::send($po->buyer, "A delivery of {$po->number} is late: {$what} was due on {$line['due_on']->format('j M Y')}.", route('orders.show', $po), 'Order');
                    $row->update(['late_notified_at' => now()]);
                    $sent++;
                }
            }
        }

        return $sent;
    }
}
