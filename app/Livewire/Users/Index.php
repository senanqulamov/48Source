<?php

namespace App\Livewire\Users;

use App\Livewire\Concerns\Page;
use App\Exceptions\BusinessRule;
use App\Livewire\Concerns\WithTable;
use App\Models\User;
use App\Services\UserAccounts;
use App\Support\Audit;
use App\Support\Perm;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Users & roles')]
class Index extends Component
{
    use Page, WithTable;

    #[Url(except: 'users')]
    public string $tab = 'users';

    public string $role = 'buyer';

    /** The registration opened on the Awaiting approval tab. */
    public ?int $pick = null;

    /** The reason of a rejection, or the question asked before approving. */
    public string $note = '';

    protected function sortable(): array
    {
        return ['name', 'email', 'role', 'status', 'department', 'last_login_at'];
    }

    public function choose(int $id): void
    {
        $this->pick = $id;
        $this->note = '';
        $this->resetErrorBag();
    }

    public function approve(UserAccounts $accounts): void
    {
        $this->need('users', 'A');
        $u = User::findOrFail((int) $this->pick);
        if ($this->attempt(fn () => $accounts->approve($this->me(), $u), "{$u->name} can sign in now.")) {
            $this->pick = null;
        }
    }

    public function reject(UserAccounts $accounts): void
    {
        $this->need('users', 'A');
        $u = User::findOrFail((int) $this->pick);
        if ($this->attempt(fn () => $accounts->reject($this->me(), $u, $this->note), 'The registration was rejected and the person was told.')) {
            $this->pick = null;
            $this->close();
        }
    }

    public function askMore(UserAccounts $accounts): void
    {
        $this->need('users', 'A');
        $u = User::findOrFail((int) $this->pick);
        if ($this->attempt(fn () => $accounts->askMore($this->me(), $u, $this->note), 'Your question was sent by email.')) {
            $this->note = '';
            $this->close();
        }
    }

    public function togglePerm(string $module, string $ability): void
    {
        $this->need('users', 'A');
        if (! isset(Perm::ROLES[$this->role], Perm::MODULES[$module], Perm::ABILITIES[$ability])) {
            return;
        }
        if ($this->role === 'admin' && $module === 'users') {
            $this->toast('Administrators always keep full control of Users & roles, so nobody can be locked out.', 'alert');

            return;
        }
        $now = Perm::matrix()[$this->role][$module];
        $next = str_contains($now, $ability) ? str_replace($ability, '', $now) : $now.$ability;
        // Without View the other abilities mean nothing, and any ability implies View.
        if ($ability === 'V' && ! str_contains($next, 'V')) {
            $next = '';
        } elseif ($next !== '' && ! str_contains($next, 'V')) {
            $next .= 'V';
        }
        Perm::set($this->role, $module, $next);
        Audit::log('Users', 'Changed permissions of '.Perm::ROLES[$this->role].': '.Perm::MODULES[$module].' = '.(Perm::matrix()[$this->role][$module] ?: 'none'));
    }

    /**
     * Bulk bar: deactivate the selected accounts. Kept are your own account, the last administrator and everyone
     * who still owns open documents: those are closed one by one, where a colleague is named to take over.
     */
    public function disableSelected(UserAccounts $accounts): void
    {
        $this->need('users', 'E');
        $done = 0;
        $kept = 0;
        foreach (User::whereIn('id', $this->selected)->whereIn('status', ['active', 'invited'])->get() as $u) {
            try {
                $accounts->deactivate($this->me(), $u);
                $done++;
            } catch (BusinessRule) {
                $kept++;
            }
        }
        $this->selected = [];
        $this->toast($done ? "{$done} account(s) deactivated".($kept ? ". {$kept} kept: your own account, the last administrator or people with open documents." : '.') : 'No account was changed. Open a person to hand over their documents first.', $done ? 'check' : 'alert');
    }

