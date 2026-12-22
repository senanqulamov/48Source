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
#[Title('Users & access')]
class Index extends Component
{
    use Page, WithTable;

    #[Url(except: 'users')]
    public string $tab = 'users';

    /** The view: every account (the system page), the users of suppliers, or sellers and store staff. */
    #[\Livewire\Attributes\Locked]
    public string $scope = 'all';

    /** The registration opened on the Awaiting approval tab. */
    public ?int $pick = null;

    /** The reason of a rejection, or the question asked before approving. */
    public string $note = '';

    protected function sortable(): array
    {
        return ['name', 'email', 'role', 'status', 'department', 'last_login_at'];
    }

    public function mount(string $scope = ''): void
    {
        $this->scope = \App\Support\Scope::valid($scope ?: \App\Support\Scope::fromRoute());
        // Company people are a page of Workforce.
        if ($this->scope === 'company') {
            $this->redirectRoute('hcm.people', navigate: true);
        }
        // The roles moved to a page of their own.
        if ($this->tab === 'roles') {
            $this->redirect(\App\Support\Scope::route($this->scope, 'roles'), navigate: true);
        }
        // Older links chose the role with "status"; the role is a filter like the others now.
        if ($this->status !== '') {
            $this->f['role'] = [$this->status];
            $this->status = '';
        }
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
        $rows = $this->picked(User::with(['supplier', 'customRole'])->where('role', '!=', 'owner')->when(\App\Support\Scope::kinds($this->scope), fn ($q, $k) => $q->whereIn('role', $k)), 'id')->orderBy('name')->get()->map(fn (User $u) => [$u->name, $u->email, $u->phone, $u->roleLabel(), $u->supplier?->name, $u->department, $u->position, $u->statusLabel(), $u->two_factor ? 'On' : 'Off', $u->last_login_at?->format('Y-m-d H:i')]);

        return ['users', ['Name', 'Email', 'Phone', 'Role', 'Supplier', 'Department', 'Position', 'Status', '2-step sign-in', 'Last sign-in'], $rows];
    }

    public function render(UserAccounts $accounts)
    {
        $this->need('users');
        // The vendor owner (super admin) never appears in the customer's user list.
        $kinds = \App\Support\Scope::kinds($this->scope);
        $base = fn () => User::where('role', '!=', 'owner')->when($kinds, fn ($q) => $q->whereIn('role', $kinds));
        $departments = $base()->whereNotNull('department')->where('department', '!=', '')->distinct()->orderBy('department')->pluck('department')->all();
        $seen = $this->facet('seen', ['week', 'month', 'older', 'never']);
        $rows = $base()->with(['supplier', 'customRole', 'store.market', 'employee.unit.company'])
            ->when($this->q !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$this->q}%")->orWhere('email', 'like', "%{$this->q}%")->orWhere('phone', 'like', "%{$this->q}%")->orWhere('department', 'like', "%{$this->q}%")))
            ->when($this->facet('role', array_keys(Perm::matrix())), fn ($q, $keys) => $q->where(function ($w) use ($keys) {
                $own = array_map(fn ($k) => (int) substr($k, strlen(Perm::CUSTOM)), array_filter($keys, fn ($k) => str_starts_with($k, Perm::CUSTOM)));
                $w->where(fn ($b) => $b->whereIn('role', array_filter($keys, fn ($k) => ! str_starts_with($k, Perm::CUSTOM)))->whereNull('role_id'))->when($own, fn ($x) => $x->orWhereIn('role_id', $own));
            }))
            ->when($this->facet('st', array_merge(array_keys(User::STATUSES), ['locked'])), fn ($q, $st) => $q->where(fn ($w) => $w->whereIn('status', array_diff($st, ['locked']))
                ->when(in_array('locked', $st, true), fn ($x) => $x->orWhere(fn ($l) => $l->where('status', 'active')->where('locked_until', '>', now())))))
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
            'rows' => $rows, 'roles' => collect(\App\Support\Scope::roles($this->scope, app(\App\Services\RoleService::class)->all()))->collapse()->all(),
            'counts' => $this->scope === 'all' ? User::where('role', '!=', 'owner')->selectRaw('role, count(*) as n')->groupBy('role')->pluck('n', 'role') : collect(),
            'figures' => ['total' => (int) $by->sum(), 'active' => $active, 'invited' => (int) ($by['invited'] ?? 0), 'expired' => $expired, 'pending' => (int) ($by['pending'] ?? 0), 'disabled' => (int) ($by['disabled'] ?? 0),
                'twoFactor' => $active ? (int) round($base()->where('status', 'active')->where('two_factor', true)->count() / $active * 100) : 0],
            'departments' => $departments,
            'queue' => $queue, 'picked' => $picked, 'checks' => $picked ? $accounts->checks($picked) : [], 'approvalOn' => UserAccounts::approvalOn(),
        ])->title(['all' => 'Users & roles', 'supplier' => 'Supplier users', 'market' => 'Sellers & store staff'][$this->scope] ?? 'Users & roles');
    }
}
