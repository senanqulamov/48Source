<?php

namespace App\Support;

use App\Models\PurchaseOrder;
use App\Models\Rfq;
use App\Models\User;

/** The menu for a user: only areas their role may view. */
final class Nav
{
    /** One sentence per menu entry, used by the guided tour. */
    public const TIPS = [
        'dashboard' => 'Your start page: what needs you today, and charts of your requests and orders.',
        'rfqs.index' => 'Requests for quotation. Create one, invite suppliers and follow it to the award.',
        'compare.index' => 'Closed requests with quotations. Compare them side by side, run a best-and-final round or an auction, then award.',
        'quotes.invitations' => 'Requests you are invited to. Accept, send your quotation and revise it until the deadline.',
        'orders.index' => 'Purchase orders from awards. Follow each one from issue to delivery, record receipts and invoices.',
        'requisitions.index' => 'Internal requests to buy. They pass an approval chain before becoming a request for quotation.',
        'rfis.index' => 'Questions to suppliers before prices are asked.',
        'approvals.index' => 'Everything that waits for you: approvals and the steps of a purchase that are yours. Also who does what, and the stand-ins.',
        'contracts.index' => 'Framework contracts with fixed prices. Place release orders against them.',
        'market.shop' => 'The marketplace. Search products, compare the sellers of each one and fill your basket.',
        'market.sourcing' => 'Pick a request and see, item by item, which stores sell it and at what price.',
        'market.orders.index' => 'Marketplace orders, one per store.',
        'market.offers' => 'Your price list: prices, stock and smallest order. Import it from Excel.',
        'market.tasks' => 'Pick and deliver the goods of confirmed orders.',
        'market.stock' => 'Stock in every warehouse: on hand, reserved, movements, counts and what to reorder.',
        'invoices.index' => 'Invoices checked against the order and what was received, and all goods receipts.',
        'accounting.index' => 'Export approved invoices as journal lines for your accounting system.',
        'reports.index' => 'Spend by month, supplier and category, budgets, savings and service figures.',
        'suppliers.index' => 'Every supplier with status, rating and a 360 page with documents, scorecards and risk.',
        'suppliers.profile' => 'Your company profile as the buyer sees it: documents, scorecards and actions.',
        'assessments.index' => 'Site checks asked by the buyer and carried out by the supplier.',
        'categories.index' => 'Categories decide which suppliers are suggested for a request.',
        'markets.index' => 'Markets, stores, and the sellers and staff of each store with their roles and sign-ins.',
        'messages.index' => 'Direct chats, groups, conversations with suppliers and threads about a document.',
        'users.index' => 'Every account and every role of the system, for the administrator. People are added in Workforce, Suppliers and Market.',
        'logs.index' => 'Who did what and when.',
        'outbox.index' => 'Every email the system wrote, and whether it went out.',
        'notifications.index' => 'Everything the system told you.',
        'assistant.index' => 'Rule-based helpers: draft a request from a sentence, read quotations, suggest suppliers.',
        'workers.index' => 'The workers of your store or company.',
        'monitoring.index' => 'Active requests against their deadlines, and everything that is overdue.',
        'spend.index' => 'Committed spend by month, supplier and category, with a yearly budget per category.',
        'spendlab.index' => 'Spend analysis: contract coverage, concentration, the long tail and where savings leak.',
        'buying.index' => 'Guided buying: the right channel and supplier for each need, and orders that went off policy.',
        'risk.index' => 'Supplier risk scored from rating, delivery, disputes, compliance and spend concentration.',
        'network.index' => 'Your trading partners and the orders and invoices exchanged with them.',
        'ewm.index' => 'Storage bins and warehouse tasks: put away, pick, move and count.',
        'transport.index' => 'Shipments from inbound orders, carriers and on-time delivery.',
        'hcm.index' => 'The workforce: departments, approval authority and leave.',
        'catman.index' => 'Each spend category on the Kraljic grid, with a strategy and a savings target.',
        'inventory.index' => 'Stock value across warehouses, what to reorder and recent movements.',
        'controlling.index' => 'Cost centres against their budget and the spend committed to them.',
        'projects.index' => 'Projects against their budget and committed spend, with milestones.',
        'savings.index' => 'What each award saved against the budget and against the average quotation.',
        'kpi.index' => 'Service figures: response rate, on-time delivery, invoices matching first time.',
        'sla.index' => 'Reminders the system sends and the rules behind them.',
        'sup360.index' => 'Every supplier with risk, documents, scorecards and open actions in one list.',
        'companies.index' => 'The legal entities that buy and the sites goods are delivered to.',
        'integrations.index' => 'API keys for other systems, notifications sent out and the log of both.',
        'supreg.index' => 'Suppliers that sent the qualification form, and the form itself.',
        'qualification.form' => 'The questions and documents the buyer asks from your company.',
        'services.index' => 'Work done on service orders, accepted in full or in part, and credit notes that correct invoices.',
        'cdocs.index' => 'The files of every contract with their versions, and the contracts that end soon.',
        'health.index' => 'Whether the database, cache, mail, scheduler and file storage are working.',
        'inspector.index' => 'Every stored figure, document chain and permission worked out again from its records, and what does not add up.',
        'flags.index' => 'Switch optional features on or off for the whole organisation.',
        'impex.index' => 'Import suppliers from Excel or CSV and see where each list can be exported.',
        'market.products' => 'Every product the stores list, with its sellers, lowest price and stock.',
        'market.places' => 'The markets, what is sold in each, and how many stores and workers they have.',
        'market.basket' => 'Products you picked in the marketplace. One order is placed per store.',
        'demos.index' => 'People who asked for a demonstration on the public page.',
        'feedback.index' => 'What people sent with a double click on a page.',
        'control.index' => 'Vendor owner console: modules, data, license and the application lock.',
        'system.index' => 'Service status, feature switches, currencies and supplier import.',
        'ask' => 'The built-in helper. Review its answers, see what it could not answer and teach it.',
    ];

