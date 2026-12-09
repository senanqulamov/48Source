<div>
    <x-ph title="Project system" desc="Projects against their budget and committed spend, with milestones. Open one to set the budget, add milestones or see its orders." :crumbs="[['Project system']]">
        <button type="button" class="btn" wire:click="export"><x-icon name="download" />Export</button>
        @perm('spend', 'E')<button type="button" class="btn btn-p" wire:click="open('new')"><x-icon name="plus" />New project</button>@endperm
    </x-ph>
    <x-strip :items="$strip" />
    <x-card :flush="true">
        @if ($projects->isEmpty())<div class="card-b"><x-empty icon="clip" title="No project budgets yet" text="Add a project and set its budget to track committed spend and milestones." /></div>
        @else<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Project</th><th class="num">Budget</th><th class="num">Committed</th><th class="num hide-md">Left</th><th style="width:22%">Used</th><th></th></tr></thead><tbody>
            @foreach ($projects as $r)
                <tr class="click" wire:click="openProject({{ $r['id'] }})" tabindex="0">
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

    @if ($modal === 'project' && $drawer)
        <x-drawer :title="$drawer['project']->name">
            <div class="stack">
                @if ($drawer['row'])<x-facts :items="[['Budget', $fmt($drawer['row']['amount']), '', false], ['Committed', $fmt($drawer['row']['used']), '', false], ['Left', $fmt($drawer['row']['left']), '', false]]" />@endif
                @perm('spend', 'E')
                <x-field label="Budget for {{ $year }}" for="pr-b"><div class="grid-2"><input id="pr-b" class="input mono" wire:model="budget" placeholder="0.00"><button class="btn btn-p" wire:click="saveBudget">Save budget</button></div></x-field>
                @endperm

                <x-card title="Milestones" :flush="true">
                    @if ($drawer['milestones']->isEmpty())<div class="card-b faint">No milestones yet.</div>
                    @else<ul class="list">@foreach ($drawer['milestones'] as $m)
                        <li><span class="sla-icon {{ $m->status === 'done' ? 'ok' : '' }}"><x-icon :name="$m->status === 'done' ? 'check' : 'clock'" :size="15" /></span><div class="grow"><div class="t1">{{ $m->title }}</div><div class="t2">@if ($m->status === 'done') done @elseif ($m->due_on) due {{ $m->due_on->format('j M Y') }} @else no date @endif</div></div>@if ($m->status !== 'done')@perm('spend', 'E')<button class="btn btn-sm" wire:click="completeMilestone({{ $m->id }})">Done</button>@endperm @endif</li>
                    @endforeach</ul>@endif
                </x-card>
                @perm('spend', 'E')
                <div class="stack" style="gap:8px"><div class="lbl">Add a milestone</div><input class="input" wire:model="ms.title" placeholder="e.g. Award main contract"><div class="grid-2"><input class="input" type="date" wire:model="ms.due_on"><button class="btn btn-p" wire:click="addMilestone">Add milestone</button></div></div>
                @endperm

                <x-card title="Orders charged to this project" :flush="true">
                    @if ($drawer['orders']->isEmpty())<div class="card-b faint">No orders charged to this project yet.</div>
                    @else<ul class="list">@foreach ($drawer['orders'] as $o)<li class="click" data-href="{{ route('orders.show', $o->id) }}" tabindex="0"><div class="grow"><div class="t1 mono">{{ $o->number }}</div></div><b class="mono">{{ $fmt($o->s) }}</b></li>@endforeach</ul>@endif
                </x-card>
            </div>
            <x-slot:foot><button class="btn" wire:click="close">Close</button></x-slot:foot>
        </x-drawer>
    @endif

    @if ($modal === 'new')
        <x-modal title="New project">
            <div class="grid-2"><x-field label="Code" for="np-code"><input id="np-code" class="input mono" wire:model="np.code" placeholder="PRJ-100"></x-field><x-field label="Name" for="np-name"><input id="np-name" class="input" wire:model="np.name" placeholder="New plant"></x-field></div>
            <x-slot:foot><button class="btn" wire:click="close">Cancel</button><button class="btn btn-p" wire:click="addProject">Add project</button></x-slot:foot>
        </x-modal>
    @endif
</div>
