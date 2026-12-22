<?php

namespace App\Livewire\Users;

use App\Livewire\Concerns\Page;
use App\Models\Role;
use App\Services\RoleService;
use App\Support\Perm;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Roles and what each may do. Boxes are ticked on a copy; nothing changes for anyone until "Save role".
 */
#[Layout('components.layouts.app')]
#[Title('Roles & permissions')]
class Roles extends Component
{
    use Page;

    #[Url(except: '')]
    public string $role = '';

    /** The permissions of the open role as they are being edited: area => letters. */
    public array $draft = [];

    public array $n = ['name' => '', 'from' => '', 'description' => ''];

    public string $other = '';

    /** The view: every role (the system page), or the roles of one module (company, supplier, market). */
    #[\Livewire\Attributes\Locked]
    public string $scope = 'all';

    public function mount(RoleService $roles, string $scope = ''): void
    {
        $this->need('users');
        $this->scope = \App\Support\Scope::valid($scope ?: \App\Support\Scope::fromRoute());
        if (! isset($this->mine($roles)[$this->role])) {
            $this->role = $this->first($roles);
        }
        $this->draft = Perm::matrix()[$this->role];
    }

    /** @return array<string, array<string, mixed>> the roles of this view */
    private function mine(RoleService $roles): array
    {
        return collect(\App\Support\Scope::roles($this->scope, $roles->all()))->collapse()->all();
    }

    private function first(RoleService $roles): string
    {
        $mine = $this->mine($roles);
        $start = \App\Support\Perm::CUSTOM.\App\Support\CompanyRoles::id('procurement');

        return $this->scope !== 'all' && isset($mine[$start]) ? $start : (string) (array_key_first($mine) ?? 'admin');
    }

    /** Which jobs of a purchase the people of a company role can be given. */
    public function toggleStep(string $job, RoleService $roles): void
    {
        $this->need('users', 'A');
        $this->attempt(fn () => $roles->toggleStep($this->role, $job));
    }

    public function pick(string $key, RoleService $roles): void
    {
        if (isset($this->mine($roles)[$key])) {
            $this->role = $key;
            $this->draft = Perm::matrix()[$key];
        }
    }

    public function toggle(string $module, string $ability, RoleService $roles): void
    {
        $this->need('users', 'A');
        if (! isset(Perm::MODULES[$module], Perm::ABILITIES[$ability])) {
            return;
        }
        if ($this->role === 'admin' && $module === 'users') {
            $this->toast('Administrators always keep full control of Users & access, so nobody can be locked out.', 'alert');

            return;
        }
        $this->draft[$module] = RoleService::toggled((string) ($this->draft[$module] ?? ''), $ability);
    }

    public function discard(): void
    {
        $this->draft = Perm::matrix()[$this->role];
    }

    public function save(RoleService $roles): void
    {
        $this->need('users', 'A');
        $changed = 0;
        if ($this->attempt(function () use ($roles, &$changed) {
            $changed = $roles->save($this->role, $this->draft);
        })) {
            $this->draft = Perm::matrix()[$this->role];
            $this->toast($changed ? 'The role was saved. It applies to everyone with this role from now.' : 'Nothing was changed.');
        }
    }

    public function startNew(): void
    {
        $this->need('users', 'A');
        $this->n = ['name' => '', 'from' => $this->role, 'description' => ''];
        $this->open('new');
    }

    public function create(RoleService $roles): void
    {
        $this->need('users', 'A');
        $role = null;
        if ($this->attempt(function () use ($roles, &$role) {
            $role = $roles->create((string) $this->n['name'], (string) $this->n['from'], (string) $this->n['description']);
        }, 'The role was created. Tick what it may do, then give it to people.')) {
            $this->role = $role->key();
            $this->draft = Perm::matrix()[$this->role];
            $this->close();
        }
    }

    public function remove(RoleService $roles): void
    {
        $this->need('users', 'A');
        $role = str_starts_with($this->role, Perm::CUSTOM) ? Role::find((int) substr($this->role, strlen(Perm::CUSTOM))) : null;
        if (! $role) {
            $this->toast('A built-in role cannot be deleted.', 'alert');

            return;
        }
        if ($this->attempt(fn () => $roles->remove($role), 'The role was deleted.')) {
            $this->role = $this->first($roles);
            $this->draft = Perm::matrix()[$this->role];
        }
    }

    public function render(RoleService $roles)
    {
        $this->need('users');
        $all = $this->mine($roles);
        if (! isset($all[$this->role])) {
            $this->role = $this->first($roles);
            $this->draft = Perm::matrix()[$this->role];
        }
        $saved = Perm::matrix()[$this->role] ?? [];
        $model = $all[$this->role]['id'] ? Role::find($all[$this->role]['id']) : null;
        $dirty = array_keys(array_filter(Perm::MODULES, fn ($l, $m) => ($this->draft[$m] ?? '') !== ($saved[$m] ?? ''), ARRAY_FILTER_USE_BOTH));

        return view('livewire.users.roles', [
            'all' => $all, 'groups' => \App\Support\Scope::roles($this->scope, $roles->all()), 'current' => $all[$this->role], 'model' => $model,
            'positions' => $model && $model->base === 'buyer' ? \App\Models\Position::where('role_id', $model->id)->orderBy('name')->pluck('name')->all() : [], 'saved' => $saved, 'dirty' => $dirty, 'warnings' => $dirty ? $roles->warnings($this->role, $this->draft) : [],
            'may' => $this->me()->allowed('users', 'A'),
            'pages' => count(\App\Support\Handbook::for(new \App\Models\User(['role' => $all[$this->role]['base'], 'role_id' => $all[$this->role]['id'], 'status' => 'active']))['pages']),
            'history' => $this->modal === 'history' ? $roles->history($this->role) : collect(),
            'diff' => $this->modal === 'compare' && isset($all[$this->other]) ? $roles->compare($this->role, $this->other) : null,
        ]);
    }
}
