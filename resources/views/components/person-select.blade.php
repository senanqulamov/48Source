@props(['people' => [], 'placeholder' => 'Choose a person'])
{{-- One way to choose a person everywhere: only the people who fit, each with position and department, grouped by department. --}}
<select {{ $attributes->class(['select']) }} data-search data-people>
    <option value="">{{ $placeholder }}</option>
    @foreach ($people as $p)
        <option value="{{ $p['id'] }}" data-sub="{{ $p['sub'] }}" data-tag="{{ $p['tag'] ?? '' }}" data-cap="{{ $p['cap'] ?? '' }}">{{ $p['name'] }}</option>
    @endforeach
</select>
