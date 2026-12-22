@php use App\Models\Employee; @endphp
<div>
    <x-ph title="Add employee" desc="First the user account, then the job in the company. The role comes from the position." :crumbs="[['Workforce', route('hcm.index')], ['People', route('hcm.people')], ['Add employee']]" />
    <x-wizard :names="['User account', 'Job', 'Access']" :hints="['name, email, invitation', 'company, department, position', 'the role of the position']" :at="$step" />
    <form wire:submit="save" class="u-wz" novalidate>
        <div class="w-stack">
            @if ($step === 1)
                <x-card title="1. User account" sub="the person signs in with it">
                    <div class="grid-2">
                        <x-field label="Full name" for="h-name"><input id="h-name" class="input" wire:model.blur="f.name" autofocus></x-field>
                        <x-field label="Work email" for="h-email" :help="$known ? 'This email already has a company account. That user is taken, and only the job is added.' : 'The person signs in with it.'"><input id="h-email" class="input" type="email" wire:model.blur="f.email"></x-field>
                        <x-field label="Work phone" for="h-phone" :opt="true"><input id="h-phone" class="input" wire:model="f.phone"></x-field>
                        <x-field label="Mobile" for="h-mob" :opt="true"><input id="h-mob" class="input" wire:model="f.personal_phone"></x-field>
                        <x-field label="Emergency contact" for="h-em" :opt="true" :full="true" help="Name, relation and phone."><input id="h-em" class="input" wire:model="f.emergency_contact" maxlength="160"></x-field>
                    </div>
                    <div class="u-pol" style="border-top:1px solid var(--line);margin-top:14px"><div class="g"><b>Invitation</b><span>{{ $known ? 'The person already signs in. No invitation is needed.' : ($later ? 'Sent to the work email on the first day.' : 'Sent to the work email when the employee is added.') }}</span></div><x-badge status="ok" label="Always" /></div>
                    <div class="wz-acts"><button type="button" class="btn btn-p" wire:click="go(2)">Next</button></div>
                </x-card>
            @elseif ($step === 2)
                <x-card title="2. Job" sub="where the person works">
                    <div class="grid-2">
                        @if ($companies->isNotEmpty())
                            <x-field label="Company" for="h-co" help="The holding or one of its companies."><select id="h-co" class="select" wire:model.live="f.company_id"><option value="">Choose the company</option>@foreach ($companies as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></x-field>
                        @endif
                        <x-field label="Department" for="h-dep" :opt="true" :help="$company ? 'Only the departments of this company.' : null"><select id="h-dep" class="select" wire:model.live="f.department_id" data-search><option value="">Choose the department</option>@foreach ($departments as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></x-field>
                        <x-field label="Position" for="h-pos" :opt="true" :help="$f['department_id'] && ! $allPositions ? 'The positions of this department.' : 'Decides the role of the person.'"><select id="h-pos" class="select" wire:model.live="f.position_id" data-search><option value="">Choose the position</option>@foreach ($positions as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></x-field>
                        <x-field label="Manager" for="h-mgr" :opt="true" help="Filled from the head of the department. Decides their time off."><x-person-select id="h-mgr" wire:model.live="f.manager_id" :people="$managers" placeholder="Nobody" /></x-field>
                        <x-field label="Site" for="h-site" :opt="true"><select id="h-site" class="select" wire:model="f.site_id"><option value="">Choose the site</option>@foreach ($sites as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></x-field>
                        <x-field label="Employment" for="h-emp"><select id="h-emp" class="select" wire:model="f.employment">@foreach (Employee::EMPLOYMENT as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></x-field>
                        <x-field label="First day" for="h-join"><input id="h-join" class="input" type="date" wire:model.live="f.join_date"></x-field>
                        <x-field label="Probation" for="h-prob" :opt="true"><select id="h-prob" class="select" wire:model.live="f.probation"><option value="">None</option><option value="1">1 month</option><option value="2">2 months</option><option value="3">3 months</option><option value="6">6 months</option></select></x-field>
                        <x-field label="Own approval limit" for="h-lim" :opt="true" help="Empty: the limit of the position applies."><input id="h-lim" class="input" wire:model="f.limit" inputmode="decimal"></x-field>
                    </div>
                    @if ($positions->isEmpty())<div style="margin-top:12px"><x-note kind="info"><span>There are no positions yet.</span> <a class="link" href="{{ route('hcm.positions') }}" wire:navigate>Add positions</a></x-note></div>@endif
                    <div class="wz-acts"><button type="button" class="btn" wire:click="go(1)">Back</button><button type="button" class="btn btn-p" wire:click="go(3)">Next</button></div>
                </x-card>
            @else
                <x-card title="3. Access" sub="given by the position, nothing to choose by hand">
                    <div class="u-pol"><div class="g"><b>Role</b><span>@if ($pos)<span>Comes from the position</span> <asis-48>{{ $pos->name }}</asis-48>.@else<span>No position was chosen, so the person starts as a plain employee.</span>@endif</span></div><span class="tag">{{ $role?->name ?? '-' }}</span></div>
                    <dl class="wz-perm">
                        <dt>May work with</dt><dd><div class="r-chips">@forelse ($works as $w)<span class="tag">{{ $w }}</span>@empty<span class="muted">-</span>@endforelse</div></dd>
                        <dt>May approve</dt><dd><div class="r-chips">@forelse ($approves as $w)<span class="tag">{{ $w }}</span>@empty<span class="muted">Nothing</span>@endforelse</div></dd>
                        <dt>May be given the steps</dt><dd><div class="r-chips">@forelse ($jobs as $w)<span class="tag">{{ $w }}</span>@empty<span class="muted">None</span>@endforelse</div></dd>
                        <dt>Works for</dt><dd><asis-48>{{ $company?->name ?? '-' }}</asis-48></dd>
                    </dl>
                    <div class="u-pol" style="border-top:1px solid var(--line)"><div class="g"><b>Start the joining checklist</b><span>{{ $steps }} <span>steps for HR, IT, the manager and the system.</span></span></div><button type="button" @class(['u-sw', 'on' => $checklist]) role="switch" aria-checked="{{ $checklist ? 'true' : 'false' }}" aria-label="Start the joining checklist" wire:click="$toggle('checklist')"></button></div>
                    <p class="muted sm" style="margin:12px 0 0">Administrator cannot be chosen here. Admin rights are given on the page of a person, only by an administrator or the owner. @if ($role)<a class="link" href="{{ route('hcm.roles', ['role' => $role->key()]) }}" wire:navigate>Open the role</a>@endif</p>
                    <div class="wz-acts"><button type="button" class="btn" wire:click="go(2)">Back</button><button class="btn btn-p" type="submit" wire:loading.attr="disabled">Add employee</button></div>
                </x-card>
            @endif
        </div>
        <aside class="card u-sum"><div class="card-h"><h2 class="card-t">Summary</h2></div><div class="card-b">
            <div class="row" style="margin-bottom:12px"><span class="avatar av3" aria-hidden="true">{{ collect(explode(' ', trim($f['name'])))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('') ?: '?' }}</span><div style="min-width:0"><b><asis-48>{{ trim($f['name']) ?: '-' }}</asis-48></b><div class="muted sm" style="overflow-wrap:anywhere">{{ $f['email'] ?: '-' }}</div></div></div>
            <dl class="kv"><dt>Number</dt><dd class="mono">{{ $number }}</dd><dt>Company</dt><dd><asis-48>{{ $company?->name ?? '-' }}</asis-48></dd><dt>Department</dt><dd><asis-48>{{ $department ?: '-' }}</asis-48></dd><dt>Position</dt><dd><asis-48>{{ $pos?->name ?? '-' }}</asis-48></dd>
                <dt>Reports to</dt><dd><asis-48>{{ $manager ?: '-' }}</asis-48></dd><dt>Role</dt><dd>{{ $role?->name ?? '-' }}</dd><dt>Starts</dt><dd>{{ $f['join_date'] && strtotime($f['join_date']) ? date('j M Y', strtotime($f['join_date'])) : '-' }}</dd>
                @if ($probationEnds)<dt>Probation</dt><dd><span>until</span> {{ $probationEnds }}</dd>@endif
                <dt>May approve</dt><dd>@if (trim($f['limit']) !== '')<span>up to</span> {{ $f['limit'] }}@elseif ($pos?->no_limit)<span>No limit</span>@elseif ($pos?->approval_limit_cents !== null)<span>up to</span> {{ number_format($pos->approval_limit_cents / 100) }}@else -@endif</dd></dl>
            <a class="btn" href="{{ route('hcm.people') }}" wire:navigate style="width:100%;justify-content:center;margin-top:16px">Cancel</a>
        </div></aside>
    </form>
</div>
