<?php

namespace App\Services;

use App\Exceptions\BusinessRule;
use App\Models\Approval;
use App\Models\ApprovalDelegation;
use App\Models\Department;
use App\Models\Employee;
use App\Models\GoodsReceipt;
use App\Models\Handover;
use App\Models\Invoice;
use App\Models\LineAssignment;
use App\Models\LineRule;
use App\Models\Position;
use App\Models\PurchaseOrder;
use App\Models\Requisition;
use App\Models\RequisitionApproval;
use App\Models\Rfq;
use App\Models\Site;
use App\Models\User;
use App\Notifications\SystemNotice;
use App\Support\Audit;
use App\Support\Money;
use App\Support\Perm;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * The line of one purchase, from the request to the payment: for every step who does it, who checks it,
 * whether it is done, and for the step that is open now, since when it waits and when it is due.
 * Nothing is stored about the state: it is read from the documents. Only the rules and the hand-overs are stored.
 */
class PurchaseLine
{
    public const STEPS = ['request' => 'Request', 'need' => 'Approval of the need', 'sourcing' => 'Sourcing', 'award' => 'Award', 'order' => 'Order',
        'delivery' => 'Delivery', 'receipt' => 'Receipt and inspection', 'handover' => 'Hand-over', 'confirm' => 'Confirmation', 'invoice' => 'Invoice', 'payment' => 'Payment'];

    /** Steps that run beside the others: the goods are handed over while finance checks the invoice. */
    public const SIDE = ['handover', 'confirm'];

    public const ACTORS = ['requester' => 'The person who asked', 'head' => 'Head of the department', 'company_head' => 'Head of the company', 'group_head' => 'Head of the holding', 'buyer' => 'The buyer of the document', 'keeper' => 'Keeper of the receiving site',
        'receiver' => 'The person who gets the goods', 'supplier' => 'The supplier', 'chain' => 'The approval chain', 'position' => 'Everybody in a position', 'user' => 'One person'];

    /** step => [who does it, who checks it, days allowed]. Used when no rule is kept for a step. */
    public const DEFAULTS = ['request' => ['requester', null, null], 'need' => ['chain', null, 2], 'sourcing' => ['buyer', null, 7], 'award' => ['buyer', null, 2], 'order' => ['buyer', 'chain', 1],
        'delivery' => ['supplier', 'buyer', null], 'receipt' => ['keeper', 'requester', 1], 'handover' => ['keeper', 'requester', 2], 'confirm' => ['receiver', null, 2], 'invoice' => ['buyer', 'chain', 5], 'payment' => ['buyer', null, 5]];

    /** A stage of the document flow and the step whose person is shown under it. */
    public const STAGES = ['Requisition' => 'request', 'Request for quotation' => 'sourcing', 'Quotations' => 'award', 'Purchase order' => 'order', 'Receipt' => 'receipt', 'Hand-over' => 'handover', 'Invoice' => 'invoice', 'Payment' => 'payment'];

    private ?Collection $rules = null;

    private ?Collection $standins = null;

    private array $users = [];

    private ?Collection $hands = null;

    private array $memo = [];

    /* ---------- reading ---------- */

    /** The line of the purchase this document belongs to, or null for a document outside a purchase. */
    /**
     * The document whose steps stand behind another page of the same purchase: an invoice shows the steps of its order,
     * a contract those of the order or the request it came from. Null when the viewer cannot see that document or there is none.
     *
     * @return array{0: string, 1: int}|null type and id, as the steps card and the glance row take them
     */
    public static function behind(Model $doc, \App\Models\User $viewer): ?array
    {
        if (! $viewer->isSourcing()) {
            return null;
        }
        if ($doc instanceof Invoice) {
            return PurchaseOrder::visibleTo($viewer)->whereKey($doc->purchase_order_id)->exists() ? ['purchase_order', (int) $doc->purchase_order_id] : null;
        }
        if ($doc instanceof \App\Models\Contract) {
            if ($doc->purchase_order_id && PurchaseOrder::visibleTo($viewer)->whereKey($doc->purchase_order_id)->exists()) {
                return ['purchase_order', (int) $doc->purchase_order_id];
            }
            if ($doc->rfq_id && Rfq::visibleTo($viewer)->whereKey($doc->rfq_id)->exists()) {
                return ['rfq', (int) $doc->rfq_id];
            }
        }

        return null;
    }

    public function forDoc(Model $doc): ?array
    {
        if ($doc instanceof Invoice) {
            $doc = PurchaseOrder::find($doc->purchase_order_id);
        }
        if ($doc instanceof \App\Models\Contract) {
            $doc = $doc->purchase_order_id ? PurchaseOrder::find($doc->purchase_order_id) : ($doc->rfq_id ? Rfq::find($doc->rfq_id) : null);
        }
        $chains = match (true) {
            $doc instanceof Requisition => $this->chains(collect([$doc]), collect(), collect()),
            $doc instanceof Rfq => $this->chains(Requisition::where('rfq_id', $doc->id)->orderBy('id')->limit(1)->get(), collect([$doc]), collect()),
            $doc instanceof PurchaseOrder => $this->chains(collect(), collect(), collect([$doc])),
            default => [],
        };

        return $chains ? $this->line(array_values($chains)[0]) : null;
    }