    /** Bulk bar: send the set-password link again to selected people who have not signed in yet. */
    public function resendSelected(UserAccounts $accounts): void
    {
        $this->need('users', 'E');
        $sent = 0;
        foreach (User::whereIn('id', $this->selected)->where('status', 'invited')->get() as $u) {
            $accounts->sendInvitation($u);
            $sent++;
        }
        $this->selected = [];
        $this->toast($sent ? "Invitation sent again to {$sent} user(s)." : 'None of the selected users is waiting for an invitation.', $sent ? 'check' : 'alert');
    }

    protected function exportData(): array
    {
        $this->need('users');
        $rows = $this->picked(User::with('supplier')->where('role', '!=', 'owner'), 'id')->orderBy('name')->get()->map(fn (User $u) => [$u->name, $u->email, $u->phone, $u->roleLabel(), $u->supplier?->name, $u->department, $u->position, $u->statusLabel(), $u->two_factor ? 'On' : 'Off', $u->last_login_at?->format('Y-m-d H:i')]);

        return ['users', ['Name', 'Email', 'Phone', 'Role', 'Supplier', 'Department', 'Position', 'Status', '2-step sign-in', 'Last sign-in'], $rows];
    }

    public function render(UserAccounts $accounts)
    {
        $this->need('users');
        // The vendor owner (super admin) never appears in the customer's user list.
        $base = fn () => User::where('role', '!=', 'owner');
        $departments = $base()->whereNotNull('department')->where('department', '!=', '')->distinct()->orderBy('department')->pluck('department')->all();
        $seen = $this->facet('seen', ['week', 'month', 'older', 'never']);
        $rows = $base()->with('supplier')
            ->when($this->q !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$this->q}%")->orWhere('email', 'like', "%{$this->q}%")->orWhere('phone', 'like', "%{$this->q}%")->orWhere('department', 'like', "%{$this->q}%")))
            ->when($this->status !== '', fn ($q) => $q->where('role', $this->status))
            ->when($this->facet('st', array_keys(User::STATUSES)), fn ($q, $st) => $q->whereIn('status', $st))
            ->when($this->facet('tf', ['on', 'off']), fn ($q, $tf) => count($tf) === 1 ? $q->where('two_factor', $tf[0] === 'on') : $q)
            ->when($this->facet('dep', $departments), fn ($q, $dep) => $q->whereIn('department', $dep))
            ->when($seen, fn ($q) => $q->where(function ($w) use ($seen) {
                foreach ($seen as $s) {
                    match ($s) {
                        'week' => $w->orWhere('last_login_at', '>=', now()->subDays(7)),
                        'month' => $w->orWhereBetween('last_login_at', [now()->subDays(30), now()->subDays(7)]),
                        'older' => $w->orWhere('last_login_at', '<', now()->subDays(30)),
                        default => $w->orWhereNull('last_login_at'),
                    };
                }
            }))
            ->orderBy($this->sortCol('name'), $this->sort === '' ? 'asc' : $this->sortDir())->paginate($this->perPage());

        $by = $base()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
        $active = (int) ($by['active'] ?? 0);
        $expired = $base()->where('status', 'invited')->whereNotNull('invited_at')->where('invited_at', '<', now()->subMinutes((int) config('auth.passwords.users.expire', 60)))->count();
        $queue = $this->tab === 'approval' ? $base()->with('supplier')->where('status', 'pending')->oldest('id')->get() : collect();
        $picked = $queue->firstWhere('id', $this->pick) ?? $queue->first();
        $this->pick = $picked?->id;

        return view('livewire.users.index', [
            'rows' => $rows, 'matrix' => Perm::matrix(), 'roleCounts' => $base()->selectRaw('role, count(*) as n')->groupBy('role')->pluck('n', 'role'),
            'figures' => ['total' => (int) $by->sum(), 'active' => $active, 'invited' => (int) ($by['invited'] ?? 0), 'expired' => $expired, 'pending' => (int) ($by['pending'] ?? 0), 'disabled' => (int) ($by['disabled'] ?? 0),
                'twoFactor' => $active ? (int) round($base()->where('status', 'active')->where('two_factor', true)->count() / $active * 100) : 0],
            'departments' => $departments,
            'queue' => $queue, 'picked' => $picked, 'checks' => $picked ? $accounts->checks($picked) : [], 'approvalOn' => UserAccounts::approvalOn(),
        ]);
    }
}
