<?php

namespace App\Services;

use App\Models\Department;
use App\Models\Employee;
use App\Models\GoodsReceipt;
use App\Models\Handover;
use App\Models\Invoice;
use App\Models\PurchaseOrder;
use App\Models\Quote;
use App\Models\Requisition;
use App\Models\RequisitionApproval;
use App\Models\Rfq;
use App\Models\Site;
use App\Models\Supplier;
use App\Models\User;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * One purchase at a glance, the same on the request, the RFQ, the comparison and the order: a short row of facts,
 * and a drawer of plain details behind each of them with a button to the page that holds the rest.
 * Only what exists at this stage is shown: before the award there is no supplier and no order total.
 */
class PurchasePeek
{
    private ?Requisition $req = null;

    private ?Rfq $rfq = null;

    /** @var Collection<int, PurchaseOrder> */
    private Collection $orders;

    private User $viewer;

    private Model $doc;

    public function __construct(private HandoverService $handovers) {}

    public function for(Model $doc, User $viewer): static
    {
        $this->doc = $doc;
        $this->viewer = $viewer;
        $this->orders = collect();
        if ($doc instanceof Requisition) {
            $this->req = $doc;
            $this->rfq = $doc->rfq_id ? Rfq::find($doc->rfq_id) : null;
        } elseif ($doc instanceof Rfq) {
            $this->rfq = $doc;
        } elseif ($doc instanceof PurchaseOrder) {
            $this->orders = collect([$doc]);
            $this->rfq = $doc->rfq_id ? Rfq::find($doc->rfq_id) : null;
        }
        if ($this->rfq) {
            $this->req ??= Requisition::where('rfq_id', $this->rfq->id)->orderBy('id')->first();
            if ($this->orders->isEmpty()) {
                $this->orders = PurchaseOrder::where('rfq_id', $this->rfq->id)->where('status', '!=', 'cancelled')->orderBy('id')->get();
            }
        }
        $this->orders = \Illuminate\Database\Eloquent\Collection::make($this->orders->all())->loadMissing('supplier', 'items');

        return $this;
    }

    private function po(): ?PurchaseOrder
    {
        return $this->orders->first();
    }

    private function site(): ?Site
    {
        $id = $this->po()?->site_id ?? $this->rfq?->site_id ?? $this->req?->site_id;

        return $id ? Site::with('keeper:id,name', 'company:id,name')->find($id) : null;
    }

    private function buyer(): ?User
    {
        $id = $this->po()?->buyer_id ?? $this->rfq?->buyer_id;

        return $id ? User::find($id) : null;
    }

    private function approver(): ?RequisitionApproval
    {
        return $this->req ? RequisitionApproval::where('requisition_id', $this->req->id)->where('status', 'approved')->with('approver:id,name')->orderByDesc('step')->first() : null;
    }

    private function quotes(): Collection
    {
        return $this->rfq ? Quote::where('rfq_id', $this->rfq->id)->whereIn('status', ['submitted', 'won', 'lost'])->with('supplier:id,name')->get()->sortByDesc(fn (Quote $q) => $q->status === 'won')->values() : collect();
    }

    private function money(?int $cents, ?string $cur = null): string
    {
        return Money::format((int) $cents, $cur ?: ($this->po()?->currency ?? $this->rfq?->currency ?? $this->req?->currency ?? 'AZN'));
    }

