<div>
    <x-ph title="Markets & stores" desc="The markets and the stores that stand in them. The sellers and the staff of each store, their roles and their sign-ins are on the other pages of this bar." :crumbs="[['Markets & stores']]">
        <a class="btn" href="{{ route('market.places') }}" wire:navigate><x-icon name="eye" />As buyers see them</a>
        <button type="button" class="btn" wire:click="market"><x-icon name="plus" />Add market</button><button type="button" class="btn btn-p" wire:click="store"><x-icon name="plus" />Add store</button>
    </x-ph>
    <x-users-nav scope="market" on="home" />
    <div class="grid" style="grid-template-columns:minmax(0,1fr) minmax(0,2fr);align-items:start">
        <x-card title="Markets" :sub="$markets->count() . ' in total'" :flush="true">
            @if ($markets->isEmpty())<x-empty icon="pin" title="No markets yet" text="Add the first market, then its stores." />
            @else<ul class="list">@foreach ($markets as $m)<li class="click" wire:click="viewMarket({{ $m->id }})" tabindex="0"><div class="grow"><div class="t1">{{ $m->name }}</div><div class="muted sm">{{ $m->city ?? 'No city' }} · {{ $m->stores_count }} store{{ $m->stores_count === 1 ? '' : 's' }}</div></div><x-badge :status="$m->status === 'active' ? 'ok' : 'bad'" :label="ucfirst($m->status)" /><button type="button" class="icon-btn" wire:click.stop="market({{ $m->id }})" aria-label="Edit {{ $m->name }}"><x-icon name="edit" :size="15" /></button></li>@endforeach</ul>@endif
        </x-card>
        <x-card title="Stores" :sub="$stores->count() . ' in total'" :flush="true">
            @if ($stores->isEmpty())<x-empty icon="store" title="No stores yet" text="A store needs a market and at least one seller account." />
            @else<div class="tbl-wrap"><table class="tbl" style="min-width:0"><thead><tr><th>Store</th><th>Market</th><th>People</th><th class="num">Products</th><th>Status</th><th style="width:44px"></th></tr></thead><tbody>
                @foreach ($stores as $s)<tr class="click" wire:click="viewStore({{ $s->id }})" tabindex="0"><td class="tmain"><div class="t1">{{ $s->name }}</div><div class="t2">{{ $s->stall ? 'Stall ' . $s->stall : 'No stall number' }}</div></td><td>{{ $s->market->name }}</td><td>@forelse ($s->users as $usr)<div class="sm">{{ $usr->name }} <span class="faint">{{ $usr->roleLabel() }}</span></div>@empty<span class="faint">Nobody yet</span>@endforelse</td><td class="num mono">{{ $s->offers_count }}</td>
                    <td><x-badge :status="$s->status === 'active' ? 'ok' : 'warn'" :label="ucfirst($s->status)" /></td><td><button type="button" class="icon-btn" wire:click.stop="store({{ $s->id }})" aria-label="Edit {{ $s->name }}"><x-icon name="edit" :size="15" /></button></td></tr>@endforeach
            </tbody></table></div>@endif
        </x-card>
    </div>
    <div style="margin-top:16px"><x-card title="Products" :sub="$products->count() . ' in the catalogue, listed by the stores'" :flush="true">
        @if ($products->isEmpty())<x-empty icon="box" title="No products yet" text="Stores add products when they build their price list." />
        @else<div class="tbl-wrap"><table class="tbl"><thead><tr><th class="hide-sm">SKU</th><th>Product</th><th class="hide-md">Category</th><th class="num">Sellers</th><th class="num">From</th><th>Status</th><th style="width:110px"></th></tr></thead><tbody>
            @foreach ($products as $pr)<tr wire:key="pr-{{ $pr->id }}" class="click" wire:click="viewProduct({{ $pr->id }})" tabindex="0"><td class="mono hide-sm">{{ $pr->sku }}</td><td class="t1">{{ $pr->name }} <span class="faint">/ {{ $pr->unit }}</span></td><td class="hide-md muted">{{ $pr->category?->name ?? '-' }}</td><td class="num mono">{{ $pr->offers_count }}</td><td class="num mono">{{ $pr->offers_min_price_cents !== null ? \App\Support\Money::format((int) $pr->offers_min_price_cents, 'USD') : '-' }}</td>
                <td><x-badge :status="$pr->status === 'active' ? 'ok' : 'draft'" :label="$pr->status === 'active' ? 'On sale' : 'Retired'" /></td><td class="num"><button type="button" class="btn btn-sm btn-g" wire:click.stop="retire({{ $pr->id }})">{{ $pr->status === 'active' ? 'Retire' : 'Restore' }}</button></td></tr>@endforeach
        </tbody></table></div>@endif
    </x-card></div>
    @if ($modal === 'market')
        <x-modal :title="$editId ? 'Edit market' : 'Add market'"><div class="stack" style="gap:14px"><x-field label="Name" for="mk-n"><input id="mk-n" class="input" wire:model="m.name" autofocus></x-field><x-field label="City" for="mk-c" :opt="true"><input id="mk-c" class="input" wire:model="m.city"></x-field><x-field label="Address" for="mk-a" :opt="true"><input id="mk-a" class="input" wire:model="m.address"></x-field>
            <x-field label="Status" for="mk-s"><select id="mk-s" class="select" wire:model="m.status"><option value="active">Active</option><option value="closed">Closed</option></select></x-field></div>
            <x-slot:foot><button type="button" class="btn" x-on:click="bye()">Cancel</button><button type="button" class="btn btn-p" wire:click="saveMarket">Save market</button></x-slot:foot></x-modal>
    @elseif ($modal === 'store')
        <x-modal :title="$editId ? 'Edit store' : 'Add store'" :wide="true"><div class="fgrid">
            <x-field label="Name" for="st-n"><input id="st-n" class="input" wire:model="s.name" autofocus></x-field><x-field label="Market" for="st-m"><select id="st-m" class="select" wire:model="s.market_id"><option value="">Choose a market</option>@foreach ($markets as $m)<option value="{{ $m->id }}">{{ $m->name }}</option>@endforeach</select></x-field>
            <x-field label="Stall" for="st-s" :opt="true"><input id="st-s" class="input" wire:model="s.stall"></x-field><x-field label="Phone" for="st-p" :opt="true"><input id="st-p" class="input" wire:model="s.phone"></x-field>
            <x-field label="Status" for="st-st" help="A paused store is hidden from the marketplace."><select id="st-st" class="select" wire:model="s.status"><option value="active">Active</option><option value="paused">Paused</option></select></x-field></div>
            <h3 class="lbl" style="margin:16px 0 8px">Seller and worker accounts of this store</h3>
            @if ($people->isEmpty())<p class="faint">No seller or market worker accounts exist yet. Invite them under Users & access first.</p>
            @else<ul class="list" style="border:1px solid var(--line);border-radius:12px;max-height:220px;overflow:auto">@foreach ($people as $usr)<li><label class="row grow" style="gap:12px;cursor:pointer"><input type="checkbox" class="chk" value="{{ $usr->id }}" wire:model="s.members"><div class="grow"><div class="t1">{{ $usr->name }}</div><div class="muted sm">{{ $usr->roleLabel() }}{{ $usr->store && $usr->store_id !== $editId ? ' · now at ' . $usr->store->name : '' }}</div></div></label></li>@endforeach</ul>@endif
            <x-slot:foot><button type="button" class="btn" x-on:click="bye()">Cancel</button><button type="button" class="btn btn-p" wire:click="saveStore">Save store</button></x-slot:foot></x-modal>
    @endif

    @php use App\Support\Money; @endphp
    @if ($modal === 'mkt' && $mkt)
        <x-drawer :title="$mkt->name">
            <div class="stack">
                <x-facts :items="[['Stores', (string) $mkt->stores_count, '', true], ['City', $mkt->city ?: 'Not set', '', false], ['Status', ucfirst($mkt->status), '', false]]" />
                @perm('catalog', 'A')<div class="row" style="gap:8px"><button class="btn {{ $mkt->status === 'active' ? '' : 'btn-p' }}" wire:click="toggleMarket({{ $mkt->id }})" wire:confirm="{{ $mkt->status === 'active' ? __('Close this market?') : __('Reopen this market?') }}">{{ $mkt->status === 'active' ? 'Close market' : 'Reopen market' }}</button><button class="btn" wire:click.stop="market({{ $mkt->id }})"><x-icon name="edit" :size="14" />Edit details</button></div>@endperm
                <x-card title="Stores in this market" :flush="true">
                    @if ($mktStores->isEmpty())<div class="card-b faint">No stores stand in this market yet.</div>
                    @else<div class="tbl-wrap"><table class="tbl compact"><thead><tr><th>Store</th><th class="num">Products</th><th class="num hide-sm">Orders</th><th>Status</th><th></th></tr></thead><tbody>
                        @foreach ($mktStores as $st)<tr><td class="t1">{{ $st->name }}</td><td class="num mono">{{ $st->offers_count }}</td><td class="num mono hide-sm">{{ $st->orders_count }}</td><td><x-badge :status="$st->status === 'active' ? 'ok' : 'warn'" :label="ucfirst($st->status)" /></td>
                            <td class="num">@perm('catalog', 'A')<button class="btn btn-sm" wire:click="setStoreStatus({{ $st->id }}, '{{ $st->status === 'active' ? 'paused' : 'active' }}')">{{ $st->status === 'active' ? 'Suspend' : 'Activate' }}</button>@endperm</td></tr>@endforeach
                    </tbody></table></div>@endif
                </x-card>
            </div>
            <x-slot:foot><button class="btn" wire:click="close">Close</button></x-slot:foot>
        </x-drawer>
    @endif

    @if ($modal === 'store-view' && $storeView)
        <x-drawer :title="$storeView->name">
            <div class="stack">
                <x-facts :items="[['Market', $storeView->market?->name ?? '-', '', false], ['Products', (string) $storeView->offers_count, '', true], ['Orders', (string) $storeView->orders_count, '', true], ['Status', ucfirst($storeView->status), '', false]]" />
                @perm('catalog', 'A')<div class="row" style="gap:8px"><button class="btn {{ $storeView->status === 'active' ? '' : 'btn-p' }}" wire:click="setStoreStatus({{ $storeView->id }}, '{{ $storeView->status === 'active' ? 'paused' : 'active' }}')">{{ $storeView->status === 'active' ? 'Suspend store' : 'Activate store' }}</button><button class="btn" wire:click.stop="store({{ $storeView->id }})"><x-icon name="edit" :size="14" />Edit & sellers</button></div>@endperm
                <x-card title="Seller and worker accounts" :flush="true">
                    @if ($storeView->users->isEmpty())<div class="card-b faint">No accounts belong to this store yet.</div>
                    @else<ul class="list">@foreach ($storeView->users as $usr)<li><div class="grow"><div class="t1">{{ $usr->name }}</div></div><span class="faint sm">{{ $usr->roleLabel() }}</span></li>@endforeach</ul>@endif
                </x-card>
                <x-card title="Price list" sub="Top lines by stock" :flush="true">
                    @if ($storeOffers->isEmpty())<div class="card-b faint">This store lists no products yet.</div>
                    @else<div class="tbl-wrap"><table class="tbl compact"><thead><tr><th>Product</th><th class="num">Price</th><th class="num">Stock</th><th>Status</th></tr></thead><tbody>
                        @foreach ($storeOffers as $of)<tr><td class="tmain"><div class="t1">{{ $of->product?->name ?? '-' }}</div><div class="t2 mono">{{ $of->product?->sku }}</div></td><td class="num mono">{{ Money::format((int) $of->price_cents, $of->currency ?? 'USD') }}</td><td class="num mono">{{ Money::qty((int) $of->stock_milli) }}</td><td><x-badge :status="$of->status === 'active' ? 'ok' : 'warn'" :label="ucfirst($of->status)" /></td></tr>@endforeach
                    </tbody></table></div>@endif
                </x-card>
                <x-card title="Recent orders" :flush="true">
                    @if ($storeOrders->isEmpty())<div class="card-b faint">No orders placed with this store yet.</div>
                    @else<ul class="list">@foreach ($storeOrders as $ord)<li><div class="grow"><div class="t1 mono">{{ $ord->number }}</div><div class="t2 faint">{{ $ord->created_at?->format('j M Y') }} · {{ ucfirst($ord->status) }}</div></div><b class="mono">{{ Money::format((int) $ord->total_cents, $ord->currency ?? 'USD', false) }}</b></li>@endforeach</ul>@endif
                </x-card>
            </div>
            <x-slot:foot><button class="btn" wire:click="close">Close</button></x-slot:foot>
        </x-drawer>
    @endif

    @if ($modal === 'prod' && $prod)
        @php $totalStock = (int) $prodOffers->sum('stock_milli'); $low = $prodOffers->min('price_cents'); @endphp
        <x-drawer :title="$prod->name">
            <div class="stack">
                <x-facts :items="[
                    ['SKU', $prod->sku, '', true],
                    ['Category', $prod->category?->name ?? 'Uncategorised', '', false],
                    ['Base unit', $prod->unit ?: '-', '', false],
                    ['Sellers', (string) $prodOffers->count(), '', true],
                    ['Lowest price', $low !== null ? Money::format((int) $low, 'USD') : '-', '', false],
                    ['Total stock listed', Money::qty($totalStock) . ' ' . $prod->unit, '', false],
                ]" />
                @if ($prod->description)<p class="muted">{{ $prod->description }}</p>@endif
                @perm('catalog', 'A')<div><button class="btn btn-sm btn-g" wire:click="retire({{ $prod->id }})">{{ $prod->status === 'active' ? 'Retire from the marketplace' : 'Restore to the marketplace' }}</button></div>@endperm
                <x-card title="Specification" sub="Product characteristics - the detail buyers see" :flush="true">
                    @php $pg = $prod->specGroups(); @endphp
                    @if (empty($pg))<div class="card-b faint">No specification yet. Add characteristics below.</div>@endif
                    @foreach ($pg as $gk => $gr)
                        <div class="card-b"><div class="b sm" style="margin-bottom:6px">{{ \App\Models\ProductAttribute::GROUPS[$gk] ?? ucfirst($gk) }}</div>
                            <dl class="spec" style="border:1px solid var(--line);border-radius:10px;overflow:hidden">
                                @foreach ($gr as $row)
                                    <div class="spec-row"><dt>{{ $row->label }}</dt><dd class="row" style="gap:8px">{{ $row->value }}@if ($row->uom)<span class="faint">{{ $row->uom }}</span>@endif<span class="sp"></span>@perm('catalog', 'A')<button type="button" class="btn btn-sm btn-g" wire:click="removeSpec({{ $row->id }})" wire:confirm="{{ __('Remove this specification?') }}" aria-label="Remove {{ $row->label }}"><x-icon name="x" :size="12" /></button>@endperm</dd></div>
                                @endforeach
                            </dl>
                        </div>
                    @endforeach
                    @perm('catalog', 'A')
                        <div class="card-b"><div class="row" style="gap:8px;flex-wrap:wrap;align-items:flex-end">
                            <x-field label="Group" for="sp-g"><select id="sp-g" class="select" wire:model="spec.group">@foreach (\App\Models\ProductAttribute::GROUPS as $gk => $gl)<option value="{{ $gk }}">{{ $gl }}</option>@endforeach</select></x-field>
                            <x-field label="Label" for="sp-l"><input id="sp-l" class="input" wire:model="spec.label" placeholder="Rated voltage"></x-field>
                            <x-field label="Value" for="sp-v"><input id="sp-v" class="input" wire:model="spec.value" placeholder="230"></x-field>
                            <x-field label="Unit" for="sp-u" :opt="true"><input id="sp-u" class="input" wire:model="spec.uom" placeholder="V"></x-field>
                            <button type="button" class="btn btn-p" wire:click="addSpec"><x-icon name="plus" :size="14" />Add</button>
                        </div></div>
                    @endperm
                </x-card>
                <x-card title="Sellers and prices" sub="Every store that lists this product" :flush="true">
                    @if ($prodOffers->isEmpty())<div class="card-b faint">No store lists this product yet.</div>
                    @else<div class="tbl-wrap"><table class="tbl compact"><thead><tr><th>Store</th><th class="hide-md">Market</th><th class="num">Price</th><th class="num">Stock</th><th class="num hide-sm">Lead</th><th>Status</th></tr></thead><tbody>
                        @foreach ($prodOffers as $of)<tr><td class="t1">{{ $of->store?->name ?? '-' }}</td><td class="hide-md faint">{{ $of->store?->market?->name ?? '-' }}</td>
                            <td class="num mono {{ $of->price_cents === $low ? 'b' : '' }}">{{ Money::format((int) $of->price_cents, $of->currency ?? 'USD') }}</td>
                            <td class="num mono">{{ Money::qty((int) $of->stock_milli) }}</td>
                            <td class="num mono hide-sm">{{ $of->lead_days ? $of->lead_days . 'd' : '-' }}</td>
                            <td><x-badge :status="$of->status === 'active' ? 'ok' : 'warn'" :label="ucfirst($of->status)" /></td></tr>@endforeach
                    </tbody></table></div>@endif
                </x-card>
            </div>
            <x-slot:foot><button class="btn" wire:click="close">Close</button></x-slot:foot>
        </x-drawer>
    @endif
</div>
