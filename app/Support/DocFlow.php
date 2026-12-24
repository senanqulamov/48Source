<?php

namespace App\Support;

use App\Models\Contract;
use App\Models\ContractRelease;
use App\Models\CreditNote;
use App\Models\Invoice;
use App\Models\PurchaseOrder;
use App\Models\Quote;
use App\Models\Requisition;
use App\Models\Rfq;
use App\Models\ServiceAct;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * The chain a purchase runs through, seen from any document in it:
 * requisition, request, quotations, contract, order, receipt, invoice, payment.
 * A person only gets the documents they may open.
 */
class DocFlow
{
    /**
     * @return array{stages: array<int, array{label:string,state:string,nodes:array<int,array<string,mixed>>,more:int,hint:string}>, next: string}
     */
    public static function for(Model $doc, User $user): array
    {
        $sourcing = $user->isSourcing();
        $reqs = collect();
        $rfq = null;
        $orders = collect();
        $contracts = collect();

        if ($doc instanceof Requisition) {
            $reqs = collect([$doc]);
            $rfq = $doc->rfq_id ? Rfq::visibleTo($user)->find($doc->rfq_id) : null;
        } elseif ($doc instanceof Rfq) {
            $rfq = $doc;
        } elseif ($doc instanceof PurchaseOrder) {
            $orders = collect([$doc]);
            $rfq = $doc->rfq_id ? Rfq::visibleTo($user)->find($doc->rfq_id) : null;
        } elseif ($doc instanceof Invoice) {
            $po = PurchaseOrder::visibleTo($user)->find($doc->purchase_order_id);
            $orders = collect($po ? [$po] : []);
            $rfq = $po?->rfq_id ? Rfq::visibleTo($user)->find($po->rfq_id) : null;
        } elseif ($doc instanceof Contract) {
            $contracts = collect([$doc]);
            $rfq = $doc->rfq_id ? Rfq::visibleTo($user)->find($doc->rfq_id) : null;
            // The order the contract was made from, or the orders its request gave this supplier. Release orders are documents of their own.
            $orders = $doc->purchase_order_id
                ? PurchaseOrder::visibleTo($user)->whereKey($doc->purchase_order_id)->get()
                : ($doc->rfq_id ? PurchaseOrder::visibleTo($user)->where('rfq_id', $doc->rfq_id)->where('supplier_id', $doc->supplier_id)->orderBy('id')->get() : collect());
            // Accepted release orders are purchase orders of their own.
            $orders = $orders->concat(PurchaseOrder::visibleTo($user)->where('contract_id', $doc->id)->orderBy('id')->get())->unique('id')->values();
        }
        if ($rfq) {
            if ($sourcing && $reqs->isEmpty()) {
                $reqs = Requisition::visibleTo($user)->where('rfq_id', $rfq->id)->orderBy('id')->get();
            }
            if ($doc instanceof Rfq || $doc instanceof Requisition || ($orders->isEmpty() && ! $doc instanceof Contract)) {
                $orders = PurchaseOrder::visibleTo($user)->where('rfq_id', $rfq->id)->orderBy('id')->get();
            }
            if ($contracts->isEmpty()) {
                $contracts = Contract::visibleTo($user)->where('rfq_id', $rfq->id)->orderBy('id')->get();
            }
        }
        if ($contracts->isEmpty() && $orders->isNotEmpty()) {
            $contracts = Contract::visibleTo($user)->where(fn ($w) => $w->whereIn('purchase_order_id', $orders->pluck('id'))->orWhereIn('id', $orders->pluck('contract_id')->filter()))->orderBy('id')->get();
        }
        $orderIds = $orders->pluck('id');
        $quotes = $rfq ? Quote::where('rfq_id', $rfq->id)->whereIn('status', ['submitted', 'won', 'lost'])->when(! $sourcing, fn ($q) => $q->where('supplier_id', $user->supplier_id))->with('supplier:id,name')->get() : collect();
        if ($rfq && $sourcing && $rfq->pricesHidden()) {
            $quotes = collect();
        }
        $receipts = $orderIds->isEmpty() ? collect() : \App\Models\GoodsReceipt::whereIn('purchase_order_id', $orderIds)->orderBy('id')->get();
        $acts = $orderIds->isEmpty() ? collect() : ServiceAct::whereIn('purchase_order_id', $orderIds)->orderBy('id')->get();
        $invoices = $doc instanceof Invoice ? collect([$doc]) : ($orderIds->isEmpty() ? collect() : Invoice::visibleTo($user)->whereIn('purchase_order_id', $orderIds)->orderBy('id')->get());
        $credits = $invoices->isEmpty() ? collect() : CreditNote::visibleTo($user)->whereIn('invoice_id', $invoices->pluck('id'))->where('status', '!=', 'cancelled')->orderBy('id')->get();

        $is = fn (Model $m) => $m::class === $doc::class && $m->getKey() === $doc->getKey();
        $node = fn (Model $m, string $number, string $status, string $label, ?string $amount, ?string $url, string $sub = '') => ['number' => $number, 'status' => $status, 'label' => $label, 'amount' => $amount, 'url' => $is($m) ? null : $url, 'sub' => $sub, 'here' => $is($m)];
        $money = fn (?int $cents, ?string $currency) => $cents === null ? null : Money::format($cents, $currency ?: 'AZN');

        $stages = [];
        $add = function (string $label, Collection $nodes, bool $done, string $hint = '') use (&$stages) {
            $stages[] = ['label' => $label, 'state' => $nodes->isEmpty() ? 'todo' : ($done ? 'done' : 'now'), 'nodes' => $nodes->take(4)->values()->all(), 'more' => max(0, $nodes->count() - 4), 'hint' => $hint];
        };
        if ($sourcing) {
            $add('Requisition', $reqs->map(fn (Requisition $r) => $node($r, $r->number, $r->status, $r->statusLabel(), null, route('requisitions.show', ['number' => $r->number]), (string) $r->title)), $reqs->every(fn ($r) => in_array($r->status, ['approved', 'converted'], true)), 'No requisition: the request was created directly');
        }
        $add('Request for quotation', collect($rfq ? [$node($rfq, $rfq->number, $rfq->status, $rfq->statusLabel(), null, route('rfqs.show', $rfq), (string) $rfq->title)] : []), (bool) $rfq && in_array($rfq->status, ['closed', 'awarded'], true), 'No request: bought from a contract or directly');
        if ($rfq) {
            $add($sourcing ? 'Quotations' : 'Your quotation', $quotes->sortByDesc(fn (Quote $q) => $q->status === 'won')->map(fn (Quote $q) => $node($q, $sourcing ? $q->supplier->name : 'Quotation', $q->status, $q->statusLabel(), $money($q->total_cents, $q->currency), null)), $quotes->contains('status', 'won'), $rfq->pricesHidden() && $sourcing ? 'Sealed until the deadline' : 'No quotation yet');
        }
        if ($contracts->isNotEmpty() || $doc instanceof Contract) {
            $add('Contract', $contracts->map(fn (Contract $c) => $node($c, $c->number, $c->status, $c->statusLabel(), $money($c->ceiling_cents, $c->currency), route('contracts.show', ['number' => $c->number]), (string) $c->title)), $contracts->contains(fn ($c) => in_array($c->status, ['active', 'expired'], true)));
        }
        if ($doc instanceof Contract) {
            $releases = ContractRelease::where('contract_id', $doc->id)->where('status', '!=', 'cancelled')->orderByDesc('id')->get();
            $add('Release orders', $releases->map(fn (ContractRelease $r) => $node($r, $r->number, $r->status === 'delivered' ? 'delivered' : ($r->status === 'accepted' ? 'acknowledged' : 'issued'), $r->statusLabel(), $money($r->total_cents, $doc->currency), null)), $releases->isNotEmpty() && $releases->every(fn ($r) => $r->status === 'delivered'), 'No release order yet');
        }
        if ($doc instanceof Contract && $orders->isEmpty()) {
            // A contract on its own is bought through release orders, so its chain ends with their delivery.
            $delivered = $releases->where('status', 'delivered');
            $add('Delivery', $delivered->map(fn (ContractRelease $r) => $node(new ContractRelease, $r->number, 'delivered', 'Delivered', $money($r->total_cents, $doc->currency), null, $r->delivered_at ? \Illuminate\Support\Carbon::parse($r->delivered_at)->format('j M Y') : '')), $releases->isNotEmpty() && $delivered->count() === $releases->count(), 'Nothing delivered yet');
        } else {
            $add('Purchase order', $orders->map(fn (PurchaseOrder $p) => $node($p, $p->number, $p->status, $p->statusLabel(), $money($p->total_cents, $p->currency), route('orders.show', $p))), $orders->isNotEmpty() && $orders->every(fn ($p) => ! in_array($p->status, ['draft'], true)), 'No order yet');
            $orderUrl = fn ($id) => ($o = $orders->firstWhere('id', $id)) ? route('orders.show', $o).'?tab=receipts' : null;
            $received = $receipts->map(fn ($g) => $node($g, $g->number, 'delivered', 'Received', null, $orderUrl($g->purchase_order_id), $g->received_on ? \Illuminate\Support\Carbon::parse($g->received_on)->format('j M Y') : ''))
                ->concat($acts->map(fn (ServiceAct $a) => $node($a, $a->number, $a->status === 'submitted' ? 'pending' : ($a->status === 'rejected' ? 'rejected' : 'delivered'), ServiceAct::STATUSES[$a->status] ?? $a->status, null, $orderUrl($a->purchase_order_id))));
            $add('Receipt', $received, $orders->isNotEmpty() && $orders->every(fn ($p) => in_array($p->status, ['delivered', 'invoiced'], true) || app(\App\Services\ReceiptService::class)->percent($p) >= 100), 'Nothing received yet');
            // Goods bought for a request go on from the site to the person who asked.
            if ($sourcing && $reqs->isNotEmpty() && $orders->isNotEmpty() && \App\Models\PurchaseOrderItem::whereIn('purchase_order_id', $orderIds)->where('kind', '!=', 'service')->exists()) {
                $hos = \App\Models\Handover::whereIn('purchase_order_id', $orderIds)->orderBy('id')->get();
                $tot = $orders->reduce(function (array $c, PurchaseOrder $p) {
                    $t = app(\App\Services\HandoverService::class)->totals($p);

                    return ['got' => $c['got'] + $t['got'], 'handed' => $c['handed'] + $t['handed'], 'confirmed' => $c['confirmed'] + $t['confirmed']];
                }, ['got' => 0, 'handed' => 0, 'confirmed' => 0]);
                $add('Hand-over', $hos->map(fn ($h) => $node($h, $h->number, ['open' => 'pending', 'confirmed' => 'delivered', 'returned' => 'rejected'][$h->status] ?? 'pending', $h->statusLabel(), null, $orderUrl($h->purchase_order_id), $h->created_at->format('j M Y'))),
                    $tot['got'] > 0 && $tot['confirmed'] >= $tot['got'] && $orders->every(fn ($p) => in_array($p->status, ['delivered', 'invoiced'], true)), 'Nothing handed over yet');
                if ($tot['got'] > $tot['handed'] && $stages[count($stages) - 1]['state'] === 'todo') {
                    $stages[count($stages) - 1]['state'] = 'now';
                }
            }
            $add('Invoice', $invoices->map(fn (Invoice $i) => $node($i, $i->number, $i->status, $i->statusLabel(), $money($i->total_cents, $i->currency), route('invoices.show', ['number' => $i->number])))
                ->concat($credits->map(fn (CreditNote $c) => $node($c, $c->number, $c->status, CreditNote::STATUSES[$c->status] ?? $c->status, $c->total_cents ? '-'.$money($c->total_cents, $c->currency) : null, ($ci = $invoices->firstWhere('id', $c->invoice_id)) ? route('invoices.show', ['number' => $ci->number]) : null, 'Credit note'))), $invoices->isNotEmpty() && $invoices->every(fn ($i) => in_array($i->status, ['approved', 'paid'], true)), 'No invoice yet');
            $paid = $invoices->where('status', 'paid');
            $add('Payment', $paid->map(fn (Invoice $i) => $node(new Invoice, $i->number, 'paid', 'Paid', $money($i->total_cents, $i->currency), route('invoices.show', ['number' => $i->number]), $i->paid_at?->format('j M Y') ?? '')), $invoices->isNotEmpty() && $paid->count() === $invoices->where('status', '!=', 'rejected')->count(), 'Not paid yet');
        }

        // The first stage that is not finished says what happens next.
        $next = '';
        foreach ($stages as $s) {
            if ($s['state'] !== 'done' && ! in_array($s['label'], ['Requisition', 'Request for quotation', 'Contract'], true) && ! ($s['label'] === 'Release orders' && $orders->isNotEmpty())) {
                $next = $s['label'];
                break;
            }
        }

        return ['stages' => $stages, 'next' => $next];
    }
}
