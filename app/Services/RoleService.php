<?php

namespace App\Services;

use App\Exceptions\BusinessRule;
use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\RolePermission;
use App\Models\User;
use App\Models\UserPermission;
use App\Support\Audit;
use App\Support\Perm;
use Illuminate\Support\Facades\DB;

/** Roles of your own, the permissions of every role, and the exceptions of one person. Every change is logged. */
final class RoleService
{
    /**
     * Every role with its people: the six built-in ones, then your own.
     *
     * @return array<string, array{key:string,name:string,base:string,custom:bool,note:string,people:int,id:?int}>
     */
    public function all(): array
    {
        $builtIn = User::whereNull('role_id')->where('role', '!=', 'owner')->selectRaw('role, count(*) as n')->groupBy('role')->pluck('n', 'role');
        $own = User::whereNotNull('role_id')->selectRaw('role_id, count(*) as n')->groupBy('role_id')->pluck('n', 'role_id');
        $out = [];
        foreach (Perm::ROLES as $key => $name) {
            $out[$key] = ['key' => $key, 'name' => $name, 'base' => $key, 'custom' => false, 'note' => '', 'people' => (int) ($builtIn[$key] ?? 0), 'id' => null];
        }
        foreach (Role::orderBy('name')->get() as $r) {
            $out[$r->key()] = ['key' => $r->key(), 'name' => $r->name, 'base' => $r->base, 'custom' => true, 'note' => (string) $r->description, 'people' => (int) ($own[$r->id] ?? 0), 'id' => $r->id];
        }

        return $out;
    }

    /** A new role that starts as a copy of another one. */
    public function create(string $name, string $from, ?string $description = null): Role
    {
        $name = trim($name);
        $matrix = Perm::matrix();
        if (! isset($matrix[$from])) {
            throw new BusinessRule('Choose the role to copy from.');
        }
        if (mb_strlen($name) < 2 || mb_strlen($name) > 60) {
            throw new BusinessRule('Give the role a name of 2 to 60 letters.');
        }
        if (Role::where('name', $name)->exists() || in_array(mb_strtolower($name), array_merge(array_map('mb_strtolower', Perm::ROLES), array_keys(Perm::ROLES)), true)) {
            throw new BusinessRule('Another role already has this name.');
        }
        $base = str_starts_with($from, Perm::CUSTOM) ? (string) Role::whereKey((int) substr($from, strlen(Perm::CUSTOM)))->value('base') : $from;

        return DB::transaction(function () use ($name, $base, $from, $matrix, $description) {
            $role = Role::create(['name' => $name, 'base' => $base, 'description' => trim((string) $description) ?: null,
                'steps' => str_starts_with($from, Perm::CUSTOM) ? Role::whereKey((int) substr($from, strlen(Perm::CUSTOM)))->first()?->steps : null]);
            foreach ($matrix[$from] as $module => $abilities) {
                RolePermission::create(['role' => $role->key(), 'module' => $module, 'abilities' => $abilities]);
            }
            Perm::flush();
            Audit::log('Users', 'Created the role '.$name.' as a copy of '.Perm::label($from));

            return $role;
        });
    }

    /** Switches one job of a purchase on or off for a company role. */
    public function toggleStep(string $key, string $job): void
    {
        $role = str_starts_with($key, Perm::CUSTOM) ? Role::find((int) substr($key, strlen(Perm::CUSTOM))) : null;
        if (! $role || $role->base !== 'buyer' || ! isset(\App\Support\CompanyRoles::JOBS[$job])) {
            throw new BusinessRule('Only a company role can be given the steps of a purchase.');
        }
        $steps = (array) $role->steps;
        $role->update(['steps' => array_values(in_array($job, $steps, true) ? array_diff($steps, [$job]) : array_merge($steps, [$job]))]);
        Audit::log('Users', 'Changed the steps of '.$role->name.': '.(implode(', ', array_map(fn ($s) => \App\Support\CompanyRoles::JOBS[$s] ?? $s, (array) $role->steps)) ?: 'none'));
    }

    public function remove(Role $role): void
    {
        if ($role->code) {
            throw new BusinessRule('This role comes with the system and cannot be deleted. Its permissions and steps can be changed.');
        }
        if ($role->users()->exists()) {
            throw new BusinessRule('People still have this role. Give them another role first.');
        }
        if (\App\Models\Position::where('role_id', $role->id)->exists()) {
            throw new BusinessRule('Positions still give this role. Choose another role for them first.');
        }
        DB::transaction(function () use ($role) {
            RolePermission::where('role', $role->key())->delete();
            $name = $role->name;
            $role->delete();
            Perm::flush();
            Audit::log('Users', 'Deleted the role '.$name);
        });
    }

    /** One permission switched in a set that is not saved yet; View comes and goes with the others. */
    public static function toggled(string $abilities, string $ability): string
    {
        $next = str_contains($abilities, $ability) ? str_replace($ability, '', $abilities) : $abilities.$ability;
        // Without View the other permissions mean nothing, and any permission implies View.
        if ($ability === 'V' && ! str_contains($next, 'V')) {
            return '';
        }
        if ($next !== '' && ! str_contains($next, 'V')) {
            $next .= 'V';
        }

        return implode('', array_filter(array_keys(Perm::ABILITIES), fn ($a) => str_contains($next, $a)));
    }

