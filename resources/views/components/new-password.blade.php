@props(['id' => 'password', 'model' => 'password', 'label' => 'New password', 'name' => 'password', 'autofocus' => false])
@php
    use App\Services\AccountSecurity;
    use App\Support\SecurityPolicy;
    $min = SecurityPolicy::int('password_min');
    $symbol = SecurityPolicy::on('password_symbol');
    $common = SecurityPolicy::on('password_common');
@endphp
{{-- A new password with the rules of the security policy ticked off while the person types. The server checks them again. --}}
<div x-data="{
        v: '', known: @js($common ? AccountSecurity::COMMON : []),
        get long() { return this.v.length >= {{ $min }} },
        get mixed() { return /\p{L}/u.test(this.v) && /\p{N}/u.test(this.v) },
        get sym() { return /[^\p{L}\p{N}\s]/u.test(this.v) },
        get rare() { const f = this.v.toLowerCase().replace(/[^\p{L}\p{N}]+/gu, ''); return f !== '' && !this.known.includes(f) && !f.includes('48source') },
        get score() { return [this.long, this.mixed, {{ $symbol ? 'this.sym' : 'this.v.length >= ' . ($min + 4) }}, {{ $common ? 'this.rare' : 'this.sym' }}].filter(Boolean).length }
    }" x-on:input="if ($event.target.id === '{{ $id }}') v = $event.target.value">
    <x-field :label="$label" :for="$id" :name="$name">
        <x-password-input :id="$id" :model="$model" autocomplete="new-password" :autofocus="$autofocus" />
        <div class="pw-meter" aria-hidden="true"><i :class="{ on: score > 0 }"></i><i :class="{ on: score > 1 }"></i><i :class="{ on: score > 2 }"></i><i :class="{ on: score > 3 }"></i></div>
        <ul class="pw-rules">
            <li :class="{ ok: long }"><x-icon name="check" :size="12" /><span><b>{{ $min }}</b> <span>characters or more</span></span></li>
            <li :class="{ ok: mixed }"><x-icon name="check" :size="12" /><span>a letter and a digit</span></li>
            @if ($symbol)<li :class="{ ok: sym }"><x-icon name="check" :size="12" /><span>a symbol</span></li>@endif
            @if ($common)<li :class="{ ok: rare }"><x-icon name="check" :size="12" /><span>not a well-known password</span></li>@endif
        </ul>
    </x-field>
</div>