    /**
     * Menu definition per role, in the order of the accepted prototype:
     * [group, [[route, label, icon, module (null = always)]]].
     */
    private static function groups(User $user, string $side): array
    {
        $sourcing = [
            ['rfqs.index', $user->isAdmin() ? 'RFQs' : 'My RFQs', 'file', 'rfqs'],
            ['compare.index', 'Compare quotations', 'cols', 'quotes'],
            ['orders.index', 'Purchase orders', 'box', 'orders'],
            ['transport.index', 'Transportation', 'truck', 'orders'],
            ['requisitions.index', 'Requisitions', 'inbox', 'requisitions'],
            ['catalogue.index', 'Catalogue', 'store', 'requisitions'],
            ['approvals.index', 'My work', 'check', null],
            ['buying.index', 'Guided buying', 'check', 'buying'],
            ['rfis.index', 'Information requests', 'info', 'rfqs'],
            ['contracts.index', 'Contracts', 'clip', 'contracts'],
            ['cdocs.index', 'Contract documents', 'edit', 'contracts'],
            ['catman.index', 'Category management', 'flag', 'catalog'],
        ];
        $finance = [
            ['invoices.index', 'Invoices & receipts', 'file', 'invoices'],
            ['services.index', 'Service acceptance', 'clip', 'invoices'],
            ['payruns.index', 'Payment runs', 'award', 'invoices'],
            ['spend.index', 'Spend & budgets', 'chart', 'spend'],
            ['savings.index', 'Savings', 'award', 'spend'],
            ['spendlab.index', 'Spend analysis', 'pulse', 'spend'],
            ['controlling.index', 'Controlling', 'sliders', 'spend'],
            ['projects.index', 'Project system', 'clip', 'spend'],
        ];
        $insight = [
            ['sup360.index', 'Supplier 360', 'shield', 'suppliers'],
            ['risk.index', 'Supplier risk', 'shield', 'suppliers'],
            ['assistant.index', 'Assistant', 'star', 'rfqs'],
        ];

        return match (true) {
            $user->isAdmin() || $user->isOwner() => [
                ['Overview', [['dashboard', 'Dashboard', 'dash', null]]],
                ['Source', [
                    ['rfqs.index', 'RFQs', 'file', 'rfqs'],
                    ['compare.index', 'Compare quotations', 'cols', 'quotes'],
                    ['rfis.index', 'Information requests', 'info', 'rfqs'],
                    ['buying.index', 'Guided buying', 'check', 'buying'],
                    ['catman.index', 'Category management', 'flag', 'catalog'],
                    ['categories.index', 'Categories', 'flag', 'catalog'],
                ]],
                ['Buy', [
                    ['requisitions.index', 'Requisitions', 'inbox', 'requisitions'],
                    ['catalogue.index', 'Catalogue', 'store', 'requisitions'],
                    ['orders.index', 'Purchase orders', 'box', 'orders'],
                    ['approvals.index', 'My work', 'check', null],
                    ['transport.index', 'Transportation', 'truck', 'orders'],
                ]],
                ['Suppliers', [
                    ['suppliers.index', 'Suppliers', 'building', 'suppliers'],
                    ['sup360.index', 'Supplier 360', 'shield', 'suppliers'],
                    ['risk.index', 'Supplier risk', 'shield', 'suppliers'],
                    ['supreg.index', 'Supplier registration', 'inbox', 'suppliers'],
                    ['network.index', 'Business network', 'server', 'network'],
                ]],
                ['Contracts', [
                    ['contracts.index', 'Contracts', 'clip', 'contracts'],
                    ['cdocs.index', 'Contract documents', 'edit', 'contracts'],
                ]],
                ['Finance', [...$finance, ['finance.index', 'Tax & accounts', 'sliders', 'system']]],
                // The side of the sellers. One page for the stock (its value and the warehouse work are tabs of it), one for the markets and their stores.
                ['Marketplace', [
                    ['market.products', 'Products', 'box', 'marketplace'],
                    ['market.stock', 'Stock', 'store', 'marketplace'],
                    $user->allowed('catalog', 'A') ? ['markets.index', 'Markets & stores', 'store', 'catalog'] : ['market.places', 'Markets', 'store', 'catalog'],
                    ['market.orders.index', 'Marketplace orders', 'truck', 'marketplace'],
                ]],
                ['Insight', [
                    ['assistant.index', 'Assistant', 'star', 'rfqs'],
                    ['ask', 'Ask 48Source', 'star', null],
                    ['monitoring.index', 'RFQ monitoring', 'pulse', 'reports'],
                    ['sla.index', 'SLA tracker', 'clock', 'reports'],
                    ['kpi.index', 'KPI reports', 'chart', 'reports'],
                ]],
                ['People', [
                    ['hcm.index', 'Workforce', 'users', 'users'],
                    ['messages.index', 'Messages', 'mail', null],
                ]],
                ['System', [
                    ['users.index', 'Users & roles', 'users', 'users'],
                    ['notifications.index', 'Notifications', 'bell', null],
                    ['logs.index', 'Logs', 'clip', 'system'],
                    ['health.index', 'System health', 'server', 'system'],
                    ['inspector.index', 'Inspector', 'shield', 'system'],
                    ['companies.index', 'Companies & sites', 'building', 'system'],
                    ['integrations.index', 'Integrations', 'server', 'system'],
                    ['flags.index', 'Feature flags', 'flag', 'system'],
                    ['impex.index', 'Import / export', 'download', 'system'],
                    ['outbox.index', 'Email outbox', 'mail', 'system'],
                    ['demos.index', 'Demo requests', 'inbox', 'system'],
                    ['feedback.index', 'Feedback', 'flag', 'system'],
                    ['accounting.index', 'Accounting export', 'download', 'invoices'],
                ]],
                ...($user->isOwner() ? [['Owner', [['control.index', 'Control console', 'shield', null]]]] : []),
            ],
            $user->isSourcing() => [
                ['Workspace', [['dashboard', 'My dashboard', 'dash', null]]],
                ['Sourcing', $sourcing],
                ['Finance', $finance],
                ['Insight', $insight],
                ['Network', [
                    ['suppliers.index', 'Suppliers', 'building', 'suppliers'],
                    ['supreg.index', 'Supplier registration', 'inbox', 'suppliers'],
                    ['market.products', 'Products', 'box', 'marketplace'],
                    ['market.places', 'Markets', 'store', 'marketplace'],
                    ['messages.index', 'Messages', 'mail', null],
                ]],
                ['Marketplace', [
                    ['market.shop', 'Marketplace', 'store', 'marketplace'],
                    ['market.basket', 'Basket', 'box', 'marketplace'],
                    ['market.orders.index', 'My marketplace orders', 'truck', 'marketplace'],
                ]],
                ['Records', [['logs.index', 'Activity logs', 'clip', null]]],
            ],
            $user->role === 'supplier' => [
                ['Workspace', [['dashboard', 'Dashboard', 'dash', null]]],
                ['Sourcing', [
                    ['quotes.invitations', 'Invitations & quotes', 'inbox', 'quotes'],
                    ['orders.index', 'Purchase orders', 'box', 'orders'],
                ]],
                ['Marketplace', [
                    ['market.products', 'Products', 'box', 'marketplace'],
                    ['market.places', 'Markets', 'store', 'marketplace'],
                    ['market.orders.index', 'Marketplace orders', 'truck', 'marketplace'],
                    ['market.shop', 'Buy products', 'cols', 'marketplace'],
                    ['market.basket', 'Basket', 'box', 'marketplace'],
                ]],
                ['Team', [
                    ['workers.index', 'Field workers', 'users', null],
                    ['messages.index', 'Messages', 'mail', null],
                ]],
                ['Records', [['logs.index', 'Activity logs', 'clip', null]]],
                ['Company', [
                    ['suppliers.profile', 'Company profile', 'building', null],
                    ['qualification.form', 'Qualification', 'shield', null],
                    ['contracts.index', 'Contracts', 'clip', 'contracts'],
                    ['invoices.index', 'Invoices', 'file', 'invoices'],
                    ['services.index', 'Service acceptance', 'clip', 'invoices'],
                    ['rfis.index', 'Information requests', 'info', 'rfqs'],
                ]],
            ],
            $user->role === 'seller' => [
                ['Workspace', [['dashboard', 'Dashboard', 'dash', null]]],
                ['Marketplace', [
                    ['market.offers', 'Products', 'box', 'catalog'],
                    ['market.stock', 'Stock', 'store', 'catalog'],
                    ['market.places', 'Markets', 'store', 'marketplace'],
                    ['market.orders.index', 'Orders', 'truck', 'marketplace'],
                ]],
                ['Team', [
                    ['workers.index', 'Workers', 'users', null],
                    ['market.tasks', 'Worker tasks', 'check', 'marketplace'],
                ]],
                ['Records', [['logs.index', 'Activity logs', 'clip', null]]],
            ],
            $user->role === 'market_worker' => [
                ['My work', [
                    ['market.tasks', 'Today', 'clip', 'marketplace'],
                    ['market.orders.index', 'Orders', 'truck', 'marketplace'],
                ]],
            ],
            default => [
                ['My work', [
                    ['dashboard', 'Dashboard', 'dash', null],
                    ['assessments.index', 'Assigned RFQs', 'clip', 'field'],
                    ['logs.index', 'My activity', 'clock', null],
                ]],
            ],
        };
    }