    /**
     * The short row.
     *
     * @return array<int, array{key:?string,url:?string,label:string,value:string,sub:string,plain:bool}>
     */
    public function tiles(): array
    {
        $t = [];
        $add = function (?string $key, string $label, string $value, string $sub = '', bool $plain = false, ?string $url = null) use (&$t) {
            $t[] = ['key' => $key, 'url' => $url, 'label' => $label, 'value' => $value, 'sub' => $sub, 'plain' => $plain];
        };
        $po = $this->po();
        if ($this->req) {
            $add('user:'.$this->req->requester_id, 'For whom', (string) $this->req->requester?->name, (string) ($this->req->department?->name ?? ''));
            $add('need', 'For what', (string) $this->req->title, $this->req->needed_by ? 'needed by '.$this->req->needed_by->format('j M Y') : '', false);
        } elseif ($this->rfq) {
            $add('src', 'For what', (string) $this->rfq->title, $this->rfq->required_by ? 'needed by '.$this->rfq->required_by->format('j M Y') : '');
        } elseif ($po?->contract) {
            $add(null, 'Contract', $po->contract->number, (string) ($po->release?->number ?? ''), false, $this->viewer->allowed('contracts') ? route('contracts.show', $po->contract) : null);
        }
        if ($b = $this->buyer()) {
            $ap = $this->approver();
            $add('user:'.$b->id, 'Bought by', $b->name, $ap?->approver ? 'approved by '.$ap->approver->name : '');
        }
        $suppliers = $this->orders->pluck('supplier')->filter()->unique('id')->values();
        if ($suppliers->isNotEmpty()) {
            $n = $this->rfq ? $this->quotes()->count() : 0;
            $add('sup', 'Supplier', $suppliers->count() === 1 ? $suppliers[0]->name : $suppliers->count().' suppliers', $n > 1 && ! $this->rfq->pricesHidden() ? "chosen from {$n} quotations" : ($this->rfq ? '' : 'ordered directly'));
        } elseif ($this->rfq) {
            $inv = $this->rfq->invitations()->count();
            $q = $this->quotes()->count();
            $add('src', 'Sourcing', $inv.' supplier(s) invited', $q.' quotation(s)'.($this->rfq->deadline_at ? ', deadline '.$this->rfq->deadline_at->format('j M') : ''), true);
        }
        if ($site = $this->site()) {
            $add('site', 'Deliver to', $site->name, $site->keeper ? 'keeper '.$site->keeper->name : 'no keeper chosen');
        }
        if ($this->orders->isNotEmpty()) {
            $total = (int) $this->orders->sum('total_cents');
            $est = (int) ($this->req?->total_cents ?: $this->rfq?->budget_cents);
            $add('money', 'Order total', $this->money($total), $est && $est !== $total ? $this->money(abs($est - $total)).($total < $est ? ' under the estimate' : ' over the estimate') : '', true);
        } elseif ($est = (int) ($this->req?->total_cents ?: $this->rfq?->budget_cents)) {
            $add('money', 'Budget', $this->money($est), $this->req ? 'estimate of the request' : 'budget of the request for quotation', true);
        }

        return $t;
    }

    /** May this key be opened on this purchase? People only when they have something to do with it. */
    public function knows(string $key): bool
    {
        if (in_array($key, ['need', 'src', 'sup', 'site', 'dlv', 'goods', 'money', 'dep'], true)) {
            return true;
        }
        if (preg_match('/^(user|dep):(\d+)$/', $key, $m)) {
            return $m[1] === 'dep' ? Department::whereKey((int) $m[2])->exists() : User::whereKey((int) $m[2])->whereIn('role', ['admin', 'buyer'])->exists();
        }

        return false;
    }

    /**
     * What the drawer of one part shows.
     *
     * @return ?array<string, mixed> title, head, badge, text, kv, lists, table, buttons, act
     */
    public function drawer(string $key): ?array
    {
        if (! $this->knows($key)) {
            return null;
        }
        [$kind, $id] = array_pad(explode(':', $key, 2), 2, null);
        $d = match ($kind) {
            'user' => $this->person((int) $id),
            'dep' => $this->department($id ? (int) $id : $this->req?->department_id),
            'need' => $this->need(),
            'src' => $this->sourcing(),
            'sup' => $this->supplier(),
            'site' => $this->place(),
            'dlv' => $this->delivery(),
            'goods' => $this->goods(),
            'money' => $this->totals(),
            default => null,
        };

        return $d ? $d + ['head' => null, 'badge' => null, 'text' => null, 'kv' => [], 'lists' => [], 'table' => null, 'buttons' => [], 'act' => null] : null;
    }

    private function kv(array $rows): array
    {
        return array_values(array_filter(array_map(fn ($r) => ($r[1] ?? '') === '' || $r[1] === null ? null : ['k' => $r[0], 'v' => (string) $r[1], 'key' => $r[2] ?? null, 'mono' => $r[3] ?? false, 'plain' => $r[4] ?? false], $rows)));
    }

    /** One line of a list in a drawer. $plain: the main text is a name, $subPlain: so is the second line. */
    private function row(string $main, string $sub = '', ?string $status = null, ?string $label = null, ?string $key = null, bool $plain = false, bool $subPlain = false): array
    {
        return ['main' => $main, 'sub' => $sub, 'status' => $status, 'label' => $label, 'key' => $key, 'plain' => $plain, 'subPlain' => $subPlain];
    }

    private function userKey(?int $id): ?string
    {
        return $id && User::whereKey($id)->whereIn('role', ['admin', 'buyer'])->exists() ? 'user:'.$id : null;
    }