    /**
     * @param  Collection<int, Requisition>  $reqs
     * @return array<int, array<string, mixed>> requisition id => line
     */
    public function forRequisitions(Collection $reqs): array
    {
        $out = [];
        foreach ($this->chains($reqs, collect(), collect()) as $chain) {
            $out[$chain['req']->id] = $this->line($chain);
        }

        return $out;
    }

    /** Every open purchase whose open step waits for this person, oldest first. */
    public function work(User $user): Collection
    {
        $reqs = Requisition::whereIn('status', ['draft', 'pending', 'approved', 'converted'])->orderByDesc('id')->limit(1500)->get();
        $rfqs = Rfq::whereNotIn('status', ['cancelled'])->whereNotIn('id', $reqs->pluck('rfq_id')->filter())->orderByDesc('id')->limit(1500)->get();
        $orders = PurchaseOrder::whereNull('rfq_id')->whereNotIn('status', ['cancelled'])->orderByDesc('id')->limit(1500)->get();

        // A person can hold a step beside the main one (a hand-over, a confirmation): the row shows the step that is theirs.
        return collect($this->chains($reqs, $rfqs, $orders))->map(fn ($c) => $this->line($c))->map(function ($l) use ($user) {
            $mine = collect([$l['now']])->concat($l['also'])->filter()->first(fn ($s) => $this->holds($s, $user));

            return $mine ? array_merge($l, ['now' => $mine]) : null;
        })->filter()->sortBy(fn ($l) => $l['now']['since']?->timestamp ?? PHP_INT_MAX)->values();
    }

    /** Is an open step of this line with this person? A step the supplier holds goes to its follower once it is late. */
    public function waitsFor(array $line, User $user): bool
    {
        return collect([$line['now']])->concat($line['also'] ?? [])->filter()->contains(fn ($s) => $this->holds($s, $user));
    }

    private function holds(array $now, User $user): bool
    {
        $mine = fn (?array $p) => $p !== null && (in_array($user->id, $p['ids'], true)
            || (($p['role'] ?? null) && ($user->isAdmin() || $user->role === $p['role']) && $user->allowed($p['module'] ?? 'requisitions', 'A') && ($p['not'] ?? null) !== $user->id));

        return $mine($now['doer']) || ($now['doer']['kind'] === 'supplier' && $now['late'] && $mine($now['checker']));
    }

    /* ---------- the chain of documents ---------- */

