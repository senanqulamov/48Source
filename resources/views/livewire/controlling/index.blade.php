<div>
    <x-ph title="Controlling" desc="Cost centres against budget, open commitment and actual spend, with what is left and the variance." :crumbs="[['Controlling']]">
        <a href="{{ route('projects.index') }}" class="btn" wire:navigate>Project system</a>
        <button type="button" class="btn" wire:click="export"><x-icon name="download" />Export</button>
        @perm('spend', 'E')<button type="button" class="btn btn-p" wire:click="open('new')"><x-icon name="plus" />New cost centre</button>@endperm
    </x-ph>
    <x-strip :items="$strip" />
    <x-card :flush="true">
        @if ($centres->isEmpty())<div class="card-b"><x-empty icon="sliders" title="No cost centre budgets yet" text="Add a cost centre and set its budget to track committed and actual spend against it." /></div>
        @else<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Cost centre</th><th class="num">Budget</th><th class="num hide-md">Commitment</th><th class="num">Actual</th><th class="num">Available</th><th style="width:18%">Used</th><th></th></tr></thead><tbody>
            @foreach ($centres as $r)
                <tr class="click" wire:click="openCentre({{ $r['id'] }})" tabindex="0">
                    <td class="tmain"><div class="t1">{{ $r['name'] }}</div><div class="t2 mono">{{ $r['code'] }}</div></td>
                    <td class="num mono">{{ $fmt($r['budget']) }}</td>
                    <td class="num mono hide-md">{{ $fmt($r['open']) }}</td>
                    <td class="num mono">{{ $fmt($r['actual']) }}</td>
                    <td class="num mono" @if ($r['available'] < 0) style="color:var(--bad)" @endif>{{ $fmt($r['available']) }}</td>
                    <td><div class="row"><span class="mono sm" style="width:42px">{{ $r['pct'] }}%</span><div class="prog {{ $r['pct'] > 100 ? 'bad' : ($r['pct'] >= 85 ? 'warn' : 'ok') }}" style="flex:1"><i style="width:{{ min(100, $r['pct']) }}%"></i></div></div></td>
                    <td class="num"><x-icon name="right" /></td>
                </tr>
            @endforeach
        </tbody></table></div>@endif
    </x-card>

    @if ($modal === 'centre' && $drawer)
        <x-drawer :title="$po ? $po->number : $drawer['centre']->name">
            @if ($po)
            <div class="stack">
                <button type="button" class="btn btn-sm" wire:click="backToCentre"><x-icon name="left" :size="14" />Back to {{ $drawer['centre']->name }}</button>
                <x-order-detail :po="$po" :context="[['Cost centre', $drawer['centre']->name, '', false]]" />
            </div>
            @else
            <div class="stack">
                @if ($drawer['row'])<x-facts :items="[
                    ['Budget', $fmt($drawer['row']['budget']), '', false],
                    ['Commitment', $fmt($drawer['row']['open']), '', false],
                    ['Actual', $fmt($drawer['row']['actual']), '', false],
                    ['Available', $fmt($drawer['row']['available']), ($drawer['row']['variance'] < 0 ? 'over' : 'left'), false],
                ]" />@endif
                @perm('spend', 'E')
                <x-field label="Budget for {{ $year }}" for="cc-b"><div class="grid-2"><input id="cc-b" class="input mono" wire:model="budget" placeholder="0.00"><button class="btn btn-p" wire:click="saveBudget">Save budget</button></div></x-field>
                @endperm
                <x-card title="Committed by month" sub="Whole units">{!! $drawer['trend'] !!}</x-card>
                <x-card title="By category" :flush="true">
                    @if ($drawer['byCategory']->isEmpty())<div class="card-b faint">No categorised spend yet.</div>
                    @else<ul class="list">@foreach ($drawer['byCategory'] as $c)<li><div class="grow"><div class="t1">{{ $c['name'] }}</div></div><b class="mono">{{ $fmt($c['cents']) }}</b></li>@endforeach</ul>@endif
                </x-card>
                <x-card title="Orders charged to this centre" :flush="true">
                    @if ($drawer['orders']->isEmpty())<div class="card-b faint">No orders charged to this cost centre yet.</div>
                    @else<ul class="list">@foreach ($drawer['orders'] as $o)<li class="click" wire:click="openPo({{ $o->id }})" tabindex="0"><div class="grow"><div class="t1 mono">{{ $o->number }}</div></div><b class="mono">{{ $fmt($o->s) }}</b></li>@endforeach</ul>@endif
                </x-card>
            </div>
            @endif
            <x-slot:foot><button class="btn" wire:click="close">Close</button></x-slot:foot>
        </x-drawer>
    @endif

    @if ($modal === 'new')
        <x-modal title="New cost centre">
            <div class="grid-2"><x-field label="Code" for="nc-code"><input id="nc-code" class="input mono" wire:model="nc.code" placeholder="CC-100"></x-field><x-field label="Name" for="nc-name"><input id="nc-name" class="input" wire:model="nc.name" placeholder="Operations"></x-field></div>
            <x-slot:foot><button class="btn" wire:click="close">Cancel</button><button class="btn btn-p" wire:click="addCentre">Add cost centre</button></x-slot:foot>
        </x-modal>
    @endif
</div>
