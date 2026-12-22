<?php

namespace App\Support;

use App\Models\Role;

/**
 * The roles of company people. There is no single "Buyer" role for everybody: a position gives its role
 * to the people who hold it, so access follows the job. Each role also says which steps of a purchase
 * its people can be given.
 */
final class CompanyRoles
{
    /** code => [name, description, permissions by area, steps of a purchase, positions that get it (pattern)] */
    public const ROLES = [
        'director' => ['Company director', 'Sees everything of the company and approves above the limits of the heads.',
            ['rfqs' => 'V', 'quotes' => 'VA', 'orders' => 'VA', 'suppliers' => 'V', 'catalog' => 'V', 'field' => 'V', 'reports' => 'V', 'requisitions' => 'VCEA', 'contracts' => 'VA', 'invoices' => 'VA', 'marketplace' => 'V', 'spend' => 'V', 'buying' => 'V', 'network' => 'V'],
            ['need', 'award', 'review'], '~chief executive|chief operating|general director|deputy director|managing director~i'],
        'head' => ['Head of department', 'Approves the requests of the department and gives its steps to people.',
            ['rfqs' => 'V', 'quotes' => 'V', 'orders' => 'V', 'suppliers' => 'V', 'catalog' => 'V', 'reports' => 'V', 'requisitions' => 'VCEA', 'contracts' => 'V', 'invoices' => 'V', 'spend' => 'V', 'buying' => 'V'],
            ['need'], '~^head of|^head,|\bhead$~i'],
        'procurement' => ['Procurement specialist', 'Sourcing, quotations, awards and purchase orders.',
            ['rfqs' => 'VCE', 'quotes' => 'VA', 'orders' => 'VCE', 'suppliers' => 'VE', 'catalog' => 'V', 'field' => 'VA', 'reports' => 'V', 'requisitions' => 'VCEA', 'contracts' => 'VCE', 'invoices' => 'VCEA', 'marketplace' => 'VCE', 'spend' => 'V', 'buying' => 'VCE', 'network' => 'V'],
            ['sourcing', 'award', 'order', 'delivery'], '~buyer|category manager|procurement|purchasing~i'],
        'finance' => ['Finance', 'Invoices, payments, budgets and the financial review of orders.',
            ['orders' => 'VA', 'suppliers' => 'V', 'catalog' => 'V', 'reports' => 'V', 'requisitions' => 'VC', 'contracts' => 'V', 'invoices' => 'VCEA', 'spend' => 'V', 'buying' => 'V'],
            ['review', 'invoice', 'payment'], '~financ|accountant|accounts payable|treasur~i'],
        'storekeeper' => ['Storekeeper', 'Receipts, stock, and issue to the person who asked.',
            ['orders' => 'V', 'catalog' => 'VE', 'field' => 'V', 'requisitions' => 'VC', 'invoices' => 'VC', 'marketplace' => 'V', 'buying' => 'V'],
            ['delivery', 'receipt'], '~storekeeper|warehouse keeper|store keeper|forklift~i'],
        'field' => ['Field worker', 'Tasks on site: counts, checks and deliveries.',
            ['catalog' => 'V', 'field' => 'VCE', 'requisitions' => 'VC', 'buying' => 'V'],
            [], '~foreman|driver|mechanic|concrete worker|housekeeper|cook|chef|technician|dispatcher|receptionist|safety officer~i'],
        'employee' => ['Employee', 'Asks for what they need and follows their own requests.',
            ['catalog' => 'V', 'requisitions' => 'VC', 'buying' => 'V'],
            [], '~.~'],
    ];

    /** The jobs of a purchase a role can be given: the steps of the line, and the review of an order in its approval chain. */
    public const JOBS = [
        'need' => 'Approval of the need', 'sourcing' => 'Sourcing', 'award' => 'Award', 'order' => 'Order', 'review' => 'Review of the order',
        'delivery' => 'Delivery', 'receipt' => 'Receipt and inspection', 'invoice' => 'Invoice', 'payment' => 'Payment',
    ];

    /** @var array<string, int>|null */
    private static ?array $ids = null;

    private static ?bool $ready = null;

    /** The role a position gets when nobody chose one, by its name. */
    public static function guess(string $position): string
    {
        foreach (self::ROLES as $code => $r) {
            if (preg_match($r[4], $position)) {
                return $code;
            }
        }

        return 'employee';
    }

    /** False only while an older database is being brought up to date and the roles do not have their codes yet. */
    public static function ready(): bool
    {
        return self::$ready ??= \Illuminate\Support\Facades\Schema::hasColumn('positions', 'role_id');
    }

    public static function id(string $code): ?int
    {
        if (! self::ready()) {
            return null;
        }
        self::$ids ??= Role::whereNotNull('code')->pluck('id', 'code')->all();

        return self::$ids[$code] ?? null;
    }

    /** A company person takes the role of the position they hold. Suppliers, sellers and administrators are left alone. */
    public static function sync(\App\Models\Employee $e): void
    {
        if (! $e->user_id || ! $e->position_id || ! self::ready()) {
            return;
        }
        $roleId = \App\Models\Position::whereKey($e->position_id)->value('role_id');
        if ($roleId) {
            \App\Models\User::whereKey($e->user_id)->where('role', 'buyer')->where(fn ($q) => $q->whereNull('role_id')->orWhere('role_id', '!=', $roleId))->update(['role_id' => $roleId]);
            Perm::flush();
        }
    }

    public static function flush(): void
    {
        self::$ids = null;
        self::$ready = null;
    }
}