    /** @return array<string, array<string, mixed>> */
    private function chains(Collection $reqs, Collection $rfqs, Collection $orders): array
    {
        $perOrder = $orders->isNotEmpty() && $reqs->isEmpty() && $rfqs->isEmpty() && $orders->count() === 1;
        $rfqIds = $reqs->pluck('rfq_id')->merge($orders->pluck('rfq_id'))->filter()->unique()->diff($rfqs->pluck('id'));
        $allRfqs = $rfqs->concat($rfqIds->isEmpty() ? [] : Rfq::whereIn('id', $rfqIds)->get())->keyBy('id');
        if ($perOrder && ($first = $orders->first()) && $first->rfq_id) {
            $reqs = Requisition::where('rfq_id', $first->rfq_id)->orderBy('id')->limit(1)->get();
        }
        $allOrders = $perOrder ? $orders : $orders->concat($allRfqs->isEmpty() ? [] : PurchaseOrder::whereIn('rfq_id', $allRfqs->keys())->whereNotIn('id', $orders->pluck('id'))->get());
        $allOrders = \Illuminate\Database\Eloquent\Collection::make($allOrders->where('status', '!=', 'cancelled')->values()->all())->load('supplier:id,name');
        $orderIds = $allOrders->pluck('id');
        $received = $orderIds->isEmpty() ? collect() : GoodsReceipt::whereIn('purchase_order_id', $orderIds)->selectRaw('purchase_order_id, min(created_at) as first_at')->groupBy('purchase_order_id')->pluck('first_at', 'purchase_order_id');
        $invoices = $orderIds->isEmpty() ? collect() : Invoice::whereIn('purchase_order_id', $orderIds)->where('status', '!=', 'rejected')->get()->groupBy('purchase_order_id');
        $asked = $reqs->isEmpty() ? collect() : RequisitionApproval::whereIn('requisition_id', $reqs->pluck('id'))->whereIn('status', ['pending', 'approved'])->orderBy('step')->get();
        $pending = $asked->where('status', 'pending')->groupBy('requisition_id');
        $agreed = $asked->where('status', 'approved')->groupBy('requisition_id');
        $waiting = Approval::where('status', 'pending')->where(fn ($w) => $w->where(fn ($x) => $x->where('subject_type', 'purchase_order')->whereIn('subject_id', $orderIds))
            ->orWhere(fn ($x) => $x->where('subject_type', 'invoice')->whereIn('subject_id', $invoices->flatten()->pluck('id'))))->orderBy('step')->get();
        $byRfq = $allOrders->whereNotNull('rfq_id')->groupBy('rfq_id');
        // What was received as goods, and what of it was handed over to the people who asked.
        $got = $orderIds->isEmpty() ? collect() : \Illuminate\Support\Facades\DB::table('goods_receipt_items')->join('goods_receipts', 'goods_receipts.id', '=', 'goods_receipt_items.goods_receipt_id')
            ->whereIn('goods_receipts.purchase_order_id', $orderIds)->groupBy('goods_receipts.purchase_order_id')->selectRaw('goods_receipts.purchase_order_id as po, sum(accepted_milli) as q')->pluck('q', 'po');
        $handovers = $got->isEmpty() ? collect() : Handover::whereIn('purchase_order_id', $got->keys())->where('status', '!=', 'returned')->withSum('items as milli', 'quantity_milli')->orderBy('id')->get()->groupBy('purchase_order_id');
        $goods = $orderIds->isEmpty() ? collect() : \App\Models\PurchaseOrderItem::whereIn('purchase_order_id', $orderIds)->where('kind', '!=', 'service')->distinct()->pluck('purchase_order_id')->flip();
        $this->users($reqs->pluck('requester_id')->merge($allRfqs->pluck('buyer_id'))->merge($allOrders->pluck('buyer_id'))->merge($asked->pluck('approver_id'))->all());

        $chains = [];
        $make = function (string $key, ?Requisition $req, ?Rfq $rfq, Collection $os) use (&$chains, $received, $invoices, $pending, $agreed, $waiting, $got, $handovers, $goods) {
            $inv = $os->flatMap(fn ($o) => $invoices[$o->id] ?? []);
            $chains[$key] = ['key' => $key, 'req' => $req, 'rfq' => $rfq, 'orders' => $os, 'received' => $received->only($os->pluck('id')->all()), 'invoices' => $inv,
                'got' => (int) $os->sum(fn ($o) => (int) ($got[$o->id] ?? 0)), 'handovers' => $os->flatMap(fn ($o) => $handovers[$o->id] ?? [])->values(), 'goods' => $os->contains(fn ($o) => isset($goods[$o->id])),
                'need' => $req ? ($pending[$req->id] ?? collect())->first() : null, 'agreed' => $req ? ($agreed[$req->id] ?? collect())->last() : null,
                'approvals' => $waiting->filter(fn ($a) => ($a->subject_type === 'purchase_order' && $os->contains('id', $a->subject_id)) || ($a->subject_type === 'invoice' && $inv->contains('id', $a->subject_id)))->values()];
        };
        $used = [];
        foreach ($reqs as $req) {
            $rfq = $req->rfq_id ? $allRfqs->get($req->rfq_id) : null;
            $make('requisition:'.$req->id, $req, $rfq, $perOrder ? $allOrders : ($rfq ? ($byRfq[$rfq->id] ?? collect()) : collect()));
            $used[$req->rfq_id ?? 0] = true;
        }
        foreach ($rfqs as $rfq) {
            if (! isset($used[$rfq->id])) {
                $make('rfq:'.$rfq->id, null, $rfq, $byRfq[$rfq->id] ?? collect());
            }
        }
        foreach ($orders as $o) {
            if ($o->status !== 'cancelled' && ($reqs->isEmpty() || ! $perOrder) && (! $o->rfq_id || $perOrder)) {
                // An order page shows its own order only, on the line of the request it came from.
                $rfq = $o->rfq_id ? $allRfqs->get($o->rfq_id) : null;
                $make($rfq ? 'rfq:'.$rfq->id : 'purchase_order:'.$o->id, null, $rfq, $allOrders->where('id', $o->id)->values());
            }
        }

        return $chains;
    }

