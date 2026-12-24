@props(['p', 'small' => false, 'link' => true, 'peek' => false])
{{-- One party of a purchase step: a colleague, a group (a position, an approval step) or the supplier.
     Opens their page; on a page with the glance of the purchase it opens the drawer first. --}}
@php
    $parts = array_values(array_filter(preg_split('/\s+/u', trim($p['label']))));
    $ini = mb_strtoupper(mb_substr($parts[0] ?? '?', 0, 1) . (count($parts) > 1 ? mb_substr(end($parts), 0, 1) : ''));
    $key = $peek ? (! empty($p['uid']) ? 'user:' . $p['uid'] : (($p['kind'] ?? '') === 'supplier' ? 'sup' : null)) : null;
    $url = $link && ! $key ? \App\Services\PurchaseLine::link($p, auth()->user()) : null;
    $tag = $key ? 'button' : ($url ? 'a' : 'span');
@endphp
<{{ $tag }} @class(['pw', 'sm' => $small, 'pw-a' => $key || $url]) @if ($key) type="button" x-on:click="$dispatch('peek', { key: '{{ $key }}' })" @elseif ($url) href="{{ $url }}" wire:navigate @endif>
    <span @class(['avatar', 'av' . ((crc32($p['label']) % 4) + 1) => $p['kind'] === 'user', 'pw-g' => $p['kind'] !== 'user']) aria-hidden="true">{{ $ini }}</span>
    <span><b>@if ($p['kind'] === 'group'){{ $p['label'] }}@else<asis-48>{{ $p['label'] }}</asis-48>@endif</b>@if ($p['sub'] !== '' || ! empty($p['who']))<small>{{ $p['sub'] }}@if (! empty($p['who'])) <asis-48>{{ $p['who'] }}</asis-48>@endif</small>@endif</span>
</{{ $tag }}>
