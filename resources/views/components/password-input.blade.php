@props(['id', 'model', 'autocomplete' => 'current-password', 'autofocus' => false])
{{-- A password box with "show" and a Caps Lock warning. --}}
<div class="pw-in" x-data="{ show: false, caps: false }">
    <input id="{{ $id }}" class="input" :type="show ? 'text' : 'password'" type="password" wire:model="{{ $model }}" autocomplete="{{ $autocomplete }}" @if ($autofocus) autofocus @endif required
           x-on:keyup="caps = !!($event.getModifierState && $event.getModifierState('CapsLock'))" x-on:blur="caps = false" {{ $attributes }}>
    <button type="button" class="icon-btn" x-on:click="show = !show" :aria-pressed="show ? 'true' : 'false'" aria-label="Show password"><x-icon name="eye" /></button>
    <span class="pw-caps" x-show="caps" x-cloak>Caps Lock is on</span>
</div>
