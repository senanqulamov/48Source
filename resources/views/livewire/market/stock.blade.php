@php
    use App\Support\Money; use App\Models\StockLevel; use App\Models\StockMove; use App\Models\StockCount;
    $signed = fn (int $q) => ($q > 0 ? '+' : ($q < 0 ? '-' : '')) . Money::qty(abs($q));
    $tone = ['out' => 'bad', 'low' => 'warn', 'ok' => 'ok', 'over' => 'info'];
    $moveTone = ['opening' => 'info', 'receipt' => 'ok', 'sale' => 'info', 'reserve' => 'info', 'release' => 'ok', 'transfer_in' => 'mute', 'transfer_out' => 'mute', 'adjust' => 'warn', 'write_off' => 'bad', 'count' => 'warn'];
    $countTone = ['counting' => 'warn', 'posted' => 'ok', 'cancelled' => 'mute'];
@endphp
<div class="stk">
    <x-ph title="Stock control" :desc="$admin ? 'Stock of every seller on the marketplace: what is on hand, what is reserved for orders, what moved and why.' : 'What you have on hand in each warehouse, what is reserved for orders and what is free to sell. Every change is a movement with a reason.'" :crumbs="[['Stock control']]">
        @if ($canEdit)
            <button type="button" class="btn" wire:click="move('transfer')"><x-icon name="right" />Transfer</button>
            <button type="button" class="btn" wire:click="move('adjust')"><x-icon name="edit" />Adjust</button>
            <button type="button" class="btn" wire:click="startCount"><x-icon name="clip" />Stock count</button>
            <button type="button" class="btn btn-p" wire:click="move('receipt')"><x-icon name="plus" />Receive stock</button>
        @endif
    </x-ph>
    <x-strip :items="$strip" />
    <x-tabs :on="$tab" :tabs="$tabs" />

    @if ($tab === 'levels' || $tab === 'reorder')
        <x-dt :lw="$this" :rows="$rows" :id="'stk' . $tab" search="Search product or SKU" label="Search stock" noun="stock lines" :all="$tab === 'levels' ? $tabs['levels'][1] : $tabs['reorder'][1]" :quick="$quick" :facets="$facets" :export="true"
            :cols="$tab === 'levels' ? ['wh' => 'Warehouse', 'reserved' => 'Reserved', 'reorder' => 'Reorder at', 'value' => 'Value'] : ['wh' => 'Warehouse', 'target' => 'Fill up to', 'cost' => 'Cost']">
            <x-slot:empty>
                @if ($tab === 'reorder')<x-empty icon="check" title="Nothing to reorder" text="Every product with a reorder level is above it. Set reorder levels on the Stock levels tab." />
                @else<x-empty icon="box" title="No stock yet" text="Stock appears here as soon as a product is on the price list. Receive stock to add to it.">@if ($canEdit)<button type="button" class="btn btn-p" wire:click="move('receipt')">Receive stock</button>@endif</x-empty>@endif
            </x-slot:empty>
            <x-slot:head>
                <x-th col="name">Product</x-th><th class="hide-sm" data-c="wh">Warehouse</th>
                @if ($tab === 'levels')
                    <x-th col="on_hand_milli" :num="true">On hand</x-th><x-th col="reserved_milli" :num="true" cls="hide-md">Reserved</x-th><x-th col="free" :num="true">Available</x-th><x-th col="reorder_milli" :num="true" cls="hide-md">Reorder at</x-th><th class="num hide-sm" data-c="value">Value</th><th data-c="status">Status</th>
                @else
                    <x-th col="free" :num="true">Available</x-th><x-th col="reorder_milli" :num="true">Reorder at</x-th><th class="num hide-md" data-c="target">Fill up to</th><th class="num" data-c="suggest">Suggested order</th><th class="num hide-sm" data-c="cost">Cost</th>@if ($canEdit)<th style="width:110px"></th>@endif
                @endif
            </x-slot:head>
            @foreach ($rows as $l)
                @php $st = $l->state(); $free = $l->available(); $unit = $l->offer->product->unit; $cost = (int) $l->offer->avg_cost_cents; @endphp
                <tr wire:key="sl-{{ $l->id }}" class="click" wire:click="show({{ $l->id }})" tabindex="0" wire:keydown.enter="show({{ $l->id }})">
                    <td class="tmain" data-c="name"><div class="t1">{{ $l->offer->product->name }}</div><div class="t2"><span class="mono">{{ $l->offer->product->sku }}</span>@if ($admin) <span>· {{ $l->store->name }}</span>@endif</div></td>
                    <td class="hide-sm" data-c="wh">{{ $l->warehouse->name }}</td>
                    @if ($tab === 'levels')
                        <td class="num" data-c="on_hand_milli"><span class="mono b">{{ Money::qty($l->on_hand_milli) }}</span> <span class="muted sm">{{ $unit }}</span></td>
                        <td class="num mono hide-md" data-c="reserved">{{ $l->reserved_milli ? Money::qty($l->reserved_milli) : '-' }}</td>
                        <td class="num mono b" data-c="free" @if ($free <= 0) style="color:var(--bad)" @endif>{{ Money::qty($free) }}</td>
                        <td class="num mono hide-md" data-c="reorder">{{ $l->reorder_milli === null ? '-' : Money::qty($l->reorder_milli) }}</td>
                        <td class="num mono hide-sm" data-c="value">{{ $cost ? Money::format(Money::lineTotal($cost, max(0, $l->on_hand_milli)), $l->offer->currency) : '-' }}</td>
                        <td data-c="status"><x-badge :status="$tone[$st]" :label="StockLevel::STATES[$st]" /></td>
                    @else
                        <td class="num mono b" data-c="free" style="color:var(--{{ $free <= 0 ? 'bad' : 'warn' }})">{{ Money::qty($free) }}</td>
                        <td class="num mono" data-c="reorder_milli">{{ Money::qty($l->reorder_milli) }}</td>
                        <td class="num mono hide-md" data-c="target">{{ $l->target_milli === null ? '-' : Money::qty($l->target_milli) }}</td>
                        <td class="num" data-c="suggest"><span class="mono b">{{ Money::qty($l->suggested()) }}</span> <span class="muted sm">{{ $unit }}</span></td>
                        <td class="num mono hide-sm" data-c="cost">{{ $cost ? Money::format(Money::lineTotal($cost, $l->suggested()), $l->offer->currency) : '-' }}</td>
                        @if ($canEdit)<td class="num"><button type="button" class="btn btn-sm" wire:click.stop="move('receipt', {{ $l->id }})">Receive</button></td>@endif
                    @endif
                </tr>
            @endforeach
        </x-dt>
    @elseif ($tab === 'moves')
        <x-dt :lw="$this" :rows="$rows" id="stkmoves" search="Search product, document or note" label="Search movements" noun="movements" :all="$tabs['moves'][1]" :quick="$quick" quickLabel="Direction" :facets="$facets" :export="true" :cols="['wh' => 'Warehouse', 'balance' => 'Stock after', 'ref' => 'Document', 'by' => 'Posted by']">
            <x-slot:empty><x-empty icon="clock" title="No movements yet" text="Every receipt, sale, transfer and correction is listed here with who posted it." /></x-slot:empty>
            <x-slot:head><x-th col="created_at" :sort="$sort ?: 'created_at'">Date</x-th><th data-c="type">Type</th><th data-c="name">Product</th><th class="hide-sm" data-c="wh">Warehouse</th><x-th col="quantity_milli" :num="true">Quantity</x-th><th class="num hide-md" data-c="balance">Stock after</th><th class="hide-md" data-c="ref">Document</th><th class="hide-md" data-c="by">Posted by</th></x-slot:head>
            @foreach ($rows as $m)
                <tr wire:key="sm-{{ $m->id }}" data-plain>
                    <td class="mono" data-c="created_at" style="white-space:nowrap">{{ $m->created_at->format('j M Y H:i') }}</td>
                    <td data-c="type"><x-badge :status="$moveTone[$m->type] ?? 'mute'" :label="$m->label()" /></td>
                    <td class="tmain" data-c="name"><div class="t1">{{ $m->offer->product->name }}</div><div class="t2"><span class="mono">{{ $m->offer->product->sku }}</span>@if ($admin) <span>· {{ $m->store->name }}</span>@endif @if ($m->reason)<span>· {{ $m->reason }}</span>@endif</div></td>
                    <td class="hide-sm" data-c="wh">{{ $m->warehouse->name }}</td>
                    <td class="num" data-c="quantity_milli">@if ($m->quantity_milli)<span class="mono b {{ $m->quantity_milli > 0 ? 'stk-up' : 'stk-down' }}">{{ $signed($m->quantity_milli) }}</span>@else<span class="mono muted" title="Reserved quantity">{{ $signed($m->reserved_milli) }}</span>@endif</td>
                    <td class="num mono hide-md" data-c="balance">{{ Money::qty($m->balance_milli) }}</td>
                    <td class="mono hide-md" data-c="ref">{{ $m->reference ?? '-' }}</td>
                    <td class="hide-md" data-c="by">{{ $m->user?->name ?? 'System' }}</td>
                </tr>
            @endforeach
        </x-dt>
    @elseif ($tab === 'counts')
        <x-dt :lw="$this" :rows="$rows" id="stkcounts" search="Search count or warehouse" label="Search stock counts" noun="stock counts" :all="$tabs['counts'][1]" :quick="$quick" :export="true" :cols="['by' => 'Started by', 'diff' => 'Differences']">
            <x-slot:empty><x-empty icon="clip" title="No stock counts yet" text="Count a warehouse to compare the shelf with the system. Differences are posted in one step.">@if ($canEdit)<button type="button" class="btn btn-p" wire:click="startCount">Start a count</button>@endif</x-empty></x-slot:empty>
            <x-slot:head><x-th col="number">Count</x-th><th data-c="wh">Warehouse</th><x-th col="created_at" cls="hide-sm">Started</x-th><th class="hide-md" data-c="by">Started by</th><th class="num" data-c="lines">Counted</th><th class="num hide-sm" data-c="diff">Differences</th><th data-c="status">Status</th></x-slot:head>
            @foreach ($rows as $c)
                @php $done = $c->lines->whereNotNull('counted_milli')->count(); $diff = $c->lines->filter(fn ($x) => $x->difference())->count(); @endphp
                <tr wire:key="sc-{{ $c->id }}" class="click" wire:click="openCount({{ $c->id }})" tabindex="0" wire:keydown.enter="openCount({{ $c->id }})">
                    <td class="mono b" data-c="number">{{ $c->number }}</td>
                    <td class="tmain" data-c="wh"><div class="t1">{{ $c->warehouse->name }}</div>@if ($admin)<div class="t2">{{ $c->store->name }}</div>@endif</td>
                    <td class="hide-sm" data-c="created_at">{{ $c->created_at->format('j M Y') }}</td><td class="hide-md" data-c="by">{{ $c->starter?->name ?? '-' }}</td>
                    <td class="num mono" data-c="lines">{{ $done }} / {{ $c->lines->count() }}</td>
                    <td class="num mono hide-sm" data-c="diff" @if ($diff) style="color:var(--warn);font-weight:600" @endif>{{ $diff }}</td>
                    <td data-c="status"><x-badge :status="$countTone[$c->status]" :label="StockCount::STATUSES[$c->status]" /></td>
                </tr>
            @endforeach
        </x-dt>
    @elseif ($tab === 'analysis')
        @if (! $an['products'])<x-card><x-empty icon="chart" title="Nothing to analyse yet" text="The analysis appears when products have stock." /></x-card>
        @else
            <div class="an-kpi">
                <div><span class="lbl">Stock value at cost</span><b class="mono">{{ Money::format($an['total'], 'USD', false) }}</b><span class="muted xs">{{ $an['products'] }} <span>products</span></span></div>
                <div><span class="lbl">Sold in 30 days at cost</span><b class="mono">{{ Money::format($an['sold30'], 'USD', false) }}</b><span class="muted xs">{{ $an['moving'] }} <span>products sold</span></span></div>
                <div><span class="lbl">Days of stock</span><b class="mono">{{ $an['daysOfStock'] ?? '-' }}</b><span class="muted xs">at the pace of the last 30 days</span></div>
                <div><span class="lbl">Not sold for 90 days</span><b class="mono" @if ($an['deadCount']) style="color:var(--warn)" @endif>{{ Money::format($an['deadValue'], 'USD', false) }}</b><span class="muted xs">{{ $an['deadCount'] }} <span>products</span></span></div>
            </div>
            @if ($an['noCost'])<div style="margin-bottom:16px"><x-note kind="warn"><span>Products in stock without a cost:</span> <b class="mono">{{ $an['noCost'] }}</b>. <span>Their value counts as zero. Record a receipt with a cost to value them.</span></x-note></div>@endif
            <div class="grid g-2">
                <x-card title="Where the value is" sub="A products carry the first 80% of the stock value, B the next 15%, C the rest">
                    <div class="an-abc">@foreach ($an['abc'] as $class => $g)@php $w = $an['total'] > 0 ? round($g['value'] * 100 / $an['total'], 1) : 0; @endphp @if ($g['n'])<div class="an-seg an-{{ strtolower($class) }}" style="flex:{{ max(6, $w) }}" title="{{ $w }}%"><b>{{ $class }}</b><span class="mono xs">{{ $w }}%</span></div>@endif @endforeach</div>
                    <table class="tbl compact" style="min-width:0;margin-top:10px"><thead><tr><th>Class</th><th class="num">Products</th><th class="num">Value</th></tr></thead><tbody>
                        @foreach ($an['abc'] as $class => $g)<tr><td><span class="tag an-t-{{ strtolower($class) }}">{{ $class }}</span></td><td class="num mono">{{ $g['n'] }}</td><td class="num mono">{{ Money::format($g['value'], 'USD', false) }}</td></tr>@endforeach
                    </tbody></table>
                    <p class="muted sm" style="margin-top:10px">Count A products often and keep their levels tight. C products need little attention.</p>
                </x-card>
                <x-card title="Largest stock positions" :flush="true">
                    <div class="tbl-wrap"><table class="tbl compact" style="min-width:0"><thead><tr><th>Product</th><th>Class</th><th class="num">On hand</th><th class="num">Value</th></tr></thead><tbody>
                        @foreach ($an['top'] as $o)<tr><td class="t1 trunc"><asis-48>{{ $o['name'] }}</asis-48></td><td><span class="tag an-t-{{ strtolower($o['class']) }}">{{ $o['class'] }}</span></td><td class="num mono">{{ Money::qty($o['on_hand']) }} {{ $o['unit'] }}</td><td class="num mono b">{{ Money::format($o['value'], 'USD', false) }}</td></tr>@endforeach
                    </tbody></table></div>
                </x-card>
                <x-card title="Runs out first" sub="Free stock divided by what sold per day in the last 30 days" :flush="true">
                    @if (! $an['cover'])<x-empty icon="clock" title="No sales in the last 30 days" text="Days of cover appear when marketplace orders are delivered." />
                    @else<div class="tbl-wrap"><table class="tbl compact" style="min-width:0"><thead><tr><th>Product</th><th class="num">Free</th><th class="num">Sold in 30 days</th><th class="num">Days left</th></tr></thead><tbody>
                        @foreach ($an['cover'] as $o)<tr><td class="t1 trunc"><asis-48>{{ $o['name'] }}</asis-48></td><td class="num mono">{{ Money::qty($o['free']) }}</td><td class="num mono">{{ Money::qty($o['sold']) }}</td><td class="num"><x-badge :status="$o['days'] <= 7 ? 'bad' : ($o['days'] <= 21 ? 'warn' : 'ok')" :label="(string) $o['days']" /></td></tr>@endforeach
                    </tbody></table></div>@endif
                </x-card>
                <x-card title="Not sold for 90 days" sub="Money that sits on the shelf" :flush="true">
                    @if (! $an['dead'])<x-empty icon="check" title="Everything in stock has sold recently" text="Products with stock and no sale for 90 days are listed here." />
                    @else<div class="tbl-wrap"><table class="tbl compact" style="min-width:0"><thead><tr><th>Product</th><th class="num">On hand</th><th class="num">Value</th></tr></thead><tbody>
                        @foreach ($an['dead'] as $o)<tr><td class="t1 trunc"><asis-48>{{ $o['name'] }}</asis-48></td><td class="num mono">{{ Money::qty($o['on_hand']) }} {{ $o['unit'] }}</td><td class="num mono b">{{ Money::format($o['value'], 'USD', false) }}</td></tr>@endforeach
                    </tbody></table></div>@endif
                </x-card>
            </div>
            @if (count($an['byWarehouse']) > 1)<div style="margin-top:16px"><x-card title="Value by warehouse">{!! \App\Support\Chart::hbars(collect($an['byWarehouse'])->map(fn ($v, $k) => [$k, intdiv($v, 100), Money::format($v, 'USD', false)])->values()->all()) !!}</x-card></div>@endif
        @endif
    @else
        @if ($whs->isEmpty())
            <x-card><x-empty icon="store" title="No warehouses yet" text="A warehouse is any place you keep goods: a store room, the shop floor, a depot.">@if ($canEdit)<button type="button" class="btn btn-p" wire:click="warehouse">Add warehouse</button>@endif</x-empty></x-card>
        @else
            @if ($canEdit)<div class="row" style="justify-content:flex-end;margin-bottom:12px"><button type="button" class="btn" wire:click="warehouse"><x-icon name="plus" />Add warehouse</button></div>@endif
            <div class="stk-whs">
                @foreach ($whs as $w)
                    @php $s = $whStats[$w->id] ?? ['n' => 0, 'value' => 0, 'needs' => 0]; @endphp
                    <section class="card" wire:key="wh-{{ $w->id }}"><div class="card-b">
                        <div class="row" style="margin-bottom:10px"><div class="grow"><div class="b">{{ $w->name }}</div><div class="muted sm"><span class="mono">{{ $w->code }}</span>@if ($admin) <span>· {{ $w->store->name }}</span>@endif</div></div>
                            @if ($w->is_default)<span class="tag">Main</span>@endif<x-badge :status="$w->status === 'active' ? 'ok' : 'mute'" :label="$w->status === 'active' ? 'Active' : 'Closed'" /></div>
                        <dl class="kv"><dt>Address</dt><dd>{{ $w->address ?? '-' }}</dd><dt>Storekeeper</dt><dd>{{ $w->keeper ?? '-' }}</dd><dt>Products</dt><dd class="mono">{{ $s['n'] }}</dd><dt>Stock value</dt><dd class="mono">{{ Money::format($s['value'], 'USD', false) }}</dd><dt>To reorder</dt><dd class="mono">{{ $s['needs'] }}</dd></dl>
                        <div class="row" style="margin-top:14px;flex-wrap:wrap">
                            <button type="button" class="btn btn-sm" wire:click="showWarehouse({{ $w->id }})">Show stock</button>
                            @if ($canEdit)
                                @if ($w->status === 'active')<button type="button" class="btn btn-sm" wire:click="startCount({{ $w->id }})">Start a count</button>@endif
                                <button type="button" class="btn btn-sm" wire:click="warehouse({{ $w->id }})">Edit</button>
                                @if (! $w->is_default && $w->status === 'active')<button type="button" class="btn btn-sm" wire:click="makeDefault({{ $w->id }})">Make main</button>@endif
                                @if (! $w->is_default)<button type="button" class="btn btn-sm" wire:click="toggleWarehouse({{ $w->id }})">{{ $w->status === 'active' ? 'Close' : 'Open again' }}</button>@endif
                            @endif
                        </div>
                    </div></section>
                @endforeach
            </div>
        @endif
    @endif

    @if ($modal === 'move')
        @php $type = $m['type']; @endphp
        <x-modal :title="\App\Livewire\Market\Stock::FORMS[$type]">
            <p class="muted" style="margin-bottom:14px">@if ($type === 'receipt')Goods that arrived from your own supplier. A cost updates the average cost of the product.@elseif ($type === 'adjust')A correction up or down. Type the change with its sign, for example -2. The reason stays in the movement history.@elseif ($type === 'transfer')Stock leaves one warehouse and arrives in another. What buyers can order does not change.@else Damaged, expired or lost goods. They leave stock and are reported as a loss.@endif</p>
            <form class="stack" wire:submit="postMove" id="stkMove" novalidate>
                <x-field label="Product" for="smOffer"><select id="smOffer" class="select" wire:model="m.offer_id" data-search><option value="">Choose a product</option>@foreach ($offers as $o)<option value="{{ $o->id }}">{{ $o->product->name }} ({{ $o->product->sku }})@if ($admin) - {{ $o->store->name }}@endif</option>@endforeach</select></x-field>
                <div class="fin-two">
                    <x-field :label="$type === 'transfer' ? 'From warehouse' : 'Warehouse'" for="smWh"><select id="smWh" class="select" wire:model="m.warehouse_id"><option value="">Choose a warehouse</option>@foreach ($whs->where('status', 'active') as $w)<option value="{{ $w->id }}">{{ $w->name }}@if ($admin) - {{ $w->store->name }}@endif</option>@endforeach</select></x-field>
                    @if ($type === 'transfer')<x-field label="To warehouse" for="smTo"><select id="smTo" class="select" wire:model="m.to_id"><option value="">Choose a warehouse</option>@foreach ($whs->where('status', 'active') as $w)<option value="{{ $w->id }}">{{ $w->name }}@if ($admin) - {{ $w->store->name }}@endif</option>@endforeach</select></x-field>@endif
                    <x-field :label="$type === 'adjust' ? 'Change, + or -' : 'Quantity'" for="smQty"><input id="smQty" class="input mono" inputmode="decimal" wire:model="m.qty" placeholder="{{ $type === 'adjust' ? '-2' : '10' }}"></x-field>
                    @if ($type === 'receipt')<x-field label="Cost per unit" for="smCost" :opt="true"><input id="smCost" class="input mono" inputmode="decimal" wire:model="m.cost" placeholder="0.00"></x-field>
                        <x-field label="Delivery note" for="smRef" :opt="true"><input id="smRef" class="input" wire:model="m.ref" maxlength="60"></x-field>@endif
                </div>
                <x-field :label="in_array($type, ['receipt', 'transfer'], true) ? 'Note' : 'Reason'" for="smWhy" :opt="in_array($type, ['receipt', 'transfer'], true)"><input id="smWhy" class="input" wire:model="m.reason" maxlength="255"></x-field>
            </form>
            <x-slot:foot><button type="button" class="btn" wire:click="close">Cancel</button><button type="submit" form="stkMove" class="btn btn-p" wire:loading.attr="disabled">{{ ['receipt' => 'Receive', 'adjust' => 'Post adjustment', 'transfer' => 'Transfer', 'write_off' => 'Write off'][$type] }}</button></x-slot:foot>
        </x-modal>
    @endif

    @if ($modal === 'card' && $level)
        @php $unit = $level->offer->product->unit; $cost = (int) $level->offer->avg_cost_cents; $st = $level->state(); @endphp
        <x-drawer :title="$level->offer->product->name">
            <div class="row" style="margin-bottom:12px;flex-wrap:wrap"><x-badge :status="$tone[$st]" :label="StockLevel::STATES[$st]" /><span class="tag mono">{{ $level->offer->product->sku }}</span><span class="tag">{{ $level->store->name }}</span></div>
            <div class="stk-three">@foreach ([['On hand', $level->on_hand_milli], ['Reserved', $level->reserved_milli], ['Available', $level->available()]] as [$lab, $val])<div class="stk-fig"><span class="muted sm">{{ $lab }}</span><span class="mono b">{{ Money::qty($val) }}</span><span class="muted sm">{{ $unit }}</span></div>@endforeach</div>
            <dl class="kv" style="grid-template-columns:150px 1fr;margin:16px 0"><dt>Warehouse</dt><dd>{{ $level->warehouse->name }}</dd>
                <dt>Average cost</dt><dd class="mono">{{ $cost ? Money::format($cost, $level->offer->currency) : '-' }}</dd>
                <dt>Stock value</dt><dd class="mono">{{ $cost ? Money::format(Money::lineTotal($cost, max(0, $level->on_hand_milli)), $level->offer->currency) : '-' }}</dd>
                <dt>Reorder at</dt><dd class="mono">{{ $level->reorder_milli === null ? '-' : Money::qty($level->reorder_milli) }}</dd>
                <dt>Fill up to</dt><dd class="mono">{{ $level->target_milli === null ? '-' : Money::qty($level->target_milli) }}</dd></dl>
            <h3 class="stk-h">In every warehouse</h3>
            <div class="tbl-wrap"><table class="tbl compact"><thead><tr><th>Warehouse</th><th class="num">On hand</th><th class="num">Reserved</th><th class="num">Available</th></tr></thead><tbody>
                @foreach ($siblings as $s)<tr><td>{{ $s->warehouse->name }}</td><td class="num mono">{{ Money::qty($s->on_hand_milli) }}</td><td class="num mono">{{ Money::qty($s->reserved_milli) }}</td><td class="num mono b">{{ Money::qty($s->available()) }}</td></tr>@endforeach
                <tr><td class="b">Shown to buyers</td><td class="num mono b">{{ Money::qty($siblings->sum('on_hand_milli')) }}</td><td class="num mono b">{{ Money::qty($siblings->sum('reserved_milli')) }}</td><td class="num mono b">{{ Money::qty(max(0, $siblings->sum(fn ($s) => $s->available()))) }}</td></tr>
            </tbody></table></div>
            <h3 class="stk-h">Last movements</h3>
            @forelse ($lastMoves as $mv)
                <div class="stk-mv"><div class="row"><span class="b">{{ $mv->label() }}</span>@if ($mv->quantity_milli)<span class="mono b {{ $mv->quantity_milli > 0 ? 'stk-up' : 'stk-down' }}">{{ $signed($mv->quantity_milli) }}</span>@else<span class="mono muted">{{ $signed($mv->reserved_milli) }}</span>@endif<span class="sp"></span><span class="muted sm">{{ $mv->created_at->format('j M Y') }}</span></div>
                    <div class="muted sm"><span>{{ $mv->warehouse->name }}</span>@if ($mv->reference) <span class="mono">· {{ $mv->reference }}</span>@endif @if ($mv->reason)<span>· {{ $mv->reason }}</span>@endif</div></div>
            @empty<p class="muted">No movements yet.</p>@endforelse
            <x-slot:foot>@if ($canEdit)<button type="button" class="btn" wire:click="levels({{ $level->id }})">Reorder levels</button><button type="button" class="btn" wire:click="move('write_off', {{ $level->id }})">Write off</button><button type="button" class="btn" wire:click="move('transfer', {{ $level->id }})">Transfer</button><button type="button" class="btn" wire:click="move('adjust', {{ $level->id }})">Adjust</button><button type="button" class="btn btn-p" wire:click="move('receipt', {{ $level->id }})">Receive</button>@endif</x-slot:foot>
        </x-drawer>
    @endif

    @if ($modal === 'levels' && $level)
        <x-modal title="Reorder levels">
            <p class="muted" style="margin-bottom:14px"><span>{{ $level->offer->product->name }}</span> <span>· {{ $level->warehouse->name }}</span></p>
            <form class="stack" wire:submit="saveLevels" id="stkLevels" novalidate><div class="fin-two">
                <x-field label="Reorder at" for="slR" :opt="true" help="Below this the product is on the reorder list and you are told."><input id="slR" class="input mono" inputmode="decimal" wire:model="form.reorder"></x-field>
                <x-field label="Fill up to" for="slT" :opt="true" help="The suggested order brings stock back up to this level."><input id="slT" class="input mono" inputmode="decimal" wire:model="form.target"></x-field></div></form>
            <x-slot:foot><button type="button" class="btn" wire:click="close">Cancel</button><button type="submit" form="stkLevels" class="btn btn-p">Save</button></x-slot:foot>
        </x-modal>
    @endif

    @if ($modal === 'wh')
        <x-modal :title="$warehouseId ? 'Edit warehouse' : 'Add warehouse'">
            <form class="stack" wire:submit="saveWarehouse" id="stkWh" novalidate>
                @if ($stores->isNotEmpty())<x-field label="Seller" for="swStore"><select id="swStore" class="select" wire:model="form.store_id" data-search><option value="">Choose a seller</option>@foreach ($stores as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></x-field>@endif
                <div class="fin-two"><x-field label="Name" for="swName"><input id="swName" class="input" wire:model="form.name" maxlength="120" autofocus></x-field>
                    <x-field label="Code" for="swCode" :opt="true" help="Left empty, the next free code is used."><input id="swCode" class="input mono" wire:model="form.code" maxlength="20" placeholder="WH-02"></x-field></div>
                <x-field label="Address" for="swAddr" :opt="true"><input id="swAddr" class="input" wire:model="form.address" maxlength="255"></x-field>
                <x-field label="Storekeeper" for="swKeep" :opt="true"><input id="swKeep" class="input" wire:model="form.keeper" maxlength="120"></x-field>
            </form>
            <x-slot:foot><button type="button" class="btn" wire:click="close">Cancel</button><button type="submit" form="stkWh" class="btn btn-p">Save</button></x-slot:foot>
        </x-modal>
    @endif

    @if ($modal === 'count' && $count)
        @php $open = $count->status === 'counting' && $canEdit; $diffs = $count->lines->filter(fn ($x) => $x->difference())->count(); @endphp
        <x-drawer :title="$count->number . ' · ' . $count->warehouse->name">
            <div class="row" style="margin-bottom:12px;flex-wrap:wrap"><x-badge :status="$countTone[$count->status]" :label="StockCount::STATUSES[$count->status]" /><span class="tag">{{ $count->created_at->format('j M Y') }}</span>@if ($count->starter)<span class="tag">{{ $count->starter->name }}</span>@endif</div>
            <p class="muted" style="margin-bottom:14px">@if ($open)Type what you counted on the shelf. Leave a product empty if you have not counted it yet. Posting creates one movement for every difference.@elseif ($count->status === 'posted')This count is posted. Every difference became a movement in the history.@else This count was cancelled. Stock was not changed.@endif</p>
            <div class="tbl-wrap"><table class="tbl compact"><thead><tr><th>Product</th><th class="num">In the system</th><th class="num">Counted</th><th class="num">Difference</th></tr></thead><tbody>
                @foreach ($count->lines as $line)
                    @php $d = $line->difference(); @endphp
                    <tr wire:key="cl-{{ $line->id }}"><td><div class="t1">{{ $line->offer->product->name }}</div><div class="t2 mono">{{ $line->offer->product->sku }}</div></td><td class="num mono">{{ Money::qty($line->system_milli) }}</td>
                        <td class="num">@if ($open)<input class="input mono stk-cnt" inputmode="decimal" wire:model="counted.{{ $line->id }}" aria-label="Counted {{ $line->offer->product->name }}">@else<span class="mono b">{{ $line->counted_milli === null ? '-' : Money::qty($line->counted_milli) }}</span>@endif</td>
                        <td class="num">@if ($d === null)<span class="muted">-</span>@elseif ($d === 0)<span class="mono muted">0</span>@else<span class="mono b {{ $d > 0 ? 'stk-up' : 'stk-down' }}">{{ $signed($d) }}</span>@endif</td></tr>
                @endforeach
            </tbody></table></div>
            @if ($diffs)<div style="margin-top:14px"><x-note kind="warn">The saved count differs from the system for some products.</x-note></div>@endif
            <x-slot:foot>@if ($open)<button type="button" class="btn" wire:click="cancelCount" wire:confirm="Cancel this count? Nothing is posted and stock stays as it is.">Cancel count</button><button type="button" class="btn" wire:click="saveCount">Save for later</button><button type="button" class="btn btn-p" wire:click="saveCount(true)" wire:loading.attr="disabled">Post differences</button>@endif</x-slot:foot>
        </x-drawer>
    @endif
</div>
