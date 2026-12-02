<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Route;

/**
 * Builds the handbook for one role: only the processes, pages and questions that role meets,
 * with every page tied to its real place in that role's menu.
 */
final class Handbook
{
    /** Pages everybody has although they are not menu entries. */
    private const ALWAYS = ['settings', 'search', 'notifications'];

    /** Who performs a step: [colour class, label]. */
    public const ACTORS = [
        'buyer' => ['buy', 'Buyer'], 'admin' => ['appr', 'Administrator'], 'approver' => ['appr', 'Approver'],
        'supplier' => ['sell', 'Supplier'], 'seller' => ['sell', 'Seller'], 'worker' => ['sell', 'Worker'], 'field' => ['sell', 'Field worker'],
        'system' => ['sys', 'System'],
    ];

    /** The usual order of statuses, shown as a line on a process. */
    public const LANES = [
        'requisition' => ['Draft', 'Awaiting approval', 'Approved', 'Converted to RFQ'],
        'rfq' => ['Draft', 'Open', 'Closed', 'Awarded'],
        'order' => ['Draft', 'Issued', 'Acknowledged', 'In transit', 'Delivered', 'Invoiced'],
        'invoice' => ['Submitted', 'Matched', 'Approved for payment', 'Paid'],
        'contract' => ['Draft', 'Active', 'Expired'],
        'supplier' => ['Pending approval', 'Active'],
        'market' => ['Placed', 'Confirmed', 'Ready', 'Delivered'],
        'payrun' => ['Draft', 'Approved', 'Paid'],
    ];

    /** Same list as the shortcuts window of the application. */
    public const KEYS = [
        ['Ctrl K', 'Search everything'], ['/', 'Search the table on this page'], ['Enter', 'Open the selected row'],
        ['Esc', 'Close a window, a menu or the tour'], ['← →', 'Previous or next day in a calendar, previous or next step in the tour'],
        ['↑ ↓', 'Move in a list of options, change the time'], ['Ctrl Enter', 'Send a message'], ['?', 'Show this list'],
    ];

    /** A stand-in user of another role, so an administrator can read that role's handbook. Never saved. */
    private static function standIn(User $viewer, string $role): User
    {
        if ($role === $viewer->role) {
            return $viewer;
        }
        $user = $viewer->replicate();
        $user->role = $role;
        $user->supplier_id = in_array($role, ['supplier', 'supplier_worker'], true) ? -1 : null;
        $user->store_id = in_array($role, ['seller', 'market_worker'], true) ? -1 : null;

        return $user;
    }

    /** route name => [menu group, menu label] for a role. @return array<string, array{0:string,1:string}> */
    private static function menu(User $user): array
    {
        $map = [];
        foreach (Nav::outline($user) as [$group, $items]) {
            foreach ($items as [$route, $label]) {
                $map[$route] ??= [$group, $label];
            }
        }

        return $map;
    }

    /** The roles an administrator may read the handbook for. @return array<string, string> */
    public static function roles(): array
    {
        return Perm::ROLES;
    }

    private static function finance(): bool
    {
        return Route::has('finance.index');
    }

    /** Texts about tax and cost centres are left out while that part of the system is not installed. */
    private static function keep(string $text): bool
    {
        return self::finance() || ! preg_match('/\btax\b|cost centre|ledger account/i', $text);
    }

