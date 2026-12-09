<div>
    <x-ph title="Controlling" desc="Cost centres against their budget and the spend committed to them. Open one to set the budget or see its orders." :crumbs="[['Controlling']]">
        <button type="button" class="btn" wire:click="export"><x-icon name="download" />Export</button>
        @perm('spend', 'E')<button type="button" class="btn btn-p" wire:click="open('new')"><x-icon name="plus" />New cost centre</button>@endperm
    </x-ph>
    <x-strip :items="$strip" />
    <x-card :flush="true">
        @if ($centres->isEmpty())<div class="card-b"><x-empty icon="sliders" title="No cost centre budgets yet" text="Add a cost centre and set its budget to track committed spend against it." /></div>
        @else<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Cost centre</th><th class="num">Budget</th><th class="num">Committed</th><th class="num hide-md">Left</th><th style="width:22%">Used</th><th></th></tr></thead><tbody>
            @foreach ($centres as $r)
                <tr class="click" wire:click="openCentre({{ $r['id'] }})" tabindex="0">
                    <td class="tmain"><div class="t1">{{ $r['name'] }}</div><div class="t2 mono">{{ $r['code'] }}</div></td>
                    <td class="num mono">{{ $fmt($r['amount']) }}</td>
                    <td class="num mono">{{ $fmt($r['used']) }}</td>
                    <td class="num mono hide-md" @if ($r['left'] < 0) style="color:var(--bad)" @endif>{{ $fmt($r['left']) }}</td>
                    <td><div class="row"><span class="mono sm" style="width:42px">{{ $r['pct'] }}%</span><div class="prog {{ $r['pct'] > 100 ? 'bad' : ($r['pct'] >= 85 ? 'warn' : 'ok') }}" style="flex:1"><i style="width:{{ min(100, $r['pct']) }}%"></i></div></div></td>
                    <td class="num"><x-icon name="right" /></td>
                </tr>
            @endforeach
        </tbody></table></div>@endif
    </x-card>

    @if ($modal === 'centre' && $drawer)
        <x-drawer :title="$drawer['centre']->name">
            <div class="stack">
                @if ($drawer['row'])<x-facts :items="[['Budget', $fmt($drawer['row']['amount']), '', false], ['Committed', $fmt($drawer['row']['used']), '', false], ['Left', $fmt($drawer['row']['left']), '', false]]" />@endif
                @perm('spend', 'E')
                <x-field label="Budget for {{ $year }}" for="cc-b"><div class="grid-2"><input id="cc-b" class="input mono" wire:model="budget" placeholder="0.00"><button class="btn btn-p" wire:click="saveBudget">Save budget</button></div></x-field>
                @endperm
                <x-card title="Orders charged to this centre" :flush="true">
                    @if ($drawer['orders']->isEmpty())<div class="card-b faint">No orders charged to this cost centre yet.</div>
                    @else<ul class="list">@foreach ($drawer['orders'] as $o)<li class="click" data-href="{{ route('orders.show', $o->id) }}" tabindex="0"><div class="grow"><div class="t1 mono">{{ $o->number }}</div></div><b class="mono">{{ $fmt($o->s) }}</b></li>@endforeach</ul>@endif
                </x-card>
            </div>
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
