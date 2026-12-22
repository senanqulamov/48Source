<?php

namespace App\Livewire\Users;

use App\Livewire\Concerns\Page;
use App\Models\Store;
use App\Models\Supplier;
use App\Models\User;
use App\Services\RoleService;
use App\Services\UserAccounts;
use App\Support\Scope;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Adds a user inside a module, in three steps: the account, the place (the supplier or the store), the role.
 * Suppliers add their users here from the Suppliers module, sellers and store staff from Market.
 * Company people are added in Workforce, and nobody is added as an administrator.
 */
#[Layout('components.layouts.app')]
#[Title('Add user')]
class Create extends Component
{
    use Page;

    #[Locked]
    public string $scope = 'supplier';

    public int $step = 1;

    public array $f = ['name' => '', 'email' => '', 'phone' => '', 'locale' => 'en', 'role' => '', 'supplier_id' => '', 'store_id' => '', 'send' => true, 'note' => ''];

    /** What each role is for, in one line under its name. */
    public const ROLE_HINTS = [
        'supplier' => 'Quotations, orders and invoices of one supplier company.',
        'supplier_worker' => 'Field tasks of one supplier company.',
        'seller' => 'A store on the marketplace: products, stock and orders.',
        'market_worker' => 'Works in a store: picks and hands over marketplace orders.',
    ];

    public function mount(string $scope = '', ?int $supplier = null)
    {
        $this->need('users', 'C');
        $this->scope = Scope::valid($scope ?: Scope::fromRoute());
        // An employee is added in Workforce; the system page adds nobody.
        if ($this->scope === 'company') {
            return $this->redirectRoute('hcm.create', navigate: true);
        }
        if ($this->scope === 'all') {
            return $this->redirectRoute('users.index', navigate: true);
        }
        $this->f['locale'] = $this->me()->locale ?: 'en';
        $this->f['role'] = (string) array_key_first($this->roles());
        $from = $supplier ?? (int) request()->query('supplier');
        if ($this->scope === 'supplier' && $from && Supplier::whereKey($from)->exists()) {
            $this->f['supplier_id'] = (string) $from;
        }

        return null;
    }

    /** @return array<string, array<string, mixed>> the roles of this module */
    private function roles(): array
    {
        return collect(Scope::roles($this->scope, app(RoleService::class)->all()))->collapse()->all();
    }

    private function rules(int $step): array
    {
        return [
            1 => ['f.name' => 'required|string|min:2|max:120', 'f.email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')], 'f.phone' => 'nullable|string|max:40', 'f.locale' => 'required|in:en,az,ru'],
            2 => $this->scope === 'supplier' ? ['f.supplier_id' => 'required|exists:suppliers,id'] : ['f.store_id' => 'required|exists:stores,id'],
            3 => ['f.role' => ['required', Rule::in(array_keys($this->roles()))], 'f.note' => 'nullable|string|max:500'],
        ][$step];
    }

    private function check(int $step): void
    {
        $this->f['email'] = mb_strtolower(trim((string) $this->f['email']));
        $this->validate($this->rules($step), ['f.supplier_id.required' => 'Choose the supplier company this person belongs to.', 'f.store_id.required' => 'Choose the store this person works in.', 'f.email.unique' => 'Another account already uses this email.'],
            ['f.name' => 'name', 'f.email' => 'email', 'f.phone' => 'phone', 'f.role' => 'role', 'f.supplier_id' => 'supplier', 'f.store_id' => 'store', 'f.note' => 'welcome note']);
    }

    /** Go to a step. Going forward checks every step before it. */
    public function go(int $to): void
    {
        $to = max(1, min(3, $to));
        for ($s = 1; $s < $to; $s++) {
            $this->step = $s;
            $this->check($s);
        }
        $this->step = $to;
    }

    public function save(UserAccounts $accounts)
    {
        $this->need('users', 'C');
        foreach ([1, 2, 3] as $s) {
            $this->step = $s;
            $this->check($s);
        }
        $role = $this->roles()[$this->f['role']];
        $user = null;
        $ok = $this->attempt(function () use ($accounts, $role, &$user) {
            $user = $accounts->invite($this->me(), ['name' => $this->f['name'], 'email' => $this->f['email'], 'phone' => $this->f['phone'], 'locale' => $this->f['locale'], 'role' => $role['base'], 'role_id' => $role['id'],
                'supplier_id' => (int) $this->f['supplier_id'] ?: null, 'store_id' => (int) $this->f['store_id'] ?: null, 'note' => $this->f['note'], 'send' => (bool) $this->f['send']]);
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
        $roles = $this->roles();
        $role = $roles[$this->f['role']] ?? null;

        return view('livewire.users.create', [
            'roles' => array_map(fn ($r) => $r['name'], $roles), 'hints' => array_map(fn ($r) => $r['custom'] ? $r['note'] : (self::ROLE_HINTS[$r['key']] ?? ''), $roles), 'taken' => $taken,
            'pages' => $role ? count(\App\Support\Handbook::for(new User(['role' => $role['base'], 'role_id' => $role['id'], 'status' => 'active']))['pages']) : 0,
            'suppliers' => $this->scope === 'supplier' ? Supplier::orderBy('name')->pluck('name', 'id') : collect(),
            'stores' => $this->scope === 'market' ? Store::with('market:id,name')->orderBy('name')->get()->mapWithKeys(fn ($s) => [$s->id => $s->name]) : collect(),
            'days' => UserAccounts::inviteDays(),
        ])->title($this->scope === 'supplier' ? 'Add supplier user' : 'Add seller or store staff');
    }
}