    private static function side(User $user): string
    {
        return $user->isSourcing() ? 'buy' : ($user->role === 'supplier' ? 'sell' : 'other');
    }

    /** The icon of a group, shown when the menu lists groups instead of every page. */
    public const GROUP_ICONS = [
        'Overview' => 'dash', 'Source' => 'file', 'Sourcing' => 'file', 'Buy' => 'box', 'Suppliers' => 'building', 'Contracts' => 'clip', 'Finance' => 'chart',
        'Inventory & logistics' => 'truck', 'Insight' => 'pulse', 'People' => 'users', 'System' => 'server', 'Records' => 'inbox', 'Workspace' => 'cols',
        'Company' => 'building', 'Marketplace' => 'store', 'My work' => 'check', 'Network' => 'globe', 'Team' => 'users',
    ];

    /** From this many pages on, the menu shows its groups and opens the pages of a group beside it. */
    public const GROUPED_FROM = 15;

    /** @return array<int, array{0:string,1:array<int,array{route:string,label:string,icon:string,count:int}>,2:string}> group, its pages, the icon of the group */
    public static function for(User $user): array
    {
        $side = self::side($user);
        $out = [];
        foreach (self::groups($user, $side) as [$label, $items]) {
            $keep = [];
            foreach ($items as [$route, $text, $icon, $module]) {
                if (! \App\Support\Modules::routeAllowed($route)) {
                    continue;
                }
                if (($module !== null && ! $user->allowed($module)) || (in_array($route, ['suppliers.profile', 'qualification.form'], true) && ! $user->supplier_id) || ($route === 'workers.index' && ! $user->supplier_id && ! $user->store_id) || (in_array($route, ['market.shop', 'market.basket'], true) && ! $user->canShop())) {
                    continue;
                }
                if ($route === 'suppliers.profile' && ! $user->supplier_id) {
                    continue;
                }
                $keep[] = ['route' => $route, 'label' => __($text), 'tip' => self::TIPS[$route] ?? '', 'icon' => $icon, 'count' => self::count($route, $user), 'url' => $route === 'suppliers.profile' ? route('suppliers.show', $user->supplier_id) : route($route)];
            }
            if ($keep) {
                $out[] = [__($label), $keep, self::GROUP_ICONS[$label] ?? 'cols'];
            }
        }

        return $out;
    }

