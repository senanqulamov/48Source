<?php

namespace App\Services;

use App\Exceptions\BusinessRule;
use App\Models\Employee;
use App\Models\Handover;
use App\Models\PurchaseOrder;
use App\Models\Requisition;
use App\Models\Sequence;
use App\Models\Site;
use App\Models\User;
use App\Notifications\SystemNotice;
use App\Support\Audit;
use App\Support\Money;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * After the receipt: goods wait at the site until its keeper hands them over to the person who asked,
 * and that person confirms. Nothing is kept as stock: what is at a site is what was received and not handed over yet.
 */
class HandoverService
{
    /** The request this order was bought for, or null when it was bought without one. */
    public function requisition(PurchaseOrder $po): ?Requisition
    {
        return $po->rfq_id ? Requisition::where('rfq_id', $po->rfq_id)->orderBy('id')->first() : null;
    }

    /**
     * Per goods line of the order: received, handed over, confirmed and still at the site, in thousandths.
     *
     * @return array<int, array{got:int,handed:int,confirmed:int,at:int}>
     */
    public function lines(PurchaseOrder $po): array
    {
        $got = DB::table('goods_receipt_items')->join('goods_receipts', 'goods_receipts.id', '=', 'goods_receipt_items.goods_receipt_id')
            ->where('goods_receipts.purchase_order_id', $po->id)->groupBy('purchase_order_item_id')->selectRaw('purchase_order_item_id, sum(accepted_milli) as q')->pluck('q', 'purchase_order_item_id');
        $given = DB::table('handover_items')->join('handovers', 'handovers.id', '=', 'handover_items.handover_id')->where('handovers.purchase_order_id', $po->id)->where('handovers.status', '!=', 'returned')
            ->groupBy('purchase_order_item_id', 'handovers.status')->selectRaw('purchase_order_item_id, handovers.status as st, sum(quantity_milli) as q')->get();
        $out = [];
        foreach ($po->items as $item) {
            if ($item->kind === 'service') {
                continue;
            }
            $handed = (int) $given->where('purchase_order_item_id', $item->id)->sum('q');
            $g = (int) ($got[$item->id] ?? 0);
            $out[$item->id] = ['got' => $g, 'handed' => $handed, 'confirmed' => (int) $given->where('purchase_order_item_id', $item->id)->where('st', 'confirmed')->sum('q'), 'at' => max(0, $g - $handed)];
        }

        return $out;
    }

    /** @return array{got:int,handed:int,confirmed:int,at:int} the same, for the whole order */
    public function totals(PurchaseOrder $po): array
    {
        $l = collect($this->lines($po));

        return ['got' => (int) $l->sum('got'), 'handed' => (int) $l->sum('handed'), 'confirmed' => (int) $l->sum('confirmed'), 'at' => (int) $l->sum('at')];
    }

    /**
     * Where the goods of an order are, as a badge: [status, label].
     *
     * @param  array{got:int,handed:int,confirmed:int,at:int}  $t
     * @return array{0:string,1:string}
     */
    public static function state(array $t): array
    {
        return match (true) {
            $t['got'] === 0 => ['draft', 'Not received yet'],
            $t['handed'] === 0 => ['warn', 'Waiting for hand-over'],
            $t['handed'] < $t['got'] => ['warn', 'Partly handed over'],
            $t['confirmed'] < $t['handed'] => ['info', 'Waiting for confirmation'],
            default => ['ok', 'Handed over and confirmed'],
        };
    }

    /** Who the goods may be handed to: the person who asked first, then the colleagues of that department. */
    public function receivers(PurchaseOrder $po): Collection
    {
        $req = $this->requisition($po);
        if (! $req) {
            return collect();
        }
        $dep = $req->department_id ?: Employee::where('user_id', $req->requester_id)->value('department_id');
        $ids = collect([$req->requester_id])->merge($dep ? Employee::where('department_id', $dep)->where('status', '!=', 'left')->whereNotNull('user_id')->pluck('user_id') : [])->unique();

        return User::whereIn('id', $ids)->where('status', 'active')->get()->sortBy(fn (User $u) => [$u->id === $req->requester_id ? 0 : 1, $u->name])->values();
    }