    /** @return array{key:string,steps:array<int,array<string,mixed>>,now:?array<string,mixed>,closed:bool,doc:array<string,mixed>} */
    private function line(array $c): array
    {
        /** @var ?Requisition $req */
        $req = $c['req'];
        /** @var ?Rfq $rfq */
        $rfq = $c['rfq'];
        /** @var Collection<int, PurchaseOrder> $orders */
        $orders = $c['orders'];
        $invoices = $c['invoices'];
        $closed = ($req && in_array($req->status, ['rejected', 'cancelled'], true)) || ($rfq && $rfq->status === 'cancelled');
        $at = fn ($v) => $v ? Carbon::parse($v) : null;
        $max = fn (Collection $items, string $col) => $at($items->max($col));

        $issued = $orders->where('status', '!=', 'draft');
        $open = $orders->whereIn('status', ['issued', 'acknowledged', 'in_transit']);
        $partial = $open->filter(fn ($o) => isset($c['received'][$o->id]));
        $delivered = $orders->isNotEmpty() && $orders->every(fn ($o) => in_array($o->status, ['delivered', 'invoiced'], true));
        $billed = $delivered && $invoices->isNotEmpty() && $invoices->every(fn ($i) => in_array($i->status, ['approved', 'paid'], true));

        // step => [done, when it was done, left out]
        $s = [];
        if ($req) {
            $s['request'] = [$req->status !== 'draft', $req->submitted_at, false];
            $s['need'] = [in_array($req->status, ['approved', 'converted'], true), $req->decided_at, false];
        }
        $direct = ! $rfq && $orders->isNotEmpty();
        $s['sourcing'] = [(bool) $rfq && in_array($rfq->status, ['closed', 'awarded'], true), $at($rfq?->closed_at ?? $rfq?->awarded_at), $direct];
        $s['award'] = [(bool) $rfq && $rfq->status === 'awarded', $at($rfq?->awarded_at), $direct];
        $s['order'] = [$orders->isNotEmpty() && $issued->count() === $orders->count(), $max($issued, 'issued_at'), false];
        $s['delivery'] = [$delivered || ($open->isNotEmpty() && $partial->count() === $open->count() && $issued->count() === $orders->count()), $max($orders, 'delivered_at') ?? $at($c['received']->max()), false];
        $s['receipt'] = [$delivered, $max($orders, 'delivered_at'), false];
        // The goods go on to the person who asked. An order without a request, or of services only, has nobody to hand over to.
        $ho = $c['handovers'];
        $handed = (int) $ho->sum('milli');
        $waitsHo = $ho->where('status', 'open');
        $allHanded = $delivered && $c['got'] > 0 && $handed >= $c['got'];
        $noGoods = ! $req || ($orders->isNotEmpty() && ! $c['goods']);
        $s['handover'] = [$allHanded, $ho->max('created_at'), $noGoods];
        $s['confirm'] = [$allHanded && $waitsHo->isEmpty(), $ho->max('confirmed_at'), $noGoods];
        $s['invoice'] = [$billed, $max($invoices, 'decided_at'), false];
        $s['payment'] = [$billed && $invoices->every(fn ($i) => $i->status === 'paid'), $max($invoices, 'paid_at'), false];

        $ctx = ['c' => $c, 'company' => $req?->company_id ?? $rfq?->company_id ?? $orders->first()?->company_id, 'category' => $req?->category_id ?? $rfq?->category_id,
            'amount' => (int) ($orders->sum('total_cents') ?: ($req?->total_cents ?: ($rfq?->budget_cents ?? 0))), 'anchor' => explode(':', $c['key'])];
        $this->hands ??= LineAssignment::with('user:id,name,role,position')->get()->groupBy(fn ($a) => $a->subject_type.':'.$a->subject_id);
        $hand = ($this->hands[$c['key']] ?? collect())->keyBy('step');

        $steps = [];
        $now = null;
        $also = [];
        $prev = $at($req?->created_at ?? $rfq?->created_at ?? $orders->min('created_at'));
        foreach ($s as $key => [$done, $when, $skip]) {
            if ($skip) {
                continue;
            }
            $rule = $this->rule($key, $ctx);
            $side = in_array($key, self::SIDE, true);
            $state = $closed ? ($done ? 'done' : 'todo') : ($now ? 'todo' : ($done ? 'done' : 'now'));
            if ($side) {
                // Open as soon as there is something to hand over or to confirm, whatever the other steps do.
                $state = $done ? 'done' : (! $closed && ($key === 'handover' ? $c['got'] > $handed : $waitsHo->isNotEmpty()) ? 'now' : 'todo');
            }
            $step = ['key' => $key, 'label' => self::STEPS[$key], 'state' => $state, 'given' => isset($hand[$key]),
                'doer' => isset($hand[$key]) ? $this->person($hand[$key]->user, 'Given by hand') : $this->party($rule[0], $rule[3], $key, $ctx),
                'checker' => $rule[1] ? $this->party($rule[1], $rule[4], $key, $ctx, true) : null,
                'allowed' => $rule[2], 'done_at' => $state === 'done' ? $at($when) : null, 'since' => null, 'due' => null, 'late' => false, 'days' => 0];
            // While an order or an invoice is with its approvers, the step is theirs.
            if ($state === 'now' && ! $step['given'] && in_array($key, ['order', 'invoice'], true) && $c['approvals']->contains('subject_type', $key === 'invoice' ? 'invoice' : 'purchase_order')) {
                $step['doer'] = $this->party('chain', null, $key, $ctx);
                $step['checker'] = null;
            }
            if ($side) {
                $step['part'] = $key === 'handover' ? [$handed, $c['got']] : [(int) $ho->where('status', 'confirmed')->sum('milli'), $handed];
            }
            if ($state === 'now') {
                $from = $side ? ($key === 'handover' ? $at($c['received']->min()) : $at($waitsHo->min('created_at'))) : $prev;
                $prevMain = $prev;
                $prev = $from;
                $step['since'] = $prev;
                $due = $key === 'delivery' ? $at($open->min('expected_at')) : ($rule[2] && $prev ? $prev->copy()->addDays($rule[2]) : null);
                $step['due'] = $due;
                $step['late'] = $due !== null && $due->copy()->endOfDay()->isPast();
                $step['days'] = $step['late']
                    ? max(1, (int) ceil($due->copy()->endOfDay()->diffInDays(now(), true)))
                    : (int) floor(($prev ?? now())->diffInDays(now(), true));
                $prev = $prevMain;
                if ($side) {
                    $also[] = $step;
                } else {
                    $now = $step;
                }
            }
            if ($state === 'done' && $when && ! $side) {
                $prev = $at($when);
            }
            $steps[] = $step;
        }
        $head = $req ?? $rfq ?? $orders->first();

        return ['key' => $c['key'], 'steps' => $steps, 'now' => $now, 'also' => $also, 'closed' => $closed, 'goods' => ['got' => $c['got'], 'handed' => $handed, 'confirmed' => (int) $ho->where('status', 'confirmed')->sum('milli')],
            'doc' => ['number' => $head->number, 'title' => (string) ($req?->title ?? $rfq?->title ?? $orders->first()?->supplier?->name), 'kind' => $req ? 'Requisition' : ($rfq ? 'Request for quotation' : 'Purchase order'),
                'url' => $req ? route('requisitions.show', ['number' => $req->number]) : ($rfq ? route('rfqs.show', $rfq) : route('orders.show', $head)),
                'amount' => $ctx['amount'] ? Money::format($ctx['amount'], $head->currency ?: 'AZN') : null, 'department' => $req?->department_id, 'company' => $ctx['company'] ?? null]];
    }

