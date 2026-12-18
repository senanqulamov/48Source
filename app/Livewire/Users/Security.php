<?php

namespace App\Livewire\Users;

use App\Livewire\Concerns\Page;
use App\Models\FeatureFlag;
use App\Models\User;
use App\Services\RoleService;
use App\Support\Audit;
use App\Support\SecurityPolicy;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** The rules every account follows. Switches and lists are changed on a copy; nothing applies until "Save policy". */
#[Layout('components.layouts.app')]
#[Title('Security policy')]
class Security extends Component
{
    use Page;

    /** The choices of every list on the page, with the words shown for them. */
    public const OPTIONS = [
        'password_days' => [0 => 'Never', 30 => 'Every 30 days', 60 => 'Every 60 days', 90 => 'Every 90 days', 180 => 'Every 180 days', 365 => 'Every 365 days'],
        'remember_days' => [0 => 'Ask every time', 7 => 'For 7 days', 30 => 'For 30 days'],
        'idle_minutes' => [0 => 'Never', 15 => 'After 15 minutes', 30 => 'After 30 minutes', 60 => 'After 1 hour', 240 => 'After 4 hours'],
        'max_hours' => [0 => 'No limit', 8 => '8 hours', 12 => '12 hours', 24 => '24 hours', 168 => '7 days'],
        'lock_minutes' => [5 => 'After 5 minutes', 15 => 'After 15 minutes', 60 => 'After 1 hour', 1440 => 'After 24 hours', 0 => 'Only an administrator unlocks'],
        'invite_days' => [1 => '1 day', 3 => '3 days', 7 => '7 days', 14 => '14 days', 30 => '30 days'],
    ];

    /** What each rule is called in the activity log. */
    public const NAMES = [
        'password_min' => 'shortest password', 'password_symbol' => 'symbol in passwords', 'password_common' => 'well-known passwords', 'password_days' => 'password expiry', 'password_history' => 'password reuse',
        'two_factor_roles' => 'roles that need a sign-in code', 'remember_days' => 'remembered devices', 'idle_minutes' => 'sign-out after no activity', 'max_hours' => 'longest session', 'single_session' => 'one session per person',
        'lock_after' => 'lock after wrong passwords', 'lock_minutes' => 'unlock time', 'notify_new_device' => 'new device notice', 'invite_days' => 'invitation validity',
        'registration' => 'self-registration', 'approval' => 'approval of registrations',
    ];

    public array $p = [];

    public bool $registration = true;

    public bool $approval = true;

    public function mount(): void
    {
        $this->need('users');
        $this->load();
    }

    private function load(): void
    {
        $this->p = SecurityPolicy::all();
        $this->registration = FeatureFlag::isOn('supplier_registration');
        $this->approval = FeatureFlag::isOn('registration_approval');
    }

    public function flip(string $key): void
    {
        $this->need('users', 'A');
        if ($key === 'registration' || $key === 'approval') {
            $this->{$key} = ! $this->{$key};
        } elseif (isset(SecurityPolicy::RULES[$key]) && SecurityPolicy::RULES[$key][1] === [0, 1]) {
            $this->p[$key] = (int) ! ((int) ($this->p[$key] ?? 0));
        }
    }

    public function flipRole(string $role): void
    {
        $this->need('users', 'A');
        $roles = (array) ($this->p['two_factor_roles'] ?? []);
        $this->p['two_factor_roles'] = in_array($role, $roles, true) ? array_values(array_diff($roles, [$role])) : array_merge($roles, [$role]);
    }

    public function discard(): void
    {
        $this->load();
        $this->resetErrorBag();
    }

    public function save(): void
    {
        $this->need('users', 'A');
        $this->validate([
            'p.password_min' => 'required|integer|min:8|max:64',
            'p.password_history' => 'required|integer|min:0|max:24',
            'p.lock_after' => ['required', 'integer', 'min:0', 'max:20', fn ($a, $v, $fail) => in_array((int) $v, [1, 2], true) ? $fail('Use 0 to never lock, or at least 3 tries.') : null],
        ], [], ['p.password_min' => 'shortest password', 'p.password_history' => 'number of passwords', 'p.lock_after' => 'number of tries']);
        $changed = SecurityPolicy::save($this->p);
        foreach (['registration' => 'supplier_registration', 'approval' => 'registration_approval'] as $prop => $flag) {
            if (FeatureFlag::isOn($flag) !== $this->{$prop}) {
                FeatureFlag::updateOrCreate(['key' => $flag], ['label' => FeatureFlag::DEFAULTS[$flag][0], 'enabled' => $this->{$prop}]);
                $changed[] = $prop;
            }
        }
        if (! $changed) {
            $this->toast('Nothing was changed.');

            return;
        }
        Audit::log('Users', 'Changed the security policy: '.implode(', ', array_map(fn ($k) => self::NAMES[$k], $changed)));
        $this->load();
        $this->toast('The policy was saved. It applies from the next sign-in.');
    }

    public function render(RoleService $roles)
    {
        $this->need('users');
        $saved = SecurityPolicy::all() + ['registration' => FeatureFlag::isOn('supplier_registration'), 'approval' => FeatureFlag::isOn('registration_approval')];
        $now = $this->p + ['registration' => $this->registration, 'approval' => $this->approval];
        $dirty = false;
        foreach ($saved as $k => $v) {
            $dirty = $dirty || (is_array($v) ? array_values((array) ($now[$k] ?? [])) != $v : (int) ($now[$k] ?? 0) !== (int) $v);
        }
        $active = User::where('status', 'active')->where('role', '!=', 'owner');
        $total = (clone $active)->count();
        $required = SecurityPolicy::codeRoles();
        $withCode = (clone $active)->get(['id', 'role', 'role_id', 'two_factor'])->filter(fn (User $u) => $u->two_factor || in_array(\App\Support\Perm::keyOf($u), $required, true))->count();

        return view('livewire.users.security', [
            'roles' => $roles->all(), 'dirty' => $dirty, 'may' => $this->me()->allowed('users', 'A'),
            'share' => $total ? (int) round(100 * $withCode / $total) : 0,
            'locked' => User::where('status', 'active')->where('locked_until', '>', now())->count(),
        ]);
    }
}