    public function mayGive(PurchaseOrder $po, User $user): bool
    {
        if (! $user->isSourcing()) {
            return false;
        }
        if ($user->isAdmin() || $po->buyer_id === $user->id || ($po->site_id && Site::whereKey($po->site_id)->where('keeper_id', $user->id)->exists())) {
            return true;
        }
        $step = collect(app(PurchaseLine::class)->forDoc($po)['steps'] ?? [])->firstWhere('key', 'handover');

        return $step && in_array($user->id, $step['doer']['ids'], true);
    }

    /**
     * @param  array<int|string, string|int|null>  $qty  order item id => quantity handed over now
     */
    public function give(PurchaseOrder $po, User $by, int $receiverId, array $qty, ?string $note = null): Handover
    {
        if (! $this->requisition($po)) {
            throw new BusinessRule('This order was bought without a request, so there is nobody to hand the goods over to.');
        }
        if (! $this->mayGive($po, $by)) {
            throw new BusinessRule('Only the keeper of the site, the buyer of this order or an administrator can hand the goods over.');
        }
        $to = $this->receivers($po)->firstWhere('id', $receiverId);
        if (! $to) {
            throw new BusinessRule('Choose the person who asked, or a colleague of the same department.');
        }
        $lines = $this->lines($po);
        $rows = [];
        foreach ($po->items as $item) {
            if (! isset($lines[$item->id])) {
                continue;
            }
            try {
                $q = Money::parseQty($qty[$item->id] ?? null) ?? 0;
            } catch (InvalidArgumentException) {
                throw new BusinessRule("A quantity for \"{$item->name}\" is not a number.");
            }
            if ($q < 0) {
                throw new BusinessRule("The quantity for \"{$item->name}\" cannot be negative.");
            }
            if ($q > $lines[$item->id]['at']) {
                throw new BusinessRule("\"{$item->name}\": only ".Money::qty($lines[$item->id]['at'])." {$item->unit} is at the site. You entered ".Money::qty($q).'.');
            }
            if ($q > 0) {
                $rows[] = ['purchase_order_item_id' => $item->id, 'quantity_milli' => $q];
            }
        }
        if (! $rows) {
            throw new BusinessRule('Enter a quantity to hand over for at least one item.');
        }

        return DB::transaction(function () use ($po, $by, $to, $rows, $note) {
            $h = Handover::create(['number' => Sequence::next('HO'), 'purchase_order_id' => $po->id, 'site_id' => $po->site_id, 'given_by' => $by->id, 'receiver_id' => $to->id, 'note' => trim((string) $note) ?: null]);
            $h->items()->createMany($rows);
            if ($to->id !== $by->id) {
                $to->notify(new SystemNotice("{$by->name} handed goods of {$po->number} over to you. Confirm what you got: {$h->number}.", route('orders.show', $po).'?tab=receipts', 'Purchases'));
            }
            Audit::log('Hand-over', "Handed over {$h->number} to {$to->name}", $po, $po->number, supplierId: $po->supplier_id);

            return $h->fresh();
        });
    }

    public function mayConfirm(Handover $h, User $user): bool
    {
        return $h->status === 'open' && ($user->isAdmin() || $h->receiver_id === $user->id || $this->requisition($h->order)?->requester_id === $user->id);
    }

