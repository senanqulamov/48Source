<div>
    <x-ph title="Org chart" desc="Departments and who reports to whom. It is drawn from the manager of each person, so it is never out of date." :crumbs="[['Workforce', route('hcm.index')], ['Org chart']]">
        @perm('users', 'E')<button type="button" class="btn btn-p" wire:click="editDepartment"><x-icon name="plus" />New department</button>@endperm
    </x-ph>
    <x-workforce-nav on="org" />
    <x-card title="Reporting lines" style="margin-bottom:16px">
        <x-slot:act><button type="button" class="btn btn-sm" wire:click="openAll">Open all</button><button type="button" class="btn btn-sm" wire:click="closeAll">Close all</button></x-slot:act>
        @if (! $tree['roots'])
            <x-empty icon="users" title="No reporting lines yet" text="Set the manager of each person and the chart draws itself."><a class="btn" href="{{ route('hcm.people') }}" wire:navigate>Open People</a></x-empty>
        @else
            <div class="w-org" wire:loading.class="busy"><ul>@foreach ($tree['roots'] as $n)@include('livewire.hcm.org-node', ['n' => $n])@endforeach</ul></div>
            <p class="muted sm" style="margin:6px 0 0">The number on a person is everyone below them. Press it to open or close that part. A dashed frame means away today.</p>
        @endif
        @if ($tree['loose'])<div style="margin-top:12px"><x-note kind="info"><b>{{ $tree['loose'] }}</b> <span>people have no manager and lead nobody, so they are not in the chart.</span> <a class="link" href="{{ route('hcm.people', ['f' => ['st' => ['nomanager']]]) }}" wire:navigate>Show them</a></x-note></div>@endif
    </x-card>
    <x-card title="Departments" :flush="true">
        @if ($departments->isEmpty())<x-empty icon="building" title="No departments yet" text="Add the departments, then put people in them." />
        @else<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Department</th><th class="hide-sm">Company</th><th class="hide-sm">Part of</th><th>Head</th><th>People</th><th class="hide-sm">Cost centre</th><th class="hide-sm">Away today</th><th></th></tr></thead><tbody>
            @foreach ($departments as $dep)
                <tr wire:key="dep-{{ $dep->id }}"><td class="t1"><a href="{{ route('hcm.people', ['f' => ['dep' => [(string) $dep->id]]]) }}" wire:navigate style="color:inherit;text-decoration:none">{{ $dep->name }}</a></td><td class="hide-sm">@if ($dep->company)<a class="link" href="{{ route('hcm.structure', ['sel' => 'c:' . $dep->company_id]) }}" wire:navigate>{{ $dep->company->name }}</a>@else<span class="muted">-</span>@endif</td><td class="hide-sm muted">{{ $dep->parent?->name ?: '-' }}</td>
                    <td>@if ($dep->head)<a class="link" href="{{ route('hcm.show', $dep->head_id) }}" wire:navigate>{{ $dep->head->name }}</a>@else<span class="muted">-</span>@endif</td><td>{{ $counts[$dep->id] ?? 0 }}</td>
                    <td class="hide-sm">@if ($dep->costCenter)<span class="mono">{{ $dep->costCenter->code }}</span>@else<span class="muted">-</span>@endif</td><td class="hide-sm">{{ $awayBy[$dep->id] ?? '-' }}</td>
                    <td style="text-align:right">@perm('users', 'E')<button type="button" class="icon-btn" wire:click="editDepartment({{ $dep->id }})" aria-label="Edit"><x-icon name="edit" /></button>@endperm</td></tr>
            @endforeach
        </tbody></table></div>@endif
    </x-card>

    @if ($modal === 'department')
        <x-modal :title="$depId ? 'Edit department' : 'New department'">
            <form wire:submit="saveDepartment" class="grid-2" id="o-dep" novalidate>
                <x-field label="Name" for="dp-n" :full="true"><input id="dp-n" class="input" wire:model="d.name" maxlength="80" autofocus></x-field>
                <x-field label="Belongs to" for="dp-co" :opt="true" :full="true"><select id="dp-co" class="select" wire:model="d.company_id"><option value="">No company</option>@foreach ($companies as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></x-field>
                <x-field label="Part of" for="dp-p" :opt="true"><select id="dp-p" class="select" wire:model="d.parent_id"><option value="">Nothing</option>@foreach ($parents as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></x-field>
                <x-field label="Head" for="dp-h" :opt="true"><select id="dp-h" class="select" wire:model="d.head_id"><option value="">Nobody</option>@foreach ($heads as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></x-field>
                <x-field label="Cost centre" for="dp-c" :opt="true" :full="true"><select id="dp-c" class="select" wire:model="d.cost_center_id"><option value="">None</option>@foreach ($centres as $c)<option value="{{ $c->id }}">{{ $c->code }} {{ $c->name }}</option>@endforeach</select></x-field>
            </form>
            <x-slot:foot>@if ($depId)@perm('users', 'D')<button type="button" class="btn btn-d" wire:click="removeDepartment" wire:confirm="Delete this department? This cannot be undone.">Delete</button>@endperm @endif<span class="sp"></span><button type="button" class="btn" wire:click="close">Cancel</button><button type="submit" form="o-dep" class="btn btn-p" wire:loading.attr="disabled">Save</button></x-slot:foot>
        </x-modal>
    @endif
</div>
