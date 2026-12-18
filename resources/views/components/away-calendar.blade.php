@props(['cal'])
{{-- Who is away: one row per person, one column per day. Bars run without a break across the days of one absence. --}}
@php $n = count($cal['days']); @endphp
<div class="w-calw">
    <div class="w-cal" style="--days:{{ $n }}" role="table" aria-label="Who is away">
        <div class="w-ch w-cn" role="columnheader"></div>
        @foreach ($cal['days'] as $d)
            <div @class(['w-ch', 'off' => $d['off'] || $d['holiday'], 'td' => $d['today'], 'ws' => $d['weekStart'] && ! $loop->first]) role="columnheader" title="{{ $d['holiday'] ?? '' }}">@if ($d['first'])<em>{{ $d['month'] }}</em>@endif<small>{{ mb_substr($d['dow'], 0, 2) }}</small><b>{{ $d['n'] }}</b></div>
        @endforeach
        @forelse ($cal['rows'] as $row)
            <a class="w-cn" role="rowheader" href="{{ route('hcm.show', ['employee' => $row['employee']->id, 'tab' => 'timeoff']) }}" wire:navigate title="{{ $row['employee']->position }}"><span class="avatar av{{ $row['employee']->id % 5 }}" aria-hidden="true">{{ $row['employee']->initials() }}</span><span>{{ $row['employee']->name }}</span></a>
            @foreach ($row['cells'] as $i => $c)
                @php $d = $cal['days'][$i]; @endphp
                <div @class(['w-cc', 'off' => $d['off'] || $d['holiday'], 'td' => $d['today'], 'ws' => $d['weekStart'] && $i > 0]) role="cell">@if ($c)<i @class(['k-' . $c['code'], 'wait' => $c['wait'], 's' => $c['start'], 'e' => $c['end']]) title="{{ $row['employee']->name }} · {{ $c['tip'] }}">@if ($c['len'] >= 3)<span>{{ $c['name'] }}</span>@endif</i>@endif</div>
            @endforeach
        @empty
            <div class="w-cnone" style="grid-column:1 / -1">Nobody is away in these days.</div>
        @endforelse
        @if ($cal['rows'])
            <div class="w-cn w-ct" role="rowheader"><span>Away</span></div>
            @foreach ($cal['totals'] as $i => $t)
                @php $d = $cal['days'][$i]; @endphp
                <div @class(['w-cc', 'w-ct', 'off' => $d['off'] || $d['holiday'], 'td' => $d['today'], 'ws' => $d['weekStart'] && $i > 0]) role="cell">@if ($t)<b @class(['hot' => $t >= 3])>{{ $t }}</b>@endif</div>
            @endforeach
        @endif
    </div>
</div>
@if ($cal['more'])<p class="muted sm" style="margin:8px 0 0"><b>{{ $cal['more'] }}</b> <span>more people are not shown. Choose a department to see them.</span></p>@endif
<x-away-key />
