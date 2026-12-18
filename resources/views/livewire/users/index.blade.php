@php use App\Support\Perm; use App\Models\User; $me = auth()->user(); @endphp
<div>
    <x-ph title="Users & roles" desc="Everyone who can sign in, what they may do, and how their accounts are protected." :crumbs="[['Users & roles']]">
        @perm('users', 'C')<a class="btn btn-p" href="{{ route('users.create') }}" wire:navigate><x-icon name="plus" />Add user</a>@endperm
    </x-ph>
    <x-strip :items="[
        ['l' => 'Active', 'v' => $figures['active'], 's' => 'accounts can sign in'],
        ['l' => 'Invited', 'v' => $figures['invited'], 's' => $figures['expired'] ? $figures['expired'] . ' with an expired link' : 'have not signed in yet', 'c' => $figures['expired'] ? 'warn' : ''],
        ['l' => 'Awaiting approval', 'v' => $figures['pending'], 's' => $approvalOn ? 'registered themselves' : 'approval is switched off', 'c' => $figures['pending'] ? 'warn' : '', 'href' => route('users.index', ['tab' => 'approval'])],
        ['l' => '2-step sign-in', 'v' => $figures['twoFactor'] . '%', 's' => 'of active users'],
    ]" />
    <x-tabs :tabs="['users' => ['Users', $figures['total']], 'approval' => ['Awaiting approval', $figures['pending']], 'roles' => ['Roles & permissions', count(Perm::ROLES)]]" :on="$tab" />

    @if ($tab === 'users')
        @php $quick = ['' => ['All', $roleCounts->sum()]]; foreach (Perm::ROLES as $k => $l) { if ($roleCounts[$k] ?? 0) { $quick[$k] = [$l, $roleCounts[$k]]; } } @endphp
        <x-dt :lw="$this" :rows="$rows" id="usr" :keys="$rows->pluck('id')" search="Search name, email, phone or department" label="Search users" noun="users" :all="$roleCounts->sum()" :quick="$quick" quick-label="Role"
              :facets="array_filter(['st' => ['Status', User::STATUSES], 'dep' => $departments ? ['Department', array_combine($departments, $departments)] : null, 'tf' => ['2-step', ['on' => 'On', 'off' => 'Off']], 'seen' => ['Last active', ['week' => 'In the last 7 days', 'month' => '8 to 30 days ago', 'older' => 'More than 30 days ago', 'never' => 'Never']]])"
              :cols="['org' => 'Department', 'tf' => '2-step', 'last_login_at' => 'Last active']" :export="true">
            <x-slot:head>
                <x-th col="name" :sort="$sort ?: 'name'" :dir="$sort === '' ? 'asc' : $dir">User</x-th><x-th col="role">Role</x-th><th class="hide-md" data-c="org">Department</th><x-th col="status">Status</x-th><th class="hide-md" data-c="tf">2-step</th><x-th col="last_login_at" cls="hide-sm">Last active</x-th>
            </x-slot:head>
            @foreach ($rows as $usr)
                <tr wire:key="u-{{ $usr->id }}" class="click {{ in_array((string) $usr->id, array_map('strval', $selected), true) ? 'sel' : '' }}" tabindex="0" x-data x-on:click="Livewire.navigate('{{ route('users.show', $usr->id) }}')" x-on:keydown.enter="Livewire.navigate('{{ route('users.show', $usr->id) }}')">
                    <td class="hide-sm" x-on:click.stop><input type="checkbox" class="chk" value="{{ $usr->id }}" wire:model.live="selected" aria-label="Select row"></td>
                    <td class="tmain"><div class="row"><span class="avatar av{{ $usr->id % 5 }}" aria-hidden="true">{{ $usr->initials() }}</span><div style="min-width:0"><div class="t1"><a href="{{ route('users.show', $usr->id) }}" wire:navigate x-on:click.stop style="color:inherit;text-decoration:none">{{ $usr->name }}</a>@if ($usr->id === $me->id) <span class="tag">You</span>@endif</div><div class="t2">{{ $usr->email }}</div></div></div></td>
                    <td><span class="tag">{{ $usr->roleLabel() }}</span></td><td class="hide-md" data-c="org">{{ $usr->supplier?->name ?? ($usr->department ?: '-') }}</td>
                    <td><x-badge :status="$usr->status" :label="$usr->statusLabel()" /></td>
                    <td class="hide-md" data-c="tf">@if ($usr->two_factor)<span class="u-dot"></span>On @else<span class="u-dot off"></span><span class="muted">Off</span>@endif</td>
                    <td class="hide-sm muted" data-c="last_login_at">{{ $usr->last_login_at?->diffForHumans() ?? 'Never' }}</td>
                </tr>
            @endforeach
            <x-slot:bulk>
                @perm('users', 'E')<button type="button" class="bb-btn" wire:click="resendSelected"><x-icon name="send" :size="15" />Send invitation again</button>
                <button type="button" class="bb-btn" wire:click="disableSelected" wire:confirm="Deactivate the selected accounts? They will not be able to sign in."><x-icon name="lock" :size="15" />Deactivate</button>@endperm
                <button type="button" class="bb-btn" wire:click="exportSelected"><x-icon name="download" :size="15" />Export</button>
            </x-slot:bulk>
        </x-dt>
    @elseif ($tab === 'approval')
        @if (! $approvalOn)<div style="margin-bottom:14px"><x-note kind="info"><b>Approval of registrations is switched off.</b> People who register can sign in at once. Switch it on under Feature flags.</x-note></div>@endif
        @if ($queue->isEmpty())
            <x-card><x-empty icon="check" title="Nobody is waiting" text="People who register themselves appear here until an administrator approves or rejects them." /></x-card>
        @else
            <div class="u-two">
                <x-card :flush="true"><div class="tbl-wrap"><table class="tbl"><thead><tr><th>Person</th><th>Registers as</th><th class="hide-md">Company</th><th>Checks</th><th class="hide-sm">Registered</th></tr></thead><tbody>
                    @foreach ($queue as $p)
                        @php $c = app(\App\Services\UserAccounts::class)->checks($p); $ok = count(array_filter($c, fn ($x) => $x['ok'])); @endphp
                        <tr wire:key="q-{{ $p->id }}" @class(['click', 'sel' => $picked && $picked->id === $p->id]) wire:click="choose({{ $p->id }})" tabindex="0" wire:keydown.enter="choose({{ $p->id }})">
                            <td class="tmain"><div class="row"><span class="avatar av{{ $p->id % 5 }}" aria-hidden="true">{{ $p->initials() }}</span><div style="min-width:0"><div class="t1">{{ $p->name }}</div><div class="t2">{{ $p->email }}</div></div></div></td>
                            <td><span class="tag">{{ $p->roleLabel() }}</span></td><td class="hide-md">{{ $p->supplier?->name ?? '-' }}</td>
                            <td><span @class(['badge', 'b-ok' => $ok === count($c), 'b-warn' => $ok > 0 && $ok < count($c), 'b-bad' => $ok === 0])>{{ $ok }} / {{ count($c) }}</span></td>
                            <td class="hide-sm muted">{{ $p->created_at->diffForHumans() }}</td>
                        </tr>
                    @endforeach
                </tbody></table></div></x-card>
                @if ($picked)
                    <x-card :title="$picked->name">
                        <x-slot:act><span class="tag">{{ $picked->roleLabel() }}</span></x-slot:act>
                        <dl class="kv" style="grid-template-columns:120px 1fr"><dt>Email</dt><dd style="overflow-wrap:anywhere">{{ $picked->email }}</dd>@if ($picked->phone)<dt>Phone</dt><dd>{{ $picked->phone }}</dd>@endif
                            @if ($picked->supplier)<dt>Company</dt><dd><a class="link" href="{{ route('suppliers.show', $picked->supplier_id) }}" wire:navigate>{{ $picked->supplier->name }}</a></dd>@endif
                            <dt>Registered</dt><dd>{{ $picked->created_at->format('j M Y, H:i') }}</dd></dl>
                        <div class="u-sub">Checks</div>
                        @foreach ($checks as $c)
                            <div class="u-li"><span @class(['u-ic', 'ok' => $c['ok'], 'no' => ! $c['ok']])><x-icon :name="$c['ok'] ? 'check' : 'alert'" /></span><div class="g"><b>{{ $c['title'] }}</b><span>{{ $c['text'] }}</span></div></div>
                        @endforeach
                        @if ($picked->decision_note)<div style="margin-top:12px"><x-note kind="info"><b>Asked before:</b> {{ $picked->decision_note }}</x-note></div>@endif
                        @perm('users', 'A')
                            <div class="row" style="margin-top:16px;flex-wrap:wrap"><button type="button" class="btn btn-p" wire:click="approve" wire:loading.attr="disabled"><x-icon name="check" />Approve</button>
                                <button type="button" class="btn" wire:click="open('ask')">Ask for more</button><span class="sp"></span><button type="button" class="btn btn-d" wire:click="open('reject')">Reject</button></div>
                            <p class="muted sm" style="margin:10px 0 0">The person gets an email either way. A rejection needs a reason.</p>
                        @endperm
                    </x-card>
                @endif
            </div>
        @endif
    @else
        <div class="grid" style="grid-template-columns:minmax(220px,280px) minmax(0,1fr);gap:16px">
            <x-card :flush="true"><ul class="list">@foreach (Perm::ROLES as $k => $label)
                <li @class(['on' => $role === $k]) style="{{ $role === $k ? 'background:var(--surface-2)' : '' }}"><button type="button" wire:click="$set('role', '{{ $k }}')" style="all:unset;cursor:pointer;display:flex;flex:1;align-items:center;gap:10px"><div class="grow"><div class="t1">{{ $label }}</div><div class="muted sm">{{ $roleCounts[$k] ?? 0 }} user(s)</div></div><x-icon name="right" :size="14" /></button></li>
            @endforeach</ul></x-card>
            <x-card :title="Perm::ROLES[$role]" sub="What this role may do in each area" :flush="true">
                <div class="tbl-wrap"><table class="tbl compact"><thead><tr><th>Area</th>@foreach (Perm::ABILITIES as $l)<th style="text-align:center;width:90px">{{ $l }}</th>@endforeach</tr></thead><tbody>
                    @foreach (Perm::MODULES as $m => $label)
                        <tr wire:key="{{ $role }}-{{ $m }}"><td class="t1">{{ $label }}</td>
                            @foreach (Perm::ABILITIES as $a => $al)
                                <td style="text-align:center"><input type="checkbox" class="chk perm-x" @checked(str_contains($matrix[$role][$m], $a)) wire:click="togglePerm('{{ $m }}', '{{ $a }}')" @disabled(! $me->allowed('users', 'A') || ($role === 'admin' && $m === 'users')) aria-label="{{ $al }} {{ $label }}"></td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody></table></div>
            </x-card>
        </div>
        <div style="margin-top:16px"><x-note kind="info"><b>These permissions are enforced everywhere.</b> View opens the pages and shows the menu item. Create, Edit and Approve decide which buttons a role sees and which actions the system accepts. A change takes effect at once for every user with that role.</x-note></div>
    @endif

    @if ($modal === 'reject' && $picked)
        <x-modal title="Reject the registration">
            <p class="muted" style="margin:0 0 12px">{{ $picked->name }} · {{ $picked->email }}</p>
            <x-field label="Reason" name="note" help="It is sent to the person by email."><textarea class="input" rows="3" wire:model="note" style="height:auto;padding:10px 12px"></textarea></x-field>
            <x-slot:foot><button type="button" class="btn" wire:click="close">Cancel</button><span class="sp"></span><button type="button" class="btn btn-d" wire:click="reject" wire:loading.attr="disabled">Reject</button></x-slot:foot>
        </x-modal>
    @endif
    @if ($modal === 'ask' && $picked)
        <x-modal title="Ask for more">
            <p class="muted" style="margin:0 0 12px">{{ $picked->name }} · {{ $picked->email }}</p>
            <x-field label="Your question" name="note" help="It is sent by email. The registration stays in this list."><textarea class="input" rows="3" wire:model="note" style="height:auto;padding:10px 12px"></textarea></x-field>
            <x-slot:foot><button type="button" class="btn" wire:click="close">Cancel</button><span class="sp"></span><button type="button" class="btn btn-p" wire:click="askMore" wire:loading.attr="disabled"><x-icon name="send" />Send</button></x-slot:foot>
        </x-modal>
    @endif
</div>