    public function confirm(Handover $h, User $by): void
    {
        if ($h->status !== 'open') {
            throw new BusinessRule('This hand-over is already closed.');
        }
        if (! $this->mayConfirm($h, $by)) {
            throw new BusinessRule('Only the person who got the goods, the person who asked or an administrator can confirm.');
        }
        $h->update(['status' => 'confirmed', 'confirmed_at' => now()]);
        if ($h->given_by !== $by->id && ($giver = User::find($h->given_by))) {
            $giver->notify(new SystemNotice("{$by->name} confirmed {$h->number} of {$h->order->number}.", route('orders.show', $h->order).'?tab=receipts', 'Purchases'));
        }
        Audit::log('Hand-over', "Confirmed {$h->number}", $h->order, $h->order->number, supplierId: $h->order->supplier_id);
    }

    /** Not right: the goods count as being at the site again, and the keeper is told why. */
    public function sendBack(Handover $h, User $by, ?string $note): void
    {
        if ($h->status !== 'open') {
            throw new BusinessRule('This hand-over is already closed.');
        }
        if (! $this->mayConfirm($h, $by)) {
            throw new BusinessRule('Only the person who got the goods, the person who asked or an administrator can send it back.');
        }
        $note = trim((string) $note);
        if ($note === '') {
            throw new BusinessRule('Write what is missing or damaged, so the keeper knows what to put right.');
        }
        $h->update(['status' => 'returned', 'returned_at' => now(), 'return_note' => mb_substr($note, 0, 200)]);
        if ($h->given_by !== $by->id && ($giver = User::find($h->given_by))) {
            $giver->notify(new SystemNotice("{$by->name} sent {$h->number} of {$h->order->number} back: {$note}", route('orders.show', $h->order).'?tab=receipts', 'Purchases'));
        }
        Audit::log('Hand-over', "Sent {$h->number} back", $h->order, $h->order->number, supplierId: $h->order->supplier_id);
    }

    /**
     * Goods received before hand-overs were kept count as handed over and confirmed: one closed hand-over per order,
     * from the keeper of the site to the person who asked. Returns how many were written.
     */
    public static function settleHistory(int $olderThanDays = 0): int
    {
        $before = now()->subDays($olderThanDays)->toDateString();
        $rows = DB::table('goods_receipt_items as gi')->join('goods_receipts as g', 'g.id', '=', 'gi.goods_receipt_id')->join('purchase_orders as po', 'po.id', '=', 'g.purchase_order_id')
            ->join('purchase_order_items as it', 'it.id', '=', 'gi.purchase_order_item_id')->join('requisitions as r', 'r.rfq_id', '=', 'po.rfq_id')->leftJoin('sites as s', 's.id', '=', 'po.site_id')
            ->where('it.kind', '!=', 'service')->where('gi.accepted_milli', '>', 0)->whereNotIn('po.id', DB::table('handovers')->select('purchase_order_id'))
            ->groupBy('po.id', 'po.site_id', 'po.buyer_id', 's.keeper_id', 'gi.purchase_order_item_id')
            ->selectRaw('po.id as po, po.site_id, po.buyer_id, s.keeper_id, gi.purchase_order_item_id as item, sum(gi.accepted_milli) as q, max(g.received_on) as on_day, min(g.received_by) as by_id, min(r.requester_id) as requester')
            ->havingRaw('max(g.received_on) <= ?', [$before])->orderBy('po.id')->get()->groupBy('po');
        $seq = [];
        $n = 0;
        foreach ($rows as $po => $lines) {
            $first = $lines->first();
            $day = \Illuminate\Support\Carbon::parse($lines->max('on_day'))->setTime(15, 0);
            $year = (int) $day->format('Y');
            $seq[$year] ??= (int) DB::table('sequences')->where('name', 'HO')->where('year', $year)->value('value');
            $id = DB::table('handovers')->insertGetId(['number' => sprintf('HO-%d-%04d', $year, ++$seq[$year]), 'purchase_order_id' => $po, 'site_id' => $first->site_id,
                'given_by' => $first->keeper_id ?: ($first->by_id ?: $first->buyer_id), 'receiver_id' => $first->requester, 'status' => 'confirmed', 'confirmed_at' => $day->copy()->addDay(), 'created_at' => $day, 'updated_at' => $day->copy()->addDay()]);
            DB::table('handover_items')->insert($lines->map(fn ($l) => ['handover_id' => $id, 'purchase_order_item_id' => $l->item, 'quantity_milli' => (int) $l->q, 'created_at' => $day, 'updated_at' => $day])->all());
            $n++;
        }
        foreach ($seq as $year => $value) {
            DB::table('sequences')->updateOrInsert(['name' => 'HO', 'year' => $year], ['value' => $value]);
        }

        return $n;
    }

