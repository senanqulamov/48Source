@props(['on'])
{{-- The five pages of Users & access. Every entry is a page of its own with its own address, and the same bar sits on all of them. --}}
@php
    use App\Models\User;
    $people = User::where('role', '!=', 'owner');
    $items = [
        'users' => ['Users', route('users.index'), (clone $people)->count()],
        'approval' => ['Awaiting approval', route('users.index', ['tab' => 'approval']), (clone $people)->where('status', 'pending')->count()],
        'roles' => ['Roles & permissions', route('users.roles'), count(\App\Support\Perm::matrix())],
        'security' => ['Security policy', route('users.security'), null],
        'signins' => ['Sign-in history', route('users.signins'), null],
    ];
@endphp
<nav class="tabs" aria-label="Users & access">
    @foreach ($items as $key => [$label, $href, $n])
        <a @class(['tab', 'on' => $on === $key]) href="{{ $href }}" wire:navigate @if ($on === $key) aria-current="page" @endif>{{ $label }}@if ($n !== null)<span class="n">{{ $n }}</span>@endif</a>
    @endforeach
</nav>
