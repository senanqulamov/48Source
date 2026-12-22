<?php

namespace App\Support;

use App\Models\User;

/**
 * Where people are managed. The accounts are one table; the pages are four views of it:
 * company people in Workforce, the users of suppliers in Suppliers, sellers and store staff in Market,
 * and one page for the administrator that shows them all.
 */
final class Scope
{
    public const KINDS = ['company' => ['buyer', 'admin'], 'supplier' => ['supplier', 'supplier_worker'], 'market' => ['seller', 'market_worker']];

    public const MODULE = ['company' => 'Workforce', 'supplier' => 'Suppliers', 'market' => 'Market', 'all' => 'System'];

    private const ROUTES = [
        'all' => ['index' => 'users.index', 'roles' => 'users.roles', 'signins' => 'users.signins', 'security' => 'users.security'],
        'company' => ['index' => 'hcm.people', 'roles' => 'hcm.roles', 'signins' => 'hcm.signins', 'create' => 'hcm.create'],
        'supplier' => ['home' => 'suppliers.index', 'index' => 'suppliers.users', 'roles' => 'suppliers.roles', 'signins' => 'suppliers.signins', 'create' => 'suppliers.users.create'],
        'market' => ['home' => 'markets.index', 'index' => 'markets.users', 'roles' => 'markets.roles', 'signins' => 'markets.signins', 'create' => 'markets.users.create'],
    ];

    /** The view a page is opened in, read from its address: /workforce/..., /suppliers/..., /markets/..., or the system page. */
    public static function fromRoute(): string
    {
        $name = (string) request()->route()?->getName();

        return match (true) {
            str_starts_with($name, 'hcm.') => 'company',
            str_starts_with($name, 'suppliers.') => 'supplier',
            str_starts_with($name, 'markets.') => 'market',
            default => 'all',
        };
    }

    public static function valid(string $scope): string
    {
        return isset(self::MODULE[$scope]) ? $scope : 'all';
    }

    /** @return array<int, string>|null the account kinds of a view; null means every account */
    public static function kinds(string $scope): ?array
    {
        return self::KINDS[$scope] ?? null;
    }

    public static function of(User $u): string
    {
        foreach (self::KINDS as $scope => $kinds) {
            if (in_array($u->role, $kinds, true)) {
                return $scope;
            }
        }

        return 'all';
    }

    public static function route(string $scope, string $page, array $params = []): string
    {
        return route(self::ROUTES[$scope][$page] ?? self::ROUTES['all'][$page] ?? 'users.index', $params);
    }

    /** Where this person is managed day to day: [module, address]. */
    public static function managedIn(User $u): array
    {
        $scope = self::of($u);
        if ($scope === 'company' && ($id = \App\Models\Employee::where('user_id', $u->id)->value('id'))) {
            return [self::MODULE[$scope], route('hcm.show', ['employee' => $id])];
        }

        return [self::MODULE[$scope], $scope === 'all' ? route('users.show', $u->id) : self::route($scope, 'index', ['q' => $u->email])];
    }

    /**
     * The roles of a view, in the groups they are shown in.
     *
     * @param  array<string, array<string, mixed>>  $all  every role, as RoleService::all() gives them
     * @return array<string, array<string, array<string, mixed>>> caption => roles
     */
    public static function roles(string $scope, array $all): array
    {
        // The bare company account is not a role any more: it shows only while somebody still has it.
        $all = array_filter($all, fn ($r) => $r['key'] !== 'buyer' || $r['people'] > 0);
        $in = fn (array $bases) => array_filter($all, fn ($r) => in_array($r['base'], $bases, true));
        $groups = [
            'System' => $in(['admin']),
            'Company people' => $in(['buyer']),
            'Suppliers' => $in(self::KINDS['supplier']),
            'Market' => $in(self::KINDS['market']),
        ];

        return match ($scope) {
            'company' => ['Company roles' => $groups['Company people']],
            'supplier' => ['Supplier roles' => $groups['Suppliers']],
            'market' => ['Market roles' => $groups['Market']],
            default => array_filter($groups),
        };
    }
}
