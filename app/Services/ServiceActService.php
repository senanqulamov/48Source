<?php

namespace App\Services;

use App\Exceptions\BusinessRule;
use App\Models\PurchaseOrder;
use App\Models\Sequence;
use App\Models\ServiceAct;
use App\Models\User;
use App\Support\Audit;
use App\Support\Money;
use App\Support\Notifier;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Acceptance of services. The supplier reports the work done on the service lines of an order,
 * the buyer accepts all or part of it, and only the accepted quantity can be invoiced.
 */
class ServiceActService
{
    /** Quantity accepted so far per order item id. @return array<int, int> */
    public function accepted(PurchaseOrder $po): array
    {
        return DB::table('service_act_lines')->join('service_acts', 'service_acts.id', '=', 'service_act_lines.service_act_id')->where('service_acts.purchase_order_id', $po->id)
            ->whereIn('service_acts.status', ['accepted', 'partly'])->groupBy('purchase_order_item_id')->selectRaw('purchase_order_item_id, sum(accepted_milli) as q')->pluck('q', 'purchase_order_item_id')->map(fn ($v) => (int) $v)->all();
    }

    /** Quantity reported and still waiting for a decision per order item id. @return array<int, int> */
    public function waiting(PurchaseOrder $po): array
    {
        return DB::table('service_act_lines')->join('service_acts', 'service_acts.id', '=', 'service_act_lines.service_act_id')->where('service_acts.purchase_order_id', $po->id)
            ->where('service_acts.status', 'submitted')->groupBy('purchase_order_item_id')->selectRaw('purchase_order_item_id, sum(claimed_milli) as q')->pluck('q', 'purchase_order_item_id')->map(fn ($v) => (int) $v)->all();
    }

    private function buyerOf(PurchaseOrder $po, User $user): bool
    {
        return $user->isSourcing() && ($user->isAdmin() || $po->buyer_id === $user->id);
    }

    /**
     * Report work done (supplier) or record it directly (buyer; then it is accepted at once).
     *
     * @param  array<int|string, string|null>  $quantities  order item id => quantity of work done
     * @param  array{period_from?:string,period_to?:string,note?:string}  $data
     */
    public function report(PurchaseOrder $po, User $user, array $quantities, array $data = [], ?UploadedFile $file = null): ServiceAct
    {
        $supplier = $user->role === 'supplier' && $user->supplier_id === $po->supplier_id;
        $buyer = $this->buyerOf($po, $user);
        if (! $supplier && ! $buyer) {
            throw new BusinessRule('Only the supplier or the buyer of this order can report work done.');
        }
        if (! $user->allowed('invoices', 'C')) {
            throw new BusinessRule('Your role cannot report work done.');
        }
        if (! in_array($po->status, ['acknowledged', 'in_transit', 'delivered'], true)) {
            throw new BusinessRule('Work can be reported once the supplier has acknowledged the order and before it is fully invoiced.');
        }
        $from = ($data['period_from'] ?? '') ?: null;
        $to = ($data['period_to'] ?? '') ?: null;
        if ($from && $to && $to < $from) {
            throw new BusinessRule('The period ends before it starts.');
        }
        if (($to ?? $from) && ($to ?? $from) > \App\Support\UserTime::today()) {
            throw new BusinessRule('The period cannot end in the future: report work that is done.');
        }
        if ($file) {
            $ext = strtolower($file->getClientOriginalExtension());
            if (! in_array($ext, explode(',', config('procurement.document_mimes')), true) || $file->getSize() > config('procurement.document_max_kb') * 1024) {
                throw new BusinessRule('Attach a PDF, JPG or PNG file of up to '.intdiv((int) config('procurement.document_max_kb'), 1024).' MB.');
            }
        }
        $done = $this->accepted($po);
        $open = $this->waiting($po);
        $lines = [];
        foreach ($po->items()->where('kind', 'service')->get() as $item) {
            try {
                $q = Money::parseQty($quantities[$item->id] ?? null) ?? 0;
            } catch (InvalidArgumentException) {
                throw new BusinessRule("The quantity for \"{$item->name}\" is not a number.");
            }
            if ($q < 0) {
                throw new BusinessRule("The quantity for \"{$item->name}\" cannot be negative.");
            }
            if ($q === 0) {
                continue;
            }
            $left = $item->quantity_milli - ($done[$item->id] ?? 0) - ($open[$item->id] ?? 0);
            if ($q > $left) {
                throw new BusinessRule("\"{$item->name}\": only ".Money::qty(max(0, $left))." {$item->unit} is left to report. You entered ".Money::qty($q).'.');
            }
            $lines[] = ['purchase_order_item_id' => $item->id, 'claimed_milli' => $q, 'accepted_milli' => $buyer ? $q : null];
        }
        if (! $lines) {
            throw new BusinessRule('Enter the work done for at least one service line.');
        }

        return DB::transaction(function () use ($po, $user, $lines, $data, $file, $from, $to, $buyer) {
            $act = ServiceAct::create(['number' => Sequence::next('SA'), 'purchase_order_id' => $po->id, 'supplier_id' => $po->supplier_id, 'period_from' => $from, 'period_to' => $to, 'note' => mb_substr(trim((string) ($data['note'] ?? '')), 0, 500) ?: null,
                'submitted_by' => $user->id, 'status' => $buyer ? 'accepted' : 'submitted', 'decided_by' => $buyer ? $user->id : null, 'decided_at' => $buyer ? now() : null,
                'path' => $file?->store("service-acts/{$po->id}", 'files'), 'original_name' => $file ? mb_substr($file->getClientOriginalName(), 0, 255) : null]);
            $act->lines()->createMany($lines);
            if ($buyer) {
                Notifier::supplier($po->supplier_id, "Work on {$po->number} was accepted ({$act->number}). It can now be invoiced.", route('services.index'), 'Service');
                $this->afterAcceptance($po);
            } else {
                Notifier::send($po->buyer, "{$po->supplier->name} reported work done on {$po->number} ({$act->number}). Accept it so that it can be invoiced.", route('services.index'), 'Service');
            }
            Audit::log('Service', ($buyer ? 'Recorded accepted work ' : 'Reported work done ').$act->number, $po, $po->number, supplierId: $po->supplier_id);

            return $act->fresh();
        });
    }