    /* ---------- who ---------- */

    /** @return array{0:string,1:?string,2:?int,3:?int,4:?int} doer, checker, days, doer id, checker id */
    private function rule(string $step, array $ctx): array
    {
        $this->rules ??= LineRule::where('is_active', true)->get();
        $fit = $this->rules->filter(fn (LineRule $r) => $r->step === $step && ($r->company_id === null || $r->company_id === $ctx['company'])
            && ($r->category_id === null || $r->category_id === $ctx['category']) && $r->min_cents <= $ctx['amount'])
            ->sortByDesc(fn (LineRule $r) => [$r->category_id !== null, $r->company_id !== null, $r->min_cents])->first();

        return $fit ? [$fit->doer, $fit->checker, $fit->days, $fit->doer_id, $fit->checker_id] : [self::DEFAULTS[$step][0], self::DEFAULTS[$step][1], self::DEFAULTS[$step][2], null, null];
    }

    /** @return array{label:string,sub:string,ids:array<int,int>,kind:string} */
    private function party(string $actor, ?int $id, string $step, array $ctx, bool $checks = false): array
    {
        $c = $ctx['c'];
        $order = $c['orders']->first();
        $group = fn (string $label, string $sub = '', array $more = []) => ['label' => $label, 'sub' => $sub, 'ids' => [], 'kind' => 'group'] + $more;
        $buyer = fn () => in_array($step, ['sourcing', 'award'], true) ? ($c['rfq']?->buyer_id ?? $order?->buyer_id) : ($order?->buyer_id ?? $c['rfq']?->buyer_id);

        switch ($actor) {
            case 'requester':
                $u = $this->user($c['req']?->requester_id ?? $buyer());

                return $u ? $this->person($u, $c['req'] ? 'Requester' : 'Buyer') : $group('The person who asked');
            case 'head':
                $dep = ($did = $c['req']?->department_id) ? ($this->memo['d'.$did] ??= Department::with('head:id,user_id,name')->find($did)) : null;
                $u = $this->user($dep?->head?->user_id);

                return $u ? $this->person($u, 'Head of the department') : $group('Head of the department', $dep ? 'The department has no head' : 'No department on the request', ['open' => 'structure']);
            case 'company_head':
            case 'group_head':
                $unit = $actor === 'group_head' ? ($this->memo['g'] ??= \App\Models\Company::where('is_group', true)->with('head:id,user_id,name')->first() ?? false)
                    : ($ctx['company'] ? ($this->memo['c'.$ctx['company']] ??= \App\Models\Company::with('head:id,user_id,name')->find($ctx['company']) ?? false) : null);
                $u = $unit ? $this->user($unit->head?->user_id) : null;
                $title = self::ACTORS[$actor];

                return $u ? $this->person($u, $title) : $group($title, $unit && $unit->head ? 'The head has no account' : 'No head chosen', ['open' => 'structure']);
            case 'buyer':
                $u = $this->user($buyer());

                return $u ? $this->person($u, 'Buyer') : $group('Procurement', 'No buyer yet');
            case 'keeper':
                $site = ($sid = $order?->site_id ?? $c['rfq']?->site_id ?? $c['req']?->site_id) ? ($this->memo['s'.$sid] ??= Site::find($sid)) : null;
                $u = $this->user($site?->keeper_id);

                return $u ? $this->person($u, 'Keeper of the site') : (($b = $this->user($buyer())) ? $this->person($b, $site ? 'Buyer; the site has no keeper' : 'Buyer') : $group('Keeper of the receiving site'));
            case 'receiver':
                $u = $this->user($c['handovers']->where('status', 'open')->first()?->receiver_id ?? $c['req']?->requester_id);

                return $u ? $this->person($u, 'Gets the goods') : $group('The person who gets the goods');
            case 'supplier':
                $names = $c['orders']->map(fn ($o) => $o->supplier?->name)->filter()->unique()->values();

                return ['label' => $names->isEmpty() ? 'The supplier' : ($names->count() === 1 ? $names[0] : $names->count().' suppliers'), 'sub' => 'Supplier', 'ids' => [], 'kind' => 'supplier',
                    'supplier' => $names->count() === 1 ? $c['orders']->first()?->supplier_id : null];
            case 'chain':
                if ($step === 'need' && ! $c['need'] && $c['agreed'] && ($u = $this->user($c['agreed']->approver_id))) {
                    return $this->person($u, 'Approved it');
                }
                if ($step === 'need' && $c['need']) {
                    return $group($c['need']->label, \App\Models\ApprovalRule::ROLES[$c['need']->role] ?? (Perm::ROLES[$c['need']->role] ?? $c['need']->role), ['role' => $c['need']->role, 'module' => 'requisitions', 'not' => $c['req']?->requester_id, 'open' => 'rules']);
                }
                $a = $c['approvals']->first(fn ($a) => $a->subject_type === ($step === 'invoice' ? 'invoice' : 'purchase_order'));

                // Orders and invoices that wait for approval are listed among the approvals, so they carry no role here.
                return $a && in_array($step, ['order', 'invoice'], true)
                    ? $group($a->label, \App\Models\ApprovalRule::ROLES[$a->role] ?? $a->role, ['open' => 'rules', 'chain' => true])
                    : $group('The approval chain', $checks ? 'When the amount needs it' : 'By the amount', ['open' => 'rules']);
            case 'position':
                $pos = $id ? ($this->memo['p'.$id] ??= Position::find($id)) : null;
                // The holders of the position in the company of the purchase; when it has none, the holders anywhere.
                $ids = $pos ? ($this->memo['pe'.$id.'-'.$ctx['company']] ??= (function () use ($pos, $ctx) {
                    $all = Employee::where('position_id', $pos->id)->where('status', '!=', 'left')->whereNotNull('user_id');
                    $own = $ctx['company'] ? (clone $all)->whereIn('department_id', Department::where('company_id', $ctx['company'])->select('id'))->pluck('user_id')->all() : [];

                    return $own ?: $all->pluck('user_id')->all();
                })()) : [];
                if (count($ids) === 1 && ($u = $this->user($ids[0]))) {
                    return ['who' => $pos->name, 'sub' => ''] + $this->person($u, '');
                }

                return ['label' => $pos?->name ?? 'A position', 'sub' => count($ids) ? count($ids).' people' : 'Nobody holds this position', 'ids' => $this->withStandins(array_map('intval', $ids)), 'kind' => 'group', 'open' => 'positions'];
            default:
                $u = $this->user($id);

                return $u ? $this->person($u, $u->roleLabel()) : $group('Nobody chosen');
        }
    }

