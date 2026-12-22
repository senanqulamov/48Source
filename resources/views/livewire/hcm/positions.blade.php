<div>
    <x-ph title="Positions & authority" desc="Each position carries an approval limit. A person gets it with the position, so limits follow the org chart and not a list of names." :crumbs="[['Workforce', route('hcm.index')], ['Positions & authority']]">
        @perm('users', 'A')<button type="button" class="btn btn-p" wire:click="editPosition"><x-icon name="plus" />New position</button>@endperm
    </x-ph>
    <x-workforce-nav on="positions" />
    <x-card title="Positions" :flush="true" style="margin-bottom:16px">
        @if ($positions->isEmpty())<x-empty icon="award" title="No positions yet" text="Add the positions of the organisation with the amount each may approve." />
        @else<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Position</th><th>Role</th><th>Grade</th><th>People</th><th class="num">Approval limit</th><th></th></tr></thead><tbody>
            @foreach ($positions as $pos)
                <tr wire:key="pos-{{ $pos->id }}"><td class="t1"><a href="{{ route('hcm.people', ['f' => ['pos' => [(string) $pos->id]]]) }}" wire:navigate style="color:inherit;text-decoration:none">{{ $pos->name }}</a></td><td>@if ($pos->role)<a class="tag" href="{{ route('hcm.roles', ['role' => $pos->role->key()]) }}" wire:navigate style="text-decoration:none">{{ $pos->role->name }}</a>@else<span class="muted">-</span>@endif</td><td>{{ $pos->grade ?? '-' }}</td><td>{{ $counts[$pos->id] ?? 0 }}</td>
                    <td class="num mono">@if ($pos->no_limit)<span class="tag">No limit</span>@elseif ($pos->approval_limit_cents !== null){{ number_format($pos->approval_limit_cents / 100) }}@else<span class="muted">-</span>@endif</td>
                    <td style="text-align:right">@perm('users', 'A')<button type="button" class="icon-btn" wire:click="editPosition({{ $pos->id }})" aria-label="Edit"><x-icon name="edit" /></button>@endperm</td></tr>
            @endforeach
        </tbody></table></div>@endif
        <div class="card-b"><p class="muted sm" style="margin:0"><span>A limit set on one person wins over the position.</span> <b>{{ $own }}</b> <span>people have their own limit.</span>@if ($without) <b>{{ $without }}</b> <span>people have no position.</span>@endif <span>Which documents a person approves comes from the role of their account; administrators are never held back by a limit.</span></p></div>
    </x-card>
    <div class="w-half">
        <x-card title="Stand-ins, now and coming">
            <x-slot:act>@perm('users', 'E')<button type="button" class="btn btn-sm" wire:click="startStandIn"><x-icon name="plus" :size="14" />Add</button>@endperm</x-slot:act>
            @forelse ($standIns as $s)
                <div class="u-li" wire:key="sd-{{ $s->id }}"><span class="avatar av{{ $s->user_id % 5 }}" aria-hidden="true">{{ $s->user?->initials() }}</span><div class="g"><b>{{ $s->user?->name }} <x-icon name="arrow" :size="13" /> {{ $s->delegate?->name }}</b><span>{{ $s->starts_on->format('j M') }} - {{ $s->ends_on->format('j M Y') }}@if ($s->reason) · {{ $s->reason }}@endif</span></div>@perm('users', 'E')<button type="button" class="icon-btn" wire:click="removeStandIn({{ $s->id }})" wire:confirm="Remove this stand-in?" aria-label="Remove"><x-icon name="x" /></button>@endperm</div>
            @empty<p class="muted" style="margin:0">Nobody stands in for anybody.</p>@endforelse
        </x-card>
        <x-card title="Away with no stand-in">
            @forelse ($unattended as $u)
                <div class="u-li" wire:key="un-{{ $u['employee']->id }}"><span class="u-ic no"><x-icon name="alert" /></span><div class="g"><b>{{ $u['employee']->name }}@if ($u['employee']->position), {{ $u['employee']->position }}@endif</b><span><span>{{ $u['leave']->typeName() }}</span> · <span>back after</span> {{ $u['leave']->to_on->format('j M') }} · <b>{{ $u['waiting'] }}</b> <span>documents wait</span></span></div>@perm('users', 'E')<button type="button" class="btn btn-sm btn-p" wire:click="startStandIn({{ $u['employee']->user_id }}, '{{ $u['leave']->to_on->toDateString() }}')">Set</button>@endperm</div>
            @empty<x-empty icon="check" title="Everybody is covered" text="Approvers who are away today all have a stand-in." />@endforelse
        </x-card>
    </div>

    @if ($modal === 'position')
        <x-modal :title="$posId ? 'Edit position' : 'New position'">
            <form wire:submit="savePosition" class="grid-2" id="p-pos" novalidate>
                <x-field label="Name" for="ps-n" :full="true"><input id="ps-n" class="input" wire:model="p.name" maxlength="80" autofocus></x-field>
                <x-field label="Role" for="ps-r" :full="true" help="Everyone who holds this position gets this role: what they may see and do, and which steps of a purchase they can be given."><select id="ps-r" class="select" wire:model="p.role_id"><option value="">By the name of the position</option>@foreach ($roles as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></x-field>
                <x-field label="Grade" for="ps-g" :opt="true" help="1 to 20. Higher is more senior."><input id="ps-g" class="input" type="number" min="1" max="20" wire:model="p.grade"></x-field>
                <x-field label="Approval limit" for="ps-l" :opt="true" help="For one document. Empty: no limit is set."><input id="ps-l" class="input" wire:model="p.limit" inputmode="decimal" @disabled($p['no_limit'])></x-field>
                <label class="row full" style="gap:8px;cursor:pointer"><input type="checkbox" class="chk" wire:model.live="p.no_limit"><span>This position approves any amount</span></label>
            </form>
            <x-slot:foot>@if ($posId)@perm('users', 'D')<button type="button" class="btn btn-d" wire:click="removePosition" wire:confirm="Delete this position? This cannot be undone.">Delete</button>@endperm @endif<span class="sp"></span><button type="button" class="btn" wire:click="close">Cancel</button><button type="submit" form="p-pos" class="btn btn-p" wire:loading.attr="disabled">Save</button></x-slot:foot>
        </x-modal>
    @endif
    @if ($modal === 'standin')
        <x-modal title="Add a stand-in">
            <form wire:submit="saveStandIn" class="grid-2" id="p-si" novalidate>
                <x-field label="Who is away" for="pi-u"><select id="pi-u" class="select" wire:model="sin.user_id"><option value="">Choose a person</option>@foreach ($people as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></x-field>
                <x-field label="Who stands in" for="pi-d"><select id="pi-d" class="select" wire:model="sin.delegate_id"><option value="">Choose a person</option>@foreach ($people as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></x-field>
                <x-field label="First day" for="pi-f"><input id="pi-f" class="input" type="date" wire:model="sin.starts_on"></x-field>
                <x-field label="Last day" for="pi-t"><input id="pi-t" class="input" type="date" wire:model="sin.ends_on"></x-field>
                <x-field label="Reason" for="pi-r" :opt="true" :full="true"><input id="pi-r" class="input" wire:model="sin.reason" maxlength="160"></x-field>
            </form>
            <p class="muted sm" style="margin:12px 0 0">The stand-in decides in this person's place, up to their own approval limit.</p>
            <x-slot:foot><button type="button" class="btn" wire:click="close">Cancel</button><span class="sp"></span><button type="submit" form="p-si" class="btn btn-p" wire:loading.attr="disabled">Save</button></x-slot:foot>
        </x-modal>
    @endif
</div>