    /**
     * The menu of a user without counts or links: used by the handbook to say where a page is.
     *
     * @return array<int, array{0:string,1:array<int,array{0:string,1:string}>}> group label, then [route, label] pairs
     */
    public static function outline(User $user): array
    {
        $out = [];
        foreach (self::groups($user, self::side($user)) as [$label, $items]) {
            $keep = [];
            foreach ($items as [$route, $text, $icon, $module]) {
                if (! \App\Support\Modules::routeAllowed($route)) {
                    continue;
                }
                if (($module !== null && ! $user->allowed($module)) || (in_array($route, ['suppliers.profile', 'qualification.form'], true) && ! $user->supplier_id) || ($route === 'workers.index' && ! $user->supplier_id && ! $user->store_id) || (in_array($route, ['market.shop', 'market.basket'], true) && ! $user->canShop())) {
                    continue;
                }
                $keep[] = [$route, $text];
            }
            if ($keep) {
                $out[] = [$label, $keep];
            }
        }

        return $out;
    }

    /** Name of the menu group a route belongs to, shown in the page trail. */
    public static function groupOf(?User $user, string $routeName): ?string
    {
        if (! $user || $routeName === 'dashboard') {
            return null;
        }
        // An exact menu entry wins; otherwise the group of the area the page belongs to.
        foreach (self::groups($user, self::side($user)) as [$label, $items]) {
            foreach ($items as [$route]) {
                if ($route === $routeName) {
                    return __($label);
                }
            }
        }
        $area = self::area($routeName);
        foreach (self::groups($user, self::side($user)) as [$label, $items]) {
            foreach ($items as [$route]) {
                if (self::area($route) === $area) {
                    return __($label);
                }
            }
        }

        return null;
    }

