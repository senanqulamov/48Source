<?php

namespace App\Support;

use App\Models\RolePermission;
use App\Models\User;

/**
 * Role permissions. Each role holds a set of abilities per module:
 * V view, C create, E edit, A approve, X export, D delete. Administrators edit the table in
 * Users & access; every page and action checks it.
 *
 * Next to the six built-in roles there are roles of your own (App\Models\Role). Such a role behaves as the built-in
 * role it is based on (menu, workspace) and has its own permissions, kept under "custom:{id}". One person can also
 * hold exceptions (App\Models\UserPermission): a permission given on top of the role, or taken away from it.
 */
final class Perm
{
    public const ROLES = [
        'admin' => 'Administrator',
        'buyer' => 'Company user',
        'supplier' => 'Supplier',
        'seller' => 'Seller',
        'market_worker' => 'Market worker',
        'supplier_worker' => 'Supplier field worker',
    ];

    public const MODULES = [
        'rfqs' => 'RFQs',
        'quotes' => 'Quotations',
        'orders' => 'Purchase orders',
        'suppliers' => 'Suppliers',
        'catalog' => 'Products & markets',
        'field' => 'Field assessments',
        'reports' => 'Reports',
        'users' => 'Users & access',
        'system' => 'System settings',
        'requisitions' => 'Requisitions',
        'contracts' => 'Contracts',
        'invoices' => 'Invoices & receipts',
        'marketplace' => 'Marketplace orders',
        'spend' => 'Spend & savings',
        'buying' => 'Guided buying',
        'network' => 'Business network',
    ];

    public const ABILITIES = ['V' => 'View', 'C' => 'Create', 'E' => 'Edit', 'A' => 'Approve', 'X' => 'Export', 'D' => 'Delete'];

    /** How the permissions of a role of your own are named: custom:{id}. */
    public const CUSTOM = 'custom:';

    public const DEFAULTS = [
        'admin' => ['rfqs' => 'VCEA', 'quotes' => 'VCEA', 'orders' => 'VCEA', 'suppliers' => 'VCEA', 'catalog' => 'VCEA', 'field' => 'VCEA', 'reports' => 'VCEA', 'users' => 'VCEA', 'system' => 'VCEA', 'requisitions' => 'VCEA', 'contracts' => 'VCEA', 'invoices' => 'VCEA', 'marketplace' => 'VCEA', 'spend' => 'VCEA', 'buying' => 'VCEA', 'network' => 'VCEA'],
        'buyer' => ['rfqs' => 'VCE', 'quotes' => 'VA', 'orders' => 'VCE', 'suppliers' => 'VE', 'catalog' => 'V', 'field' => 'VA', 'reports' => 'V', 'requisitions' => 'VCEA', 'contracts' => 'VCE', 'invoices' => 'VCEA', 'marketplace' => 'VCE', 'spend' => 'V', 'buying' => 'VCE', 'network' => 'VE'],
        'supplier' => ['rfqs' => 'V', 'quotes' => 'VCE', 'orders' => 'VE', 'catalog' => 'VCE', 'field' => 'VCE', 'contracts' => 'VE', 'invoices' => 'VC', 'marketplace' => 'VCEA'],
        'seller' => ['catalog' => 'VCE', 'reports' => 'V', 'marketplace' => 'VCEA'],
        'market_worker' => ['catalog' => 'V', 'marketplace' => 'VE'],
        'supplier_worker' => ['rfqs' => 'V', 'quotes' => 'V', 'field' => 'VCE'],
    ];

    /** @var array<string, array<string, string>>|null */
    private static ?array $cache = null;

    /** @var array<int, array<string, array<string, bool>>> exceptions in force, by user */
    private static array $own = [];

    /** A built-in role as it is when nothing was changed: who may view may export, who may edit may delete. */
    public static function defaults(string $role, string $module): string
    {
        $a = self::DEFAULTS[$role][$module] ?? '';

        return $a.(str_contains($a, 'V') ? 'X' : '').(str_contains($a, 'E') ? 'D' : '');
    }

    /** @return array<string, array<string, string>> role (built-in key or custom:{id}) => module => abilities */
    public static function matrix(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }
        $m = [];
        foreach (array_keys(self::ROLES) as $role) {
            foreach (array_keys(self::MODULES) as $module) {
                $m[$role][$module] = self::defaults($role, $module);
            }
        }
        // A role of your own starts from the role it is based on; what was saved for it comes on top.
        foreach (\App\Models\Role::all() as $custom) {
            $m[$custom->key()] = $m[$custom->base] ?? array_fill_keys(array_keys(self::MODULES), '');
        }
        foreach (RolePermission::all() as $row) {
            if (isset($m[$row->role][$row->module])) {
                $m[$row->role][$row->module] = $row->abilities;
            }
        }

        return self::$cache = $m;
    }

    /** Under which name the permissions of this person's role are kept. */
    public static function keyOf(User $user): string
    {
        // Read from the raw attributes: a model made in memory, or loaded with only some columns, has no role_id.
        $id = (int) ($user->getAttributes()['role_id'] ?? 0);

        return $id && isset(self::matrix()[self::CUSTOM.$id]) ? self::CUSTOM.$id : (string) $user->role;
    }

    /** The name of a role, built-in or your own. */
    public static function label(string $key): string
    {
        if (str_starts_with($key, self::CUSTOM)) {
            return (string) (\App\Models\Role::whereKey((int) substr($key, strlen(self::CUSTOM)))->value('name') ?? $key);
        }

        return self::ROLES[$key] ?? $key;
    }

    /** @return array<string, array<string, bool>> module => ability => given (true) or taken away (false) */
    public static function exceptions(User $user): array
    {
        if (! $user->exists) {
            return [];
        }

        return self::$own[$user->id] ??= \App\Models\UserPermission::where('user_id', $user->id)->get()->filter->inForce()
            ->reduce(function (array $c, $p) {
                $c[$p->module][$p->ability] = $p->granted;

                return $c;
            }, []);
    }

    /** What one person may do in each area: the role, with the exceptions of the person on top. */
    public static function effective(User $user): array
    {
        $row = self::matrix()[self::keyOf($user)] ?? [];
        foreach (self::exceptions($user) as $module => $set) {
            foreach ($set as $ability => $granted) {
                $now = $row[$module] ?? '';
                $row[$module] = $granted ? (str_contains($now, $ability) ? $now : $now.$ability) : str_replace($ability, '', $now);
            }
        }

        return $row;
    }

    public static function allows(?User $user, string $module, string $ability = 'V'): bool
    {
        if (! $user || $user->status !== 'active') {
            return false;
        }
        if ($user->role === 'owner') {
            return true;
        }
        // The owner of the organisation controls who may do what, whatever their own role is.
        if ($module === 'users' && $user->ownsOrganisation()) {
            return true;
        }
        $own = self::exceptions($user)[$module][$ability] ?? null;

        return $own ?? str_contains(self::matrix()[self::keyOf($user)][$module] ?? '', $ability);
    }

    public static function set(string $role, string $module, string $abilities): void
    {
        $clean = implode('', array_filter(array_keys(self::ABILITIES), fn ($a) => str_contains($abilities, $a)));
        RolePermission::updateOrCreate(['role' => $role, 'module' => $module], ['abilities' => $clean]);
        self::flush();
    }

    public static function flush(): void
    {
        self::$cache = null;
        self::$own = [];
        CompanyRoles::flush();
    }
}
