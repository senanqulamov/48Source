@php use App\Support\Money; @endphp
<div>
    <x-ph title="Purchase orders" :desc="$supplierSide ? 'Orders you have won. Acknowledge them, dispatch, then invoice.' : 'An award becomes a purchase order. Issue it, follow it to the site, and hand the goods over to the people who asked.'" :crumbs="[['Purchase orders']]" />
    @php
        $quick = ['' => ['All', $counts->sum()]];
        foreach (\App\Models\PurchaseOrder::STATUSES as $k => $l) { if (! ($supplierSide && $k === 'draft') && (($counts[$k] ?? 0) || in_array($k, ['issued', 'in_transit', 'delivered']))) { $quick[$k] = [$l, $counts[$k] ?? 0]; } }
        if (! $supplierSide && ($waiting || $site)) { $quick['site'] = ['At the site', $waiting]; }
    @endphp
    @if ($site)
        <x-dt :lw="$this" :rows="$rows" id="pos" search="Search order, goods, person or site" label="Search goods at the sites" noun="orders" :quick="$quick" :facets="['site' => ['Site', $sites]]">
            <x-slot:empty><x-empty icon="box" title="Nothing is waiting at the sites" text="Goods that are received appear here until they are handed over and confirmed." /></x-slot:empty>
            <x-slot:head><th>Order</th><th>Goods</th><th>For whom</th><th class="hide-md">Site</th><th style="width:150px">Handed over</th><th>Hand-over due</th><th></th></x-slot:head>
            @foreach ($rows as $r)
                @php $po = $r['po']; $req = $r['req']; $pc = $r['got'] > 0 ? min(100, (int) round($r['handed'] * 100 / $r['got'])) : 0; @endphp
                <tr wire:key="ps-{{ $po->id }}" class="click" data-href="{{ route('orders.show', $po) }}?tab=receipts" tabindex="0">
                    <td class="mono b" style="white-space:nowrap">{{ $po->number }}</td>
                    <td style="min-width:200px;white-space:normal"><div class="b"><asis-48>{{ $req->title }}</asis-48></div><div class="muted sm"><span>at the site since</span> {{ $r['since']->format('j M') }}</div></td>
                    <td><div class="b" style="white-space:nowrap"><asis-48>{{ $req->requester?->name }}</asis-48></div><div class="muted sm"><asis-48>{{ $req->department?->name }}</asis-48></div></td>
                    <td class="hide-md"><div style="white-space:nowrap"><asis-48>{{ $po->site?->name ?? '-' }}</asis-48></div>@if ($po->site?->keeper)<div class="muted sm"><span>Keeper:</span> <asis-48 style="display:inline">{{ $po->site->keeper->name }}</asis-48></div>@endif</td>
                    <td><div class="row" style="gap:8px"><div class="prog ok" style="flex:1"><i style="width:{{ $pc }}%"></i></div><span class="mono xs" style="white-space:nowrap">{{ Money::qty($r['handed']) }} / {{ Money::qty($r['got']) }}</span></div></td>
                    <td style="white-space:nowrap">@if ($r['at'] <= 0)<x-badge status="info" label="To confirm" />@elseif ($r['late'])<span class="badge b-bad"><span>Late</span> <span class="mono">{{ $r['late'] }}</span> <span>d</span></span>@else<span class="badge b-ok">{{ $r['due']->format('j M') }}</span>@endif</td>
                    <td style="text-align:right;white-space:nowrap">@if ($mayGive[$po->id] ?? false)<a class="btn btn-sm" href="{{ route('orders.show', $po) }}?tab=receipts" wire:navigate>Hand over</a>@endif</td>
                </tr>
            @endforeach
        </x-dt>
    @else
    <x-dt :lw="$this" :rows="$rows" id="po" :keys="$rows->pluck('number')" search="Search order, request or {{ $supplierSide ? 'buyer' : 'supplier' }}" label="Search purchase orders" noun="orders" :guide="['draft' => ['Draft', 'Created by the award. Not yet sent to the supplier.'], 'issued' => ['Issued', 'Sent. Waiting for the supplier to acknowledge.'], 'acknowledged' => ['Acknowledged', 'The supplier accepted the order.'], 'in_transit' => ['In transit', 'Goods are on the way. Record receipts as they arrive.'], 'delivered' => ['Delivered', 'Everything arrived. Waiting for the invoice.'], 'invoiced' => ['Invoiced', 'The supplier sent an invoice.'], 'cancelled' => ['Cancelled', 'Stopped before delivery.']]" :all="$counts->sum()" :quick="$quick"
          :facets="$supplierSide ? [] : ['sup' => ['Supplier', $sups]]" :cols="['rfq' => 'Related RFQ', 'buyer' => 'Buyer', 'created_at' => 'Issued', 'expected_at' => 'Delivery due']" :export="true">
        <x-slot:empty><x-empty icon="award" title="No purchase orders yet" :text="$supplierSide ? 'When you win a request, the order appears here.' : 'Award a request to create the first order.'" /></x-slot:empty>
        <x-slot:head>
            <x-th col="number">Order</x-th><th>{{ $supplierSide ? 'Buyer' : 'Supplier' }}</th><th class="hide-md" data-c="rfq">Related RFQ</th><th class="hide-lg" data-c="buyer">{{ $supplierSide ? 'Contact' : 'Buyer' }}</th>
            <x-th col="total_cents" :num="true">Amount</x-th><x-th col="created_at" :sort="$sort ?: 'created_at'" cls="hide-sm">Issued</x-th><x-th col="expected_at" cls="hide-md">Delivery due</x-th><x-th col="status">Status</x-th>
        </x-slot:head>
        @foreach ($rows as $p)
            <tr wire:key="p-{{ $p->id }}" class="click {{ in_array($p->number, $selected, true) ? 'sel' : '' }}" data-href="{{ route('orders.show', $p) }}" tabindex="0">
                <td class="hide-sm"><input type="checkbox" class="chk" value="{{ $p->number }}" wire:model.live="selected" aria-label="Select row"></td>
                <td class="mono b" style="white-space:nowrap">{{ $p->number }}</td>
                <td class="tmain"><div class="t1">{{ $supplierSide ? config('app.org', 'Buyer organisation') : $p->supplier->name }}</div><div class="t2 trunc">{{ $p->subject() }}</div></td>
                <td class="hide-md mono" data-c="rfq">{{ $p->sourceNumber() }}</td><td class="hide-lg" data-c="buyer">{{ $p->buyer->name }}</td>
                <td class="num mono b">{{ Money::format($p->total_cents, $p->currency) }}</td>
                <td class="hide-sm" data-c="created_at" style="white-space:nowrap">{{ $p->created_at->format('j M Y') }}</td><td class="hide-md" data-c="expected_at" style="white-space:nowrap">{{ $p->expected_at?->format('j M Y') ?? '-' }}</td>
                <td><x-badge :status="$p->status" :label="$p->statusLabel()" /></td>
            </tr>
        @endforeach
        <x-slot:foot>{{ Money::format($pageTotal, 'USD') }} on this page</x-slot:foot>
        <x-slot:bulk><button type="button" class="bb-btn" wire:click="exportSelected"><x-icon name="download" :size="15" />Export</button></x-slot:bulk>
    </x-dt>
    @endif
</div>