    /** @return array<string, mixed> */
    public static function for(User $viewer, ?string $asRole = null): array
    {
        $role = $viewer->isAdmin() && $asRole !== null && isset(Perm::ROLES[$asRole]) ? $asRole : $viewer->role;
        $user = self::standIn($viewer, $role);
        $menu = self::menu($user);
        $own = $role === $viewer->role;

        // Pages this role has, in menu order where possible.
        $pages = [];
        foreach (HandbookContent::PAGES as $p) {
            $inMenu = isset($menu[$p['route']]);
            if (! $inMenu && ! in_array($p['id'], self::ALWAYS, true)) {
                continue;
            }
            if ($p['route'] === 'finance.index' && ! self::finance()) {
                continue;
            }
            $can = array_values(array_filter($p['can'], self::keep(...)));
            $pages[$p['id']] = [
                'id' => $p['id'], 'name' => $p['name'], 'what' => $p['what'], 'can' => $can, 'tip' => self::keep($p['tip']) ? $p['tip'] : '',
                'group' => $inMenu ? $menu[$p['route']][0] : 'Everywhere',
                'label' => $inMenu ? $menu[$p['route']][1] : $p['name'],
                'sub' => $p['sub'],
                // A link only for the reader's own menu entries: another role's pages would be refused.
                'url' => $own && $inMenu && ! $p['sub'] && $p['route'] !== 'suppliers.profile' && Route::has($p['route']) ? route($p['route']) : ($own && $p['id'] === 'settings' ? route('settings') : null),
            ];
        }

        $roleKey = ['market_worker' => 'worker', 'supplier_worker' => 'field'][$role] ?? $role;
        $processes = [];
        foreach (HandbookContent::PROCESSES as $proc) {
            if (! in_array($role, $proc['roles'], true)) {
                continue;
            }
            $steps = array_values(array_filter($proc['steps'], fn ($s) => $s['page'] !== 'finance' || self::finance()));
            $proc['steps'] = array_map(fn ($s) => $s + ['mine' => $s['who'] === $roleKey || ($s['who'] === 'approver' && $viewer->isSourcing() && $own) || ($s['who'] === 'buyer' && $role === 'admin')], $steps);
            $proc['notes'] = array_values(array_filter($proc['notes'], self::keep(...)));
            $proc['actors'] = array_values(array_unique(array_column($steps, 'who')));
            $proc['lane'] = self::LANES[$proc['id']] ?? [];
            $processes[$proc['id']] = $proc;
        }

        $faq = array_values(array_filter(HandbookContent::FAQ, fn ($f) => in_array($role, $f['roles'], true) && self::keep($f['q'].' '.$f['a'])));
        $first = array_values(array_filter(HandbookContent::FIRST[$role] ?? [], fn ($f) => self::keep($f[0]) && self::target($f[1], $pages, $processes)));
        $levels = array_map(fn ($l) => ['label' => $l['label'], 'from' => (int) $l['min_cents']], (array) config('procurement.approval_levels', []));

        return [
            'role' => $role, 'roleLabel' => Perm::ROLES[$role] ?? $role, 'own' => $own,
            'pages' => $pages, 'groups' => array_values(array_unique(array_column($pages, 'group'))),
            'processes' => $processes, 'faq' => $faq, 'first' => $first,
            'statuses' => HandbookContent::STATUSES, 'badge' => HandbookContent::BADGE,
            'glossary' => array_values(array_filter(HandbookContent::GLOSSARY, fn ($g) => self::keep($g[0].' '.$g[1]))),
            'roleInfo' => HandbookContent::ROLE_INFO, 'levels' => $levels,
            'reminders' => self::reminders(), 'finance' => self::finance() && $viewer->isSourcing() && in_array($role, ['admin', 'buyer'], true),
            'matrix' => $viewer->isAdmin() ? self::matrix($viewer) : [],
        ];
    }

    /** Whether a "Show me" target exists for this reader. */
    private static function target(string $view, array $pages, array $processes): bool
    {
        return match (true) {
            str_starts_with($view, 'page-') => isset($pages[substr($view, 5)]),
            str_starts_with($view, 'process-') => isset($processes[substr($view, 8)]),
            $view === 'tax' => self::finance(),
            default => true,
        };
    }

    /** Reminders with the numbers currently in force. @return array<int, array{0:string,1:string,2:string,3:?int,4:bool}> */
    public static function reminders(): array
    {
        return [
            ['Quotation deadline', 'Invited suppliers who have not answered', 'Days before the deadline', Setting::int('sla.quote_reminder_days'), true],
            ['Award target', 'Shown as overdue in the SLA tracker', 'Days after quoting closes', Setting::int('sla.award_days'), true],
            ['Order not acknowledged', 'The supplier', 'Days after the order was issued', Setting::int('sla.po_ack_days'), true],
            ['Requisition waiting', 'The approvers', 'Days waiting for approval', Setting::int('sla.requisition_days'), true],
            ['Approval waiting', 'The approvers of the order, contract or invoice', 'Days waiting for approval', Setting::int('sla.approval_days'), true],
            ['Delivery date passed', 'The buyer and the supplier', 'At once', null, false],
            ['Invoice due', 'The buyer', 'Days before the due date', 3, false],
            ['Supplier document expiring', 'The supplier', 'Days before expiry', 14, false],
        ];
    }

    /** Which role has which page in its menu. @return array<string, array<string, bool>> page id => role => bool */
    private static function matrix(User $viewer): array
    {
        $menus = [];
        foreach (array_keys(Perm::ROLES) as $role) {
            $menus[$role] = self::menu(self::standIn($viewer, $role));
        }
        $out = [];
        foreach (HandbookContent::PAGES as $p) {
            if ($p['sub'] || ($p['route'] === 'finance.index' && ! self::finance())) {
                continue;
            }
            foreach ($menus as $role => $menu) {
                $out[$p['id']][$role] = isset($menu[$p['route']]) || in_array($p['id'], self::ALWAYS, true);
            }
        }

        return $out;
    }
}