    private function person(User $u, string $sub): array
    {
        $ids = $this->withStandins([$u->id]);
        $stand = count($ids) > 1 ? $this->user($ids[1]) : null;

        return ['label' => $u->name, 'sub' => $stand ? 'Away. Stand-in:' : $sub, 'who' => $stand?->name, 'ids' => $ids, 'kind' => 'user', 'uid' => $u->id];
    }

    /** @param array<int, int> $ids */
    private function withStandins(array $ids): array
    {
        $this->standins ??= ApprovalDelegation::current()->get(['user_id', 'delegate_id']);
        $more = $this->standins->whereIn('user_id', $ids)->pluck('delegate_id')->all();
        $this->users($more);

        return array_values(array_unique(array_merge($ids, array_map('intval', $more))));
    }

    /** @param array<int, mixed> $ids */
    private function users(array $ids): void
    {
        $need = array_diff(array_filter(array_map('intval', $ids)), array_keys($this->users));
        if ($need) {
            foreach (User::whereIn('id', $need)->get(['id', 'name', 'role', 'position', 'status']) as $u) {
                $this->users[$u->id] = $u;
            }
        }
    }

    private function user(?int $id): ?User
    {
        if (! $id) {
            return null;
        }
        $this->users([$id]);

        return $this->users[$id] ?? null;
    }

