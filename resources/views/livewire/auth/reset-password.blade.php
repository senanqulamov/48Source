<div>
    <h1 class="auth-h">{{ $invited ? 'Choose your password' : 'Choose a new password' }}</h1>
    @if ($invited && $inviter)<p class="auth-d"><b>{{ $inviter }}</b> <span>invited you to 48Source as</span> <b>{{ $role }}</b>.</p>
    @else<p class="auth-d">It replaces the old one on every device.</p>@endif
    <form class="auth-form" wire:submit="save" novalidate>
        <x-field label="Work email" for="email" name="email"><input id="email" class="input" type="email" wire:model="email" autocomplete="username" required></x-field>
        <x-new-password :autofocus="true" />
        <x-field label="Repeat it" for="password2"><x-password-input id="password2" model="password_confirmation" autocomplete="new-password" /></x-field>
        <button class="btn btn-p" type="submit" wire:loading.attr="disabled">Save password</button>
    </form>
</div>
