@php use App\Models\Employee; @endphp
<div>
    <x-ph title="Add employee" desc="The person, their job, and whether they get an account to sign in." :crumbs="[['Workforce', route('hcm.index')], ['People', route('hcm.people')], ['Add employee']]" />
    <form wire:submit="save" class="u-wz" novalidate>
        <div class="w-stack">
            <x-card title="1. Person">
                <div class="grid-2">
                    <x-field label="Full name" for="h-name"><input id="h-name" class="input" wire:model.blur="f.name" autofocus></x-field>
                    <x-field label="Work email" for="h-email" :opt="! $account" help="Needed for a user account."><input id="h-email" class="input" type="email" wire:model.blur="f.email"></x-field>
                    <x-field label="Work phone" for="h-phone" :opt="true"><input id="h-phone" class="input" wire:model="f.phone"></x-field>
                    <x-field label="Mobile" for="h-mob" :opt="true"><input id="h-mob" class="input" wire:model="f.personal_phone"></x-field>
                    <x-field label="Emergency contact" for="h-em" :opt="true" :full="true" help="Name, relation and phone."><input id="h-em" class="input" wire:model="f.emergency_contact" maxlength="160"></x-field>
                </div>
            </x-card>
            <x-card title="2. Job">
                <div class="grid-2">
                    <x-field label="Position" for="h-pos" :opt="true"><select id="h-pos" class="select" wire:model.live="f.position_id"><option value="">Choose the position</option>@foreach ($positions as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></x-field>
                    <x-field label="Department" for="h-dep" :opt="true"><select id="h-dep" class="select" wire:model.live="f.department_id"><option value="">Choose the department</option>@foreach ($departments as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></x-field>
                    <x-field label="Manager" for="h-mgr" :opt="true" help="Decides their time off."><select id="h-mgr" class="select" wire:model.live="f.manager_id"><option value="">Nobody</option>@foreach ($managers as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></x-field>
                    <x-field label="Site" for="h-site" :opt="true"><select id="h-site" class="select" wire:model="f.site_id"><option value="">Choose the site</option>@foreach ($sites as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></x-field>
                    <x-field label="Employment" for="h-emp"><select id="h-emp" class="select" wire:model="f.employment">@foreach (Employee::EMPLOYMENT as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></x-field>
                    <x-field label="First day" for="h-join"><input id="h-join" class="input" type="date" wire:model.live="f.join_date"></x-field>
                    <x-field label="Probation" for="h-prob" :opt="true"><select id="h-prob" class="select" wire:model.live="f.probation"><option value="">None</option><option value="1">1 month</option><option value="2">2 months</option><option value="3">3 months</option><option value="6">6 months</option></select></x-field>
                    <x-field label="Own approval limit" for="h-lim" :opt="true" help="Empty: the limit of the position applies."><input id="h-lim" class="input" wire:model="f.limit" inputmode="decimal"></x-field>
                </div>
                @if ($positions->isEmpty())<div style="margin-top:12px"><x-note kind="info"><span>There are no positions yet.</span> <a class="link" href="{{ route('hcm.positions') }}" wire:navigate>Add positions</a></x-note></div>@endif
            </x-card>
            <x-card title="3. Account and first days">
                <div class="u-pol"><div class="g"><b>Create a user account</b><span>{{ $later ? 'The invitation is sent on the first day.' : 'The invitation is sent now.' }}</span></div><button type="button" @class(['u-sw', 'on' => $account]) role="switch" aria-checked="{{ $account ? 'true' : 'false' }}" aria-label="Create a user account" wire:click="$toggle('account')"></button></div>
                @if ($account)<div class="u-pol"><div class="g"><b>Role of the account</b><span>Decides what the person may see and do.</span></div><select class="select sp-s" wire:model="role" aria-label="Role of the account">@foreach ($roles as $k => $n)<option value="{{ $k }}">{{ $n }}</option>@endforeach</select></div>@endif
                <div class="u-pol"><div class="g"><b>Start the joining checklist</b><span><b>{{ $steps }}</b> <span>steps for HR, IT, the manager and the system.</span></span></div><button type="button" @class(['u-sw', 'on' => $checklist]) role="switch" aria-checked="{{ $checklist ? 'true' : 'false' }}" aria-label="Start the joining checklist" wire:click="$toggle('checklist')"></button></div>
            </x-card>
        </div>
        <aside class="card u-sum"><div class="card-h"><h2 class="card-t">Summary</h2></div><div class="card-b">
            <div class="row" style="margin-bottom:12px"><span class="avatar av3" aria-hidden="true">{{ collect(explode(' ', trim($f['name'])))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('') ?: '?' }}</span><div style="min-width:0"><b>{{ trim($f['name']) ?: '-' }}</b><div class="muted sm">{{ $pos?->name ?: '-' }}@if ($department) · {{ $department }}@endif</div></div></div>
            <dl class="kv"><dt>Number</dt><dd class="mono">{{ $number }}</dd><dt>Reports to</dt><dd>{{ $manager ?: '-' }}</dd><dt>Starts</dt><dd>{{ $f['join_date'] && strtotime($f['join_date']) ? date('j M Y', strtotime($f['join_date'])) : '-' }}</dd>
                @if ($probationEnds)<dt>Probation</dt><dd><span>until</span> {{ $probationEnds }}</dd>@endif
                <dt>May approve</dt><dd>@if (trim($f['limit']) !== '')<span>up to</span> {{ $f['limit'] }}@elseif ($pos?->no_limit)<span>No limit</span>@elseif ($pos?->approval_limit_cents !== null)<span>up to</span> {{ number_format($pos->approval_limit_cents / 100) }}@else -@endif</dd>
                <dt>Account</dt><dd>{{ $account ? ($roles[$role] ?? '-') : 'None' }}</dd></dl>
            <button class="btn btn-p" type="submit" wire:loading.attr="disabled" style="width:100%;justify-content:center;margin-top:16px">Add employee</button>
            <a class="btn" href="{{ route('hcm.people') }}" wire:navigate style="width:100%;justify-content:center;margin-top:8px">Cancel</a>
        </div></aside>
    </form>
</div>
