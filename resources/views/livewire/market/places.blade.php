@php use App\Support\Chart; use App\Support\Money; @endphp
<div>
    <x-ph title="Markets" :desc="$manage ? 'Marketplaces where sellers list products, with the stores and workers attached to each.' : 'Markets open to you. Open one to see its stores and what is sold there.'" :crumbs="[['Markets']]">
        @if ($manage)<a class="btn" href="{{ route('markets.index') }}" wire:navigate><x-icon name="sliders" />Manage markets and stores</a>@endif
    </x-ph>
    <x-strip :items="$strip" />
    @if ($markets->isEmpty())
        <x-card><x-empty icon="store" title="No markets yet" :text="$manage ? 'Add a market first, then its stores.' : 'No market is open to you at the moment.'" /></x-card>
    @else
        <div class="m-grid">
            @foreach ($markets as $i => $m)
                @php $list = $products[$m->id] ?? collect(); $storeN = ($byMarket[$m->id] ?? collect())->count(); @endphp
                <article class="m-card" style="animation-delay:{{ min($i, 10) * 40 }}ms" wire:key="mk-{{ $m->id }}">
                    <button type="button" class="m-top" wire:click="openMarket({{ $m->id }})" aria-label="Open {{ $m->name }}">{!! Chart::marketArt($m->id) !!}<span class="m-st"><x-badge :status="$m->status === 'active' ? 'ok' : 'warn'" :label="$m->status === 'active' ? 'Active' : 'Paused'" /></span><div class="m-title"><h2>{{ $m->name }}</h2><span><x-icon name="pin" :size="13" />{{ $m->city ?: 'No city' }}</span></div></button>
                    <div class="m-body">
                        <div class="m-facts"><div><b class="mono">{{ $list->count() }}</b><span>Products</span></div><div><b class="mono">{{ $storeN }}</b><span>Store{{ $storeN === 1 ? '' : 's' }}</span></div><div><b class="mono">{{ $open[$m->id] ?? 0 }}</b><span>Open orders</span></div><div><b class="mono">{{ $workers[$m->id] ?? 0 }}</b><span>Workers</span></div></div>
                        @if ($list->isNotEmpty())<div class="m-thumbs">@foreach ($list->take(4) as $o)<span class="s-th" title="{{ $o->product->name }} · {{ Money::format($o->price_cents, $o->currency) }}">{!! Chart::productArt($o->product->sku, $o->product->category?->name ?? 'General') !!}</span>@endforeach<span class="muted sm">Sold here</span></div>@endif
                        <div class="row">@if ($mine === $m->id)<span class="muted sm">Your store is here</span>@endif<span class="sp"></span><button type="button" class="btn btn-sm btn-p" wire:click="openMarket({{ $m->id }})">Open market</button></div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif

    {{-- Market detail, in place --}}
    @if ($detail)
        @php $f = $detail['facts']; $m = $detail['market']; @endphp
        <x-drawer :title="$m->name">
            <div class="p-hero" style="grid-template-columns:150px 1fr;padding:10px;margin-bottom:14px">{!! Chart::marketArt($m->id) !!}<div class="p-hero-t"><span class="tag">{{ $m->city ?: 'No city' }}</span><div class="b" style="font-size:16px;line-height:1.3">{{ $m->name }}</div><div class="muted sm">@if ($m->address){{ $m->address }} · @endif<x-badge :status="$m->status === 'active' ? 'ok' : 'warn'" :label="$m->status === 'active' ? 'Active' : 'Paused'" /></div></div></div>

            <div class="h-sum" style="margin-bottom:14px">
                <div><b class="mono">{{ $f['stores'] }}</b><span>store{{ $f['stores'] === 1 ? '' : 's' }}</span></div>
                <div><b class="mono">{{ $f['products'] }}</b><span>products listed</span></div>
                <div><b class="mono">{{ $f['offers'] }}</b><span>offers</span></div>
                <div><b class="mono">{{ Money::format($f['value'], 'USD', false) }}</b><span>catalogue value</span></div>
                <div><b class="mono">{{ $f['open'] }}</b><span>open orders</span></div>
                <div><b class="mono">{{ $f['workers'] }}</b><span>workers</span></div>
            </div>

            @if ($canShop)<a class="btn btn-p" style="width:100%;justify-content:center;margin-bottom:16px" href="{{ route('market.products', ['markets' => [$m->id]]) }}" wire:navigate><x-icon name="search" :size="14" />Browse all products in this market</a>@endif

            @if ($detail['byCat']->isNotEmpty())
                <div class="card-b" style="margin-bottom:16px"><div class="b sm" style="margin-bottom:8px">What is sold here</div>
                    <ul class="list">@foreach ($detail['byCat'] as $name => $c)<li><div class="grow"><div class="t1">{{ $name }}</div></div><span class="mono sm faint">{{ $c['offers'] }} offer{{ $c['offers'] === 1 ? '' : 's' }}</span><span class="mono b" style="min-width:64px;text-align:right">{{ $c['products'] }}</span></li>@endforeach</ul>
                    <div class="faint sm" style="margin-top:6px;text-align:right">products per category</div>
                </div>
            @endif

            <div class="b sm" style="margin-bottom:8px">Stores ({{ $detail['stores']->count() }})</div>
            @if ($detail['stores']->isEmpty())
                <x-empty icon="store" title="No active stores" text="This market has no stores open right now." />
            @else
                <ul class="list">
                    @foreach ($detail['stores'] as $s)
                        <li class="click" wire:key="st-{{ $s->id }}" wire:click="openStore({{ $s->id }})" tabindex="0">
                            <div class="grow"><div class="t1">{{ $s->name }}</div><div class="muted sm">{{ $s->stall ? 'Stall ' . $s->stall : 'No stall number' }}@if ($s->workers) · {{ $s->workers }} worker{{ $s->workers === 1 ? '' : 's' }}@endif</div></div>
                            <span class="mono sm faint">{{ $s->live_offers }} in stock</span>
                            <x-icon name="right" :size="16" />
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-drawer>
    @endif

    {{-- Store detail, drilled from a market --}}
    @if ($storeDetail)
        @php $sf = $storeDetail['facts']; $s = $storeDetail['store']; @endphp
        <x-drawer :title="$s->name">
            <button type="button" class="btn btn-sm" style="margin-bottom:12px" wire:click="backToMarket"><x-icon name="left" :size="14" />Back to {{ $s->market?->name ?? 'market' }}</button>

            <div class="p-hero-t" style="margin-bottom:14px"><span class="tag">{{ $s->market?->name ?? 'Market' }}</span><div class="b" style="font-size:16px">{{ $s->name }}</div><div class="muted sm">{{ $s->stall ? 'Stall ' . $s->stall : 'No stall number' }}@if ($s->phone) · {{ $s->phone }}@endif · <x-badge :status="$s->status === 'active' ? 'ok' : 'warn'" :label="ucfirst($s->status)" /></div></div>

            <div class="h-sum" style="grid-template-columns:repeat(2,1fr);margin-bottom:14px">
                <div><b class="mono">{{ $sf['offers'] }}</b><span>offers</span></div>
                <div><b class="mono">{{ $sf['inStock'] }}</b><span>in stock</span></div>
                <div><b class="mono">{{ Money::format($sf['value'], 'USD', false) }}</b><span>catalogue value</span></div>
                <div><b class="mono">{{ $sf['lead'] !== null ? $sf['lead'] . ' d' : '-' }}</b><span>fastest delivery</span></div>
            </div>

            @if ($canShop)<a class="btn" style="width:100%;justify-content:center;margin-bottom:16px" href="{{ route('market.shop', ['stores' => [$s->id]]) }}" wire:navigate><x-icon name="search" :size="14" />Browse this store in the marketplace</a>@endif

            @if ($storeDetail['workers']->isNotEmpty())<div class="row" style="flex-wrap:wrap;gap:6px;margin-bottom:16px"><span class="muted sm">Workers:</span>@foreach ($storeDetail['workers'] as $w)<span class="tag">{{ $w->name }}</span>@endforeach</div>@endif

            <div class="b sm" style="margin-bottom:8px">Catalogue</div>
            @if ($storeDetail['offers']->isEmpty())
                <x-empty icon="box" title="No offers" text="This store has nothing listed right now." />
            @else
                <div class="tbl-wrap"><table class="tbl">
                    <thead><tr><th>Product</th><th class="hide-sm">Category</th><th class="num">Price</th><th class="num hide-sm">Lead</th><th class="num">Stock</th></tr></thead>
                    <tbody>
                    @foreach ($storeDetail['offers'] as $o)
                        <tr wire:key="so-{{ $o->id }}"><td class="tmain"><div class="t1">{{ $o->product->name }}</div><div class="t2 mono">{{ $o->product->sku }}</div></td>
                            <td class="hide-sm muted">{{ $o->product->category?->name ?? 'General' }}</td>
                            <td class="num mono b">{{ Money::format($o->price_cents, $o->currency ?? 'USD') }}<span class="faint"> /{{ $o->product->unit }}</span></td>
                            <td class="num mono hide-sm">{{ $o->lead_days }} d</td>
                            <td class="num"><span class="p-stock {{ (int) $o->stock_milli <= 10000 ? 'low' : '' }}">{{ Money::qty($o->stock_milli) }}</span></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table></div>
            @endif
        </x-drawer>
    @endif
</div>
