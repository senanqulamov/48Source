<?php

namespace App\Livewire\Users;

use App\Livewire\Concerns\Page;
use App\Models\ActivityLog;
use App\Models\Employee;
use App\Models\Supplier;
use App\Models\User;
use App\Services\RoleService;
use App\Services\UserAccounts;
use App\Support\Audit;
use App\Support\Perm;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/** One person: who they are, what they may do, where they are signed in, and everything that happened. */
#[Layout('components.layouts.app')]
class Show extends Component
{
    use Page;

    public int $userId;

    #[Url(except: 'overview')]
    public string $tab = 'overview';

    public array $f = [];

    /** The colleague who takes over open documents when the account is deactivated. */
    public string $heir = '';

    public string $note = '';

    /** A permission this person gets on top of the role, or loses. */
    public array $x = ['module' => '', 'ability' => 'V', 'granted' => '1', 'reason' => '', 'until' => ''];

    public function mount(int $user): void
    {
        $this->need('users');
        // The vendor owner is never shown in the customer's user pages.
        $this->userId = User::where('role', '!=', 'owner')->findOrFail($user)->id;
    }

    private function user(): User
    {
        return User::with(['supplier', 'employee.manager', 'inviter', 'decider'])->findOrFail($this->userId);
    }

    public function edit(): void
    {
        $this->need('users', 'E');
        $u = $this->user();
        $this->f = ['name' => $u->name, 'email' => $u->email, 'phone' => (string) $u->phone, 'locale' => $u->locale ?: 'en', 'department' => (string) $u->department, 'position' => (string) $u->position,
            'role' => Perm::keyOf($u), 'supplier_id' => (string) $u->supplier_id, 'limit' => $u->employee?->approval_limit_cents !== null ? number_format($u->employee->approval_limit_cents / 100, 2, '.', '') : ''];
        $this->open('form');
    }

    /**
     * The roles this person can have: the roles of the module they belong to. Administrator is not among them:
     * admin rights are given and taken with their own button, by an administrator or the owner.
     *
     * @return array<string, array<string, mixed>>
     */
    private function rolesFor(User $u): array
    {
        $all = app(RoleService::class)->all();
        $scope = \App\Support\Scope::of($u);
        $mine = $scope === 'all' ? $all : collect(\App\Support\Scope::roles($scope, $all))->collapse()->all();
        $now = Perm::keyOf($u);

        return ($u->role === 'admin' ? ['admin' => $all['admin']] : $mine) + (isset($all[$now]) ? [$now => $all[$now]] : []);
    }

    public function giveAdmin(UserAccounts $accounts): void
    {
        $u = $this->user();
        $this->attempt(fn () => $accounts->setAdmin($this->me(), $u, true), "{$u->name} is an administrator now.");
    }

    public function takeAdmin(UserAccounts $accounts): void
    {
        $u = $this->user();
        $this->attempt(fn () => $accounts->setAdmin($this->me(), $u, false), "{$u->name} is not an administrator any more.");
    }

    public function toggleOwner(UserAccounts $accounts): void
    {
        $u = $this->user();
        $this->attempt(fn () => $accounts->setOwner($this->me(), $u, ! $u->ownsOrganisation()), $u->ownsOrganisation() ? "{$u->name} is not an owner any more." : "{$u->name} is an owner of the organisation now.");
    }

