@props(['doc'])
{{-- The chain this document belongs to: every stage with its documents, their status and amount. --}}
@php $flow = \App\Support\DocFlow::for($doc, auth()->user()); @endphp
<section class="flow" aria-label="Document flow">
    <header class="flow-h"><h2>Document flow</h2>@if ($flow['next'])<span class="muted sm">Next:</span> <span class="tag">{{ $flow['next'] }}</span>@else<span class="tag ok">Complete</span>@endif</header>
    <ol class="flow-row">
        @foreach ($flow['stages'] as $s)
            <li class="flow-st {{ $s['state'] }}">
                <div class="flow-l"><span class="flow-d" aria-hidden="true">@if ($s['state'] === 'done')<x-icon name="check" :size="11" />@endif</span><span>{{ $s['label'] }}</span></div>
                @forelse ($s['nodes'] as $n)
                    @if ($n['url'])<a class="flow-n" href="{{ $n['url'] }}" wire:navigate>@else<div @class(['flow-n', 'here' => $n['here']])>@endif
                        <span class="flow-no"><asis-48>{{ $n['number'] }}</asis-48></span>
                        @if ($n['sub'] !== '')<span class="flow-sub trunc">{{ $n['sub'] }}</span>@endif
                        <span class="flow-m"><x-badge :status="$n['status']" :label="$n['label']" />@if ($n['amount'])<span class="mono">{{ $n['amount'] }}</span>@endif</span>
                    @if ($n['url'])</a>@else</div>@endif
                @empty
                    <div class="flow-n none">{{ $s['hint'] ?: 'Nothing yet' }}</div>
                @endforelse
                @if ($s['more'])<span class="faint xs">+{{ $s['more'] }} more</span>@endif
            </li>
        @endforeach
    </ol>
</section>
