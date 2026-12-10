<div>
    <x-ph title="Workforce" desc="The procurement team: departments, reporting lines, approval authority and leave." :crumbs="[['Workforce']]">
        @perm('users', 'E')<button type="button" class="btn" wire:click="seedFromUsers"><x-icon name="refresh" />Sync from accounts</button><button type="button" class="btn btn-p" wire:click="newEmployee"><x-icon name="plus" />New employee</button>@endperm
    </x-ph>
    <x-strip :items="$strip" />
    <x-tabs :on="$tab" :tabs="['directory' => 'Directory', 'org' => 'Org units', 'leave' => ['Leave', count($pending)]]" />
    @if ($tab === 'directory')
        @if (count($departments))
            <div class="tabs" role="tablist" style="margin-bottom:var(--s3)">
                <button type="button" role="tab" aria-selected="{{ $dept === '' ? 'true' : 'false' }}" class="tab {{ $dept === '' ? 'on' : '' }}" wire:click="$set('dept', '')">All</button>
                @foreach ($departments as $d)<button type="button" role="tab" aria-selected="{{ $dept === $d ? 'true' : 'false' }}" class="tab {{ $dept === $d ? 'on' : '' }}" wire:click="$set('dept', @js($d))">{{ $d }}</button>@endforeach
            </div>
        @endif
        <x-card :flush="true">
            @if ($directory->isEmpty())<div class="card-b"><x-empty icon="users" title="No employees yet" text="Sync from staff accounts, or add an employee.">@perm('users', 'E')<button class="btn btn-p" wire:click="seedFromUsers"><x-icon name="refresh" />Sync from accounts</button>@endperm</x-empty></div>
            @else<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Employee</th><th class="hide-md">Department</th><th>Position</th><th>Manager</th><th class="num">Approval limit</th><th></th></tr></thead><tbody>
                @foreach ($directory as $emp)
                    <tr class="click" wire:click="openEmployee({{ $emp->id }})" tabindex="0">
                        <td class="tmain"><div class="t1">{{ $emp->name }}</div>@if ($emp->status !== 'active')<div class="t2">{{ \App\Models\Employee::STATUSES[$emp->status] ?? $emp->status }}</div>@endif</td>
                        <td class="hide-md">{{ $emp->department ?? '-' }}</td>
                        <td>{{ $emp->position ?? '-' }}</td>
                        <td>{{ $emp->manager?->name ?? '-' }}</td>
                        <td class="num mono">{{ $emp->approval_limit_cents !== null ? $fmt($emp->approval_limit_cents) : '-' }}</td>
                        <td class="num"><x-icon name="right" /></td></tr>
                @endforeach
            </tbody></table></div>@endif
        </x-card>
    @elseif ($tab === 'org')
        <x-card :flush="true">
            @if ($orgUnits->isEmpty())<div class="card-b faint">No departments yet.</div>
            @else<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Department</th><th class="num">Headcount</th><th class="num">Top approval limit</th></tr></thead><tbody>
                @foreach ($orgUnits as $u)<tr><td class="tmain"><div class="t1">{{ $u['department'] }}</div></td><td class="num mono">{{ $u['count'] }}</td><td class="num mono">{{ $u['limit'] ? $fmt($u['limit']) : '-' }}</td></tr>@endforeach
            </tbody></table></div>@endif
        </x-card>
    @else
        <x-card :flush="true">
            @if ($pending->isEmpty())<div class="card-b faint">No leave to approve.</div>
            @else<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Employee</th><th>Type</th><th>Dates</th><th class="num">Days</th><th></th></tr></thead><tbody>
                @foreach ($pending as $lv)
                    <tr><td class="tmain"><div class="t1">{{ $lv->employee?->name }}</div><div class="t2">{{ $lv->employee?->department }}</div></td>
                        <td>{{ \App\Models\LeaveRequest::KINDS[$lv->kind] ?? $lv->kind }}</td>
                        <td>{{ $lv->from_on?->format('j M') }} - {{ $lv->to_on?->format('j M Y') }}</td>
                        <td class="num mono">{{ $lv->days() }}</td>
                        <td class="num">@perm('users', 'E')<button class="btn btn-sm btn-p" wire:click="decideLeave({{ $lv->id }}, 'approve')">Approve</button><button class="btn btn-sm" wire:click="decideLeave({{ $lv->id }}, 'decline')">Decline</button>@endperm</td></tr>
                @endforeach
            </tbody></table></div>@endif
        </x-card>
    @endif

    @if ($modal === 'employee' && $creating)
        <x-modal title="New employee">
            <div class="grid-2">
                <x-field label="Name" for="e-name" :full="true"><input id="e-name" class="input" wire:model="e.name" placeholder="Full name"></x-field>
                <x-field label="Department" for="e-dept" :opt="true"><input id="e-dept" class="input" wire:model="e.department" placeholder="Procurement"></x-field>
                <x-field label="Position" for="e-pos" :opt="true"><input id="e-pos" class="input" wire:model="e.position" placeholder="Buyer"></x-field>
                <x-field label="Manager" for="e-mgr" :opt="true"><select id="e-mgr" class="input" wire:model="e.manager_id"><option value="">None</option>@foreach ($managers as $mg)<option value="{{ $mg->id }}">{{ $mg->name }}</option>@endforeach</select></x-field>
                <x-field label="Approval limit" for="e-lim" :opt="true"><input id="e-lim" class="input mono" wire:model="e.limit" placeholder="0.00"></x-field>
            </div>
            <x-slot:foot><button class="btn" wire:click="close">Cancel</button><button class="btn btn-p" wire:click="saveEmployee">Add employee</button></x-slot:foot>
        </x-modal>
    @elseif ($modal === 'employee' && $drawer)
        @php $emp = $drawer['employee']; @endphp
        <x-drawer :title="$emp->name">
            <div class="stack">
                <x-facts :items="[['Department', $emp->department ?? '-', '', false], ['Position', $emp->position ?? '-', '', false], ['Manager', $emp->manager?->name ?? '-', '', false], ['Approval limit', $emp->approval_limit_cents !== null ? $fmt($emp->approval_limit_cents) : 'none', '', false]]" />
                @perm('users', 'E')
                <x-card title="Edit" :flush="true"><div class="card-b stack">
                    <div class="grid-2"><x-field label="Department" for="d-dept"><input id="d-dept" class="input" wire:model="e.department"></x-field><x-field label="Position" for="d-pos"><input id="d-pos" class="input" wire:model="e.position"></x-field></div>
                    <div class="grid-2"><x-field label="Manager" for="d-mgr"><select id="d-mgr" class="input" wire:model="e.manager_id"><option value="">None</option>@foreach ($managers as $mg)<option value="{{ $mg->id }}">{{ $mg->name }}</option>@endforeach</select></x-field><x-field label="Approval limit" for="d-lim"><input id="d-lim" class="input mono" wire:model="e.limit" placeholder="0.00"></x-field></div>
                    <button class="btn btn-p" wire:click="saveEmployee">Save</button>
                </div></x-card>
                @endperm
                <x-card title="Leave" :flush="true">
                    @if ($drawer['leave']->isEmpty())<div class="card-b faint">No leave on record.</div>
                    @else<ul class="list">@foreach ($drawer['leave'] as $lv)<li><x-badge :status="['pending' => 'warn', 'approved' => 'ok', 'declined' => 'bad'][$lv->status] ?? 'info'" :label="ucfirst($lv->status)" /><div class="grow"><div class="t1">{{ \App\Models\LeaveRequest::KINDS[$lv->kind] ?? $lv->kind }} · {{ $lv->days() }} days</div><div class="t2">{{ $lv->from_on?->format('j M') }} - {{ $lv->to_on?->format('j M Y') }}</div></div></li>@endforeach</ul>@endif
                    @perm('users', 'E')<div class="card-b stack" style="gap:8px"><div class="lbl">Request leave</div><div class="grid-2"><select class="input" wire:model="lv.kind">@foreach (\App\Models\LeaveRequest::KINDS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select><input class="input" type="date" wire:model="lv.from_on"></div><div class="grid-2"><input class="input" type="date" wire:model="lv.to_on"><button class="btn btn-p" wire:click="addLeave">Request</button></div></div>@endperm
                </x-card>
            </div>
            <x-slot:foot><button class="btn" wire:click="close">Close</button></x-slot:foot>
        </x-drawer>
    @endif
</div>