    private function btn(string $label, ?string $url, bool $main = false): ?array
    {
        return $url ? ['label' => $label, 'url' => $url, 'main' => $main] : null;
    }

    private function here(Model $m): bool
    {
        return $m::class === $this->doc::class && $m->getKey() === $this->doc->getKey();
    }

    private function person(int $id): ?array
    {
        $u = User::find($id);
        if (! $u) {
            return null;
        }
        $e = Employee::with('unit.company:id,name', 'post:id,name', 'site:id,name', 'manager:id,user_id,name')->where('user_id', $u->id)->first();
        $line = app(PurchaseLine::class)->forDoc($this->doc);
        $on = collect($line['steps'] ?? [])->map(function ($s) use ($u) {
            $does = in_array($u->id, $s['doer']['ids'], true);
            $checks = in_array($u->id, $s['checker']['ids'] ?? [], true);
            if (! $does && ! $checks) {
                return null;
            }

            return $this->row($s['label'], $does ? ($s['state'] === 'done' ? (string) $s['done_at']?->format('j M Y') : ($s['state'] === 'now' && $s['due'] ? 'Due '.$s['due']->format('j M') : '')) : 'Checks it',
                $does ? ['done' => 'ok', 'now' => 'info'][$s['state']] ?? null : null, $does ? ['done' => 'Done', 'now' => 'Now'][$s['state']] ?? null : null);
        })->filter()->values()->all();
        // Contacts are for colleagues of the purchase, and for whoever may open people anyway.
        $contacts = $on || $this->viewer->allowed('users', 'V');
        $mgr = $e?->manager;
        $url = PurchaseLine::link(['kind' => 'user', 'uid' => $u->id], $this->viewer);

        return ['title' => $u->name, 'head' => ['name' => $u->name, 'sub' => (string) ($e?->post?->name ?? $u->roleLabel())],
            'kv' => $this->kv([
                ['Department', $e?->unit?->name, $e?->department_id ? 'dep:'.$e->department_id : null], ['Company', $e?->unit?->company?->name], ['Works at', $e?->site?->name],
                ['Reports to', $mgr?->name, $this->userKey($mgr?->user_id)], ['Role in 48Source', $u->roleLabel()],
                ['Email', $contacts ? $u->email : null, null, false, true], ['Phone', $contacts ? $e?->phone : null, null, true], ['With the company since', $e?->join_date ? \Illuminate\Support\Carbon::parse($e->join_date)->format('j M Y') : null],
            ]),
            'lists' => $on ? [['title' => 'On this purchase', 'rows' => $on]] : [],
            'buttons' => array_values(array_filter([
                $u->id !== $this->viewer->id && MessageService::mayOpen($this->viewer) ? $this->btn('Message', route('messages.with', $u->id)) : null,
                $this->viewer->allowed('users', 'V') ? $this->btn($e ? 'Open in Workforce' : 'Open the account', $url, true) : null,
            ]))];
    }

    private function department(?int $id): ?array
    {
        $dep = $id ? Department::with('company:id,name', 'head:id,user_id,name')->find($id) : null;
        if (! $dep) {
            return null;
        }
        $people = Employee::where('department_id', $dep->id)->where('status', '!=', 'left')->with('post:id,name')->orderBy('name')->get();
        $reqs = Requisition::where('department_id', $dep->id);

        return ['title' => $dep->name,
            'kv' => $this->kv([['Company', $dep->company?->name, null, false, true], ['Head', $dep->head?->name, $this->userKey($dep->head?->user_id), false, true], ['People', $people->count()],
                ['Requisitions', (clone $reqs)->count(), null, true], ['Open requisitions', (clone $reqs)->whereIn('status', ['draft', 'pending', 'approved'])->count(), null, true]]),
            'lists' => $people->isEmpty() ? [] : [['title' => 'People', 'rows' => $people->take(12)->map(fn (Employee $e) => $this->row($e->name, (string) ($e->post?->name ?? ''), null, null, $this->userKey($e->user_id), true, true))->all()]],
            'buttons' => array_values(array_filter([$this->viewer->allowed('users', 'V') ? $this->btn('Open in Structure', route('hcm.structure'), true) : null]))];
    }

