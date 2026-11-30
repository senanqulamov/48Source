@props(['class' => ''])

@php($name = \App\Support\Setting::get('branding.attribution'))

@if ($name)
    <span {{ $attributes->merge(['class' => trim('brand-attribution '.$class)]) }}>by {{ $name }}</span>
@endif
