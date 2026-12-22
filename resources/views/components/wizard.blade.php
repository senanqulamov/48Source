@props(['names' => [], 'hints' => [], 'at' => 1])
{{-- The steps of adding a person. A step before the open one can be opened again; going forward checks what was filled in. --}}
<div class="wz" role="list">
    @foreach ($names as $i => $name)
        <button type="button" role="listitem" @class(['on' => $at === $i + 1, 'done' => $at > $i + 1]) wire:click="go({{ $i + 1 }})" @if ($at === $i + 1) aria-current="step" @endif>
            <i>@if ($at > $i + 1)<x-icon name="check" :size="14" />@else{{ $i + 1 }}@endif</i><span><b>{{ $name }}</b><span>{{ $hints[$i] ?? '' }}</span></span>
        </button>
    @endforeach
</div>
