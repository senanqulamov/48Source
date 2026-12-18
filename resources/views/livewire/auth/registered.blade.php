<div wire:poll.20s>
    <h1 class="auth-h">Almost there</h1>
    @if ($u->status === 'active')
        <p class="auth-d">Your account is approved. You can sign in now.</p>
    @elseif ($u->status === 'rejected')
        <p class="auth-d">This registration was not approved. Contact the administrator of the organisation.</p>
    @else
        <p class="auth-d">Two things are left before you can sign in.</p>
    @endif
    <div class="u-li"><span @class(['u-ic', 'ok' => $u->email_verified_at])><x-icon :name="$u->email_verified_at ? 'check' : 'mail'" /></span><div class="g"><b>{{ $u->email_verified_at ? 'Email confirmed' : 'Confirm your email' }}</b><span>@unless ($u->email_verified_at)<span>Open the link we sent to this address.</span> @endunless<span>{{ $u->email }}</span></span></div></div>
    <div class="u-li"><span @class(['u-ic', 'ok' => $u->status === 'active', 'no' => $u->status === 'rejected'])><x-icon :name="$u->status === 'active' ? 'check' : ($u->status === 'rejected' ? 'x' : 'clock')" /></span><div class="g"><b>{{ $u->status === 'active' ? 'Approved' : ($u->status === 'rejected' ? 'Not approved' : 'Waiting for approval') }}</b><span>@if ($u->status === 'pending')An administrator checks new accounts. We email you the result.@else{{ optional($u->decided_at)->format('j M Y') }}@endif</span></div></div>
    <div class="auth-form" style="margin-top:18px"><a class="btn {{ $u->status === 'active' ? 'btn-p' : '' }}" href="{{ route('login') }}" wire:navigate style="justify-content:center">{{ $u->status === 'active' ? 'Sign in' : 'Back to sign in' }}</a></div>
</div>
