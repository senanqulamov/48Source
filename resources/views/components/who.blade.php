@props(['p', 'small' => false])
{{-- One party of a purchase step: a colleague, a group (a position, an approval step) or the supplier. --}}
@php
    $parts = array_values(array_filter(preg_split('/\s+/u', trim($p['label']))));
    $ini = mb_strtoupper(mb_substr($parts[0] ?? '?', 0, 1) . (count($parts) > 1 ? mb_substr(end($parts), 0, 1) : ''));
@endphp
<span @class(['pw', 'sm' => $small])>
    <span @class(['avatar', 'av' . ((crc32($p['label']) % 4) + 1) => $p['kind'] === 'user', 'pw-g' => $p['kind'] !== 'user']) aria-hidden="true">{{ $ini }}</span>
    <span><b>@if ($p['kind'] === 'group'){{ $p['label'] }}@else<asis-48>{{ $p['label'] }}</asis-48>@endif</b>@if ($p['sub'] !== '' || ! empty($p['who']))<small>{{ $p['sub'] }}@if (! empty($p['who'])) <asis-48>{{ $p['who'] }}</asis-48>@endif</small>@endif</span>
</span>
