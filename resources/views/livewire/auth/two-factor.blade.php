<div>
    <h1 class="auth-h">Enter your sign-in code</h1>
    <p class="auth-d">We sent a six-digit code to <b>{{ $email }}</b>. It is valid for 10 minutes.</p>
    <form class="auth-form" wire:submit="verify" novalidate>
        <div class="field">
            <label for="code">Code</label>
            <div class="code6" x-data="{ v: '', f: false }" x-init="$watch('$wire.code', c => v = c || '')" :class="{ f: f }">
                <template x-for="i in 6" :key="i"><span :class="{ on: f && i - 1 === Math.min(v.length, 5), fl: !!v[i - 1] }" x-text="v[i - 1] || ''"></span></template>
                <input id="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" wire:model="code" x-model="v" autofocus
                       x-on:input="v = v.replace(/\D/g, '').slice(0, 6); $event.target.value = v; if (v.length === 6) { $wire.set('code', v, false); $wire.verify() }" x-on:focus="f = true" x-on:blur="f = false">
            </div>
            @error('code')<span class="errt"><x-icon name="alert" :size="13" />{{ $message }}</span>@enderror
        </div>
        @if ($days > 0)<label class="row" style="gap:8px;cursor:pointer"><input type="checkbox" class="chk" wire:model="trust"><span><span>Do not ask on this device for</span> <b>{{ $days }}</b> <span>days</span></span></label>@endif
        <button class="btn btn-p" type="submit" wire:loading.attr="disabled">Sign in</button>
    </form>
    <div class="auth-links"><button type="button" class="link" wire:click="resend">Send a new code</button><a class="link" href="{{ route('login') }}" wire:navigate>Back to sign in</a></div>
</div>
