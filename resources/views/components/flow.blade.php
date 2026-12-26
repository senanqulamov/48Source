@props(['doc', 'peek' => false])
{{-- The chain this document belongs to. Closed, it is one line of stages; opened, every stage lists its documents. --}}
@php
    $flow = \App\Support\DocFlow::for($doc, auth()->user());
    $count = collect($flow['stages'])->sum(fn ($s) => count($s['nodes']) + $s['more']);
    // Colleagues also see who stands behind every stage and who has the purchase now.
    $line = auth()->user()->isSourcing() && (! ($doc instanceof \App\Models\Contract || $doc instanceof \App\Models\Invoice) || \App\Services\PurchaseLine::behind($doc, auth()->user())) ? app(\App\Services\PurchaseLine::class)->forDoc($doc) : null;
    $by = $line ? collect($line['steps'])->keyBy('key') : collect();
    $now = $line['now'] ?? null;
    $also = $line['also'] ?? [];
    $me = auth()->user();
    // On a page with the glance of the purchase, a stage opens its drawer first.
    $keys = $peek && $line ? ['Requisition' => 'need', 'Request for quotation' => 'src', 'Quotations' => 'src', 'Your quotation' => null, 'Purchase order' => 'money', 'Receipt' => 'dlv', 'Hand-over' => 'goods', 'Invoice' => 'money', 'Payment' => 'money'] : [];
@endphp
<section class="card flow" aria-label="Document flow" x-data="{ open: localStorage.getItem('flow48') !== '0', flip() { this.open = ! this.open; localStorage.setItem('flow48', this.open ? '1' : '0') } }" :class="{ 'flow-shut': ! open }">
    <div class="card-h">
        <h2 class="card-t">Document flow</h2><span class="card-s">{{ $count }} <span>documents</span></span><span class="sp"></span>
        @if ($now || $also)<span class="flow-next flow-with"><span class="muted sm">With now:</span>
            @foreach ($also as $a)
                <x-who :p="$a['doer']" :peek="$peek" />
                @if ($peek && ($me->isAdmin() || in_array($me->id, $a['doer']['ids'], true)))<button type="button" class="btn btn-sm btn-p" x-on:click="$dispatch('line-act', { what: '{{ $a['key'] === 'confirm' ? 'cf' : 'ho' }}' })">{{ $a['key'] === 'confirm' ? 'Confirm' : 'Hand over' }}</button>@endif
            @endforeach
            @if ($now)<x-who :p="$now['doer']" :peek="$peek" />@if ($now['late'])<span class="badge b-bad"><span>Late</span> <span class="mono">{{ $now['days'] }}</span> <span>d</span></span>@elseif ($now['days'] > 0)<span class="badge b-warn"><span>Waiting</span> <span class="mono">{{ $now['days'] }}</span> <span>d</span></span>@endif @endif</span>
        @elseif ($flow['next'])<span class="flow-next"><span class="muted sm">Next:</span> <span class="tag">{{ $flow['next'] }}</span></span>@else<span class="tag ok">Complete</span>@endif
        <button type="button" class="btn btn-sm btn-g" x-on:click="flip()" :aria-expanded="open"><span x-show="! open" x-cloak>Show documents</span><span x-show="open">Hide documents</span><x-icon name="down" :size="14" /></button>
    </div>
    {{-- One column for every stage: who stands behind it, and right under it the documents of that stage. The columns share the width of the card, so the row never scrolls sideways. --}}
    <ol @class(['flow-rail', 'many' => count($flow['stages']) > 6, 'most' => count($flow['stages']) > 9]) style="--flow-n:{{ max(1, count($flow['stages'])) }};--flow-h:{{ max(1, (int) ceil(count($flow['stages']) / 2)) }}">
        @foreach ($flow['stages'] as $s)
            @php $first = $s['nodes'][0] ?? null; $n = count($s['nodes']) + $s['more']; @endphp
            <li class="{{ $s['state'] }} {{ collect($s['nodes'])->contains('here', true) ? 'here' : '' }}">
                <span class="d" aria-hidden="true">@if ($s['state'] === 'done')<x-icon name="check" :size="11" />@else{{ $loop->iteration }}@endif</span>
                @php $pk = $keys[$s['label']] ?? null; @endphp
                <span class="flow-rt">@if ($pk)<button type="button" class="flow-rl flow-rb" x-on:click="$dispatch('peek', { key: '{{ $pk }}' })">{{ $s['label'] }}</button>@elseif ($first && $n > 1)<button type="button" class="flow-rl flow-rb" x-on:click="open || flip()">{{ $s['label'] }}</button>@elseif ($first && $first['url'])<a class="flow-rl flow-rb" href="{{ $first['url'] }}" wire:navigate>{{ $s['label'] }}</a>@else<span class="flow-rl">{{ $s['label'] }}</span>@endif</span>
                @if ($st = $by[\App\Services\PurchaseLine::STAGES[$s['label']] ?? ''] ?? null)
                    @php $pu = $peek ? (! empty($st['doer']['uid']) ? 'user:' . $st['doer']['uid'] : ($st['doer']['kind'] === 'supplier' ? 'sup' : null)) : null; $who = $pu ? null : \App\Services\PurchaseLine::link($st['doer'], auth()->user()); @endphp
                    <span class="flow-w">@if ($pu)<button type="button" class="flow-wa" x-on:click="$dispatch('peek', { key: '{{ $pu }}' })">@elseif ($who)<a class="flow-wa" href="{{ $who }}" wire:navigate>@endif<b>@if ($st['doer']['kind'] === 'group'){{ $st['doer']['label'] }}@else<asis-48>{{ $st['doer']['label'] }}</asis-48>@endif</b>@if ($pu)</button>@elseif ($who)</a>@endif@if ($st['state'] === 'done' && $st['done_at'])<span>Done</span> {{ $st['done_at']->format('j M') }}@elseif ($st['state'] === 'now')<span>Has it now</span>@else{{ $st['doer']['sub'] }}@endif</span>
                @elseif ($line)<span class="flow-w" aria-hidden="true"><b>&nbsp;</b>&nbsp;</span>
                @endif
                <div class="flow-docs">
                    @foreach ($s['nodes'] as $n)
                        @if ($n['url'])<a class="flow-n" href="{{ $n['url'] }}" wire:navigate>@else<div @class(['flow-n', 'here' => $n['here']])>@endif
                            <span class="flow-no"><asis-48>{{ $n['number'] }}</asis-48></span>
                            @if ($n['sub'] !== '')<span class="flow-sub"><asis-48>{{ $n['sub'] }}</asis-48></span>@endif
                            <span class="flow-m"><x-badge :status="$n['status']" :label="$n['label']" />@if ($n['amount'])<span class="mono">{{ $n['amount'] }}</span>@endif</span>
                        @if ($n['url'])</a>@else</div>@endif
                    @endforeach
                    @if ($s['more'])<span class="faint xs">+{{ $s['more'] }} more</span>@endif
                    @if (! $s['nodes'] && ! $s['more'])<span class="flow-none">-</span>@endif
                </div>
            </li>
        @endforeach
    </ol>
</section>