    /**
     * The page a party opens for this viewer: the person in Workforce, else the account, else a chat with them;
     * the supplier's page; or the page where a group is set. Null when the viewer may open none of them.
     */
    public static function link(array $party, ?User $viewer): ?string
    {
        if (! $viewer || ! $viewer->isSourcing()) {
            return null;
        }
        if (($party['kind'] ?? '') === 'supplier') {
            return ! empty($party['supplier']) && $viewer->allowed('suppliers', 'V') ? route('suppliers.show', $party['supplier']) : null;
        }
        if ($uid = $party['uid'] ?? null) {
            if ($viewer->allowed('users', 'V')) {
                // Looked up once per request: a page shows the same few people many times.
                $known = request()->attributes->get('pw-employees', []);
                if (! array_key_exists($uid, $known)) {
                    $known[$uid] = Employee::where('user_id', $uid)->value('id') ?? 0;
                    request()->attributes->set('pw-employees', $known);
                }

                return $known[$uid] ? route('hcm.show', $known[$uid]) : route('users.show', $uid);
            }

            return $uid !== $viewer->id && app(MessageService::class)->mayOpen($viewer) ? route('messages.with', $uid) : null;
        }

        return match ($party['open'] ?? null) {
            'rules' => route('approvals.index', ['tab' => 'rules']),
            'positions' => $viewer->allowed('users', 'V') ? route('hcm.positions') : null,
            'structure' => $viewer->allowed('users', 'V') ? route('hcm.structure') : null,
            default => null,
        };
    }

    /* ---------- acting on one purchase ---------- */

    /** May this person hand a step of the line to somebody, or remind its holder? */
    public function mayDirect(array $line, User $user): bool
    {
        return $user->isAdmin() || collect($line['steps'])->contains(fn ($s) => in_array($user->id, $s['doer']['ids'], true) || in_array($user->id, $s['checker']['ids'] ?? [], true));
    }

    public function assign(Model $doc, string $step, int $userId, User $by, ?string $note = null): void
    {
        $line = $this->forDoc($doc);
        $found = $line ? collect($line['steps'])->firstWhere('key', $step) : null;
        if (! $found || $line['closed'] || $found['state'] === 'done') {
            throw new BusinessRule('Only a step that is not done yet can be given to somebody.');
        }
        if (! $this->mayDirect($line, $by)) {
            throw new BusinessRule('Only an administrator or a person on this purchase can give a step to somebody.');
        }
        $to = User::where('status', 'active')->where('role', 'buyer')->find($userId);
        if (! $to) {
            throw new BusinessRule('Choose an active colleague.');
        }
        // Only somebody whose role does this job, in the company that buys or in the holding.
        if (! app(PeoplePicker::class)->fits($to, PeoplePicker::job($step, $found), $line['doc']['company'])) {
            throw new BusinessRule($to->name.' cannot be given this step: it is not a job of their role in this company.');
        }
        [$type, $id] = explode(':', $line['key']);
        $this->hands = null;
        LineAssignment::updateOrCreate(['subject_type' => $type, 'subject_id' => (int) $id, 'step' => $step], ['user_id' => $to->id, 'assigned_by' => $by->id, 'note' => trim((string) $note) ?: null]);
        if ($to->id !== $by->id) {
            $to->notify(new SystemNotice("{$by->name} gave you a step of {$line['doc']['number']}: ".self::STEPS[$step].'.', $line['doc']['url'], 'Purchases'));
        }
        Audit::log('Purchase line', 'Gave a step to '.$to->name, $doc, $line['doc']['number'].': '.self::STEPS[$step]);
    }

    /** The rule decides again who does the step. */
    public function release(Model $doc, string $step, User $by): void
    {
        $line = $this->forDoc($doc);
        if (! $line || ! $this->mayDirect($line, $by)) {
            throw new BusinessRule('Only an administrator or a person on this purchase can change who does a step.');
        }
        [$type, $id] = explode(':', $line['key']);
        LineAssignment::where('subject_type', $type)->where('subject_id', (int) $id)->where('step', $step)->delete();
        $this->hands = null;
        Audit::log('Purchase line', 'Step goes by the rule again', $doc, $line['doc']['number'].': '.self::STEPS[$step]);
    }

    /** Tell whoever holds the open step that it waits. Returns how many people were told. */
    public function remind(Model $doc, User $by): int
    {
        $line = $this->forDoc($doc);
        $now = $line['now'] ?? null;
        if (! $now) {
            throw new BusinessRule('No step of this purchase is waiting.');
        }
        $party = $now['doer']['ids'] ? $now['doer'] : ($now['checker'] ?? $now['doer']);
        $people = User::whereIn('id', $party['ids'])->where('status', 'active')->where('id', '!=', $by->id)->get();
        if ($people->isEmpty()) {
            throw new BusinessRule('This step is not with a colleague who can be reminded.');
        }
        foreach ($people as $p) {
            $p->notify(new SystemNotice("{$by->name} reminds you: {$line['doc']['number']} waits for you at the step {$now['label']}.", $line['doc']['url'], 'Purchases'));
        }
        Audit::log('Purchase line', 'Reminded '.$people->pluck('name')->implode(', '), $doc, $line['doc']['number'].': '.$now['label']);

        return $people->count();
    }

    /* ---------- the rules ---------- */

