<div>
    <h1 class="auth-h">Sign in</h1>
    <p class="auth-d">Use your work email. Your role decides what you see after signing in.</p>
    @if (session('status'))<div style="margin-bottom:14px"><x-note kind="ok">{{ session('status') }}</x-note></div>@endif
    @error('email')<div style="margin-bottom:14px" role="alert"><x-note kind="warn">{{ $message }}</x-note></div>@enderror
    <form class="auth-form" wire:submit="login" novalidate>
        <x-field label="Work email" for="email"><input id="email" class="input" type="email" wire:model="email" autocomplete="username" autofocus required @error('email') aria-invalid="true" @enderror></x-field>
        <div class="field">
            <div class="row"><label for="password">Password</label><span class="sp"></span><a class="link sm" href="{{ route('password.request') }}" wire:navigate>Forgot your password?</a></div>
            <x-password-input id="password" model="password" />
            @error('password')<span class="errt"><x-icon name="alert" :size="13" />{{ $message }}</span>@enderror
        </div>
        <label class="row" style="gap:8px;cursor:pointer"><input type="checkbox" class="chk" wire:model="remember"><span>Keep me signed in on this device</span></label>
        <button class="btn btn-p" type="submit" wire:loading.attr="disabled"><span wire:loading.remove wire:target="login">Sign in</span><span wire:loading wire:target="login">Signing in…</span></button>
    </form>
    <div class="auth-links" style="justify-content:center">
        @if ($wrong)<a class="link" href="{{ route('password.request') }}" wire:navigate>Send me a link to set a new password</a>
        @elseif (\App\Models\FeatureFlag::isOn('supplier_registration'))<span class="muted"><span>No account?</span> <a class="link" href="{{ route('register') }}" wire:navigate>Register as a supplier</a></span>@endif
    </div>
</div>
