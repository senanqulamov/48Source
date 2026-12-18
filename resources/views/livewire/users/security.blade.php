@php
    use App\Livewire\Users\Security;
    $sw = fn (string $key, bool $on, string $label) => '<button type="button" class="sw" role="switch" aria-checked="' . ($on ? 'true' : 'false') . '" aria-label="' . e($label) . '" wire:click="flip(\'' . $key . '\')"' . ($may ? '' : ' disabled') . '></button>';
@endphp
<div>
    <x-ph title="Security policy" desc="The rules every account follows. A change applies from the next sign-in and is written to the log." :crumbs="[['Users & access', route('users.index')], ['Security policy']]">
        @if ($may && $dirty)<button type="button" class="btn" wire:click="discard">Discard</button>@endif
        @if ($may)<button type="button" class="btn btn-p" wire:click="save" wire:loading.attr="disabled" @disabled(! $dirty)>Save policy</button>@endif
    </x-ph>
    <x-users-nav on="security" />
    @if ($errors->any())<div style="margin-bottom:14px" role="alert"><x-note kind="warn">{{ $errors->first() }}</x-note></div>@endif
    <div class="sp-grid">
        <x-card title="Passwords">
            <div class="u-pol"><div class="g"><b>Shortest password</b><span>Characters. Letters and digits are always required.</span></div><input class="input sp-n" type="number" min="8" max="64" wire:model.blur="p.password_min" aria-label="Shortest password" @disabled(! $may)></div>
            <div class="u-pol"><div class="g"><b>Must include a symbol</b><span>Checked while the person types.</span></div>{!! $sw('password_symbol', (bool) $p['password_symbol'], 'Must include a symbol') !!}</div>
            <div class="u-pol"><div class="g"><b>Refuse well-known passwords</b><span>Such as "Password123", or one that contains the person's own name or email.</span></div>{!! $sw('password_common', (bool) $p['password_common'], 'Refuse well-known passwords') !!}</div>
            <div class="u-pol"><div class="g"><b>Password expires</b><span>The person is asked for a new one at the next page they open.</span></div><select class="select sp-s" wire:model.change="p.password_days" aria-label="Password expires" @disabled(! $may)>@foreach (Security::OPTIONS['password_days'] as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select></div>
            <div class="u-pol"><div class="g"><b>Cannot reuse the last</b><span>Passwords. 0 allows any earlier password.</span></div><input class="input sp-n" type="number" min="0" max="24" wire:model.blur="p.password_history" aria-label="Cannot reuse the last" @disabled(! $may)></div>
        </x-card>
        <x-card title="Sign-in code">
            <div class="u-pol" style="align-items:flex-start"><div class="g"><b>Required for</b><span>After the password, a six-digit code is sent by email. Others may turn it on themselves in Settings.</span>
                <div class="sp-roles">@foreach ($roles as $k => $r)<label wire:key="cr-{{ $k }}"><input type="checkbox" class="chk" @checked(in_array($k, $p['two_factor_roles'], true)) wire:click="flipRole('{{ $k }}')" @disabled(! $may)><span>{{ $r['name'] }}</span></label>@endforeach</div></div></div>
            <div class="u-pol"><div class="g"><b>Remember a device</b><span>The person may tick "do not ask on this device" when typing the code.</span></div><select class="select sp-s" wire:model.change="p.remember_days" aria-label="Remember a device" @disabled(! $may)>@foreach (Security::OPTIONS['remember_days'] as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select></div>
            <div style="margin-top:12px"><x-note kind="info"><b>{{ $share }}%</b> <span>of active users sign in with a code.</span></x-note></div>
        </x-card>
        <x-card title="Sessions and lockout">
            <div class="u-pol"><div class="g"><b>Sign out after no activity</b><span>Working inside a page counts as activity.</span></div><select class="select sp-s" wire:model.change="p.idle_minutes" aria-label="Sign out after no activity" @disabled(! $may)>@foreach (Security::OPTIONS['idle_minutes'] as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select></div>
            <div class="u-pol"><div class="g"><b>Longest session</b><span>Even when active.</span></div><select class="select sp-s" wire:model.change="p.max_hours" aria-label="Longest session" @disabled(! $may)>@foreach (Security::OPTIONS['max_hours'] as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select></div>
            <div class="u-pol"><div class="g"><b>One session per person</b><span>A new sign-in ends the older one.</span></div>{!! $sw('single_session', (bool) $p['single_session'], 'One session per person') !!}</div>
            <div class="u-pol"><div class="g"><b>Lock after wrong passwords</b><span>Tries in a row. 0 never locks.</span></div><input class="input sp-n" type="number" min="0" max="20" wire:model.blur="p.lock_after" aria-label="Lock after wrong passwords" @disabled(! $may)></div>
            <div class="u-pol"><div class="g"><b>Unlock</b><span>An administrator can always unlock earlier, on the page of the person.</span></div><select class="select sp-s" wire:model.change="p.lock_minutes" aria-label="Unlock" @disabled(! $may)>@foreach (Security::OPTIONS['lock_minutes'] as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select></div>
            <div class="u-pol"><div class="g"><b>Tell administrators about a new device</b><span>By notification and email. The person gets an email too.</span></div>{!! $sw('notify_new_device', (bool) $p['notify_new_device'], 'Tell administrators about a new device') !!}</div>
            @if ($locked)<div style="margin-top:12px"><x-note kind="warn"><b>{{ $locked }}</b> <span>accounts are locked now.</span> <a class="link" href="{{ route('users.index', ['f' => ['st' => ['locked']]]) }}" wire:navigate>Show them</a></x-note></div>@endif
        </x-card>
        <x-card title="Registration and invitations">
            <div class="u-pol"><div class="g"><b>Suppliers may register themselves</b><span>The public registration page is open.</span></div>{!! $sw('registration', $registration, 'Suppliers may register themselves') !!}</div>
            <div class="u-pol"><div class="g"><b>An administrator approves every registration</b><span>Until then the account cannot sign in.</span></div>{!! $sw('approval', $approval, 'An administrator approves every registration') !!}</div>
            <div class="u-pol"><div class="g"><b>Invitation link works for</b><span>Then it must be sent again. A link asked for with "Forgot your password?" always works for 60 minutes.</span></div><select class="select sp-s" wire:model.change="p.invite_days" aria-label="Invitation link works for" @disabled(! $may)>@foreach (Security::OPTIONS['invite_days'] as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select></div>
        </x-card>
    </div>
</div>