    private function need(): ?array
    {
        $r = $this->req;
        if (! $r) {
            return $this->sourcing();
        }
        $r->loadMissing('items', 'category:id,name', 'requester:id,name');
        $ap = $this->approver();

        return ['title' => 'For what',
            'kv' => $this->kv([['Requisition', $r->number, null, true, true], ['Title', $r->title, null, false, true], ['Why it is needed', $r->justification, null, false, true], ['Category', $r->category?->name],
                ['Asked by', $r->requester?->name, $this->userKey($r->requester_id), false, true], ['For the department', $r->department?->name, $r->department_id ? 'dep:'.$r->department_id : null],
                ['Asked on', $r->submitted_at?->format('j M Y')], ['Approved', $ap ? $ap->decided_at?->format('j M Y').($ap->approver ? ', '.$ap->approver->name : '') : null, $this->userKey($ap?->approver_id), false, true],
                ['Needed by', $r->needed_by?->format('j M Y')], ['Estimated', $r->total_cents ? $this->money($r->total_cents, $r->currency) : null, null, true]]),
            'table' => ['head' => ['Item', 'Quantity'], 'rows' => $r->items->map(fn ($i) => [$i->name, Money::qty($i->quantity_milli).' '.$i->unit])->all()],
            'buttons' => array_values(array_filter([$this->here($r) ? null : $this->btn('Open the requisition', route('requisitions.show', ['number' => $r->number]), true)]))];
    }

    private function sourcing(): ?array
    {
        $rfq = $this->rfq;
        if (! $rfq) {
            return null;
        }
        $quotes = $this->quotes();
        $hidden = $rfq->pricesHidden();
        $awarded = $rfq->status === 'awarded';
        $inv = $rfq->invitations()->with('supplier:id,name')->get();
        $rows = $inv->map(function ($i) use ($quotes, $hidden) {
            $q = $quotes->firstWhere('supplier_id', $i->supplier_id);

            return [(string) $i->supplier?->name, $q && ! $hidden ? $this->money($q->total_cents, $q->currency) : '-', $q && ! $hidden && $q->delivery_days ? (string) $q->delivery_days : '-',
                $q ? ($q->status === 'submitted' ? 'Received' : $q->statusLabel()) : 'No answer yet'];
        })->sortBy(fn ($r) => $r[3] === 'Won' ? 0 : 1)->values()->all();

        return ['title' => 'Sourcing',
            'kv' => $this->kv([['RFQ', $rfq->number, null, true, true], ['Kind', Rfq::TYPES[$rfq->type] ?? $rfq->type], ['Published', $rfq->published_at?->format('j M Y')], ['Deadline', $rfq->deadline_at?->format('j M Y')],
                ['Invited suppliers', $inv->count(), null, true], ['Quotations', $quotes->count(), null, true], ['Bids', $hidden ? 'Sealed until the deadline' : null],
                $awarded ? ['Awarded', $rfq->awarded_at?->format('j M Y').($rfq->buyer ? ', '.$rfq->buyer->name : ''), $this->userKey($rfq->buyer_id), false, true] : ['Supplier', 'Not chosen yet. It is chosen at the award, after the deadline.'],
                ['Why this supplier', $awarded ? $this->po()?->award_justification : null, null, false, true]]),
            'table' => $rows ? ['head' => ['Supplier', 'Total', 'Days', 'Result'], 'rows' => $rows] : null,
            'buttons' => array_values(array_filter([
                $this->here($rfq) ? null : $this->btn('Open the RFQ', $this->viewer->allowed('rfqs') ? route('rfqs.show', $rfq) : null),
                $quotes->isNotEmpty() && ! $hidden && in_array($rfq->status, ['closed', 'awarded'], true) && $this->viewer->allowed('quotes') ? $this->btn('Open the comparison', route('rfqs.compare', $rfq), true) : null]))];
    }

    private function supplier(): ?array
    {
        $po = $this->po();
        $s = $po?->supplier;
        if (! $s) {
            return null;
        }
        $s->loadMissing('category:id,name');
        $q = $po->quote_id ? Quote::find($po->quote_id) : null;

        return ['title' => $s->name,
            'kv' => $this->kv([['Contact', $s->contact_name, null, false, true], ['City', trim(implode(', ', array_filter([$s->city, $s->country]))), null, false, true], ['Category', $s->category?->name], ['Email', $s->email, null, false, true], ['Phone', $s->phone, null, true],
                ['Orders with us', PurchaseOrder::where('supplier_id', $s->id)->where('status', '!=', 'cancelled')->count()], ['This order', $this->money($po->total_cents, $po->currency), null, true],
                ['Delivery promised, days', $q?->delivery_days, null, true], ['Payment terms', $po->payment_terms, null, false, true],
                ['Quotations / invited', $this->rfq ? $this->quotes()->count().' / '.$this->rfq->invitations()->count() : null, $this->rfq ? 'src' : null, true]]),
            'buttons' => array_values(array_filter([$this->btn('Open the supplier', $this->viewer->allowed('suppliers', 'V') ? route('suppliers.show', $s->id) : null, true)]))];
    }

