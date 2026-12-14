<div>
    <x-ph title="Spend analysis" desc="Where the money goes, how much is under contract and where savings leak. Click any row to see the orders behind it." :crumbs="[['Spend analysis']]">
        <select class="input" wire:model.live="year">@foreach ($years as $y)<option value="{{ $y }}">{{ $y }}</option>@endforeach</select>
        <button type="button" class="btn" wire:click="export"><x-icon name="download" />Export</button>
    </x-ph>
    <x-strip :items="$strip" />
    <div class="grid g-2-1" style="align-items:start">
        <x-card title="Committed spend by month" sub="Whole units, {{ $o['year'] }}">{!! $area !!}</x-card>
        <x-card title="Contract coverage" sub="Under contract vs off contract">{!! $donut !!}</x-card>
    </div>
    <div class="grid g-1-2" style="align-items:start;margin-top:var(--s4)">
        <div class="stack">
            <x-card title="Concentration & tail">
                <x-facts :items="$facts" />
                <p class="help" style="margin-top:var(--s3)">The tail is the many small suppliers that together make up the last fifth of spend. It is where off-contract and maverick buying usually hides, so it is the first place to consolidate.</p>
            </x-card>
            @if ($o['tailCount'] > 0)
                <x-card title="Consolidation opportunity" sub="Tail spend">
                    <div class="note warn">
                        <div class="t1">{{ $o['tailCount'] }} small suppliers worth {{ $fmt($o['tailSpend']) }}</div>
                        <div class="t2">Replace them with one competitive request to cut cost and admin.</div>
                    </div>
                    @if ($canRequest)<button class="btn btn-p" style="margin-top:var(--s3)" wire:click="consolidate" wire:loading.attr="disabled"><x-icon name="plus" />Start consolidation RFQ</button>@endif
                </x-card>
            @endif
        </div>
        <x-card :flush="true">
            <x-slot:act>
                <div class="tabs" role="tablist">
                    @foreach (['category' => 'By category', 'supplier' => 'By supplier', 'department' => 'By department', 'month' => 'By month'] as $k => $l)
                        <button type="button" role="tab" aria-selected="{{ $dim === $k ? 'true' : 'false' }}" class="tab {{ $dim === $k ? 'on' : '' }}" wire:click="setDim('{{ $k }}')">{{ $l }}</button>
                    @endforeach
                </div>
            </x-slot:act>
            @if ($o['rows']->isEmpty())<div class="card-b"><x-empty icon="chart" title="No spend yet" text="Issued purchase orders for this year will appear here." /></div>
            @else<div class="tbl-wrap"><table class="tbl"><thead><tr><th>{{ ucfirst($dim) }}</th><th style="width:40%">Share</th><th class="num">Committed</th><th class="num hide-md">Orders</th></tr></thead><tbody>
                @foreach ($o['rows']->take(14) as $r)
                    <tr class="click" wire:click="drillTo(@js($r['name']))" tabindex="0">
                        <td class="tmain"><div class="t1">{{ $r['name'] }}</div></td>
                        <td><div class="prog" style="width:100%"><i style="width:{{ max(2, round($r['cents'] * 100 / $max)) }}%"></i></div></td>
                        <td class="num mono">{{ $fmt($r['cents']) }}</td>
                        <td class="num mono hide-md">{{ $r['orders'] ?: '-' }}</td>
                    </tr>
                @endforeach
            </tbody></table></div>@endif
        </x-card>
    </div>

    @if ($modal === 'drill')
        <x-drawer :title="$po ? $po->number : $drill">
            @if ($po)
                <div class="stack">
                    <button type="button" class="btn btn-sm" wire:click="backToOrders"><x-icon name="left" :size="14" />Back to {{ $drill }}</button>
                    <x-order-detail :po="$po" :context="[['Share of ' . $drill, $o['total'] > 0 ? round(($po->total_cents / $o['total']) * 100, 1) . '%' : '-', 'of the ' . $o['year'] . ' committed spend', false]]" />
                </div>
            @else
                <div class="stack">
                    <p class="muted">Orders in {{ $o['year'] }} behind <b>{{ $drill }}</b>. Open one to see its lines and spend here.</p>
                    @if ($drawerOrders->isEmpty())<x-empty icon="box" title="No orders" text="Nothing matched this selection." />
                    @else<ul class="list">@foreach ($drawerOrders as $row)
                        <li class="click" wire:click="openPo({{ $row->id }})" tabindex="0"><div class="grow"><div class="t1">{{ $row->supplier->name }}</div><div class="t2 mono">{{ $row->number }} · {{ $row->created_at->format('j M Y') }}</div></div><b class="mono">{{ $fmt($row->total_cents) }}</b></li>
                    @endforeach</ul>@endif
                </div>
            @endif
            <x-slot:foot><button class="btn" wire:click="close">Close</button></x-slot:foot>
        </x-drawer>
    @endif
</div>
