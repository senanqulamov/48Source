@props(['on', 'scope' => 'all'])
{{-- The pages about accounts, in the view they are opened in: the system page of the administrator, Suppliers or Market. Company people have these pages inside Workforce. --}}
@php
    use App\Models\User;
    use App\Support\Scope;
    $kinds = Scope::kinds($scope);
    $people = User::where('role', '!=', 'owner')->when($kinds, fn ($q) => $q->whereIn('role', $kinds));
    $roles = collect(Scope::roles($scope, app(\App\Services\RoleService::class)->all()))->flatten(1)->count();
    $pending = (clone $people)->where('status', 'pending')->count();
    $items = match ($scope) {
        'supplier' => [
            'home' => ['Suppliers', Scope::route($scope, 'home'), \App\Models\Supplier::count()],
            'users' => ['Supplier users', Scope::route($scope, 'index'), (clone $people)->count()],
            'approval' => ['Awaiting approval', Scope::route($scope, 'index', ['tab' => 'approval']), $pending],
            'roles' => ['Roles & permissions', Scope::route($scope, 'roles'), $roles],
            'signins' => ['Sign-in history', Scope::route($scope, 'signins'), null],
        ],
        'market' => [
            'home' => ['Markets & stores', Scope::route($scope, 'home'), \App\Models\Store::count()],
            'users' => ['Sellers & store staff', Scope::route($scope, 'index'), (clone $people)->count()],
            'roles' => ['Roles & permissions', Scope::route($scope, 'roles'), $roles],
            'signins' => ['Sign-in history', Scope::route($scope, 'signins'), null],
        ],
        default => [
            'users' => ['All users', route('users.index'), (clone $people)->count()],
            'roles' => ['Roles & permissions', route('users.roles'), $roles],
            'security' => ['Security policy', route('users.security'), null],
            'signins' => ['Sign-in history', route('users.signins'), null],
        ],
    };
@endphp
@if ($scope === 'company')
    <x-workforce-nav :on="$on === 'signins' ? 'signins' : ($on === 'roles' ? 'roles' : 'people')" />
@else
    <nav class="tabs" aria-label="{{ $scope === 'supplier' ? 'Suppliers' : ($scope === 'market' ? 'Market' : 'Users & roles') }}">
        @foreach ($items as $key => [$label, $href, $n])
            <a @class(['tab', 'on' => $on === $key]) href="{{ $href }}" wire:navigate @if ($on === $key) aria-current="page" @endif>{{ $label }}@if ($n !== null)<span class="n">{{ $n }}</span>@endif</a>
        @endforeach
    </nav>
@endif
