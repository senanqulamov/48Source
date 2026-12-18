<div>
    <h1 class="auth-h">Time for a new password</h1>
    <p class="auth-d"><span>Your organisation asks for a new password every</span> <b>{{ $days }}</b> <span>days</span>. <span>Choose one to continue.</span></p>
    <form class="auth-form" wire:submit="save" novalidate>
        <x-field label="Current password" for="current" name="current"><x-password-input id="current" model="current" :autofocus="true" /></x-field>
        <x-new-password />
        <x-field label="Repeat it" for="password2"><x-password-input id="password2" model="password_confirmation" autocomplete="new-password" /></x-field>
        <button class="btn btn-p" type="submit" wire:loading.attr="disabled">Save and continue</button>
    </form>
    <form method="POST" action="{{ route('logout') }}" class="auth-links" style="justify-content:center">@csrf<button type="submit" class="link">Sign out</button></form>
</div>