    /**
     * What a set of permissions would open that calls for a second look, compared with what is saved.
     *
     * @return array<int, string>
     */
    public function warnings(string $key, array $draft): array
    {
        $saved = Perm::matrix()[$key] ?? [];
        $base = $this->all()[$key]['base'] ?? $key;
        $out = [];
        foreach ($draft as $module => $abilities) {
            $was = $saved[$module] ?? '';
            if (str_contains($abilities, 'C') && str_contains($abilities, 'A') && ! (str_contains($was, 'C') && str_contains($was, 'A')) && in_array($module, ['orders', 'invoices', 'contracts', 'requisitions'], true)) {
                $out[] = Perm::MODULES[$module].': one person could create a document and approve it.';
            }
            if ($module === 'users' && $base !== 'admin' && preg_match('~[EA]~', $abilities) && ! preg_match('~[EA]~', $was)) {
                $out[] = 'This role could change roles and permissions, its own included.';
            }
        }

        return $out;
    }

    /** Saves a whole set of permissions for a role and logs what changed, area by area. */
    public function save(string $key, array $draft): int
    {
        $roles = $this->all();
        if (! isset($roles[$key])) {
            throw new BusinessRule('This role does not exist any more.');
        }
        $saved = Perm::matrix()[$key];
        $changed = 0;
        foreach (Perm::MODULES as $module => $label) {
            $next = implode('', array_filter(array_keys(Perm::ABILITIES), fn ($a) => str_contains((string) ($draft[$module] ?? ''), $a)));
            // Administrators always keep full control of users, so nobody can be locked out.
            if ($roles[$key]['base'] === 'admin' && ! $roles[$key]['custom'] && $module === 'users') {
                $next = implode('', array_keys(Perm::ABILITIES));
            }
            if ($next === $saved[$module]) {
                continue;
            }
            Perm::set($key, $module, $next);
            Audit::log('Users', 'Changed permissions of '.$roles[$key]['name'].': '.$label.' = '.($this->words($next) ?: 'none'));
            $changed++;
        }

        return $changed;
    }

    /** "View, Create, Edit" for "VCE". */
    public function words(string $abilities): string
    {
        return implode(', ', $this->list($abilities));
    }

    /**
     * The names of the permissions in a set, one by one, so a page can show each in the reader's language.
     *
     * @return array<int, string>
     */
    public function list(string $abilities): array
    {
        return array_values(array_map(fn ($a) => Perm::ABILITIES[$a], array_filter(array_keys(Perm::ABILITIES), fn ($a) => str_contains($abilities, $a))));
    }

    /**
     * Where two roles differ.
     *
     * @return array<int, array{area:string,a:array<int,string>,b:array<int,string>}>
     */
    public function compare(string $a, string $b): array
    {
        $m = Perm::matrix();
        $out = [];
        foreach (Perm::MODULES as $module => $label) {
            if (($m[$a][$module] ?? '') !== ($m[$b][$module] ?? '')) {
                $out[] = ['area' => $label, 'a' => $this->list($m[$a][$module] ?? ''), 'b' => $this->list($m[$b][$module] ?? '')];
            }
        }

        return $out;
    }

    public function history(string $key)
    {
        $name = $this->all()[$key]['name'] ?? $key;

        return ActivityLog::where('area', 'Users')->where(fn ($q) => $q->where('action', 'like', 'Changed permissions of '.$name.':%')->orWhere('action', 'like', 'Created the role '.$name.' %'))->latest('created_at')->limit(60)->get();
    }

    /** Gives one person a permission on top of the role, or takes one away, with a reason and an end date. */
    public function except(User $by, User $u, string $module, string $ability, bool $granted, string $reason, ?string $until): UserPermission
    {
        if (! isset(Perm::MODULES[$module], Perm::ABILITIES[$ability])) {
            throw new BusinessRule('Choose the area and the permission.');
        }
        if ($u->id === $by->id) {
            throw new BusinessRule('You cannot change your own permissions.');
        }
        if (mb_strlen(trim($reason)) < 5) {
            throw new BusinessRule('Say in a few words why this person is an exception.');
        }
        if ($until !== null && $until !== '' && $until < today()->toDateString()) {
            throw new BusinessRule('The end date cannot be in the past.');
        }
        $has = str_contains(Perm::matrix()[Perm::keyOf($u)][$module] ?? '', $ability);
        if ($has === $granted) {
            throw new BusinessRule($granted ? 'The role already gives this permission.' : 'The role does not give this permission, so there is nothing to take away.');
        }
        $row = UserPermission::updateOrCreate(['user_id' => $u->id, 'module' => $module, 'ability' => $ability], ['granted' => $granted, 'reason' => mb_substr(trim($reason), 0, 200), 'until' => $until ?: null, 'created_by' => $by->id]);
        Perm::flush();
        Audit::log('Users', ($granted ? 'Gave' : 'Took away').' a permission: '.Perm::MODULES[$module].' '.Perm::ABILITIES[$ability].' ('.mb_substr(trim($reason), 0, 80).')', $u);

        return $row;
    }

    public function dropException(User $u, int $id): void
    {
        $row = UserPermission::where('user_id', $u->id)->findOrFail($id);
        Audit::log('Users', 'Removed an exception: '.(Perm::MODULES[$row->module] ?? $row->module).' '.(Perm::ABILITIES[$row->ability] ?? $row->ability), $u);
        $row->delete();
        Perm::flush();
    }
}