    private function place(): ?array
    {
        $site = $this->site();
        if (! $site) {
            return null;
        }
        $waiting = $this->handovers->waiting($this->viewer, $site->id)->where('at', '>', 0)->count();

        return ['title' => $site->name,
            'kv' => $this->kv([['Code', $site->code, null, true, true], ['Kind', Site::TYPES[$site->type] ?? $site->type], ['Company', $site->company?->name], ['Address', $site->address, null, false, true], ['Receiving hours', $site->receiving_hours, null, true],
                ['Contact', trim(implode(', ', array_filter([$site->contact_name, $site->contact_phone]))), null, false, true], ['Keeper', $site->keeper?->name ?? 'No keeper chosen', $this->userKey($site->keeper_id), false, (bool) $site->keeper],
                ['People working here', Employee::where('site_id', $site->id)->where('status', '!=', 'left')->count(), null, true], ['Orders delivered here', PurchaseOrder::where('site_id', $site->id)->whereIn('status', ['delivered', 'invoiced'])->count(), null, true],
                ['Orders waiting for hand-over', $waiting, null, true]]),
            'buttons' => array_values(array_filter([
                $this->viewer->allowed('users', 'V') ? $this->btn('Open in Structure', route('hcm.structure')) : null,
                $this->viewer->allowed('orders') ? $this->btn('Goods at this site', route('orders.index', ['status' => 'site', 'f' => ['site' => [(string) $site->id]]]), true) : null]))];
    }

    private function delivery(): ?array
    {
        $po = $this->po();
        if (! $po) {
            return ['title' => 'Delivery', 'text' => 'There is no order yet, so nothing is on its way.'];
        }
        $rows = [];
        if ($po->issued_at) {
            $rows[] = $this->row('Order issued', $po->issued_at->format('j M Y'), null, null, $this->userKey($po->buyer_id));
        }
        if ($po->acknowledged_at) {
            $rows[] = $this->row('Acknowledged by the supplier', $po->acknowledged_at->format('j M Y'), null, null, 'sup');
        }
        if ($po->shipped_at) {
            $rows[] = $this->row('Shipped', $po->shipped_at->format('j M Y'));
        }
        if ($po->expected_at) {
            $rows[] = $this->row('Delivery due', $po->expected_at->format('j M Y'));
        }
        foreach (GoodsReceipt::where('purchase_order_id', $po->id)->with('receiver:id,name')->orderBy('id')->get() as $g) {
            $rows[] = $this->row('Received', $g->number.', '.$g->received_on->format('j M Y').($g->receiver ? ', '.$g->receiver->name : ''), null, null, $this->userKey($g->received_by), false, true);
        }
        if ($po->delivered_at) {
            $late = $po->expected_at && $po->delivered_at->copy()->startOfDay()->gt($po->expected_at) ? (int) $po->expected_at->diffInDays($po->delivered_at->copy()->startOfDay()) : 0;
            $rows[] = $this->row('Delivered in full', $po->delivered_at->format('j M Y'), $late ? 'bad' : 'ok', $late ? 'Late '.$late.' d' : 'On time', 'site');
        }

        return ['title' => 'Delivery', 'badge' => [$po->status, $po->statusLabel()], 'lists' => [['title' => $po->number, 'rows' => $rows]],
            'buttons' => array_values(array_filter([$this->btn($this->here($po) ? 'Open the receipts' : 'Open the order', $this->viewer->allowed('orders') ? route('orders.show', $po).'?tab=receipts' : null, true)]))];
    }

