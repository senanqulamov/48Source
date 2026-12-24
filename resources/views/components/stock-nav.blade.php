@props(['on', 'tabs' => []])
{{-- One row for everything about stock: the tabs of the stock page, then the value of the stock and the work inside the warehouses.
     $tabs: the tabs of the stock page itself, key => label or [label, count]. On the other two pages they are links back to it. --}}
@php
    $own = $tabs ?: ['levels' => 'Stock levels', 'moves' => 'Movements', 'reorder' => 'Reorder list', 'counts' => 'Stock counts', 'warehouses' => 'Warehouses', 'analysis' => 'Analysis'];
    $more = ['value' => ['Value and ABC', route('inventory.index')], 'bins' => ['Bins and tasks', route('ewm.index')]];
@endphp
<nav class="tabs" aria-label="Stock">
    @foreach ($own as $k => $t)
        @php [$l, $n] = is_array($t) ? $t : [$t, null]; @endphp
        @if ($tabs)<button type="button" role="tab" aria-selected="{{ $on === $k ? 'true' : 'false' }}" @class(['tab', 'on' => $on === $k]) wire:click="$set('tab', '{{ $k }}')">{{ $l }}@if ($n !== null)<span class="n">{{ $n }}</span>@endif</button>
        @else<a class="tab" href="{{ route('market.stock', $k === 'levels' ? [] : ['tab' => $k]) }}" wire:navigate>{{ $l }}</a>@endif
    @endforeach
    @foreach ($more as $k => [$l, $href])
        <a @class(['tab', 'on' => $on === $k]) href="{{ $href }}" wire:navigate @if ($on === $k) aria-current="page" @endif>{{ $l }}</a>
    @endforeach
</nav>