    /**
     * What applies in one company (or, without one, the rule for every company), step by step.
     *
     * @return array<int, array<string, mixed>>
     */
    public function table(?int $companyId): array
    {
        $all = LineRule::with('category:id,name')->orderBy('min_cents')->orderBy('id')->get();
        $positions = Position::pluck('name', 'id');
        $people = User::whereIn('id', $all->pluck('doer_id')->merge($all->pluck('checker_id'))->filter())->pluck('name', 'id');
        $name = fn (?string $actor, ?int $id) => match ($actor) {
            null => null,
            'position' => $positions[$id] ?? 'A position',
            'user' => $people[$id] ?? 'Nobody chosen',
            default => self::ACTORS[$actor],
        };
        $rows = [];
        foreach (self::STEPS as $step => $label) {
            $own = $all->where('step', $step)->filter(fn ($r) => $companyId !== null && $r->company_id === $companyId);
            $general = $all->where('step', $step)->whereNull('company_id');
            // A company's own line for the same amount and category takes the place of the general one.
            $shown = $general->reject(fn ($g) => $own->contains(fn ($o) => $o->min_cents === $g->min_cents && $o->category_id === $g->category_id))->concat($own)->sortBy('min_cents')->values();
            if ($shown->isEmpty()) {
                $rows[] = ['step' => $step, 'label' => $label, 'id' => null, 'own' => false, 'active' => true, 'doer' => self::ACTORS[self::DEFAULTS[$step][0]], 'doer_kind' => self::DEFAULTS[$step][0],
                    'checker' => self::DEFAULTS[$step][1] ? self::ACTORS[self::DEFAULTS[$step][1]] : null, 'min' => 0, 'days' => self::DEFAULTS[$step][2], 'category' => null];
            }
            foreach ($shown as $r) {
                $rows[] = ['step' => $step, 'label' => $label, 'id' => $r->id, 'own' => $r->company_id !== null, 'active' => $r->is_active, 'doer' => $name($r->doer, $r->doer_id), 'doer_kind' => $r->doer,
                    'checker' => $name($r->checker, $r->checker_id), 'min' => $r->min_cents, 'days' => $r->days, 'category' => $r->category?->name];
            }
        }

        return $rows;
    }

    public function saveRule(User $by, array $data, ?LineRule $rule = null): LineRule
    {
        if (! $by->isAdmin()) {
            throw new BusinessRule('Only an administrator sets who does what.');
        }
        $step = (string) ($data['step'] ?? '');
        if (! isset(self::STEPS[$step])) {
            throw new BusinessRule('Choose the step.');
        }
        $pick = function (string $key, bool $required) use ($data) {
            $actor = (string) ($data[$key] ?? '');
            if ($actor === '') {
                if ($required) {
                    throw new BusinessRule('Choose who does the step.');
                }

                return [null, null];
            }
            if (! isset(self::ACTORS[$actor])) {
                throw new BusinessRule('Choose who does the step.');
            }
            $id = (int) ($data[$key.'_id'] ?? 0) ?: null;
            if ($actor === 'position' && ! ($id && Position::whereKey($id)->exists())) {
                throw new BusinessRule('Choose the position.');
            }
            if ($actor === 'user' && ! ($id && User::whereKey($id)->where('status', 'active')->whereIn('role', ['admin', 'buyer', 'market_worker'])->exists())) {
                throw new BusinessRule('Choose an active colleague.');
            }

            return [$actor, in_array($actor, ['position', 'user'], true) ? $id : null];
        };
        [$doer, $doerId] = $pick('doer', true);
        [$checker, $checkerId] = $pick('checker', false);
        try {
            $min = Money::parse($data['min'] ?? null) ?? 0;
        } catch (\InvalidArgumentException) {
            throw new BusinessRule('The amount is not a number.');
        }
        $days = trim((string) ($data['days'] ?? ''));
        if ($days !== '' && (! ctype_digit($days) || (int) $days < 1 || (int) $days > 365)) {
            throw new BusinessRule('The time allowed is a number of days from 1 to 365.');
        }
        $company = (int) ($data['company_id'] ?? 0) ?: null;
        if ($company && ! \App\Models\Company::whereKey($company)->exists()) {
            throw new BusinessRule('Choose the company.');
        }
        $attrs = ['company_id' => $company, 'step' => $step, 'category_id' => (int) ($data['category_id'] ?? 0) ?: null, 'min_cents' => max(0, $min), 'doer' => $doer, 'doer_id' => $doerId,
            'checker' => $checker, 'checker_id' => $checkerId, 'days' => $days === '' ? null : (int) $days];
        // One line per step, company, category and amount: saving the same again changes that line.
        $rule ??= LineRule::where('step', $step)->where('company_id', $company)->where('category_id', $attrs['category_id'])->where('min_cents', $attrs['min_cents'])->first();
        $rule ? $rule->update($attrs + ['is_active' => true]) : ($rule = LineRule::create($attrs));
        $this->rules = null;
        Audit::log('Purchase line', 'Saved who does what', null, self::STEPS[$step]);

        return $rule;
    }

    public function removeRule(User $by, LineRule $rule): void
    {
        if (! $by->isAdmin()) {
            throw new BusinessRule('Only an administrator sets who does what.');
        }
        $rule->delete();
        $this->rules = null;
        Audit::log('Purchase line', 'Removed a line of who does what', null, self::STEPS[$rule->step] ?? $rule->step);
    }
}
