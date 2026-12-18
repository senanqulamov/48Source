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

    #[Url(except: 'buyer')]
    public string $role = 'buyer';

    /** The permissions of the open role as they are being edited: area => letters. */
    public array $draft = [];

    public array $n = ['name' => '', 'from' => 'buyer', 'description' => ''];

    public string $other = '';

    public function mount(RoleService $roles): void
    {
        $this->need('users');
        if (! isset($roles->all()[$this->role])) {
            $this->role = 'buyer';
        }
        $this->draft = Perm::matrix()[$this->role];
    }

    public function pick(string $key, RoleService $roles): void
    {
        if (isset($roles->all()[$key])) {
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
            $this->role = 'buyer';
            $this->draft = Perm::matrix()['buyer'];
        }
    }

    public function render(RoleService $roles)
    {
        $this->need('users');
        $all = $roles->all();
        $saved = Perm::matrix()[$this->role] ?? [];
        $dirty = array_keys(array_filter(Perm::MODULES, fn ($l, $m) => ($this->draft[$m] ?? '') !== ($saved[$m] ?? ''), ARRAY_FILTER_USE_BOTH));

        return view('livewire.users.roles', [
            'all' => $all, 'current' => $all[$this->role], 'saved' => $saved, 'dirty' => $dirty, 'warnings' => $dirty ? $roles->warnings($this->role, $this->draft) : [],
            'may' => $this->me()->allowed('users', 'A'),
            'pages' => count(\App\Support\Handbook::for(new \App\Models\User(['role' => $all[$this->role]['base'], 'role_id' => $all[$this->role]['id'], 'status' => 'active']))['pages']),
            'history' => $this->modal === 'history' ? $roles->history($this->role) : collect(),
            'diff' => $this->modal === 'compare' && isset($all[$this->other]) ? $roles->compare($this->role, $this->other) : null,
        ]);
    }
}