    public function save(): void
    {
        $this->need('users', 'E');
        $u = $this->user();
        $this->f['email'] = mb_strtolower(trim((string) $this->f['email']));
        $roles = $this->rolesFor($u);
        $base = $roles[$this->f['role']]['base'] ?? '';
        $supplierRole = in_array($base, ['supplier', 'supplier_worker'], true);
        $this->validate([
            'f.name' => 'required|string|min:2|max:120',
            'f.email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($u->id)],
            'f.phone' => 'nullable|string|max:40',
            'f.locale' => 'required|in:en,az,ru',
            'f.department' => 'nullable|string|max:80',
            'f.position' => 'nullable|string|max:120',
            'f.role' => ['required', Rule::in(array_keys($roles))],
            'f.supplier_id' => [$supplierRole ? 'required' : 'nullable', 'exists:suppliers,id'],
            'f.limit' => ['nullable', 'regex:/^[\d\s,.]+$/'],
        ], ['f.supplier_id.required' => 'Choose the supplier company this person belongs to.', 'f.email.unique' => 'Another account already uses this email.', 'f.limit.regex' => 'Write the limit as a number.'],
            ['f.name' => 'name', 'f.email' => 'email', 'f.phone' => 'phone', 'f.role' => 'role', 'f.supplier_id' => 'supplier', 'f.limit' => 'approval limit']);
        $before = Perm::keyOf($u);
        $wasAdmin = $u->role === 'admin';
        if ($this->f['role'] !== $before) {
            if ($u->id === $this->me()->id) {
                $this->addError('f.role', 'You cannot change your own role.');

                return;
            }
            $this->need('users', 'A');
            if ($wasAdmin && $base !== 'admin' && $u->status === 'active' && User::where('role', 'admin')->where('status', 'active')->count() <= 1) {
                $this->addError('f.role', 'This is the last active administrator. Add another one first.');

                return;
            }
        }
        $u->update(['name' => trim($this->f['name']), 'email' => $this->f['email'], 'phone' => trim((string) $this->f['phone']) ?: null, 'locale' => $this->f['locale'], 'department' => trim((string) $this->f['department']) ?: null,
            'position' => trim((string) $this->f['position']) ?: null, 'role' => $base, 'role_id' => $roles[$this->f['role']]['id'], 'supplier_id' => $supplierRole ? (int) $this->f['supplier_id'] : null]);
        Perm::flush();
        if ($u->employee) {
            $u->employee->update(['name' => $u->name, 'email' => $u->email, 'department' => $u->department ?: $u->employee->department, 'position' => $u->position ?: $u->employee->position, 'approval_limit_cents' => UserAccounts::cents($this->f['limit'])]);
        }
        Audit::log('Users', 'Edited user'.($before !== $this->f['role'] ? ': role changed from '.($roles[$before]['name'] ?? $before).' to '.$roles[$this->f['role']]['name'] : ''), $u);
        $this->toast("{$u->name} saved.");
        $this->close();
    }

    public function startException(): void
    {
        $this->need('users', 'A');
        $this->x = ['module' => '', 'ability' => 'V', 'granted' => '1', 'reason' => '', 'until' => ''];
        $this->open('except');
    }

    public function saveException(RoleService $roles): void
    {
        $this->need('users', 'A');
        $u = $this->user();
        if ($this->attempt(fn () => $roles->except($this->me(), $u, (string) $this->x['module'], (string) $this->x['ability'], $this->x['granted'] === '1', (string) $this->x['reason'], $this->x['until'] ?: null), 'The exception was saved. It applies from now.')) {
            $this->close();
        }
    }

    public function dropException(int $id, RoleService $roles): void
    {
        $this->need('users', 'A');
        $roles->dropException($this->user(), $id);
        $this->toast('The exception was removed. The role decides again.');
    }

    public function sendLink(UserAccounts $accounts): void
    {
        $this->need('users', 'E');
        $u = $this->user();
        if ($u->status === 'invited') {
            $accounts->sendInvitation($u);
            $this->toast("Invitation sent again to {$u->email}.");

            return;
        }
        if ($u->status !== 'active') {
            $this->toast('Only an active or invited account can get a link.', 'alert');

            return;
        }
        Password::sendResetLink(['email' => $u->email]);
        Audit::log('Users', 'Sent a set-password link', $u);
        $this->toast("A set-password link was sent to {$u->email}.");
    }

    public function askDeactivate(): void
    {
        $this->need('users', 'E');
        $this->heir = '';
        $this->open('off');
    }

    public function deactivate(UserAccounts $accounts): void
    {
        $this->need('users', 'E');
        $u = $this->user();
        if ($this->attempt(fn () => $accounts->deactivate($this->me(), $u, (int) $this->heir ?: null), "{$u->name} is now deactivated.")) {
            $this->close();
        }
    }

    public function reactivate(UserAccounts $accounts): void
    {
        $this->need('users', 'E');
        $u = $this->user();
        $this->attempt(fn () => $accounts->reactivate($u), "{$u->name} can sign in again.");
    }

