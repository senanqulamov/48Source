<div>
    <x-ph title="People" desc="Everyone who works for the holding and its companies. Each of them is a user: the account, the role and the sign-ins are kept here." :crumbs="[['Workforce', route('hcm.index')], ['People']]">
        @perm('users', 'C')<a class="btn btn-p" href="{{ route('hcm.create') }}" wire:navigate><x-icon name="plus" />Add employee</a>@endperm
    </x-ph>
    <x-workforce-nav on="people" />
    <x-dt :lw="$this" :rows="$rows" id="emp" search="Search name, email, position or number" label="Search employees" noun="employees" :all="$all" :facets="$facets" :export="true"
          :cols="['number' => 'Number', 'manager' => 'Manager', 'site' => 'Site', 'join_date' => 'Started', 'account' => 'Role', 'seen' => 'Last active']">
        <x-slot:empty><x-empty icon="users" title="No employees yet" text="Add the first employee to start the org chart."><a class="btn btn-p" href="{{ route('hcm.create') }}" wire:navigate>Add employee</a></x-empty></x-slot:empty>
        <x-slot:head><x-th col="name" :sort="$sort ?: 'name'">Employee</x-th><x-th col="number" cls="hide-sm">Number</x-th><x-th col="position">Position</x-th><x-th col="department" cls="hide-sm">Department</x-th><th data-c="manager" class="hide-sm">Manager</th><th data-c="site" class="hide-sm">Site</th><x-th col="join_date" cls="hide-sm">Started</x-th><th>Status</th><th data-c="account" class="hide-sm">Role</th><th data-c="seen" class="hide-md">Last active</th></x-slot:head>
        @foreach ($rows as $e)
            @php [$tone, $label, $when] = $e->shown(in_array($e->id, $away, true)); @endphp
            <tr wire:key="e-{{ $e->id }}" class="rowlink" x-on:click="Livewire.navigate('{{ route('hcm.show', $e->id) }}')" style="cursor:pointer">
                <td class="tmain"><div class="row"><span class="avatar av{{ $e->id % 5 }}" aria-hidden="true">{{ $e->initials() }}</span><div style="min-width:0"><div class="t1"><a href="{{ route('hcm.show', $e->id) }}" wire:navigate x-on:click.stop style="color:inherit;text-decoration:none">{{ $e->name }}</a></div><div class="t2">{{ $e->email ?: '-' }}</div></div></div></td>
                <td data-c="number" class="hide-sm mono">{{ $e->number }}</td>
                <td>{{ $e->position ?: '-' }}</td>
                <td class="hide-sm">{{ $e->department ?: '-' }}</td>
                <td data-c="manager" class="hide-sm">{{ $e->manager?->name ?: '-' }}</td>
                <td data-c="site" class="hide-sm">{{ $e->site?->name ?: '-' }}</td>
                <td data-c="join_date" class="hide-sm muted" style="white-space:nowrap">{{ $e->join_date?->format('j M Y') ?: '-' }}</td>
                <td style="white-space:nowrap"><span class="badge b-{{ $tone }}"><span>{{ $label }}</span>@if ($when) {{ $when }}@endif</span></td>
                <td data-c="account" class="hide-sm" style="white-space:nowrap">@if ($e->user)<span class="tag">{{ $e->user->roleLabel() }}</span>@if ($e->user->ownsOrganisation()) <span class="badge b-info">Owner</span>@endif @else<span class="u-dot off"></span><span>No account</span>@endif</td>
                <td data-c="seen" class="hide-md muted" style="white-space:nowrap">{{ $e->user?->last_login_at?->diffForHumans() ?? ($e->user ? 'Never' : '-') }}</td>
            </tr>
        @endforeach
    </x-dt>
</div>
