<div>
    <x-ph title="Project system" desc="Projects against budget and committed spend, with a work breakdown and earned-value progress." :crumbs="[['Project system']]">
        <a href="{{ route('controlling.index') }}" class="btn" wire:navigate>Controlling</a>
        <button type="button" class="btn" wire:click="export"><x-icon name="download" />Export</button>
        @perm('spend', 'E')<button type="button" class="btn btn-p" wire:click="open('new')"><x-icon name="plus" />New project</button>@endperm
    </x-ph>
    <x-strip :items="$strip" />
    <x-card :flush="true">
        @if ($projects->isEmpty())<div class="card-b"><x-empty icon="clip" title="No project budgets yet" text="Add a project and set its budget to track committed spend, a work breakdown and milestones." /></div>
        @else<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Project</th><th class="num">Budget</th><th class="num hide-md">Commitment</th><th class="num">Actual</th><th class="num">Available</th><th style="width:18%">Used</th><th></th></tr></thead><tbody>
            @foreach ($projects as $r)
                <tr class="click" wire:click="openProject({{ $r['id'] }})" tabindex="0">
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

    @if ($modal === 'project' && $drawer)
        @php $evm = $drawer['evm']; @endphp
        <x-drawer :title="$po ? $po->number : $drawer['project']->name">
            @if ($po)
            <div class="stack">
                <button type="button" class="btn btn-sm" wire:click="backToProject"><x-icon name="left" :size="14" />Back to {{ $drawer['project']->name }}</button>
                <x-order-detail :po="$po" :context="[['Project', $drawer['project']->name, '', false]]" />
            </div>
            @else
            <div class="stack">
                <x-facts :items="[
                    ['Progress', $evm['progress'] . '%', '', true],
                    ['Earned value', $fmt($evm['ev']), '', false],
                    ['Actual cost', $fmt($evm['ac']), '', false],
                    ['Cost performance', $evm['cpi'] !== null ? $evm['cpi'] . 'x' : '-', $evm['cpi'] !== null ? ($evm['cpi'] >= 1 ? 'on budget' : 'over') : '', true],
                ]" />
                @perm('spend', 'E')
                <x-field label="Budget for {{ $year }}" for="pr-b"><div class="grid-2"><input id="pr-b" class="input mono" wire:model="budget" placeholder="0.00"><button class="btn btn-p" wire:click="saveBudget">Save budget</button></div></x-field>
                @endperm

                <x-card title="Work breakdown" :flush="true">
                    @if ($drawer['wbs']->isEmpty())<div class="card-b faint">No WBS elements yet.</div>
                    @else<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Element</th><th class="num">Budget</th><th style="width:30%">Progress</th><th></th></tr></thead><tbody>
                        @foreach ($drawer['wbs'] as $w)
                            <tr><td class="tmain"><div class="t1">{{ $w->name }}</div><div class="t2 mono">{{ $w->code }}</div></td><td class="num mono">{{ $fmt($w->budget_cents) }}</td>
                                <td><div class="row"><div class="prog {{ $w->progress >= 100 ? 'ok' : '' }}" style="flex:1"><i style="width:{{ $w->progress }}%"></i></div><span class="mono sm" style="width:36px">{{ $w->progress }}%</span></div></td>
                                <td class="num">@perm('spend', 'E')<button class="icon-btn" wire:click="deleteWbs({{ $w->id }})" aria-label="Remove"><x-icon name="trash" :size="14" /></button>@endperm</td></tr>
                        @endforeach
                    </tbody></table></div>@endif
                    @perm('spend', 'E')<div class="card-b stack" style="gap:8px"><div class="lbl">Add element</div><div class="grid-2"><input class="input mono" wire:model="wf.code" placeholder="1.1"><input class="input" wire:model="wf.name" placeholder="Design"></div><div class="grid-2"><input class="input mono" wire:model="wf.budget" placeholder="Budget"><input class="input mono" type="number" min="0" max="100" wire:model="wf.progress" placeholder="% done"></div><button class="btn btn-p" wire:click="addWbs">Add element</button></div>@endperm
                </x-card>

                <x-card title="Milestones" :flush="true">
                    @if ($drawer['milestones']->isEmpty())<div class="card-b faint">No milestones yet.</div>
                    @else<ul class="list">@foreach ($drawer['milestones'] as $m)
                        <li><span class="sla-icon {{ $m->status === 'done' ? 'ok' : '' }}"><x-icon :name="$m->status === 'done' ? 'check' : 'clock'" :size="15" /></span><div class="grow"><div class="t1">{{ $m->title }}</div><div class="t2">@if ($m->status === 'done') done @elseif ($m->due_on) due {{ $m->due_on->format('j M Y') }} @else no date @endif</div></div>@if ($m->status !== 'done')@perm('spend', 'E')<button class="btn btn-sm" wire:click="completeMilestone({{ $m->id }})">Done</button>@endperm @endif</li>
                    @endforeach</ul>@endif
                    @perm('spend', 'E')<div class="card-b stack" style="gap:8px"><input class="input" wire:model="ms.title" placeholder="e.g. Award main contract"><div class="grid-2"><input class="input" type="date" wire:model="ms.due_on"><button class="btn btn-p" wire:click="addMilestone">Add milestone</button></div></div>@endperm
                </x-card>

                <x-card title="Orders charged to this project" :flush="true">
                    @if ($drawer['orders']->isEmpty())<div class="card-b faint">No orders charged to this project yet.</div>
                    @else<ul class="list">@foreach ($drawer['orders'] as $o)<li class="click" wire:click="openPo({{ $o->id }})" tabindex="0"><div class="grow"><div class="t1 mono">{{ $o->number }}</div></div><b class="mono">{{ $fmt($o->s) }}</b></li>@endforeach</ul>@endif
                </x-card>
            </div>
            @endif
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
