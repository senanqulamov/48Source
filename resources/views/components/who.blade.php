@props(['p', 'small' => false, 'link' => true])
{{-- One party of a purchase step: a colleague, a group (a position, an approval step) or the supplier. Opens their page. --}}
@php
    $parts = array_values(array_filter(preg_split('/\s+/u', trim($p['label']))));
    $ini = mb_strtoupper(mb_substr($parts[0] ?? '?', 0, 1) . (count($parts) > 1 ? mb_substr(end($parts), 0, 1) : ''));
    $url = $link ? \App\Services\PurchaseLine::link($p, auth()->user()) : null;
@endphp
<{{ $url ? 'a' : 'span' }} @class(['pw', 'sm' => $small, 'pw-a' => (bool) $url]) @if ($url) href="{{ $url }}" wire:navigate @endif>
    <span @class(['avatar', 'av' . ((crc32($p['label']) % 4) + 1) => $p['kind'] === 'user', 'pw-g' => $p['kind'] !== 'user']) aria-hidden="true">{{ $ini }}</span>
    <span><b>@if ($p['kind'] === 'group'){{ $p['label'] }}@else<asis-48>{{ $p['label'] }}</asis-48>@endif</b>@if ($p['sub'] !== '' || ! empty($p['who']))<small>{{ $p['sub'] }}@if (! empty($p['who'])) <asis-48>{{ $p['who'] }}</asis-48>@endif</small>@endif</span>
</{{ $url ? 'a' : 'span' }}>
