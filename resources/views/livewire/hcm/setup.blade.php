<div>
    <x-ph title="Workforce settings" desc="Kinds of time off, the working week and the days nobody works." :crumbs="[['Workforce', route('hcm.index')], ['Settings']]" />
    <x-workforce-nav on="setup" />
    <div class="w-half">
        <x-card title="Kinds of time off" :flush="true">
            <x-slot:act>@if ($may)<button type="button" class="btn btn-sm" wire:click="editType"><x-icon name="plus" :size="14" />Add</button>@endif</x-slot:act>
            <div class="tbl-wrap"><table class="tbl"><thead><tr><th>Kind</th><th>Days a year</th><th>Paid</th><th>Needs approval</th><th class="hide-sm">Carries over</th><th></th></tr></thead><tbody>
                @foreach ($types as $type)
                    <tr wire:key="lt-{{ $type->id }}" @class(['muted' => ! $type->is_active])><td class="t1">{{ $type->name }}@unless ($type->is_active) <span class="tag">Off</span>@endunless</td><td>{{ $type->days_per_year ?? 'No limit' }}</td>
                        <td>@if ($type->paid)<span class="u-yes"><x-icon name="check" :size="12" /></span>@else<span class="muted">-</span>@endif</td><td>@if ($type->needs_approval)<span class="u-yes"><x-icon name="check" :size="12" /></span>@else<span class="muted">Recorded only</span>@endif</td>
                        <td class="hide-sm">@if ($type->carry_over_days)<span>up to</span> {{ $type->carry_over_days }}@else<span class="muted">-</span>@endif</td>
                        <td style="text-align:right">@if ($may)<button type="button" class="icon-btn" wire:click="editType({{ $type->id }})" aria-label="Edit"><x-icon name="edit" /></button>@endif</td></tr>
                @endforeach
            </tbody></table></div>
        </x-card>
        <div class="w-stack">
            <x-card title="Working week">
                <div class="u-pol"><div class="g"><b>Working days</b><span>Other days are not counted in time off.</span></div><div class="w-days">@foreach (['Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa', 'Su'] as $i => $dn)<button type="button" @class(['on' => in_array($i + 1, $week, true)]) aria-pressed="{{ in_array($i + 1, $week, true) ? 'true' : 'false' }}" wire:click="toggleDay({{ $i + 1 }})" @disabled(! $may)>{{ $dn }}</button>@endforeach</div></div>
                <div class="u-pol"><div class="g"><b>Time off of an approver needs a stand-in</b><span>The request cannot be approved until somebody stands in for them.</span></div><button type="button" @class(['u-sw', 'on' => $standIn]) role="switch" aria-checked="{{ $standIn ? 'true' : 'false' }}" aria-label="Time off of an approver needs a stand-in" wire:click="toggleStandIn" @disabled(! $may)></button></div>
                <form class="u-pol" wire:submit="savePrefix"><div class="g"><b>Employee numbers start with</b><span>Followed by four digits, given automatically.</span></div><input class="input" style="width:90px" wire:model="prefix" maxlength="8" aria-label="Employee numbers start with" @disabled(! $may)>@if ($may)<button class="btn btn-sm" type="submit">Save</button>@endif</form>
            </x-card>
            <x-card title="Days nobody works">
                <x-slot:act>@if ($may)<button type="button" class="btn btn-sm" wire:click="startHoliday"><x-icon name="plus" :size="14" />Add</button>@endif</x-slot:act>
                @forelse ($holidays as $hol)
                    <div class="u-li" wire:key="ho-{{ $hol->id }}"><span class="u-ic"><x-icon name="cal" /></span><div class="g"><b>{{ $hol->from_on->format('j M') }}@if ($hol->to_on->ne($hol->from_on)) - {{ $hol->to_on->format('j M') }}@endif {{ $hol->from_on->format('Y') }}</b><span><asis-48>{{ $hol->name }}</asis-48></span></div>@perm('users', 'D')<button type="button" class="icon-btn" wire:click="removeHoliday({{ $hol->id }})" wire:confirm="Remove this day?" aria-label="Remove"><x-icon name="x" /></button>@endperm</div>
                @empty<p class="muted" style="margin:0">None yet. Add public holidays and company days off: they are not counted in time off and are shaded in the calendars.</p>@endforelse
            </x-card>
        </div>
    </div>

    @if ($modal === 'type')
        <x-modal :title="$typeId ? 'Edit the kind of time off' : 'New kind of time off'">
            <form wire:submit="saveType" class="grid-2" id="s-type" novalidate>
                <x-field label="Name" for="ty-n" :full="true"><input id="ty-n" class="input" wire:model="t.name" maxlength="60" autofocus></x-field>
                <x-field label="Days a year" for="ty-d" :opt="true" help="Working days. Empty: no limit."><input id="ty-d" class="input" type="number" min="1" max="366" wire:model.live="t.days"></x-field>
                <x-field label="Carries over" for="ty-c" :opt="true" help="Unused days taken into the next year."><input id="ty-c" class="input" type="number" min="0" max="60" wire:model="t.carry" @disabled(trim((string) $t['days']) === '')></x-field>
                <label class="row full" style="gap:8px;cursor:pointer"><input type="checkbox" class="chk" wire:model="t.paid"><span>Paid</span></label>
                <label class="row full" style="gap:8px;cursor:pointer"><input type="checkbox" class="chk" wire:model="t.needs_approval"><span>Somebody has to approve it</span></label>
                <label class="row full" style="gap:8px;cursor:pointer"><input type="checkbox" class="chk" wire:model="t.is_active"><span>Can be chosen for new time off</span></label>
            </form>
            <x-slot:foot>@if ($typeId)@perm('users', 'D')<button type="button" class="btn btn-d" wire:click="removeType" wire:confirm="Delete this kind of time off?">Delete</button>@endperm @endif<span class="sp"></span><button type="button" class="btn" wire:click="close">Cancel</button><button type="submit" form="s-type" class="btn btn-p" wire:loading.attr="disabled">Save</button></x-slot:foot>
        </x-modal>
    @endif
    @if ($modal === 'holiday')
        <x-modal title="Add a day nobody works">
            <form wire:submit="saveHoliday" class="grid-2" id="s-hol" novalidate>
                <x-field label="Name" for="ho-n" :full="true"><input id="ho-n" class="input" wire:model="h.name" maxlength="80" autofocus></x-field>
                <x-field label="First day" for="ho-f"><input id="ho-f" class="input" type="date" wire:model="h.from_on"></x-field>
                <x-field label="Last day" for="ho-t" :opt="true" help="Empty: one day."><input id="ho-t" class="input" type="date" wire:model="h.to_on"></x-field>
            </form>
            <x-slot:foot><button type="button" class="btn" wire:click="close">Cancel</button><span class="sp"></span><button type="submit" form="s-hol" class="btn btn-p" wire:loading.attr="disabled">Save</button></x-slot:foot>
        </x-modal>
    @endif
</div>
