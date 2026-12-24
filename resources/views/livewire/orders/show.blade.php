@php use App\Support\Money; use App\Models\PurchaseOrder; $at = array_search($po->status, PurchaseOrder::FLOW, true); $sourcing = auth()->user()->isSourcing(); @endphp
<div>
    <x-ph :title="$sourcing ? $po->supplier->name : $po->subject()" :crumbs="[['Purchase orders', route('orders.index')], [$po->number]]" :recent="$po->number" :recent-sub="$po->supplier->name" :pager="$pager">
        <x-slot:pre><div class="row wrap" style="margin-bottom:4px"><span class="mono muted">{{ $po->number }}</span><x-badge :status="$po->status" :label="$po->statusLabel()" /><span class="tag">{{ $po->currency }}</span></div></x-slot:pre>
        <a class="btn" href="{{ route('orders.pdf', $po) }}" target="_blank" rel="noopener"><x-icon name="download" />PDF</a>
        @if (auth()->user()->isSourcing() || auth()->user()->role === 'supplier')<button type="button" class="btn" wire:click="open('message')"><x-icon name="mail" />Message</button>@endif
        @if ($sourcing)<a class="btn" href="{{ route('messages.about', $po->number) }}" wire:navigate title="A thread about this order for your own side. The supplier does not read it."><x-icon name="users" />Discuss</a>@endif
        @if ($sourcing && ! $po->contract_id && in_array($po->status, ['delivered', 'invoiced']))@perm('contracts', 'C')<button type="button" class="btn" wire:click="toContract" wire:confirm="Start a draft framework contract with {{ $po->supplier->name }} from this order's items and prices?"><x-icon name="clip" />Make contract</button>@endperm @endif
        @if ($canCancel)<button type="button" class="btn btn-d" wire:click="open('cancel')">Cancel order</button>@endif
        @if ($next)<button type="button" class="btn btn-p" wire:click="advance" wire:loading.attr="disabled"><x-icon name="check" />{{ $next['label'] }}</button>@endif
    </x-ph>
    <x-tabs :on="$tab" :tabs="$tabs" />

    @if ($tab === 'overview')
    <x-flow :doc="$po" :peek="$sourcing" />

    @if ($sourcing && $po->status === 'draft')<x-approval :doc="$po" then="issued" />@endif
    @if ($sourcing)<livewire:line.peek type="purchase_order" :doc-id="$po->id" :key="'peek-purchase_order-' . $po->id" />
    @else
    <x-facts :items="[
        ['Order total', Money::format($po->total_cents, $po->currency), '', true],
        [$sourcing ? 'Supplier' : 'Buyer', $sourcing ? $po->supplier->name : $po->buyer->name],
        ['Issued', $po->issued_at?->format('j M Y') ?? 'Not issued'],
        ['Delivery due', $po->expected_at?->format('j M Y') ?? 'Not set', $po->expected_at && in_array($po->status, ['issued', 'acknowledged', 'in_transit']) ? '· ' . $po->expected_at->diffForHumans(['parts' => 1]) : ''],
        $po->rfq ? ['Related RFQ', $po->rfq->number, '', true] : ['Contract', $po->contract?->number ?? '-', $po->release?->number ?? '', true],
    ]" />
    @endif
    @if ($po->status === 'cancelled')<div style="margin-bottom:16px"><x-note kind="bad"><b>Cancelled.</b> {{ $waiting }}</x-note></div>@endif
    @if ($missingCc)<div style="margin-bottom:16px"><x-note kind="warn"><b>A cost centre is required before this order can be issued.</b> Missing on {{ count($missingCc) }} line(s). Use "Tax and accounts" on the items card.</x-note></div>@endif
    @php
        // Where the order stands in value: ordered, received, invoiced and paid.
        $track = ! in_array($po->status, ['draft', 'cancelled'], true);
        $billed = $track ? app(\App\Services\InvoiceService::class)->invoiced($po) : [];
        $valOf = fn (array $qty) => (int) $po->items->sum(fn ($i) => Money::lineTotal(min((int) ($qty[$i->id] ?? 0), $i->quantity_milli), $i->unit_price_cents));
        $recVal = $track ? $valOf($received) : 0; $invVal = $track ? $valOf($billed) : 0;
        $paidVal = $track ? (int) $po->invoices()->where('status', 'paid')->sum('total_cents') : 0;
        $hoVal = $handing ? (int) $po->items->sum(fn ($i) => Money::lineTotal(min((int) ($hlines[$i->id]['handed'] ?? 0), $i->quantity_milli), $i->unit_price_cents)) : 0;
        $share = fn (int $v) => $po->total_cents > 0 ? min(100, (int) round($v * 100 / $po->total_cents)) : 0;
    @endphp
    @if ($track)
        <section @class(['ful', 'ful-6' => $handing]) aria-label="Fulfilment">
            @foreach ([['Ordered', $po->total_cents, 100, ''], ['Received', $recVal, $share($recVal), 'ok'], ...($handing ? [['Handed over', $hoVal, $share($hoVal), 'done']] : []), ['Invoiced', $invVal, $share($invVal), 'info'], ['Paid', min($paidVal, $po->total_cents), $share($paidVal), 'done']] as [$fl, $fv, $fp, $fc])
                <div class="ful-c"><div class="ful-t"><span class="lbl">{{ $fl }}</span><span class="mono sm muted">{{ $fp }}%</span></div><div class="ful-v mono">{{ Money::format($fv, $po->currency) }}</div><div class="ful-bar {{ $fc }}"><i style="width:{{ $fp }}%"></i></div></div>
            @endforeach
            <div class="ful-c"><div class="ful-t"><span class="lbl">Still to receive</span></div><div class="ful-v mono">{{ Money::format(max(0, $po->total_cents - $recVal), $po->currency) }}</div><div class="muted xs">@if ($recVal > $invVal)Received and not invoiced: <span class="mono">{{ Money::format($recVal - $invVal, $po->currency) }}</span>@elseif ($invVal > $recVal)Invoiced before receipt: <span class="mono">{{ Money::format($invVal - $recVal, $po->currency) }}</span>@else Receipts and invoices agree @endif</div></div>
        </section>
    @endif
    <x-card title="Items" :sub="$po->items->count() . ' line(s)'" :flush="true">
            <x-slot:act>@if ($canAssign)<button type="button" class="btn btn-sm" wire:click="openAssign"><x-icon name="sliders" :size="14" />Tax and accounts</button>@endif</x-slot:act>
            @php $taxed = $po->items->contains(fn ($i) => $i->tax_code_id !== null); @endphp
            <div class="tbl-wrap"><table class="tbl" style="min-width:0"><thead><tr><th>Item</th><th class="num">Quantity</th>@if ($track)<th class="hide-sm" style="width:{{ $handing ? 190 : 150 }}px">{{ $handing ? 'Received, handed over, invoiced' : 'Received and invoiced' }}</th>@endif<th class="num">Unit price</th>@if ($taxed)<th class="hide-sm">Tax</th>@endif<th class="num">{{ $taxed ? 'Net' : 'Line total' }}</th></tr></thead><tbody>
                @foreach ($po->items as $i)<tr><td><div class="t1">{{ $i->name }}</div>@if ($ms = $i->measureLine())<div class="t2 mono">{{ $ms }}</div>@endif
                    @if ($sourcing && ($i->costCenter || $i->project || $i->ledgerAccount))<div class="fin-as">@if ($i->costCenter)<span class="tag" title="Cost centre: {{ $i->costCenter->name }}">{{ $i->costCenter->code }}</span>@endif @if ($i->project)<span class="tag" title="Project: {{ $i->project->name }}">{{ $i->project->code }}</span>@endif @if ($i->ledgerAccount)<span class="tag" title="Ledger account: {{ $i->ledgerAccount->name }}">{{ $i->ledgerAccount->code }}</span>@endif</div>@endif</td>
                    <td class="num mono">{{ Money::qty($i->quantity_milli) }} {{ $i->unit }}</td>
                    @if ($track)@php $rq = (int) ($received[$i->id] ?? 0); $bq = (int) ($billed[$i->id] ?? 0); $pc = fn (int $q) => $i->quantity_milli > 0 ? min(100, (int) round($q * 100 / $i->quantity_milli)) : 0; @endphp
                        <td class="hide-sm"><div class="ful-line" title="Received {{ Money::qty($rq) }} of {{ Money::qty($i->quantity_milli) }}"><div class="ful-bar ok"><i style="width:{{ $pc($rq) }}%"></i></div><span class="mono xs">{{ Money::qty($rq) }}</span></div>@if ($handing && isset($hlines[$i->id]))<div class="ful-line" title="Handed over {{ Money::qty($hlines[$i->id]['handed']) }} of {{ Money::qty($i->quantity_milli) }}"><div class="ful-bar done"><i style="width:{{ $pc($hlines[$i->id]['handed']) }}%"></i></div><span class="mono xs">{{ Money::qty($hlines[$i->id]['handed']) }}</span></div>@endif<div class="ful-line" title="Invoiced {{ Money::qty($bq) }} of {{ Money::qty($i->quantity_milli) }}"><div class="ful-bar info"><i style="width:{{ $pc($bq) }}%"></i></div><span class="mono xs">{{ Money::qty($bq) }}</span></div></td>@endif
                    <td class="num mono">{{ Money::format($i->unit_price_cents, $po->currency) }}</td>
                    @if ($taxed)<td class="hide-sm">@if ($i->taxCode)<span class="tag" title="{{ $i->taxCode->name }}">{{ $i->taxCode->code }}</span> <span class="mono sm muted">{{ Money::format($i->tax_cents, $po->currency) }}</span>@else<span class="faint">-</span>@endif</td>@endif
                    <td class="num mono b">{{ Money::format($i->total_cents, $po->currency) }}</td></tr>@endforeach
            </tbody></table></div>
            <dl class="fin-tot">
                @if ($po->tax_cents || $po->reverse_tax_cents)
                    <dt>Net total</dt><dd>{{ Money::format($po->total_cents, $po->currency) }}</dd>
                    @if ($po->tax_cents)<dt>Tax</dt><dd>{{ Money::format($po->tax_cents, $po->currency) }}</dd>@endif
                    <dt class="big">Total payable</dt><dd class="big">{{ Money::format($po->payableCents(), $po->currency) }}</dd>
                    @if ($po->reverse_tax_cents)<dt>Reverse-charge tax, declared by the buyer</dt><dd>{{ Money::format($po->reverse_tax_cents, $po->currency) }}</dd>@endif
                @else
                    <dt class="big">Order total</dt><dd class="big">{{ Money::format($po->total_cents, $po->currency) }}</dd>
                @endif
            </dl>
        </x-card>

    @if ($schedule || $canSchedule)
        <div style="margin-top:16px"><x-card title="Delivery schedule" :sub="$schedule ? count($schedule) . ' deliveries · what has arrived is counted against the dates in order' : 'One delivery on the delivery date'" :flush="(bool) $schedule">
            <x-slot:act>@if ($canSchedule)<button type="button" class="btn btn-sm" wire:click="editSchedule"><x-icon name="cal" :size="14" />{{ $schedule ? 'Change' : 'Split into deliveries' }}</button>@endif</x-slot:act>
            @if ($schedule)<div class="tbl-wrap"><table class="tbl compact" style="min-width:0"><thead><tr><th>Due</th><th>Item</th><th class="num">Quantity</th><th class="num">Arrived</th><th>State</th></tr></thead><tbody>
                @foreach ($schedule as $l)<tr><td style="white-space:nowrap" @if ($l['state'] === 'late') class="b" @endif>{{ $l['due_on']->format('j M Y') }}</td><td class="t1"><asis-48>{{ $l['item'] }}</asis-48></td><td class="num mono">{{ Money::qty($l['quantity']) }} <asis-48>{{ $l['unit'] }}</asis-48></td><td class="num mono">{{ Money::qty($l['received']) }}</td>
                    <td>@if ($l['state'] === 'done')<x-badge status="ok" label="Delivered" />@elseif ($l['state'] === 'late')<x-badge status="bad" label="Late" /> <span class="muted xs"><span class="mono">{{ $l['days'] }}</span> days</span>@elseif ($l['state'] === 'part')<x-badge status="warn" label="Partly delivered" />@else<x-badge status="info" label="Due" />@endif</td></tr>@endforeach
            </tbody></table></div>
            @else<p class="muted sm" style="margin:0">Split a line into several dates when the goods should not all arrive at once. The supplier is reminded three days before each date, and you are told when one is missed.</p>@endif
        </x-card></div>
    @endif
    @elseif ($tab === 'process')
    @if ($po->status !== 'cancelled')
        <x-life label="Order progress" :steps="array_map(fn ($k) => PurchaseOrder::STATUSES[$k], PurchaseOrder::FLOW)" :at="$at" :final="$at === count(PurchaseOrder::FLOW) - 1" :next="$waiting">
            @if ($po->rfq)<a class="btn btn-sm" href="{{ $sourcing ? route('rfqs.show', $po->rfq) : route('quotes.form', $po->rfq) }}" wire:navigate>Open {{ $po->rfq->number }}</a>@elseif ($po->contract)<a class="btn btn-sm" href="{{ route('contracts.show', $po->contract) }}" wire:navigate>Open {{ $po->contract->number }}</a>@endif
        </x-life>
    @else
        <div style="margin-bottom:16px"><x-note kind="bad"><b>Cancelled.</b> {{ $waiting }}</x-note></div>
    @endif

    @elseif ($tab === 'receipts')
    <div id="receipts"><x-card :title="$handing ? 'Receipts, hand-overs and invoices' : 'Receipts and invoices'" :sub="$handing ? 'Goods received, handed over to the people who asked, and the invoices' : 'Goods received and the invoices checked against them'">
        <x-slot:act>
            @if ($hasService && in_array($po->status, ['acknowledged', 'in_transit', 'delivered'], true))@perm('invoices', 'C')<a class="btn btn-sm" href="{{ route('services.index', ['order' => $po->number]) }}" wire:navigate><x-icon name="check" :size="14" />{{ $sourcing ? 'Record acceptance' : 'Report work done' }}</a>@endperm @endif
            @if ($handing && $canGive)<button type="button" class="btn btn-sm btn-p" x-on:click="$dispatch('line-act', { what: 'ho' })"><x-icon name="users" :size="14" />Hand over</button>@endif
            @if ($canReceive)<button type="button" class="btn btn-sm" wire:click="openReceipt"><x-icon name="box" :size="14" />Record receipt</button>@endif
            @if ($canInvoice)<button type="button" class="btn btn-sm btn-p" wire:click="openInvoice"><x-icon name="file" :size="14" />Send invoice</button>@endif
        </x-slot:act>
        <div class="row" style="margin-bottom:12px;flex-wrap:wrap"><x-badge :status="$pct >= 100 ? 'ok' : ($pct ? 'warn' : 'draft')" :label="$pct >= 100 ? 'Fully received' : ($pct ? 'Partly received' : 'Not received')" /><div class="row grow" style="min-width:200px"><span class="mono">{{ $pct }}%</span><div class="prog {{ $pct >= 100 ? 'ok' : '' }}" style="flex:1"><i style="width:{{ $pct }}%"></i></div></div></div>
        <div class="tbl-wrap"><table class="tbl compact" style="min-width:0"><thead><tr><th>Item</th><th class="num">Ordered</th><th class="num">Received</th><th class="num">Still to come</th>@if ($handing)<th class="num">Handed over</th><th class="num">At the site</th>@endif<th>Progress</th></tr></thead><tbody>
            @foreach ($po->items as $i)
                @php $g = $received[$i->id] ?? 0; $ip = $i->quantity_milli ? (int) min(100, intdiv($g * 100, $i->quantity_milli)) : 0; @endphp
                <tr><td class="t1">{{ $i->name }}</td><td class="num mono">{{ Money::qty($i->quantity_milli) }} <span class="faint">{{ $i->unit }}</span></td><td class="num mono b">{{ Money::qty($g) }}</td><td class="num mono">{{ Money::qty(max(0, $i->quantity_milli - $g)) }}</td>@if ($handing)<td class="num mono">{{ isset($hlines[$i->id]) ? Money::qty($hlines[$i->id]['handed']) : '-' }}</td><td class="num mono b">{{ isset($hlines[$i->id]) ? Money::qty($hlines[$i->id]['at']) : '-' }}</td>@endif<td><div style="min-width:110px"><div class="prog {{ $ip >= 100 ? 'ok' : '' }}"><i style="width:{{ $ip }}%"></i></div></div></td></tr>
            @endforeach
        </tbody></table></div>
        @if ($grns->isNotEmpty())
            <h3 class="lbl" style="margin:16px 0 8px">Receipts</h3>
            <ul class="list" style="border:1px solid var(--line);border-radius:12px">@foreach ($grns as $g)<li><div class="grow"><div class="t1 mono">{{ $g->number }}</div><div class="muted sm">{{ $g->received_on->format('j M Y') }} · {{ $g->receiver->name }} · {{ $g->items->count() }} line(s){{ $g->note ? ' · ' . $g->note : '' }}</div></div>@if ($g->items->sum('rejected_milli'))<x-badge status="warn" label="Some rejected" />@endif</li>@endforeach</ul>
        @endif
        @if ($handing)
            <h3 class="lbl" style="margin:16px 0 8px">Hand-overs</h3>
            @if ($hos->isEmpty())<p class="faint">@if ($hgot > 0)Nothing has been handed over yet. The goods are at the site.@else Nothing to hand over yet: the goods have not arrived.@endif</p>
            @else<ul class="list" style="border:1px solid var(--line);border-radius:12px">@foreach ($hos as $h)<li wire:key="ho-{{ $h->id }}"><div class="grow"><div class="t1 mono">{{ $h->number }}</div><div class="muted sm">{{ $h->created_at->format('j M Y') }} · <asis-48 style="display:inline">{{ $h->giver?->name }}</asis-48> <span>to</span> <asis-48 style="display:inline">{{ $h->receiver?->name }}</asis-48> · {{ $h->items->count() }} line(s)@if ($h->note) · <asis-48 style="display:inline">{{ $h->note }}</asis-48>@endif @if ($h->return_note) · <asis-48 style="display:inline">{{ $h->return_note }}</asis-48>@endif</div></div><x-badge :status="['open' => 'info', 'confirmed' => 'ok', 'returned' => 'bad'][$h->status] ?? 'draft'" :label="$h->statusLabel()" />@if ($h->status === 'open' && in_array($h->id, $mayConfirm, true))<button type="button" class="btn btn-sm" x-on:click="$dispatch('line-act', { what: 'cf' })">Confirm</button>@endif</li>@endforeach</ul>@endif
        @endif
        <h3 class="lbl" style="margin:16px 0 8px">Invoices</h3>
        @if ($invoices->isEmpty())<p class="faint">No invoices on this order yet.</p>
        @else<ul class="list" style="border:1px solid var(--line);border-radius:12px">@foreach ($invoices as $v)<li class="click" data-href="{{ route('invoices.show', $v) }}" tabindex="0" style="cursor:pointer"><div class="grow"><div class="t1">Invoice <span class="mono">{{ $v->supplier_ref }}</span></div><div class="muted sm"><span class="mono">{{ $v->number }}</span> · {{ $v->issued_on->format('j M Y') }}</div></div><b class="mono">{{ Money::format($v->total_cents, $v->currency) }}</b><x-badge :status="['matched' => 'ok', 'disputed' => 'bad', 'approved' => 'info', 'paid' => 'ok', 'rejected' => 'bad'][$v->status] ?? 'info'" :label="$v->statusLabel()" /><x-icon name="right" /></li>@endforeach</ul>@endif
    </x-card></div>

    @elseif ($tab === 'terms')
    <x-card title="Terms"><dl class="kv" style="grid-template-columns:140px 1fr">
                <dt>Supplier</dt><dd>{{ $po->supplier->name }}</dd><dt>Payment terms</dt><dd>{{ $po->payment_terms ?: '-' }}</dd>@if ($sourcing && $po->company)<dt>Company</dt><dd>{{ $po->company->name }}</dd>@endif<dt>Deliver to</dt><dd>{{ $po->delivery_location ?: '-' }}@if ($po->site?->contact_name)<div class="muted sm">{{ $po->site->contact_name }}@if ($po->site->contact_phone), {{ $po->site->contact_phone }}@endif</div>@endif @if ($po->site?->receiving_hours)<div class="muted sm">Receiving hours: {{ $po->site->receiving_hours }}</div>@endif
                    @if ($sourcing && $po->status === 'draft' && $companies->isNotEmpty())@perm('orders', 'E')<div style="margin-top:6px"><button type="button" class="btn btn-sm" wire:click="place">Change delivery site</button></div>@endperm @endif</dd><dt>Expected</dt><dd>{{ $po->expected_at?->format('j M Y') ?? '-' }}</dd><dt>Currency</dt><dd>{{ $po->currency }}</dd>
                @if ($sourcing && $po->award_justification)<dt>Award note</dt><dd>{{ $po->award_justification }}</dd>@endif
            </dl></x-card>
    @elseif ($tab === 'history')
    <x-card title="History"><x-history :logs="$logs" /></x-card>
    @endif
    {{-- The steps stay on the page whatever tab is open: the flow and the drawers open their windows. --}}
    @if ($sourcing)<div @class(['pw-off' => $tab !== 'process'])><livewire:line.card type="purchase_order" :doc-id="$po->id" :key="'line-purchase_order-' . $po->id" /></div>@endif

    @if ($modal === 'schedule')
        <x-modal title="Delivery schedule" :wide="true">
            <div class="stack" style="gap:16px">
                @foreach ($po->items as $item)
                    <div class="sch-i" wire:key="sch-{{ $item->id }}"><div class="row" style="justify-content:space-between;gap:10px"><b><asis-48>{{ $item->name }}</asis-48></b><span class="muted sm">Ordered: <span class="mono">{{ Money::qty($item->quantity_milli) }}</span> <asis-48>{{ $item->unit }}</asis-48></span></div>
                        @foreach ($plan[$item->id] ?? [] as $n => $row)
                            <div class="sch-r" wire:key="sch-{{ $item->id }}-{{ $n }}"><label class="sr" for="sd-{{ $item->id }}-{{ $n }}">Date</label><input id="sd-{{ $item->id }}-{{ $n }}" type="date" class="input" wire:model="plan.{{ $item->id }}.{{ $n }}.due_on">
                                <label class="sr" for="sq-{{ $item->id }}-{{ $n }}">Quantity</label><input id="sq-{{ $item->id }}-{{ $n }}" class="input mono" inputmode="decimal" placeholder="0" wire:model="plan.{{ $item->id }}.{{ $n }}.quantity">
                                <button type="button" class="icon-btn" wire:click="dropDelivery({{ $item->id }}, {{ $n }})" aria-label="Remove this delivery"><x-icon name="trash" :size="15" /></button></div>
                        @endforeach
                        <button type="button" class="btn btn-sm" wire:click="addDelivery({{ $item->id }})"><x-icon name="plus" :size="14" />Add a delivery</button></div>
                @endforeach
                <p class="muted sm" style="margin:0">The deliveries of a line must add up to the ordered quantity. A line left empty keeps the delivery date of the order.</p>
            </div>
            <x-slot:foot>@if ($schedule)<button type="button" class="btn btn-d" wire:click="clearSchedule" wire:confirm="Remove the delivery schedule of this order?">Remove the schedule</button>@endif<span style="flex:1"></span><button type="button" class="btn" x-on:click="bye()">Cancel</button><button type="button" class="btn btn-p" wire:click="saveSchedule" wire:loading.attr="disabled">Save schedule</button></x-slot:foot>
        </x-modal>
    @endif

    @if ($modal === 'receipt')
        <x-modal title="Record a goods receipt" :wide="true">
            <p class="muted" style="margin-bottom:12px">Enter what arrived in good order. Rejected quantities are noted and do not count as received.</p>
            <div class="tbl-wrap"><table class="tbl compact" style="min-width:0"><thead><tr><th>Item</th><th class="num">Still to come</th><th style="width:130px">Accepted</th><th style="width:130px">Rejected</th></tr></thead><tbody>
                @foreach ($po->items as $i)<tr><td class="t1">{{ $i->name }}</td><td class="num mono">{{ Money::qty(max(0, $i->quantity_milli - ($received[$i->id] ?? 0))) }} <span class="faint">{{ $i->unit }}</span></td><td><input class="input mono" inputmode="decimal" wire:model="acc.{{ $i->id }}" aria-label="Accepted quantity of {{ $i->name }}"></td><td><input class="input mono" inputmode="decimal" wire:model="rej.{{ $i->id }}" aria-label="Rejected quantity of {{ $i->name }}" placeholder="0"></td></tr>@endforeach
            </tbody></table></div>
            <div class="fgrid" style="margin-top:14px"><x-field label="Received on" for="grn-d"><input id="grn-d" type="date" class="input" max="{{ \App\Support\UserTime::today() }}" wire:model="rdate"></x-field><x-field label="Note" for="grn-n" :opt="true"><input id="grn-n" class="input" wire:model="rnote" placeholder="Delivery note number, condition"></x-field></div>
            <x-slot:foot><button type="button" class="btn" x-on:click="bye()">Cancel</button><button type="button" class="btn btn-p" wire:click="receive" wire:loading.attr="disabled">Record receipt</button></x-slot:foot>
        </x-modal>
    @elseif ($modal === 'invoice')
        <x-modal title="Send an invoice" :wide="true">
            <div class="fgrid" style="margin-bottom:14px"><x-field label="Your invoice number" for="iv-ref"><input id="iv-ref" class="input mono" wire:model="inv.supplier_ref" autofocus></x-field><x-field label="Invoice date" for="iv-d"><input id="iv-d" type="date" class="input" max="{{ \App\Support\UserTime::today() }}" wire:model="inv.issued_on"></x-field><x-field label="Due date" for="iv-due" :opt="true"><input id="iv-due" type="date" class="input" wire:model="inv.due_on"></x-field></div>
            <div class="tbl-wrap"><table class="tbl compact" style="min-width:0"><thead><tr><th>Item</th><th class="num">Received</th><th style="width:130px">Quantity</th><th style="width:150px">Unit price</th></tr></thead><tbody>
                @foreach ($po->items as $i)<tr><td class="t1">{{ $i->name }}</td><td class="num mono">{{ Money::qty($received[$i->id] ?? 0) }} <span class="faint">{{ $i->unit }}</span></td><td><input class="input mono" inputmode="decimal" wire:model="il.{{ $i->id }}.quantity" aria-label="Invoiced quantity of {{ $i->name }}"></td><td><input class="input mono" inputmode="decimal" wire:model="il.{{ $i->id }}.price" aria-label="Unit price of {{ $i->name }}"></td></tr>@endforeach
            </tbody></table></div>
            <p class="help" style="margin-top:10px">The invoice is checked against the order prices and the quantities received. Differences are shown to the buyer.</p>
            <x-slot:foot><button type="button" class="btn" x-on:click="bye()">Cancel</button><button type="button" class="btn btn-p" wire:click="sendInvoice" wire:loading.attr="disabled">Send invoice</button></x-slot:foot>
        </x-modal>
    @endif

    @if ($modal === 'message')
        <x-modal title="Message about {{ $po->number }}"><x-field :label="$sourcing ? 'To ' . $po->supplier->name : 'To the buyer'" for="po-msg"><textarea id="po-msg" class="textarea" rows="4" wire:model="msg" autofocus></textarea></x-field>
            <x-slot:foot><button type="button" class="btn" x-on:click="bye()">Cancel</button><button type="button" class="btn btn-p" wire:click="sendMessage" wire:loading.attr="disabled"><x-icon name="send" />Send</button></x-slot:foot></x-modal>
    @endif
    @if ($modal === 'cancel')
        <x-modal title="Cancel this order?">
            <p style="margin-bottom:12px"><b class="mono">{{ $po->number }}</b> is cancelled{{ $po->status === 'issued' ? ' and the supplier is told' : '' }}. This cannot be undone.</p>
            <x-field label="Reason" for="creason"><textarea id="creason" class="textarea" rows="3" wire:model="reason" autofocus></textarea></x-field>
            <x-slot:foot><button type="button" class="btn" wire:click="close">Keep the order</button><button type="button" class="btn btn-d solid" wire:click="cancel">Cancel order</button></x-slot:foot>
        </x-modal>
    @endif
    @if ($modal === 'assign')
        <x-modal title="Tax and account assignment" :wide="true">
            @if ($taxLocked)<div style="margin-bottom:12px"><x-note kind="info">An invoice was received for this order, so the tax code can no longer change. Cost centre, project and account can.</x-note></div>@endif
            <div class="tbl-wrap"><table class="tbl compact tbl-fit"><thead><tr><th>Item</th><th style="width:150px">Tax code</th><th style="width:170px">Cost centre</th><th style="width:160px">Project</th><th style="width:160px">Ledger account</th></tr></thead><tbody>
                @if ($po->items->count() > 1)
                    <tr class="fin-all"><td><div class="b">Apply to all lines</div><button type="button" class="link sm" wire:click="assignAll">Copy to every line</button></td>
                        <td><select class="select" aria-label="Tax code for all lines" wire:model="asAll.tax_code_id" @disabled($taxLocked)><option value="">Keep</option>@foreach ($taxCodes as $t)<option value="{{ $t->id }}">{{ $t->code }}</option>@endforeach</select></td>
                        <td><select class="select" aria-label="Cost centre for all lines" wire:model="asAll.cost_center_id"><option value="">Keep</option>@foreach ($costCenters as $c)<option value="{{ $c->id }}">{{ $c->code }} - {{ $c->name }}</option>@endforeach</select></td>
                        <td><select class="select" aria-label="Project for all lines" wire:model="asAll.project_id"><option value="">Keep</option>@foreach ($projects as $c)<option value="{{ $c->id }}">{{ $c->code }} - {{ $c->name }}</option>@endforeach</select></td>
                        <td><select class="select" aria-label="Ledger account for all lines" wire:model="asAll.ledger_account_id"><option value="">Keep</option>@foreach ($accounts as $c)<option value="{{ $c->id }}">{{ $c->code }} - {{ $c->name }}</option>@endforeach</select></td></tr>
                @endif
                @foreach ($po->items as $i)
                    <tr wire:key="as-{{ $i->id }}"><td><div class="t1">{{ $i->name }}</div><div class="t2 mono">{{ Money::format($i->total_cents, $po->currency) }}</div></td>
                        <td><select class="select" aria-label="Tax code for {{ $i->name }}" wire:model="as.{{ $i->id }}.tax_code_id" @disabled($taxLocked)><option value="">None</option>@foreach ($taxCodes as $t)<option value="{{ $t->id }}">{{ $t->code }} - {{ \App\Support\Tax::percent($t->rate_bp) }}</option>@endforeach</select></td>
                        <td><select class="select" aria-label="Cost centre for {{ $i->name }}" wire:model="as.{{ $i->id }}.cost_center_id"><option value="">None</option>@foreach ($costCenters as $c)<option value="{{ $c->id }}">{{ $c->code }} - {{ $c->name }}</option>@endforeach</select></td>
                        <td><select class="select" aria-label="Project for {{ $i->name }}" wire:model="as.{{ $i->id }}.project_id"><option value="">None</option>@foreach ($projects as $c)<option value="{{ $c->id }}">{{ $c->code }} - {{ $c->name }}</option>@endforeach</select></td>
                        <td><select class="select" aria-label="Ledger account for {{ $i->name }}" wire:model="as.{{ $i->id }}.ledger_account_id"><option value="">None</option>@foreach ($accounts as $c)<option value="{{ $c->id }}">{{ $c->code }} - {{ $c->name }}</option>@endforeach</select></td></tr>
                @endforeach
            </tbody></table></div>
            @if ($costCenters->isEmpty() && $taxCodes->isEmpty())<p class="help" style="margin-top:10px">Nothing to choose from yet. An administrator adds tax codes, cost centres, projects and accounts under Finance, Tax &amp; accounts.</p>@endif
            <x-slot:foot><button type="button" class="btn" wire:click="close">Cancel</button><button type="button" class="btn btn-p" wire:click="saveAssign" wire:loading.attr="disabled">Save</button></x-slot:foot>
        </x-modal>
    @endif
    @if ($modal === 'place')
        <x-modal title="Company and delivery site">
            <form class="stack" wire:submit="savePlace" id="poPlace" novalidate><x-place :companies="$companies" :company="$pl['company_id'] ?? ''" model="pl" /></form>
            <x-slot:foot><button type="button" class="btn" wire:click="close">Cancel</button><button type="submit" form="poPlace" class="btn btn-p">Save</button></x-slot:foot>
        </x-modal>
    @endif
</div>