    private function goods(): ?array
    {
        $po = $this->orders->first(fn ($o) => $this->handovers->totals($o)['got'] > 0) ?? $this->po();
        if (! $po || ! $this->req) {
            return ['title' => 'Where the goods are', 'text' => $po ? 'This order was bought without a request, so it has no hand-over.' : 'There is no order yet.'];
        }
        $lines = $this->handovers->lines($po);
        $tot = $this->handovers->totals($po);
        [$status, $label] = HandoverService::state($tot);
        $site = $this->site();
        $hos = Handover::where('purchase_order_id', $po->id)->with('receiver:id,name', 'giver:id,name')->withSum('items as milli', 'quantity_milli')->orderBy('id')->get();
        $open = $hos->first(fn (Handover $h) => $this->handovers->mayConfirm($h, $this->viewer));

        return ['title' => 'Where the goods are', 'badge' => [$status, $label],
            'kv' => $this->kv([['Order', $po->number, null, true, true], ['At the site', $site?->name, 'site', false, true], ['Keeper', $site?->keeper?->name, $this->userKey($site?->keeper_id), false, true],
                ['For whom', $this->req->requester?->name, $this->userKey($this->req->requester_id), false, true]]),
            'table' => $lines ? ['head' => ['Item', 'Received', 'Handed over', 'Confirmed', 'At the site'], 'rows' => $po->items->filter(fn ($i) => isset($lines[$i->id]))->map(fn ($i) => [$i->name, Money::qty($lines[$i->id]['got']), Money::qty($lines[$i->id]['handed']), Money::qty($lines[$i->id]['confirmed']), Money::qty($lines[$i->id]['at'])])->values()->all()] : null,
            'lists' => $hos->isEmpty() ? [] : [['title' => 'Hand-overs', 'rows' => $hos->map(fn (Handover $h) => $this->row($h->number, $h->created_at->format('j M Y').', '.($h->giver?->name ?? '').' > '.($h->receiver?->name ?? '').', '.Money::qty((int) $h->milli).($h->return_note ? '. '.$h->return_note : ''),
                ['open' => 'info', 'confirmed' => 'ok', 'returned' => 'bad'][$h->status] ?? 'draft', $h->statusLabel(), null, true, true))->all()]],
            'act' => $open ? 'cf' : ($tot['at'] > 0 && $this->handovers->mayGive($po, $this->viewer) ? 'ho' : null),
            'buttons' => array_values(array_filter([$this->btn($this->here($po) ? 'Open the receipts' : 'Open the order', $this->viewer->allowed('orders') ? route('orders.show', $po).'?tab=receipts' : null)]))];
    }

    private function totals(): ?array
    {
        $po = $this->po();
        $est = (int) ($this->req?->total_cents ?: $this->rfq?->budget_cents);
        if (! $po) {
            return ['title' => 'Budget', 'kv' => $this->kv([['Estimated', $est ? $this->money($est) : 'No amount given', null, true], ['Order total', 'Not known yet. It comes from the quotation that wins.']]),
                'buttons' => array_values(array_filter([$this->req && ! $this->here($this->req) ? $this->btn('Open the requisition', route('requisitions.show', ['number' => $this->req->number]), true) : null]))];
        }
        $total = (int) $this->orders->sum('total_cents');
        $invoices = Invoice::whereIn('purchase_order_id', $this->orders->pluck('id'))->where('status', '!=', 'rejected')->get();
        $line = app(PurchaseLine::class)->forDoc($this->doc);
        $who = collect($line['steps'] ?? [])->whereIn('key', ['invoice', 'payment'])->map(fn ($s) => $this->row($s['doer']['label'], $s['label'], ['done' => 'ok', 'now' => 'info'][$s['state']] ?? null, ['done' => 'Done', 'now' => 'Now'][$s['state']] ?? null, $this->userKey($s['doer']['uid'] ?? null), $s['doer']['kind'] !== 'group'))->values()->all();

        return ['title' => 'Money',
            'kv' => $this->kv([['Order total', $this->money($total), null, true], ['Estimated', $est ? $this->money($est) : null, null, true],
                ['Difference', $est && $est !== $total ? $this->money(abs($est - $total)).($total < $est ? ' under the estimate' : ' over the estimate') : null],
                ['Invoiced', $this->money((int) $invoices->sum('total_cents')), null, true], ['Paid', $this->money((int) $invoices->where('status', 'paid')->sum('total_cents')), null, true],
                ['Payment terms', $po->payment_terms, null, false, true], ['Currency', $po->currency, null, true, true]]),
            'lists' => $who ? [['title' => 'Who', 'rows' => $who]] : [],
            'buttons' => array_values(array_filter([
                $this->viewer->allowed('invoices') ? $this->btn('Open the invoices', route('invoices.index', ['q' => $po->number])) : null,
                $this->here($po) ? null : $this->btn('Open the order', $this->viewer->allowed('orders') ? route('orders.show', $po) : null, true)]))];
    }
}
