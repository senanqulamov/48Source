<div>
    <h1 class="auth-h">Register as a supplier</h1>
    <p class="auth-d"><span>Step</span> <b>{{ $step }}</b> <span>of 3</span> · <span>{{ ['You', 'Your company', 'Your password'][$step - 1] }}</span></p>
    <div class="pw-meter reg" aria-hidden="true"><i @class(['on' => $step >= 1])></i><i @class(['on' => $step >= 2])></i><i @class(['on' => $step >= 3])></i></div>
    <form class="auth-form" wire:submit="{{ $step < 3 ? 'next' : 'register' }}" novalidate>
        @if ($step === 1)
            <x-field label="Your name" for="name" name="name"><input id="name" class="input" wire:model="name" autocomplete="name" autofocus required></x-field>
            <x-field label="Work email" for="email" name="email" help="You sign in with it, and we send a link to confirm it."><input id="email" class="input" type="email" wire:model="email" autocomplete="username" required></x-field>
        @elseif ($step === 2)
            <x-field label="Company name" for="company" name="company"><input id="company" class="input" wire:model="company" autocomplete="organization" autofocus required></x-field>
            <div class="fgrid">
                <x-field label="City" for="city" name="city" :opt="true"><input id="city" class="input" wire:model="city"></x-field>
                <x-field label="Main category" for="cat" name="category_id" :opt="true"><select id="cat" class="select" wire:model="category_id"><option value="">Choose…</option>@foreach ($categories as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></x-field>
            </div>
        @else
            <x-new-password label="Password" :autofocus="true" />
            <x-field label="Repeat it" for="password2"><x-password-input id="password2" model="password_confirmation" autocomplete="new-password" /></x-field>
            @if ($approval)<x-note kind="info">An administrator checks new accounts before they can sign in. We email you the result.</x-note>@endif
        @endif
        <div class="row" style="gap:10px">
            @if ($step > 1)<button class="btn" type="button" wire:click="back">Back</button>@endif
            <button class="btn btn-p" type="submit" wire:loading.attr="disabled" style="flex:1">{{ $step < 3 ? 'Continue' : 'Create account' }}</button>
        </div>
    </form>
    <div class="auth-links" style="justify-content:center"><a class="link" href="{{ route('login') }}" wire:navigate>I already have an account</a></div>
</div>