    public function approve(UserAccounts $accounts): void
    {
        $this->need('users', 'A');
        $u = $this->user();
        $this->attempt(fn () => $accounts->approve($this->me(), $u), "{$u->name} can sign in now.");
    }

    public function reject(UserAccounts $accounts): void
    {
        $this->need('users', 'A');
        if ($this->attempt(fn () => $accounts->reject($this->me(), $this->user(), $this->note), 'The registration was rejected and the person was told.')) {
            $this->close();
        }
    }

    public function signOut(UserAccounts $accounts, ?string $session = null): void
    {
        $this->need('users', 'E');
        $u = $this->user();
        if ($u->id === $this->me()->id && ! $session) {
            $this->toast('To sign yourself out everywhere, use Settings.', 'alert');

            return;
        }
        $n = $accounts->signOut($u, $session);
        Audit::log('Users', $session ? 'Signed out one device' : 'Signed out everywhere', $u);
        $this->toast($session ? 'That device was signed out.' : "{$u->name} was signed out everywhere.".($n ? '' : ' No session was open.'));
    }

    public function unlock(): void
    {
        $this->need('users', 'E');
        \App\Services\AccountSecurity::unlock($this->user());
        $this->toast('The account is unlocked. The person can sign in now.');
    }

    public function resetTwoFactor(): void
    {
        $this->need('users', 'A');
        $u = $this->user();
        $u->update(['two_factor' => false]);
        \App\Services\AccountSecurity::forgetDevices($u);
        Audit::log('Users', 'Turned 2-step sign-in off', $u);
        $this->toast("2-step sign-in is off for {$u->name}. They can turn it on again in Settings.");
    }

    public function render(UserAccounts $accounts)
    {
        $this->need('users');
        $u = $this->user();
        $work = $accounts->work($u);
        $about = fn ($q) => $q->where('subject_type', 'user')->where('subject_id', $u->id);

        return view('livewire.users.show', [
            'u' => $u, 'me' => $this->me(), 'lockedFor' => $u->isLocked() ? \App\Services\AccountSecurity::lockedFor($u) : null, 'codeRequired' => \App\Services\AccountSecurity::codeRequired($u),
            'signIns' => $this->tab === 'security' ? \App\Models\SignIn::where('user_id', $u->id)->latest('created_at')->orderByDesc('id')->limit(8)->get() : collect(), 'work' => $work, 'standIn' => $accounts->standIn($u), 'expired' => UserAccounts::inviteExpired($u), 'days' => UserAccounts::inviteDays(),
            'checks' => $u->status === 'pending' ? $accounts->checks($u) : [],
            'account' => $this->tab === 'overview' ? ActivityLog::where($about)->orWhere(fn ($q) => $q->where('user_id', $u->id)->where('area', 'Auth'))->latest('created_at')->limit(8)->get() : collect(),
            'sessions' => $this->tab === 'security' ? $accounts->sessions($u) : [], 'sessionsKnown' => config('session.driver') === 'database',
            'logs' => $this->tab === 'activity' ? ActivityLog::where('user_id', $u->id)->orWhere($about)->latest('created_at')->limit(100)->get() : collect(),
            'pages' => $this->tab === 'access' ? \App\Support\Handbook::for($u)['pages'] : [], 'matrix' => $this->tab === 'access' ? Perm::effective($u) : [],
            'roleMatrix' => $this->tab === 'access' ? (Perm::matrix()[Perm::keyOf($u)] ?? []) : [],
            'exceptions' => $this->tab === 'access' ? $u->permissionExceptions()->with('author')->orderBy('module')->get() : collect(),
            'roles' => $this->modal === 'form' ? $this->rolesFor($u) : [],
            'mayAdmin' => UserAccounts::mayGiveAdmin($this->me()), 'mayOwner' => UserAccounts::mayNameOwner($this->me()), 'managed' => \App\Support\Scope::managedIn($u),
            'suppliers' => $this->modal === 'form' ? Supplier::orderBy('name')->pluck('name', 'id') : collect(),
            'heirs' => $this->modal === 'off' ? app(\App\Services\PeoplePicker::class)->labels(app(\App\Services\PeoplePicker::class)->ofCompany(null, null, $u->id)) : collect(),
        ])->title($u->name);
    }
}