    /** First part of a route name, with the pages that share a menu entry folded together. */
    public static function area(string $routeName): string
    {
        $a = explode('.', $routeName)[0];

        return ['compare' => 'compare', 'inventory' => 'market', 'ewm' => 'market'][$a] ?? $a;
    }

    private static function count(string $route, User $user): int
    {
        return match ($route) {
            'rfqs.index' => Rfq::visibleTo($user)->where('status', 'open')->count(),
            'compare.index' => Rfq::visibleTo($user)->where('status', 'closed')->whereHas('liveQuotes')->count(),
            'quotes.invitations' => $user->supplier_id ? Rfq::visibleTo($user)->where('status', 'open')
                ->whereHas('invitations', fn ($q) => $q->where('supplier_id', $user->supplier_id)->where('status', 'pending'))->count() : 0,
            'orders.index' => $user->role === 'supplier'
                ? PurchaseOrder::visibleTo($user)->whereIn('status', ['issued', 'acknowledged', 'delivered'])->count()
                : PurchaseOrder::visibleTo($user)->whereIn('status', ['draft', 'in_transit'])->count(),
            'notifications.index' => $user->unreadNotifications()->count(),
            'requisitions.index' => $user->allowed('requisitions', 'A') ? \App\Models\Requisition::visibleTo($user)->where('status', 'pending')->where('requester_id', '!=', $user->id)->count() : 0,
            'invoices.index' => $user->isSourcing() ? \App\Models\Invoice::visibleTo($user)->whereIn('status', ['matched', 'disputed'])->count() : 0,
            'assessments.index' => \App\Models\FieldAssessment::visibleTo($user)->whereIn('status', $user->isSourcing() ? ['submitted'] : ['assigned', 'in_progress', 'rejected'])->count(),
            'rfis.index' => $user->role === 'supplier' ? \App\Models\Rfi::visibleTo($user)->where('status', 'open')->whereHas('responses', fn ($r) => $r->where('supplier_id', $user->supplier_id)->where('status', 'invited'))->count() : 0,
            'market.orders.index' => in_array($user->role, ['seller', 'market_worker'], true) ? \App\Models\MarketOrder::visibleTo($user)->where('status', 'placed')->count() : 0,
            'market.tasks' => $user->store_id ? \App\Models\WorkerTask::where('store_id', $user->store_id)->where('status', 'open')->count() : 0,
            'services.index' => $user->isSourcing() ? \App\Models\ServiceAct::visibleTo($user)->where('status', 'submitted')->count() : ($user->role === 'supplier' && $user->supplier_id ? \App\Models\CreditNote::visibleTo($user)->where('status', 'requested')->count() : 0),
            'supreg.index' => $user->allowed('suppliers', 'A') ? \App\Models\SupplierQualification::where('status', 'submitted')->count() : 0,
            'demos.index' => $user->role === 'admin' ? \App\Models\DemoRequest::where('status', 'new')->count() : 0,
            'feedback.index' => $user->role === 'admin' ? \App\Models\Feedback::where('status', 'new')->count() : 0,
            'approvals.index' => $user->isSourcing() ? app(\App\Services\ApprovalService::class)->inbox($user)->count() : 0,
            'market.stock' => $user->role === 'seller' && $user->store_id ? \App\Models\StockLevel::where('store_id', $user->store_id)->whereNotNull('reorder_milli')->whereRaw('on_hand_milli - reserved_milli < reorder_milli')->count() : 0,
            'market.basket' => $user->canShop() ? \App\Models\CartItem::where('user_id', $user->id)->count() : 0,
            'messages.index' => app(\App\Services\MessageService::class)->unread($user),
            default => 0,
        };
    }
}
