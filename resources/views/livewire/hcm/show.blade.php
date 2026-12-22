@php use App\Models\Employee; use App\Models\EmployeeDocument; use App\Models\ChecklistItem; [$tone, $label, $when] = $shown; $src = $e->limitSource(); $lim = $e->limitCents(); @endphp
<div>
    <x-ph :title="$e->name" :crumbs="[['Workforce', route('hcm.index')], ['People', route('hcm.people')], [$e->name]]" :recent="$e->name" :recent-sub="$e->position ?: ''">
        @if ($e->user_id && $e->user_id !== auth()->id() && $e->status !== 'left' && $e->user?->status === 'active' && \App\Services\MessageService::isStaff($e->user))<a class="btn" href="{{ route('messages.with', $e->user_id) }}" wire:navigate><x-icon name="mail" />Message</a>@endif
    </x-ph>
    <section class="card u-head">
        <span class="avatar av{{ $e->id % 5 }}" aria-hidden="true">{{ $e->initials() }}</span>
        <div class="u-head-b">
            <div class="row" style="flex-wrap:wrap;gap:6px 8px"><span class="badge b-{{ $tone }}"><span>{{ $label }}</span>@if ($when) {{ $when }}@endif</span>@if ($e->position)<span class="tag">{{ $e->position }}</span>@endif @if ($e->department)<span class="tag">{{ $e->department }}</span>@endif @if ($e->site)<span class="tag">{{ $e->site->name }}</span>@endif</div>
            <div class="muted sm" style="margin-top:6px"><span class="mono">{{ $e->number }}</span>@if ($e->email) · {{ $e->email }}@endif @if ($e->join_date) · <span>{{ $e->notStarted() ? 'starts' : 'started' }}</span> {{ $e->join_date->format('j M Y') }}@endif</div>
        </div>
        @if ($e->status !== 'left')
            <div class="row" style="flex-wrap:wrap">
                @perm('users', 'E')<button type="button" class="btn" wire:click="edit"><x-icon name="edit" />Edit</button><button type="button" class="btn" wire:click="startTimeOff"><x-icon name="cal" />Add time off</button>
                    @if ($e->last_day)<button type="button" class="btn" wire:click="stay" wire:confirm="Cancel the departure of this person?">Cancel departure</button>@else<button type="button" class="btn btn-d" wire:click="startDepart">Record departure</button>@endif @endperm
            </div>
        @endif
    </section>
    @if ($e->last_day && $e->status !== 'left')<div style="margin-bottom:16px"><x-note kind="warn"><b><span>Last working day</span> {{ $e->last_day->format('j M Y') }}</b> · {{ $e->leaving_reason }}. <span>After that day the person leaves the workforce and the account is closed.</span> <a class="link" href="{{ route('hcm.joining') }}" wire:navigate>Open the checklist</a></x-note></div>@endif

    <div class="tabs" role="tablist">
        @foreach (['overview' => ['Overview', null], 'timeoff' => ['Time off', $waitingLeave ?: null], 'documents' => ['Documents', $documentCount ?: null], 'authority' => ['Approval authority', null], 'history' => ['History', null]] as $k => [$l, $n])
            <button type="button" role="tab" aria-selected="{{ $tab === $k ? 'true' : 'false' }}" @class(['tab', 'on' => $tab === $k]) wire:click="$set('tab', '{{ $k }}')">{{ $l }}@if ($n)<span class="n">{{ $n }}</span>@endif</button>
        @endforeach
    </div>

    @if ($tab === 'overview')
        <div class="w-two">
            <div class="w-stack">
                <x-card title="Job">
                    <dl class="kv"><dt>Position</dt><dd>{{ $e->position ?: '-' }}@if ($e->post?->grade) · <span>Grade</span> {{ $e->post->grade }}@endif</dd><dt>Department</dt><dd>{{ $e->department ?: '-' }}</dd>
                        <dt>Manager</dt><dd>@if ($e->manager)<a class="link" href="{{ route('hcm.show', $e->manager_id) }}" wire:navigate>{{ $e->manager->name }}</a>@else -@endif</dd><dt>Site</dt><dd>{{ $e->site?->name ?: '-' }}</dd>
                        <dt>Employment</dt><dd>{{ Employee::EMPLOYMENT[$e->employment] ?? $e->employment }}</dd><dt>{{ $e->notStarted() ? 'First day' : 'Started' }}</dt><dd>{{ $e->join_date?->format('j M Y') ?: '-' }}@if ($e->join_date && ! $e->notStarted()) · {{ $e->join_date->diffForHumans(null, true) }}@endif</dd>
                        @if ($e->probation_until)<dt>Probation</dt><dd><span>{{ $e->probation_until->isPast() ? 'Ended on' : 'Until' }}</span> {{ $e->probation_until->format('j M Y') }}</dd>@endif
                        @if ($e->unit?->costCenter)<dt>Cost centre</dt><dd><span class="mono">{{ $e->unit->costCenter->code }}</span> {{ $e->unit->costCenter->name }}</dd>@endif</dl>
                </x-card>
                <x-card title="Reporting line">
                    <div class="w-chain">@foreach ($chain as $c)<a class="p" href="{{ route('hcm.show', $c->id) }}" wire:navigate><span class="avatar av{{ $c->id % 5 }}" aria-hidden="true">{{ $c->initials() }}</span>{{ $c->name }}</a><x-icon name="right" :size="13" />@endforeach<span class="p me"><span class="avatar av{{ $e->id % 5 }}" aria-hidden="true">{{ $e->initials() }}</span>{{ $e->name }}</span></div>
                    @if (! $chain)<p class="muted sm" style="margin:10px 0 0">{{ $reports->isNotEmpty() ? 'Nobody above: this person is at the top of the organisation.' : 'No manager is set. Time-off requests go to an administrator.' }}</p>@endif
                    @if ($reports->isNotEmpty())
                        <p class="u-sub"><b>{{ $reports->count() }}</b> <span>people report to this person</span></p>
                        @foreach ($reports as $r)
                            <div class="u-li" wire:key="r-{{ $r->id }}"><span class="avatar av{{ $r->id % 5 }}" aria-hidden="true">{{ $r->initials() }}</span><div class="g"><b>{{ $r->name }}</b><span>{{ $r->position ?: '-' }}@if (in_array($r->id, $awayIds, true)) · <span>away today</span>@endif</span></div><a class="btn btn-sm" href="{{ route('hcm.show', $r->id) }}" wire:navigate>Open</a></div>
                        @endforeach
                    @endif
                </x-card>
            </div>
            <div class="w-stack">
                <x-card title="Contact">
                    <dl class="kv"><dt>Work email</dt><dd style="overflow-wrap:anywhere">{{ $e->email ?: '-' }}</dd><dt>Work phone</dt><dd>{{ $e->phone ?: '-' }}</dd><dt>Mobile</dt><dd>{{ $e->personal_phone ?: '-' }}</dd><dt>Emergency</dt><dd>{{ $e->emergency_contact ?: '-' }}</dd></dl>
                </x-card>
                <x-card title="User account">
                    @if ($e->user)
                        <x-slot:act><span class="tag">{{ $e->user->roleLabel() }}</span></x-slot:act>
                        <div class="u-li"><span @class(['u-ic', 'ok' => $e->user->status === 'active' && ! $e->user->isLocked(), 'no' => $e->user->status !== 'active' || $e->user->isLocked()])><x-icon :name="$e->user->status === 'active' && ! $e->user->isLocked() ? 'check' : 'lock'" /></span><div class="g"><b>{{ $e->user->statusLabel() }}</b><span>@if ($e->user->last_login_at)<span>Last active</span> {{ $e->user->last_login_at->diffForHumans() }}@else Has never signed in @endif</span></div><a class="btn btn-sm" href="{{ route('users.show', $e->user_id) }}" wire:navigate>Open account</a></div>
                    @else
                        <div class="u-li"><span class="u-ic"><x-icon name="user" /></span><div class="g"><b>No account</b><span>This person cannot sign in or approve documents.</span></div>@perm('users', 'C')@if ($e->status !== 'left')<button type="button" class="btn btn-sm" wire:click="startAccount">Give an account</button>@endif @endperm</div>
                    @endif
                </x-card>
                <x-card title="Away">
                    @if ($away)
                        <div class="u-li"><span class="u-ic"><x-icon name="cal" /></span><div class="g"><b>{{ $away->from_on->format('j M') }} - {{ $away->to_on->format('j M Y') }} · <span>{{ $away->typeName() }}</span></b><span><b>{{ $away->days }}</b> <span>working days</span>@if ($away->standIn) · <span>stand-in</span> {{ $away->standIn->name }}@endif</span></div></div>
                    @else<p class="muted" style="margin:0">No time off is booked.</p>@endif
                </x-card>
                @if ($checklist)
                    @php $done = $checklist->items->whereNotNull('done_at')->count(); @endphp
                    <x-card :title="$checklist->kind === 'joining' ? 'Joining checklist' : 'Leaving checklist'"><x-slot:act><a class="btn btn-sm" href="{{ route('hcm.joining') }}" wire:navigate>Open</a></x-slot:act>
                        <div class="row"><b>{{ $done }} / {{ $checklist->items->count() }}</b><div class="prog ok" style="flex:1"><i style="width:{{ $checklist->items->count() ? round($done / $checklist->items->count() * 100) : 0 }}%"></i></div></div>
                    </x-card>
                @elseif ($e->notStarted())
                    @perm('users', 'E')<x-card title="Joining checklist"><div class="u-li"><span class="u-ic"><x-icon name="check" /></span><div class="g"><b>Not started</b><span>Steps for HR, IT, the manager and the system.</span></div><button type="button" class="btn btn-sm" wire:click="startJoining">Start</button></div></x-card>@endperm
                @endif
            </div>
        </div>
    @elseif ($tab === 'timeoff')
        <div class="w-stack">
            <div class="w-bal">
                @foreach ($balances as $b)
                    <div wire:key="b-{{ $b['type']->id }}">
                        @if ($b['left'] !== null)<b>{{ $b['left'] }}</b><span><span>{{ $b['type']->name }}</span> · <span>days left of</span> {{ $b['entitled'] }}</span><div class="prog {{ $b['left'] <= 2 ? 'warn' : 'ok' }}"><i style="width:{{ $b['entitled'] ? min(100, round(($b['taken'] + $b['booked']) / $b['entitled'] * 100)) : 0 }}%"></i></div>
                        @else<b>{{ $b['taken'] + $b['booked'] }}</b><span><span>{{ $b['type']->name }}</span> · <span>days this year, no limit</span></span><div class="prog"><i style="width:0"></i></div>@endif
                        <span>{{ $b['taken'] }} <span>taken</span> · {{ $b['booked'] }} <span>booked</span>@if ($b['waiting']) · {{ $b['waiting'] }} <span>waiting</span>@endif @if ($b['carried']) · {{ $b['carried'] }} <span>carried over</span>@endif</span>
                    </div>
                @endforeach
            </div>
            <x-card title="The year at a glance">
                <x-slot:act><button type="button" class="icon-btn" wire:click="shiftYear(-1)" aria-label="Earlier year"><x-icon name="left" /></button><b class="mono">{{ $year }}</b><button type="button" class="icon-btn" wire:click="shiftYear(1)" aria-label="Later year"><x-icon name="right" /></button></x-slot:act>
                <div class="w-year">@foreach ($months as $m)<div class="w-ym" wire:key="m-{{ $year }}-{{ $loop->index }}"><span class="w-yn">{{ $m['name'] }}</span>@foreach ($m['days'] as $d)<i @class(['off' => $d['off'] || $d['holiday'], 'td' => $d['today'], $d['mark'] ? 'k-' . $d['mark']['code'] : '', 'wait' => $d['mark']['wait'] ?? false]) title="{{ $d['n'] }} {{ $m['name'] }}@if ($d['mark']) · {{ $d['mark']['tip'] }}@elseif ($d['holiday']) · {{ $d['holiday'] }}@endif"></i>@endforeach</div>@endforeach</div>
                <x-away-key />
            </x-card>
            <x-card title="Requests" :flush="true">
                <x-slot:act>@perm('users', 'E')@if ($e->status !== 'left')<button type="button" class="btn btn-sm btn-p" wire:click="startTimeOff"><x-icon name="plus" :size="14" />Add time off</button>@endif @endperm</x-slot:act>
                @if ($requests->isEmpty())<x-empty icon="cal" title="No time off yet" text="Requests and recorded absences appear here." />
                @else<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Dates</th><th>Kind</th><th>Working days</th><th>Status</th><th class="hide-sm">Decided by</th><th class="hide-sm">Stand-in</th><th></th></tr></thead><tbody>
                    @foreach ($requests as $r)
                        @php [$rt, $rl] = $r->shown(); @endphp
                        <tr wire:key="lv-{{ $r->id }}"><td style="white-space:nowrap">{{ $r->from_on->format('j M') }} - {{ $r->to_on->format('j M Y') }}</td><td>{{ $r->typeName() }}</td><td>{{ $r->days }}</td><td><span class="badge b-{{ $rt }}">{{ $rl }}</span></td>
                            <td class="hide-sm">{{ $r->decider?->name ?: '-' }}@if ($r->decision_note)<div class="t2">{{ $r->decision_note }}</div>@endif</td><td class="hide-sm">{{ $r->standIn?->name ?: '-' }}</td>
                            <td style="text-align:right;white-space:nowrap">@if ($r->status === 'pending')<a class="btn btn-sm" href="{{ route('hcm.timeoff') }}" wire:navigate>Decide</a>@endif @perm('users', 'E')@if (in_array($r->status, ['pending', 'approved'], true) && $r->to_on->gte(today()))<button type="button" class="btn btn-sm" wire:click="cancelLeave({{ $r->id }})" wire:confirm="Cancel this time off?">Cancel</button>@endif @endperm</td></tr>
                    @endforeach
                </tbody></table></div>@endif
            </x-card>
        </div>
    @elseif ($tab === 'documents')
        <x-card title="Documents" :flush="true">
            <x-slot:act>@perm('users', 'E')<button type="button" class="btn btn-sm btn-p" wire:click="startDocument"><x-icon name="upload" :size="14" />Add document</button>@endperm</x-slot:act>
            @if ($documents->isEmpty())<x-empty icon="file" title="No documents yet" text="Add the contract, certificates and other papers of this person." />
            @else<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Document</th><th>Kind</th><th class="hide-sm">Added</th><th>Valid until</th><th></th></tr></thead><tbody>
                @foreach ($documents as $d)
                    @php $left = $d->daysLeft(); @endphp
                    <tr wire:key="d-{{ $d->id }}"><td class="tmain"><div class="t1">{{ $d->name }}</div><div class="t2">@if ($d->restricted)<span>Only people with Approve on Users & access open it</span>@else{{ $d->original_name }}@endif</div></td><td>{{ EmployeeDocument::KINDS[$d->kind] ?? $d->kind }}</td>
                        <td class="hide-sm muted" style="white-space:nowrap">{{ $d->created_at->format('j M Y') }}@if ($d->uploader)<div class="t2">{{ $d->uploader->name }}</div>@endif</td>
                        <td style="white-space:nowrap">@if ($left === null)<span class="muted">No end date</span>@elseif ($left < 0)<span class="badge b-bad"><span>Expired</span> {{ $d->valid_until->format('j M Y') }}</span>@elseif ($left <= 30)<span class="badge b-warn">{{ $d->valid_until->format('j M Y') }}</span>@else{{ $d->valid_until->format('j M Y') }}@endif</td>
                        <td style="text-align:right;white-space:nowrap">@if (! $d->restricted || $mayRestricted)<a class="icon-btn" href="{{ route('hcm.document', $d->id) }}" aria-label="Download" title="Download"><x-icon name="download" /></a>@else<span class="icon-btn" title="Restricted"><x-icon name="lock" /></span>@endif
                            @perm('users', 'D')<button type="button" class="icon-btn" wire:click="removeDocument({{ $d->id }})" wire:confirm="Remove this document? The file is deleted." aria-label="Remove"><x-icon name="trash" /></button>@endperm</td></tr>
                @endforeach
            </tbody></table></div>@endif
        </x-card>
    @elseif ($tab === 'authority')
        <div class="w-two">
            <x-card title="What this person may approve">
                <x-slot:act><span class="tag">{{ ['own' => 'Own limit', 'position' => 'From the position', 'unlimited' => 'From the position', 'none' => 'No limit set'][$src] }}</span></x-slot:act>
                <div class="u-mini"><div><b>@if ($src === 'unlimited')<span>No limit</span>@elseif ($lim !== null){{ number_format($lim / 100) }}@else-@endif</b><span>approval limit for one document</span></div><div><b>{{ $waiting }}</b><span>documents wait for this person now</span></div></div>
                @perm('users', 'A')
                    <form class="u-pol" style="margin-top:14px" x-data="{ v: @js($e->approval_limit_cents !== null ? \App\Support\Money::input($e->approval_limit_cents) : '') }" x-on:submit.prevent="$wire.saveLimit(v)">
                        <div class="g"><b>Limit for this person</b><span>Empty: the limit of the position applies.</span></div><input class="input" style="width:140px" x-model="v" inputmode="decimal" aria-label="Limit for this person"><button class="btn btn-sm" type="submit">Save</button></form>
                @endperm
                <div class="u-pol"><div class="g"><b>Position</b><span>@if ($e->post){{ $e->post->name }} · @if ($e->post->no_limit)<span>no limit</span>@elseif ($e->post->approval_limit_cents !== null)<span>up to</span> {{ number_format($e->post->approval_limit_cents / 100) }}@else<span>no limit set</span>@endif @else<span>No position is set.</span>@endif</span></div><a class="btn btn-sm" href="{{ route('hcm.positions') }}" wire:navigate>Positions</a></div>
                <div style="margin-top:12px"><x-note kind="info">@if (! $e->user)This person has no account, so they approve nothing.@elseif (! $approver)The role of the account does not approve documents. The limit applies once it does.@else<span>Which documents they approve comes from the role</span> <b>{{ $e->user->roleLabel() }}</b>. <span>A document above the limit waits for somebody with a higher limit or an administrator.</span>@endif</x-note></div>
            </x-card>
            <x-card title="Stand-in while away">
                <x-slot:act>@perm('users', 'E')@if ($e->user && $approver)<button type="button" class="btn btn-sm" wire:click="startStandIn"><x-icon name="plus" :size="14" />Add</button>@endif @endperm</x-slot:act>
                @forelse ($standIns as $s)
                    <div class="u-li" wire:key="si-{{ $s->id }}"><span class="avatar av{{ $s->delegate_id % 5 }}" aria-hidden="true">{{ $s->delegate?->initials() }}</span><div class="g"><b>{{ $s->delegate?->name }}</b><span>{{ $s->starts_on->format('j M') }} - {{ $s->ends_on->format('j M Y') }}@if ($s->reason) · {{ $s->reason }}@endif</span></div>@perm('users', 'E')<button type="button" class="icon-btn" wire:click="removeStandIn({{ $s->id }})" wire:confirm="Remove this stand-in?" aria-label="Remove"><x-icon name="x" /></button>@endperm</div>
                @empty<p class="muted" style="margin:0">{{ $approver ? 'Nobody stands in. Documents wait while this person is away.' : 'A stand-in is needed only for people who approve documents.' }}</p>@endforelse
            </x-card>
        </div>
    @else
        <x-card title="Employment history"><x-history :logs="$logs" /></x-card>
    @endif

    @if ($modal === 'edit')
        <x-modal title="Edit employee" :wide="true">
            <form wire:submit="save" class="grid-2" id="e-edit" novalidate>
                <x-field label="Full name" for="e-name"><input id="e-name" class="input" wire:model="f.name"></x-field>
                <x-field label="Work email" for="e-email" :opt="true"><input id="e-email" class="input" type="email" wire:model="f.email"></x-field>
                <x-field label="Work phone" for="e-phone" :opt="true"><input id="e-phone" class="input" wire:model="f.phone"></x-field>
                <x-field label="Mobile" for="e-mob" :opt="true"><input id="e-mob" class="input" wire:model="f.personal_phone"></x-field>
                <x-field label="Emergency contact" for="e-em" :opt="true" :full="true"><input id="e-em" class="input" wire:model="f.emergency_contact" maxlength="160"></x-field>
                @if ($companies->isNotEmpty())
                    <x-field label="Company" for="e-co" help="The holding or one of its companies."><select id="e-co" class="select" wire:model.live="f.company_id"><option value="">Choose the company</option>@foreach ($companies as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></x-field>
                @endif
                <x-field label="Department" for="e-dep" :opt="true" :help="$f['company_id'] ? 'Only the departments of this company.' : null"><select id="e-dep" class="select" wire:model.live="f.department_id" data-search><option value="">None</option>@foreach ($departments as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></x-field>
                <x-field label="Position" for="e-pos" :opt="true" :help="$narrowed ? 'The positions of this department.' : 'Decides the role of the person.'"><select id="e-pos" class="select" wire:model="f.position_id" data-search><option value="">None</option>@foreach ($positions as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></x-field>
                <x-field label="Manager" for="e-mgr" :opt="true" help="Filled from the head of the department. Decides their time off."><x-person-select id="e-mgr" wire:model="f.manager_id" :people="$managers" placeholder="Nobody" /></x-field>
                <x-field label="Site" for="e-site" :opt="true" :help="$f['company_id'] ? 'Only the sites of this company.' : null"><select id="e-site" class="select" wire:model="f.site_id"><option value="">None</option>@foreach ($sites as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></x-field>
                <x-field label="Employment" for="e-emp"><select id="e-emp" class="select" wire:model="f.employment">@foreach (Employee::EMPLOYMENT as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></x-field>
                <x-field label="First day" for="e-join"><input id="e-join" class="input" type="date" wire:model="f.join_date"></x-field>
                <x-field label="Probation until" for="e-prob" :opt="true"><input id="e-prob" class="input" type="date" wire:model="f.probation_until"></x-field>
                <x-field label="Own approval limit" for="e-lim" :opt="true" help="Empty: the limit of the position applies."><input id="e-lim" class="input" wire:model="f.limit" inputmode="decimal"></x-field>
            </form>
            <x-slot:foot><button type="button" class="btn" wire:click="close">Cancel</button><span class="sp"></span><button type="submit" form="e-edit" class="btn btn-p" wire:loading.attr="disabled">Save</button></x-slot:foot>
        </x-modal>
    @endif
    @if ($modal === 'timeoff')
        <x-modal title="Add time off">
            <form wire:submit="addTimeOff" class="grid-2" id="e-lv" novalidate>
                <x-field label="Kind" for="lv-k" :full="true"><select id="lv-k" class="select" wire:model="lv.type_id">@foreach ($types as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach</select></x-field>
                <x-field label="First day" for="lv-f"><input id="lv-f" class="input" type="date" wire:model="lv.from_on"></x-field>
                <x-field label="Last day" for="lv-t"><input id="lv-t" class="input" type="date" wire:model="lv.to_on"></x-field>
                <x-field label="Note" for="lv-n" :opt="true" :full="true"><input id="lv-n" class="input" wire:model="lv.note" maxlength="250"></x-field>
            </form>
            <p class="muted sm" style="margin:12px 0 0">Only working days are counted. A kind that needs approval waits on the Time off page.</p>
            <x-slot:foot><button type="button" class="btn" wire:click="close">Cancel</button><span class="sp"></span><button type="submit" form="e-lv" class="btn btn-p" wire:loading.attr="disabled">Save</button></x-slot:foot>
        </x-modal>
    @endif
    @if ($modal === 'document')
        <x-modal title="Add document">
            <form wire:submit="saveDocument" class="grid-2" id="e-doc" novalidate>
                <x-field label="File" for="d-file" name="file" :full="true" help="PDF, JPG or PNG."><input id="d-file" class="input" type="file" wire:model="file" accept=".pdf,.jpg,.jpeg,.png"></x-field>
                <x-field label="Kind" for="d-kind" name="doc.kind"><select id="d-kind" class="select" wire:model.live="doc.kind">@foreach (EmployeeDocument::KINDS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></x-field>
                <x-field label="Valid until" for="d-until" name="doc.valid_until" :opt="true"><input id="d-until" class="input" type="date" wire:model="doc.valid_until"></x-field>
                <x-field label="Name" for="d-name" name="doc.name" :opt="true" :full="true" help="Empty: the name of the file."><input id="d-name" class="input" wire:model="doc.name" maxlength="160"></x-field>
            </form>
            @if (in_array($doc['kind'], ['identity', 'medical'], true))<div style="margin-top:12px"><x-note kind="info">Identity and medical documents are opened only by people with Approve on Users & access.</x-note></div>@endif
            <x-slot:foot><button type="button" class="btn" wire:click="close">Cancel</button><span class="sp"></span><button type="submit" form="e-doc" class="btn btn-p" wire:loading.attr="disabled" wire:target="saveDocument,file">Add document</button></x-slot:foot>
        </x-modal>
    @endif
    @if ($modal === 'standin')
        <x-modal title="Add a stand-in">
            <form wire:submit="saveStandIn" class="grid-2" id="e-si" novalidate>
                <x-field label="Who stands in" for="si-d" :full="true"><select id="si-d" class="select" wire:model="sin.delegate_id"><option value="">Choose a person</option>@foreach ($delegates as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></x-field>
                <x-field label="First day" for="si-f"><input id="si-f" class="input" type="date" wire:model="sin.starts_on"></x-field>
                <x-field label="Last day" for="si-t"><input id="si-t" class="input" type="date" wire:model="sin.ends_on"></x-field>
                <x-field label="Reason" for="si-r" :opt="true" :full="true"><input id="si-r" class="input" wire:model="sin.reason" maxlength="160"></x-field>
            </form>
            <p class="muted sm" style="margin:12px 0 0">The stand-in decides in this person's place, up to their own approval limit.</p>
            <x-slot:foot><button type="button" class="btn" wire:click="close">Cancel</button><span class="sp"></span><button type="submit" form="e-si" class="btn btn-p" wire:loading.attr="disabled">Save</button></x-slot:foot>
        </x-modal>
    @endif
    @if ($modal === 'depart')
        <x-modal title="Record departure">
            <form wire:submit="depart" id="e-out" novalidate>
                <x-field label="Last working day" for="o-day"><input id="o-day" class="input" type="date" wire:model="out.last_day"></x-field>
                <x-field label="Reason" for="o-why" help="Such as: resigned, end of contract, retired."><input id="o-why" class="input" wire:model="out.reason" maxlength="120"></x-field>
            </form>
            <p class="muted sm" style="margin:12px 0 0">The person stays active until that day. A leaving checklist starts now; after the last day the account is closed and the open documents go to the manager.</p>
            <x-slot:foot><button type="button" class="btn" wire:click="close">Cancel</button><span class="sp"></span><button type="submit" form="e-out" class="btn btn-d" wire:loading.attr="disabled">Record departure</button></x-slot:foot>
        </x-modal>
    @endif
    @if ($modal === 'account')
        <x-modal title="Give an account">
            <form wire:submit="saveAccount" id="e-acc" novalidate>
                <x-field label="Existing account" for="a-user" :opt="true" help="An account that belongs to no employee yet."><select id="a-user" class="select" wire:model.live="acc.user_id"><option value="">Create a new account</option>@foreach ($freeUsers as $fu)<option value="{{ $fu->id }}">{{ $fu->name }} ({{ $fu->email }})</option>@endforeach</select></x-field>
                @if ($acc['user_id'] === '')<x-field label="Role of the new account" for="a-role" help="The invitation goes to the work email."><select id="a-role" class="select" wire:model="acc.role">@foreach ($roles as $k => $n)<option value="{{ $k }}">{{ $n }}</option>@endforeach</select></x-field>@endif
            </form>
            <x-slot:foot><button type="button" class="btn" wire:click="close">Cancel</button><span class="sp"></span><button type="submit" form="e-acc" class="btn btn-p" wire:loading.attr="disabled">Save</button></x-slot:foot>
        </x-modal>
    @endif
</div>
