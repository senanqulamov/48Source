<div>
    <x-ph title="Time off" desc="Requests that wait, who is away, and what each absence means for approvals." :crumbs="[['Workforce', route('hcm.index')], ['Time off']]">
        @perm('users', 'E')<button type="button" class="btn btn-p" wire:click="startAdd"><x-icon name="plus" />Add time off</button>@endperm
    </x-ph>
    <x-workforce-nav on="timeoff" />
    <x-strip :items="[
        ['l' => 'Waiting', 'v' => $f['waiting'], 's' => $f['waiting'] ? 'oldest ' . $f['oldest'] . ' days' : 'nothing to decide', 'c' => $f['waiting'] && $f['oldest'] >= 2 ? 'warn' : ''],
        ['l' => 'Away today', 'v' => $f['today'], 's' => 'of ' . $head],
        ['l' => 'Away in the next 7 days', 'v' => $f['week'], 's' => 'people'],
        ['l' => 'Annual leave not taken', 'v' => $f['unused'] === null ? '-' : number_format($f['unused']), 's' => 'days this year'],
    ]" />
    <x-card style="margin-bottom:16px">
        <div class="w-calh">
            <h2 class="card-t">Who is away</h2><b class="w-calt">{{ $title }}</b><span class="sp"></span>
            <div class="seg" role="group" aria-label="Calendar view"><button type="button" @class(['on' => $view === 'weeks']) wire:click="setView('weeks')">4 weeks</button><button type="button" @class(['on' => $view === 'month']) wire:click="setView('month')">Month</button></div>
            <select class="select sp-s" wire:model.live="dept" aria-label="Department"><option value="">People who are away</option>@foreach ($departments as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select>
            <button type="button" class="icon-btn" wire:click="move(-1)" aria-label="Earlier"><x-icon name="left" /></button><button type="button" class="btn btn-sm" wire:click="now">Today</button><button type="button" class="icon-btn" wire:click="move(1)" aria-label="Later"><x-icon name="right" /></button>
        </div>
        <div wire:loading.class="busy" wire:target="move,now,setView,dept"><x-away-calendar :cal="$cal" /></div>
    </x-card>
    <x-card title="Waiting for a decision">
        @forelse ($waiting as $r)
            @php $in = $insight[$r->id]; $e = $r->employee; @endphp
            <div class="w-req" wire:key="rq-{{ $r->id }}">
                <div class="row"><span class="avatar av{{ $e->id % 5 }}" aria-hidden="true">{{ $e->initials() }}</span><div style="min-width:0"><b><a href="{{ route('hcm.show', ['employee' => $e->id, 'tab' => 'timeoff']) }}" wire:navigate style="color:inherit;text-decoration:none">{{ $e->name }}</a></b><div class="muted sm">{{ $e->position ?: '-' }}@if ($e->manager) · <span>manager</span> {{ $e->manager->name }}@endif</div></div><span class="sp"></span><span class="tag">{{ $r->typeName() }}</span></div>
                <p><b style="color:var(--text)">{{ $r->from_on->format('j M') }} - {{ $r->to_on->format('j M Y') }}</b> · <b>{{ $r->days }}</b> <span>working days</span>@if ($in['after'] !== null) · <b>{{ $in['after'] }}</b> <span>left after this</span>@endif @if ($r->note) · "{{ $r->note }}"@endif</p>
                @if ($in['approver'])<x-note :kind="$in['standIn'] ? 'info' : 'warn'"><b>This person approves documents.</b> <b>{{ $in['waiting'] }}</b> <span>wait for them now.</span> @if ($in['standIn'])<span>Stand-in:</span> {{ $in['standIn'] }}.@else<span>No stand-in is set for these days.</span>@endif</x-note>@endif
                @if ($in['team'])<x-note kind="info"><span>Away on the same days in this team:</span> {{ implode(', ', $in['team']) }}.</x-note>@endif
                @perm('users', 'E')
                    <div class="row" style="margin-top:12px;flex-wrap:wrap">
                        @if ($in['approver'] && ! $in['standIn'])<select class="select" style="flex:1;min-width:200px" wire:model="standIn.{{ $r->id }}" aria-label="Stand-in"><option value="">Choose the stand-in</option>@foreach ($delegates as $id => $n)@if ($id !== $e->user_id)<option value="{{ $id }}">{{ $n }}</option>@endif @endforeach</select>@else<span class="sp"></span>@endif
                        <button type="button" class="btn btn-d" wire:click="askDecline({{ $r->id }})">Decline</button><button type="button" class="btn btn-p" wire:click="approve({{ $r->id }})" wire:loading.attr="disabled">Approve</button>
                    </div>
                @endperm
            </div>
        @empty
            <x-empty icon="check" title="Nothing waits" text="New requests appear here with what each absence means for the team." />
        @endforelse
    </x-card>

    @if ($modal === 'decline')
        <x-modal title="Decline the request">
            <x-field label="Reason" for="dc-n" help="The person is told the reason."><input id="dc-n" class="input" wire:model="note" maxlength="200" autofocus wire:keydown.enter="decline"></x-field>
            <x-slot:foot><button type="button" class="btn" wire:click="close">Cancel</button><span class="sp"></span><button type="button" class="btn btn-d" wire:click="decline" wire:loading.attr="disabled">Decline</button></x-slot:foot>
        </x-modal>
    @endif
    @if ($modal === 'add')
        <x-modal title="Add time off">
            <form wire:submit="add" class="grid-2" id="t-add" novalidate>
                <x-field label="Person" for="ta-e" :full="true"><select id="ta-e" class="select" wire:model="lv.employee_id"><option value="">Choose the person</option>@foreach ($employees as $emp)<option value="{{ $emp->id }}">{{ $emp->name }}@if ($emp->position) ({{ $emp->position }})@endif</option>@endforeach</select></x-field>
                <x-field label="Kind" for="ta-k" :full="true"><select id="ta-k" class="select" wire:model="lv.type_id">@foreach ($types as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach</select></x-field>
                <x-field label="First day" for="ta-f"><input id="ta-f" class="input" type="date" wire:model="lv.from_on"></x-field>
                <x-field label="Last day" for="ta-t"><input id="ta-t" class="input" type="date" wire:model="lv.to_on"></x-field>
                <x-field label="Note" for="ta-n" :opt="true" :full="true"><input id="ta-n" class="input" wire:model="lv.note" maxlength="250"></x-field>
            </form>
            <p class="muted sm" style="margin:12px 0 0">Only working days are counted. A kind that needs approval waits on the Time off page.</p>
            <x-slot:foot><button type="button" class="btn" wire:click="close">Cancel</button><span class="sp"></span><button type="submit" form="t-add" class="btn btn-p" wire:loading.attr="disabled">Save</button></x-slot:foot>
        </x-modal>
    @endif
</div>
