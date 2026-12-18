<?php

namespace App\Livewire\Users;

use App\Livewire\Concerns\Page;
use App\Models\Employee;
use App\Models\Supplier;
use App\Models\User;
use App\Services\UserAccounts;
use App\Support\Perm;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Add a person in three parts on one page: who they are, what they may do, and how they are invited. */
#[Layout('components.layouts.app')]
#[Title('Add user')]
class Create extends Component
{
    use Page;

    public array $f = ['name' => '', 'email' => '', 'phone' => '', 'locale' => 'en', 'department' => '', 'position' => '', 'manager_id' => '', 'employee' => true,
        'role' => 'buyer', 'supplier_id' => '', 'limit' => '', 'send' => true, 'note' => ''];

    /** What each role is for, in one line under its name. */
    public const ROLE_HINTS = [
        'admin' => 'Everything, including users and settings.',
        'buyer' => 'Requisitions, requests for quotation, orders and invoices.',
        'supplier' => 'Quotations, orders and invoices of one supplier company.',
        'seller' => 'A store on the marketplace: products, stock and orders.',
        'market_worker' => 'Picks and hands over marketplace orders.',
        'supplier_worker' => 'Field tasks of one supplier company.',
    ];

    public function mount(): void
    {
        $this->need('users', 'C');
        $this->f['locale'] = $this->me()->locale ?: 'en';
    }

    public function updatedFRole(): void
    {
        $this->resetErrorBag();
    }

    /** The built-in role behind the chosen one, and the id of the role of your own when it is one. */
    private function chosen(): array
    {
        $r = app(\App\Services\RoleService::class)->all()[$this->f['role']] ?? null;

        return [$r['base'] ?? 'buyer', $r['id'] ?? null];
    }

    private function supplierRole(): bool
    {
        return in_array($this->chosen()[0], ['supplier', 'supplier_worker'], true);
    }

    private function checked(): array
    {
        $this->f['email'] = mb_strtolower(trim((string) $this->f['email']));

        return $this->validate([
            'f.name' => 'required|string|min:2|max:120',
            'f.email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')],
            'f.phone' => 'nullable|string|max:40',
            'f.locale' => 'required|in:en,az,ru',
            'f.department' => 'nullable|string|max:80',
            'f.position' => 'nullable|string|max:120',
            'f.manager_id' => 'nullable|exists:users,id',
            'f.role' => ['required', Rule::in(array_keys(app(\App\Services\RoleService::class)->all()))],
            'f.supplier_id' => [$this->supplierRole() ? 'required' : 'nullable', 'exists:suppliers,id'],
            'f.limit' => ['nullable', 'regex:/^[\d\s,.]+$/'],
            'f.note' => 'nullable|string|max:500',
        ], ['f.supplier_id.required' => 'Choose the supplier company this person belongs to.', 'f.email.unique' => 'Another account already uses this email.', 'f.limit.regex' => 'Write the limit as a number.'],
            ['f.name' => 'name', 'f.email' => 'email', 'f.phone' => 'phone', 'f.role' => 'role', 'f.supplier_id' => 'supplier', 'f.limit' => 'approval limit', 'f.note' => 'welcome note'])['f'];
    }

    public function save(UserAccounts $accounts)
    {
        $this->need('users', 'C');
        $d = $this->checked();
        [$base, $roleId] = $this->chosen();
        if ($base === 'admin') {
            $this->need('users', 'A');
        }
        $d['role'] = $base;
        $d['role_id'] = $roleId;
        $user = null;
        $ok = $this->attempt(function () use ($accounts, $d, &$user) {
            $user = $accounts->invite($this->me(), ['supplier_id' => (int) ($d['supplier_id'] ?? 0) ?: null, 'manager_id' => (int) ($d['manager_id'] ?? 0) ?: null, 'employee' => (bool) $this->f['employee'], 'send' => (bool) $this->f['send']] + $d);
        });
        if (! $ok) {
            return null;
        }
        session()->flash('toast', $this->f['send'] ? "Invitation sent to {$user->email}." : "{$user->name} was added. No invitation was sent yet.");

        return $this->redirectRoute('users.show', ['user' => $user->id], navigate: true);
    }

    public function render()
    {
        $this->need('users', 'C');
        $email = mb_strtolower(trim((string) $this->f['email']));
        $taken = $email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) ? User::where('email', $email)->exists() : null;
        [$base, $roleId] = $this->chosen();
        $pages = count(\App\Support\Handbook::for(new User(['role' => $base, 'role_id' => $roleId, 'status' => 'active']))['pages']);
        $all = app(\App\Services\RoleService::class)->all();

        return view('livewire.users.create', [
            'roles' => array_map(fn ($r) => $r['name'], $all), 'hints' => self::ROLE_HINTS + array_map(fn ($r) => $r['note'], array_filter($all, fn ($r) => $r['custom'])), 'supplierRole' => $this->supplierRole(), 'taken' => $taken, 'pages' => $pages,
            'suppliers' => $this->supplierRole() ? Supplier::orderBy('name')->pluck('name', 'id') : collect(),
            'managers' => User::whereIn('role', ['admin', 'buyer'])->where('status', 'active')->orderBy('name')->pluck('name', 'id'),
            'departments' => Employee::query()->whereNotNull('department')->distinct()->orderBy('department')->pluck('department')->merge(User::whereNotNull('department')->distinct()->pluck('department'))->filter()->unique()->sort()->values(),
            'days' => UserAccounts::inviteDays(),
            'steps' => [trim((string) $this->f['name']) !== '' && $taken === false, ! $this->supplierRole() || $this->f['supplier_id'] !== '', true],
        ]);
    }
}
