@php use App\Support\Perm; $own = $u->id === $me->id; $external = in_array($u->role, ['supplier', 'supplier_worker', 'seller', 'market_worker'], true); @endphp
<div>
    <x-ph :title="$u->name"   :crumbs="[[$managed[0], \App\Support\Scope::route(\App\Support\Scope::of($u) === 'all' ? 'all' : \App\Support\Scope::of($u), 'index')], [$u->name]]" :recent="$u->name" recent-sub="User">
        <x-slot:pre></x-slot:pre>
        @if (! $own && $u->status === 'active' && \App\Services\MessageService::isStaff($u) && \App\Services\MessageService::isStaff(auth()->user()))<a class="btn" href="{{ route('messages.with', $u->id) }}" wire:navigate><x-icon name="mail" />Message</a>@endif
    </x-ph>
    <section class="card u-head">
        <span class="avatar av{{ $u->id % 5 }}" aria-hidden="true">{{ $u->initials() }}</span>
        <div class="u-head-b">
            <div class="row" style="flex-wrap:wrap;gap:6px 8px"><x-badge :status="$u->shownStatus()" :label="$u->statusLabel()" /><span class="tag">{{ $u->roleLabel() }}</span>@if ($u->ownsOrganisation())<span class="badge b-info">Owner</span>@endif
                @if ($u->position || $u->department)<span class="tag">{{ implode(' · ', array_filter([$u->position, $u->department])) }}</span>@endif
                @if ($u->two_factor)<span class="badge b-info">2-step on</span>@endif @if ($own)<span class="tag">You</span>@endif</div>
            <div class="muted" style="margin-top:6px;overflow-wrap:anywhere"><span>{{ $u->email }}</span>@if ($u->phone) · <span>{{ $u->phone }}</span>@endif · @if ($u->last_login_at)<span>Last sign-in</span> <span title="{{ $u->last_login_at }}">{{ $u->last_login_at->diffForHumans() }}</span>@else<span>Has never signed in</span>@endif</div>
        </div>
        <div class="row" style="flex-wrap:wrap">
            @perm('users', 'E')
                <button type="button" class="btn" wire:click="edit"><x-icon name="edit" />Edit</button>
                @if ($u->status === 'invited')<button type="button" class="btn" wire:click="sendLink" wire:loading.attr="disabled"><x-icon name="send" />Send invitation again</button>
                @elseif ($u->status === 'active')<button type="button" class="btn" wire:click="sendLink" wire:loading.attr="disabled"><x-icon name="lock" />Send set-password link</button>@endif
                @if ($u->status === 'disabled')<button type="button" class="btn" wire:click="reactivate" wire:confirm="Reactivate this account? The person will be able to sign in again.">Reactivate</button>
                @elseif (in_array($u->status, ['active', 'invited'], true) && ! $own)<button type="button" class="btn btn-d" wire:click="askDeactivate">Deactivate</button>@endif
            @endperm
        </div>
    </section>

    @if ($u->status === 'pending')
        <div style="margin-bottom:16px"><x-card title="This person registered and waits for approval">
            @foreach ($checks as $c)
                <div class="u-li"><span @class(['u-ic', 'ok' => $c['ok'], 'no' => ! $c['ok']])><x-icon :name="$c['ok'] ? 'check' : 'alert'" /></span><div class="g"><b>{{ $c['title'] }}</b><span>{{ $c['text'] }}</span></div></div>
            @endforeach
            @perm('users', 'A')<div class="row" style="margin-top:14px"><button type="button" class="btn btn-p" wire:click="approve" wire:loading.attr="disabled"><x-icon name="check" />Approve</button><span class="sp"></span><button type="button" class="btn btn-d" wire:click="open('reject')">Reject</button></div>@endperm
        </x-card></div>
    @elseif ($u->status === 'rejected')
        <div style="margin-bottom:16px"><x-note kind="bad"><b>The registration was rejected.</b> <span>{{ $u->decision_note }}</span>@if ($u->decider) <span class="muted">{{ $u->decider->name }}</span>@endif @if ($u->decided_at)<span class="muted">{{ $u->decided_at->format('j M Y') }}</span>@endif</x-note></div>
    @elseif ($expired)
        <div style="margin-bottom:16px"><x-note kind="warn"><b>The invitation link has expired.</b> Send the invitation again so that the person can set a password.</x-note></div>
    @endif

    <x-tabs :tabs="['overview' => 'Overview', 'access' => 'Access', 'security' => 'Security', 'activity' => 'Activity']" :on="$tab" />

    @if ($tab === 'overview')
        <div class="u-two">
            <div style="display:grid;gap:16px;min-width:0">
                <x-card title="Person">
                    <dl class="kv" style="grid-template-columns:160px 1fr">
                        <dt>Work email</dt><dd style="overflow-wrap:anywhere">{{ $u->email }}</dd><dt>Phone</dt><dd>{{ $u->phone ?: '-' }}</dd>
                        <dt>Organisation</dt><dd>@if ($u->supplier)<a class="link" href="{{ route('suppliers.show', $u->supplier_id) }}" wire:navigate>{{ $u->supplier->name }}</a>@else{{ config('app.org', 'Buyer organisation') }}@endif</dd>
                        <dt>Department</dt><dd>{{ $u->department ?: '-' }}</dd><dt>Position</dt><dd>{{ $u->position ?: ($u->employee?->position ?: '-') }}</dd>
                        @unless ($external)<dt>Reports to</dt><dd>@if ($u->employee?->manager)@if ($u->employee->manager->user_id)<a class="link" href="{{ route('users.show', $u->employee->manager->user_id) }}" wire:navigate>{{ $u->employee->manager->name }}</a>@else{{ $u->employee->manager->name }}@endif @else-@endif</dd>@endunless
                        <dt>Language</dt><dd>{{ ['en' => 'English', 'az' => 'Azərbaycanca', 'ru' => 'Русский'][$u->locale ?: 'en'] ?? $u->locale }}</dd><dt>Time zone</dt><dd>{{ $u->timezone ?: '-' }}</dd>
                        @unless ($external)<dt>Employee record</dt><dd>@if ($u->employee)<a class="link" href="{{ route('hcm.index') }}" wire:navigate>Open in Workforce</a>@else<span class="muted">None</span>@endif</dd>@endunless
                    </dl>
                </x-card>
                <x-card title="Account">
                    <dl class="kv" style="grid-template-columns:160px 1fr;margin-bottom:14px">
                        <dt>Created</dt><dd>{{ $u->created_at->format('j M Y') }}</dd>
                        @if ($u->self_registered)<dt>How</dt><dd>Registered by the person</dd>@elseif ($u->inviter)<dt>Invited by</dt><dd>{{ $u->inviter->name }}</dd>@endif
                        <dt>Email confirmed</dt><dd>{{ $u->email_verified_at?->format('j M Y') ?? 'Not yet' }}</dd>
                        <dt>Last sign-in</dt><dd>{{ $u->last_login_at?->format('j M Y, H:i') ?? 'Never' }}</dd>
                        @if ($u->decided_at && $u->decider)<dt>{{ $u->status === 'rejected' ? 'Rejected' : 'Approved' }}</dt><dd>{{ $u->decided_at->format('j M Y') }} · {{ $u->decider->name }}</dd>@endif
                    </dl>
                    @if ($account->isNotEmpty())<ul class="tl">@foreach ($account as $log)<li><b>{{ $log->action }}</b>@if ($log->user_id !== $u->id) · {{ $log->actor_name }}@endif<div class="muted sm" title="{{ $log->created_at }}">{{ $log->created_at->format('j M Y, H:i') }}</div></li>@endforeach</ul>@endif
                </x-card>
            </div>
            <div style="display:grid;gap:16px;min-width:0">
                <x-card title="Work in 48Source">
                    <div class="u-mini"><div><b>{{ $work['approvals'] }}</b><span>approvals waiting for this person</span></div><div><b>{{ $work['documents'] }}</b><span>open documents they own</span></div>
                        <div><b>{{ $u->employee?->approval_limit_cents !== null ? number_format($u->employee->approval_limit_cents / 100) : '-' }}</b><span>approval limit per document</span></div><div><b>{{ $work['rfqs'] + $work['requisitions'] }}</b><span>open requests and requisitions</span></div></div>
                    @if ($work['documents'] > 0 && $u->status === 'active')<div style="margin-top:14px"><x-note kind="info">Deactivating this account asks who takes over the open documents.</x-note></div>@endif
                </x-card>
                @unless ($external)
                    <x-card title="Stand-in">
                        @if ($standIn)<div class="u-li"><span class="avatar av{{ $standIn->delegate_id % 5 }}" aria-hidden="true">{{ $standIn->delegate?->initials() }}</span><div class="g"><b>{{ $standIn->delegate?->name }}</b><span><span>Approves for this person</span> · {{ \Illuminate\Support\Carbon::parse($standIn->starts_on)->format('j M Y') }} - {{ \Illuminate\Support\Carbon::parse($standIn->ends_on)->format('j M Y') }}</span></div></div>
                        @else<p class="muted" style="margin:0">Nobody stands in. A stand-in is named on the Approvals page.</p>@endif
                    </x-card>
                @endunless
            </div>
        </div>
    @elseif ($tab === 'access')
        <div class="u-two">
            <x-card title="What the role allows" :flush="true">
                <x-slot:act><span class="tag">{{ $u->roleLabel() }}</span>@perm('users', 'A')@unless ($own || $u->role === 'admin' || $u->role === 'buyer')<button type="button" class="btn btn-sm" wire:click="edit">Change role</button>@endunless @endperm</x-slot:act>
                @if ($u->isCompany())
                    <div class="u-pol" style="padding:12px 18px;border-bottom:1px solid var(--line)"><div class="g"><b>{{ $u->role === 'admin' ? 'Administrator' : 'The role comes from the position' }}</b><span>{{ $u->role === 'admin' ? 'Everything, including users and settings. Only an administrator or the owner gives and takes these rights.' : 'Change the position of the person in Workforce, or the role of the position, to change what they may do.' }}</span></div>
                        @if (! $own && $mayAdmin)
                            @if ($u->role === 'admin')<button type="button" class="btn btn-sm" wire:click="takeAdmin" wire:confirm="Take the admin rights back? The person returns to the role of their position.">Take admin rights back</button>
                            @elseif ($u->status === 'active')<button type="button" class="btn btn-sm" wire:click="giveAdmin" wire:confirm="Give this person admin rights? They will control users, roles and settings.">Give admin rights</button>@endif
                        @endif</div>
                    @if ($mayOwner && ($u->ownsOrganisation() || $u->status === 'active'))
                        <div class="u-pol" style="padding:12px 18px;border-bottom:1px solid var(--line)"><div class="g"><b>Owner of the organisation</b><span>The person who controls the application for the holding. Next to administrators, only an owner gives admin rights.</span></div>
                            <button type="button" class="btn btn-sm" wire:click="toggleOwner" wire:confirm="{{ $u->ownsOrganisation() ? 'Remove the owner mark from this person?' : 'Name this person an owner of the organisation?' }}">{{ $u->ownsOrganisation() ? 'Remove the owner mark' : 'Name as owner' }}</button></div>
                    @endif
                @endif
                <div class="tbl-wrap"><table class="tbl compact"><thead><tr><th>Area</th>@foreach (Perm::ABILITIES as $l)<th style="text-align:center;width:84px">{{ $l }}</th>@endforeach</tr></thead><tbody>
                    @foreach (Perm::MODULES as $m => $label)
                        @if (($matrix[$m] ?? '') !== '' || ($roleMatrix[$m] ?? '') !== '')<tr><td class="t1">{{ $label }}</td>@foreach (Perm::ABILITIES as $a => $al)
                            @php $has = str_contains($matrix[$m] ?? '', $a); $role = str_contains($roleMatrix[$m] ?? '', $a); @endphp
                            <td style="text-align:center">@if ($has)<span @class(['u-yes', 'x' => ! $role]) title="{{ $al }}"><x-icon name="check" :size="13" /></span>@elseif ($role)<span class="u-no" title="{{ $al }}"><x-icon name="x" :size="13" /></span>@else<span class="faint">-</span>@endif</td>@endforeach</tr>@endif
                    @endforeach
                </tbody></table></div>
            </x-card>
            <div style="display:grid;gap:16px;min-width:0">
                <x-card title="What this means">
                    <div class="u-mini"><div><b>{{ count($pages) }}</b><span>pages in the menu</span></div><div><b>{{ collect($matrix)->filter(fn ($v) => str_contains($v, 'A'))->count() }}</b><span>areas where they approve</span></div></div>
                    <p class="muted sm" style="margin:12px 0 0">Permissions come from the role. An exception gives this person one more, or takes one away.</p>
                    <a class="btn btn-sm" style="margin-top:10px" href="{{ \App\Support\Scope::route(\App\Support\Scope::of($u), 'roles', ['role' => Perm::keyOf($u)]) }}" wire:navigate>Open the role</a>
                </x-card>
                <x-card title="Exceptions for this person">
                    <x-slot:act>@perm('users', 'A')@unless ($own)<button type="button" class="btn btn-sm" wire:click="startException"><x-icon name="plus" :size="14" />Add exception</button>@endunless @endperm</x-slot:act>
                    @forelse ($exceptions as $e)
                        <div class="u-li" wire:key="x-{{ $e->id }}"><span @class(['u-ic', 'ok' => $e->granted && $e->inForce(), 'no' => ! $e->granted && $e->inForce()])><x-icon :name="$e->granted ? 'plus' : 'x'" /></span>
                            <div class="g"><b>{{ Perm::MODULES[$e->module] ?? $e->module }} · {{ Perm::ABILITIES[$e->ability] ?? $e->ability }}</b><span><span>{{ $e->granted ? 'Given' : 'Taken away' }}</span>@if ($e->until) · <span>{{ $e->inForce() ? 'Until' : 'Ended' }}</span> {{ $e->until->format('j M Y') }}@endif · {{ $e->reason }}@if ($e->author) · {{ $e->author->name }}@endif</span></div>
                            @perm('users', 'A')<button type="button" class="icon-btn" wire:click="dropException({{ $e->id }})" wire:confirm="Remove this exception? The role decides again." aria-label="Remove"><x-icon name="x" /></button>@endperm</div>
                    @empty
                        <p class="muted" style="margin:0">None. This person may do exactly what the role allows.</p>
                    @endforelse
                </x-card>
                @unless ($external)<x-card title="Approval limit"><div class="u-pol" style="border:0;padding:0"><div class="g"><b>{{ $u->employee?->approval_limit_cents !== null ? number_format($u->employee->approval_limit_cents / 100, 2) : 'No limit set' }}</b><span>{{ $u->employee ? 'Kept on the employee record. Documents above it go to the next approver.' : 'This person has no employee record, so no limit can be kept.' }}</span></div>@perm('users', 'E')@if ($u->employee)<button type="button" class="btn btn-sm" wire:click="edit">Change</button>@endif @endperm</div></x-card>@endunless
            </div>
        </div>
    @elseif ($tab === 'security')
        <div class="u-two">
            <x-card title="Signed in now">
                <x-slot:act>@perm('users', 'E')@if ($sessions && ! $own)<button type="button" class="btn btn-sm btn-d" wire:click="signOut" wire:confirm="Sign this person out on every device?">Sign out everywhere</button>@endif @endperm</x-slot:act>
                @if (! $sessionsKnown)<p class="muted" style="margin:0">Sessions are listed when they are kept in the database (SESSION_DRIVER=database).</p>
                @elseif (! $sessions)<x-empty icon="lock" title="Not signed in anywhere" text="Devices appear here while the person is signed in." />
                @else
                    @foreach ($sessions as $s)
                        <div class="u-li" wire:key="s-{{ $s['id'] }}"><span class="u-ic"><x-icon name="panel" /></span><div class="g"><b>{{ $s['device'] }}@if ($s['current']) <span class="badge b-ok" style="margin-left:6px">this device</span>@endif</b><span>{{ $s['ip'] }} · <span>Last seen</span> {{ $s['seen']->diffForHumans() }}</span></div>
                            @perm('users', 'E')@unless ($s['current'])<button type="button" class="btn btn-sm" wire:click="signOut('{{ $s['id'] }}')">Sign out</button>@endunless @endperm</div>
                    @endforeach
                @endif
            </x-card>
            <x-card title="Protection">
                @if ($u->isLocked())<div class="u-pol"><div class="g"><b>Locked after wrong passwords</b><span>@if ($lockedFor)<span>Opens by itself in</span> <b>{{ $lockedFor }}</b> <span>minutes</span>.@else Stays locked until an administrator unlocks it.@endif</span></div>@perm('users', 'E')<button type="button" class="btn btn-sm btn-p" wire:click="unlock">Unlock</button>@endperm</div>@endif
                <div class="u-pol"><div class="g"><b>2-step sign-in</b><span>{{ $codeRequired ? 'On: the security policy requires a code for this role.' : ($u->two_factor ? 'On: a code is sent by email at every sign-in.' : 'Off. The person turns it on in Settings.') }}</span></div>@perm('users', 'A')@if ($u->two_factor && ! $own)<button type="button" class="btn btn-sm" wire:click="resetTwoFactor" wire:confirm="Turn 2-step sign-in off for this person?">Turn off</button>@endif @endperm</div>
                <div class="u-pol"><div class="g"><b>Password</b><span><span>Nobody can see it. A link lets the person choose a new one.</span>@if ($u->password_changed_at) <span>Last changed</span> {{ $u->password_changed_at->format('j M Y') }}.@endif</span></div>@perm('users', 'E')@if (in_array($u->status, ['active', 'invited'], true))<button type="button" class="btn btn-sm" wire:click="sendLink" wire:loading.attr="disabled">Send link</button>@endif @endperm</div>
                <div class="u-pol"><div class="g"><b>Email</b><span>@if ($u->email_verified_at)<span>Confirmed</span> · {{ $u->email_verified_at->format('j M Y') }}@else Not confirmed yet. @endif</span></div></div>
            </x-card>
            <div style="grid-column:1/-1;min-width:0"><x-card title="Latest sign-ins" :flush="true">
                <x-slot:act><a class="btn btn-sm" href="{{ route('users.signins', ['q' => $u->email]) }}" wire:navigate>All</a></x-slot:act>
                @if ($signIns->isEmpty())<div class="card-b"><p class="muted" style="margin:0">Nothing recorded yet. Sign-ins and failed tries appear here.</p></div>
                @else<div class="tbl-wrap"><table class="tbl compact"><tbody>@foreach ($signIns as $s)<tr wire:key="si-{{ $s->id }}"><td class="muted" style="white-space:nowrap">{{ $s->created_at->format('j M Y, H:i') }}</td><td><x-badge :status="$s->result" :label="\App\Models\SignIn::RESULTS[$s->result] ?? $s->result" /></td><td>{{ $s->device }}</td><td class="mono hide-sm">{{ $s->ip }}</td><td><span>{{ $s->reason }}</span>@if ($s->new_device) <span class="tag">New device</span>@endif</td></tr>@endforeach</tbody></table></div>@endif
            </x-card></div>
        </div>
    @else
        <x-card title="Everything this person did, and everything done to the account"><x-history :logs="$logs" /></x-card>
    @endif

    @if ($modal === 'form')
        <x-modal title="Edit user" :wide="true">
            <form wire:submit="save" class="grid-2" id="u-edit" novalidate>
                <x-field label="Full name" for="e-name" name="f.name"><input id="e-name" class="input" wire:model="f.name"></x-field>
                <x-field label="Work email" for="e-email" name="f.email"><input id="e-email" class="input" type="email" wire:model="f.email"></x-field>
                <x-field label="Phone" for="e-phone" name="f.phone" :opt="true"><input id="e-phone" class="input" wire:model="f.phone"></x-field>
                <x-field label="Language" for="e-locale" name="f.locale"><select id="e-locale" class="select" wire:model="f.locale"><option value="en">English</option><option value="az">Azərbaycanca</option><option value="ru">Русский</option></select></x-field>
                @if ($u->isCompany() && $u->employee)
                    <x-field label="Department" for="e-dep" :opt="true" help="The job of a company person is kept in Workforce."><input id="e-dep" class="input" value="{{ $u->employee->unit?->name ?? $u->department }}" disabled></x-field>
                    <x-field label="Position" for="e-pos" :opt="true"><input id="e-pos" class="input" value="{{ $u->employee->position ?: $u->position }}" disabled><a class="link sm" href="{{ route('hcm.show', ['employee' => $u->employee->id]) }}" wire:navigate style="display:inline-block;margin-top:6px">Change the job in Workforce</a></x-field>
                @else
                    <x-field label="Department" for="e-dep" name="f.department" :opt="true"><input id="e-dep" class="input" wire:model="f.department"></x-field>
                    <x-field label="Position" for="e-pos" name="f.position" :opt="true"><input id="e-pos" class="input" wire:model="f.position"></x-field>
                @endif
                <x-field label="Role" for="e-role" name="f.role" :help="$own ? 'You cannot change your own role.' : ($u->isCompany() ? 'Comes from the position of the person in Workforce.' : null)"><select id="e-role" class="select" wire:model.live="f.role" @disabled($own || $u->isCompany() || ! $me->allowed('users', 'A'))>@foreach ($roles as $k => $r)<option value="{{ $k }}">{{ $r['name'] }}</option>@endforeach</select></x-field>
                @if (in_array($roles[$f['role'] ?? '']['base'] ?? '', ['supplier', 'supplier_worker'], true))
                    <x-field label="Supplier company" for="e-sup" name="f.supplier_id"><select id="e-sup" class="select" wire:model="f.supplier_id"><option value="">Choose the company</option>@foreach ($suppliers as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></x-field>
                @elseif ($u->employee)
                    <x-field label="Approval limit" for="e-lim" name="f.limit" :opt="true"><input id="e-lim" class="input" wire:model="f.limit" inputmode="decimal"></x-field>
                @endif
            </form>
            <x-slot:foot><button type="button" class="btn" wire:click="close">Cancel</button><span class="sp"></span><button type="submit" form="u-edit" class="btn btn-p" wire:loading.attr="disabled">Save</button></x-slot:foot>
        </x-modal>
    @endif
    @if ($modal === 'except')
        <x-modal title="Add exception">
            <form wire:submit="saveException" id="u-x" class="grid-2" novalidate>
                <x-field label="Area" for="x-mod"><select id="x-mod" class="select" wire:model="x.module"><option value="">Choose the area</option>@foreach (Perm::MODULES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></x-field>
                <x-field label="Permission" for="x-ab"><select id="x-ab" class="select" wire:model="x.ability">@foreach (Perm::ABILITIES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></x-field>
                <x-field label="What happens" for="x-gr"><select id="x-gr" class="select" wire:model="x.granted"><option value="1">Give it on top of the role</option><option value="0">Take it away from the role</option></select></x-field>
                <x-field label="Until" for="x-un" :opt="true" help="Empty: until someone removes it."><input id="x-un" class="input" type="date" wire:model="x.until"></x-field>
                <x-field label="Reason" for="x-re" :full="true" help="Kept with the exception and in the activity log."><input id="x-re" class="input" wire:model="x.reason" maxlength="200"></x-field>
            </form>
            <x-slot:foot><button type="button" class="btn" wire:click="close">Cancel</button><span class="sp"></span><button type="submit" form="u-x" class="btn btn-p" wire:loading.attr="disabled">Save exception</button></x-slot:foot>
        </x-modal>
    @endif
    @if ($modal === 'off')
        <x-modal title="Deactivate the account">
            <p style="margin:0 0 12px"><b>{{ $u->name }}</b></p><p class="muted" style="margin:0 0 12px">The person will not be able to sign in and is signed out everywhere. Nothing is deleted, and the account can be reactivated.</p>
            @if ($work['documents'] > 0)
                <x-note kind="warn">This person still owns open documents. Choose who takes them over.</x-note>
                <dl class="kv" style="grid-template-columns:1fr auto;margin-top:12px"><dt>Open requests</dt><dd>{{ $work['rfqs'] }}</dd><dt>Open orders</dt><dd>{{ $work['orders'] }}</dd><dt>Requisitions</dt><dd>{{ $work['requisitions'] }}</dd><dt>Contracts</dt><dd>{{ $work['contracts'] }}</dd></dl>
                <div style="margin-top:12px"><x-field label="Who takes over" for="u-heir"><select id="u-heir" class="select" wire:model="heir"><option value="">Choose a colleague</option>@foreach ($heirs as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></x-field></div>
            @endif
            <x-slot:foot><button type="button" class="btn" wire:click="close">Cancel</button><span class="sp"></span><button type="button" class="btn btn-d" wire:click="deactivate" wire:loading.attr="disabled">Deactivate</button></x-slot:foot>
        </x-modal>
    @endif
    @if ($modal === 'reject')
        <x-modal title="Reject the registration">
            <x-field label="Reason" name="note" help="It is sent to the person by email."><textarea class="input" rows="3" wire:model="note" style="height:auto;padding:10px 12px"></textarea></x-field>
            <x-slot:foot><button type="button" class="btn" wire:click="close">Cancel</button><span class="sp"></span><button type="button" class="btn btn-d" wire:click="reject" wire:loading.attr="disabled">Reject</button></x-slot:foot>
        </x-modal>
    @endif
</div>
