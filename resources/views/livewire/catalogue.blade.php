@php use App\Support\Money; @endphp
<div>
    <x-ph title="Catalogue" sub="Order what your company has under contract. The price and the supplier are fixed, so the order goes straight to the supplier." :crumbs="[['Catalogue']]">
        <button type="button" class="btn btn-p" wire:click="open('basket')" @disabled($basket->isEmpty())><x-icon name="box" />Order <span class="mono">{{ $basket->count() }}</span></button>
    </x-ph>
    <div class="cat-search"><x-icon name="search" :size="16" /><input class="input" type="search" wire:model.live.debounce.250ms="q" placeholder="Search the catalogue" aria-label="Search the catalogue"></div>
    @if ($items->isEmpty())
        <x-card><x-empty icon="store" title="Nothing in the catalogue" text="A buyer opens a contract to the catalogue on the contract page. Its items then appear here." /></x-card>
    @else
        <div class="cat-grid">
            @foreach ($items as $i)
                <div class="cat-item" wire:key="ci-{{ $i->id }}">
                    <div class="cat-top"><b><asis-48>{{ $i->name }}</asis-48></b><span class="muted sm"><asis-48>{{ $i->contract->supplier->name }}</asis-48> · <span class="mono">{{ $i->contract->number }}</span></span></div>
                    <div class="cat-price"><span class="mono">{{ Money::format($i->unit_price_cents, $i->contract->currency) }}</span><span class="muted sm">per <asis-48>{{ $i->unit }}</asis-48></span></div>
                    <div class="cat-qty"><label class="sr" for="cq-{{ $i->id }}">Quantity of {{ $i->name }}</label><input id="cq-{{ $i->id }}" class="input mono" inputmode="decimal" placeholder="0" wire:model.live.debounce.300ms="qty.{{ $i->id }}"><span class="muted sm"><asis-48>{{ $i->unit }}</asis-48></span></div>
                    @if ($i->contract->catalogue_limit_cents)<div class="muted xs">Up to <span class="mono">{{ Money::format($i->contract->catalogue_limit_cents, $i->contract->currency) }}</span> per order</div>@endif
                </div>
            @endforeach
        </div>
    @endif

    @if ($modal === 'basket')
        <x-modal title="Your order" :wide="true">
            <div class="stack" style="gap:14px">
                <div class="tbl-wrap"><table class="tbl compact" style="min-width:0"><thead><tr><th>Item</th><th>Supplier</th><th class="num">Quantity</th><th class="num">Unit price</th><th class="num">Total</th></tr></thead><tbody>
                    @foreach ($basket as $b)<tr><td class="t1"><asis-48>{{ $b['item']->name }}</asis-48></td><td><asis-48>{{ $b['item']->contract->supplier->name }}</asis-48></td><td class="num mono">{{ Money::qty($b['qty']) }} <asis-48>{{ $b['item']->unit }}</asis-48></td><td class="num mono">{{ Money::format($b['item']->unit_price_cents, $b['item']->contract->currency) }}</td><td class="num mono b">{{ Money::format($b['total'], $b['item']->contract->currency) }}</td></tr>@endforeach
                </tbody></table></div>
                <div class="row" style="justify-content:flex-end;gap:14px">@foreach ($basket->groupBy(fn ($b) => $b['item']->contract->currency) as $cur => $rows)<span class="muted sm">Total</span><b class="mono" style="font-size:16px">{{ Money::format((int) $rows->sum('total'), $cur) }}</b>@endforeach</div>
                <p class="muted sm" style="margin:0">One release order is placed for each contract. The supplier accepts it, and it then becomes a purchase order.</p>
                <div class="fin-two"><x-field label="Needed by" for="cb-d" :opt="true"><input id="cb-d" type="date" class="input" wire:model="neededBy"></x-field><x-field label="Note for the supplier" for="cb-n" :opt="true"><input id="cb-n" class="input" wire:model="note" maxlength="200"></x-field></div>
            </div>
            <x-slot:foot><button type="button" class="btn" x-on:click="bye()">Back</button><button type="button" class="btn btn-p" wire:click="order" wire:loading.attr="disabled">Place the order</button></x-slot:foot>
        </x-modal>
    @endif
</div>