    /**
     * The buyer accepts what was done. Quantities left out are accepted as reported.
     *
     * @param  array<int|string, string|null>  $quantities  act line id => accepted quantity
     */
    public function accept(ServiceAct $act, User $user, array $quantities = [], ?string $note = null): ServiceAct
    {
        $po = $act->order;
        if (! $this->buyerOf($po, $user) || ! $user->allowed('invoices', 'A')) {
            throw new BusinessRule('Only the buyer of this order can accept the work.');
        }
        if ($act->status !== 'submitted') {
            throw new BusinessRule('This act was already decided.');
        }
        $set = [];
        $full = true;
        $any = false;
        foreach ($act->lines()->with('orderItem')->get() as $line) {
            $typed = $quantities[$line->id] ?? null;
            try {
                $q = $typed === null || trim((string) $typed) === '' ? $line->claimed_milli : (Money::parseQty($typed) ?? 0);
            } catch (InvalidArgumentException) {
                throw new BusinessRule("The accepted quantity for \"{$line->orderItem->name}\" is not a number.");
            }
            if ($q < 0 || $q > $line->claimed_milli) {
                throw new BusinessRule("\"{$line->orderItem->name}\": accept between 0 and ".Money::qty($line->claimed_milli).', the quantity that was reported.');
            }
            $set[$line->id] = $q;
            $full = $full && $q === $line->claimed_milli;
            $any = $any || $q > 0;
        }
        if (! $any) {
            throw new BusinessRule('Nothing is accepted. Reject the act instead and say why.');
        }
        $note = trim((string) $note);
        if (! $full && mb_strlen($note) < 10) {
            throw new BusinessRule('Tell the supplier why not everything is accepted, in at least 10 characters.');
        }

        return DB::transaction(function () use ($act, $user, $set, $full, $note, $po) {
            foreach ($set as $id => $q) {
                $act->lines()->whereKey($id)->update(['accepted_milli' => $q]);
            }
            $act->update(['status' => $full ? 'accepted' : 'partly', 'decided_by' => $user->id, 'decided_at' => now(), 'decision_note' => mb_substr($note, 0, 500) ?: null]);
            Notifier::supplier($po->supplier_id, "Act {$act->number} on {$po->number} was ".($full ? 'accepted' : 'partly accepted').'. The accepted work can now be invoiced.'.($note ? " {$note}" : ''), route('services.index'), 'Service');
            Audit::log('Service', ($full ? 'Accepted ' : 'Partly accepted ').$act->number, $po, $po->number, supplierId: $po->supplier_id);
            $this->afterAcceptance($po);

            return $act->fresh();
        });
    }

    public function reject(ServiceAct $act, User $user, ?string $reason): ServiceAct
    {
        $po = $act->order;
        if (! $this->buyerOf($po, $user) || ! $user->allowed('invoices', 'A')) {
            throw new BusinessRule('Only the buyer of this order can decide on the work.');
        }
        if ($act->status !== 'submitted') {
            throw new BusinessRule('This act was already decided.');
        }
        $reason = trim((string) $reason);
        if (mb_strlen($reason) < 10) {
            throw new BusinessRule('Tell the supplier why, in at least 10 characters.');
        }
        $act->lines()->update(['accepted_milli' => 0]);
        $act->update(['status' => 'rejected', 'decided_by' => $user->id, 'decided_at' => now(), 'decision_note' => mb_substr($reason, 0, 500)]);
        Notifier::supplier($po->supplier_id, "Act {$act->number} on {$po->number} was rejected: {$reason}", route('services.index'), 'Service');
        Audit::log('Service', "Rejected {$act->number}", $po, $po->number, supplierId: $po->supplier_id);

        return $act->fresh();
    }

    /** An order whose every line has fully arrived or been accepted counts as delivered. */
    private function afterAcceptance(PurchaseOrder $po): void
    {
        $po = $po->fresh()->load('items');
        if ($po->status === 'in_transit' && app(ReceiptService::class)->percent($po) >= 100) {
            $po->update(['status' => 'delivered', 'delivered_at' => now()]);
            Audit::log('Order', 'Order moved to Delivered after full acceptance', $po, $po->number, supplierId: $po->supplier_id);
        }
    }
}