    /**
     * Orders with goods at a site that are not handed over yet, or handed over and not confirmed yet. Oldest receipt first.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function waiting(User $viewer, ?int $siteId = null, string $search = ''): Collection
    {
        $got = DB::table('goods_receipt_items')->join('goods_receipts', 'goods_receipts.id', '=', 'goods_receipt_items.goods_receipt_id')
            ->groupBy('goods_receipts.purchase_order_id')->selectRaw('goods_receipts.purchase_order_id as po, sum(accepted_milli) as q, min(goods_receipts.received_on) as since');
        $rows = PurchaseOrder::visibleTo($viewer)->whereNotIn('purchase_orders.status', ['draft', 'cancelled'])->whereNotNull('rfq_id')
            ->joinSub($got, 'g', 'g.po', '=', 'purchase_orders.id')->where('g.q', '>', 0)
            ->when($siteId, fn ($q) => $q->where('site_id', $siteId))
            ->select('purchase_orders.*', 'g.q as got_milli', 'g.since as got_since')->with('supplier:id,name', 'site:id,name,keeper_id', 'site.keeper:id,name')->orderBy('g.since')->limit(600)->get();
        if ($rows->isEmpty()) {
            return collect();
        }
        $given = DB::table('handover_items')->join('handovers', 'handovers.id', '=', 'handover_items.handover_id')->whereIn('handovers.purchase_order_id', $rows->pluck('id'))->where('handovers.status', '!=', 'returned')
            ->groupBy('handovers.purchase_order_id', 'handovers.status')->selectRaw('handovers.purchase_order_id as po, handovers.status as st, sum(quantity_milli) as q')->get()->groupBy('po');
        $reqs = Requisition::whereIn('rfq_id', $rows->pluck('rfq_id'))->with('requester:id,name', 'department:id,name')->orderBy('id')->get()->unique('rfq_id')->keyBy('rfq_id');
        $days = (int) (\App\Models\LineRule::where('is_active', true)->where('step', 'handover')->whereNull('company_id')->orderBy('min_cents')->value('days') ?? PurchaseLine::DEFAULTS['handover'][2]);
        $needle = mb_strtolower(trim($search));

        return $rows->map(function (PurchaseOrder $po) use ($given, $reqs, $days) {
            $req = $reqs[$po->rfq_id] ?? null;
            if (! $req) {
                return null;
            }
            $handed = (int) ($given[$po->id] ?? collect())->sum('q');
            $confirmed = (int) ($given[$po->id] ?? collect())->where('st', 'confirmed')->sum('q');
            $got = (int) $po->got_milli;
            if ($handed >= $got && $confirmed >= $handed) {
                return null;
            }
            $since = \Illuminate\Support\Carbon::parse($po->got_since);
            $due = $since->copy()->addDays($days);

            return ['po' => $po, 'req' => $req, 'got' => $got, 'handed' => $handed, 'confirmed' => $confirmed, 'at' => max(0, $got - $handed), 'since' => $since, 'due' => $due,
                'late' => $got > $handed && $due->copy()->endOfDay()->isPast() ? max(1, (int) ceil($due->copy()->endOfDay()->diffInDays(now(), true))) : 0];
        })->filter()->when($needle !== '', fn ($c) => $c->filter(fn ($r) => str_contains(mb_strtolower($r['po']->number.' '.$r['req']->title.' '.$r['req']->requester?->name.' '.$r['req']->department?->name.' '.$r['po']->site?->name), $needle)))->values();
    }
}
