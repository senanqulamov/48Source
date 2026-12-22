@props(['on'])
{{-- The pages of Workforce. Every entry is a page of its own, and the same bar sits on all of them. --}}
@php
    use App\Models\Checklist;
    use App\Models\Employee;
    use App\Models\LeaveRequest;
    $items = [
        'overview' => ['Overview', route('hcm.index'), null],
        'people' => ['People', route('hcm.people'), Employee::where('status', '!=', 'left')->count()],
        'structure' => ['Structure', route('hcm.structure'), null],
        'org' => ['Org chart', route('hcm.org'), null],
        'timeoff' => ['Time off', route('hcm.timeoff'), LeaveRequest::where('status', 'pending')->count() ?: null],
        'positions' => ['Positions & authority', route('hcm.positions'), null],
        'roles' => ['Roles', route('hcm.roles'), count(\App\Support\Scope::roles('company', app(\App\Services\RoleService::class)->all())['Company roles'] ?? [])],
        'joining' => ['Joining & leaving', route('hcm.joining'), Checklist::whereNull('closed_at')->count() ?: null],
        'signins' => ['Sign-ins', route('hcm.signins'), null],
        'setup' => ['Settings', route('hcm.setup'), null],
    ];
@endphp
<nav class="tabs" aria-label="Workforce">
    @foreach ($items as $key => [$label, $href, $n])
        <a @class(['tab', 'on' => $on === $key]) href="{{ $href }}" wire:navigate @if ($on === $key) aria-current="page" @endif>{{ $label }}@if ($n !== null)<span class="n">{{ $n }}</span>@endif</a>
    @endforeach
</nav>
