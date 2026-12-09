<div>
    <x-ph title="Spend analysis" desc="Where the money goes, how much is under contract and where savings leak." :crumbs="[['Spend analysis']]">
        <select class="input" wire:model.live="year">@foreach ($years as $y)<option value="{{ $y }}">{{ $y }}</option>@endforeach</select>
        <button type="button" class="btn" wire:click="export"><x-icon name="download" />Export</button>
    </x-ph>
    <x-strip :items="$strip" />
    <div class="grid g-2-1" style="align-items:start">
        <x-card title="Committed spend by month" sub="Whole units, {{ $o['year'] }}">{!! $area !!}</x-card>
        <x-card title="Contract coverage" sub="Under contract vs off contract">{!! $donut !!}</x-card>
    </div>
    <div class="grid g-1-2" style="align-items:start;margin-top:var(--s4)">
        <x-card title="Concentration & tail">
            <div class="stack">
                <div class="facts">
                    <div><span>Top 5 suppliers</span><b>{{ $o['top5Pct'] }}%</b></div>
                    <div><span>Suppliers in the tail</span><b>{{ $o['tailCount'] }}</b></div>
                    <div><span>Tail spend</span><b>{{ $fmt($o['tailSpend']) }}</b></div>
                    <div><span>Savings vs average quote</span><b>{{ $fmt($o['savingsVsAverage']) }}</b></div>
                </div>
                <p class="help">The tail is the many small suppliers that together make up the last fifth of spend. It is where off-contract and maverick buying usually hides, so it is the first place to consolidate.</p>
            </div>
        </x-card>
        <x-card :flush="true">
            <x-slot:act>
                <div class="tabs" role="tablist">
                    @foreach (['category' => 'By category', 'supplier' => 'By supplier', 'department' => 'By department', 'month' => 'By month'] as $k => $l)
                        <button type="button" role="tab" aria-selected="{{ $dim === $k ? 'true' : 'false' }}" class="tab {{ $dim === $k ? 'on' : '' }}" wire:click="setDim('{{ $k }}')">{{ $l }}</button>
                    @endforeach
                </div>
            </x-slot:act>
            <div class="card-b">
                @if ($o['rows']->isEmpty())<x-empty icon="chart" title="No spend yet" text="Issued purchase orders for this year will appear here." />
                @else{!! $rank !!}@endif
            </div>
        </x-card>
    </div>
</div>
