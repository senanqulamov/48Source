<?php

namespace App\Support;

use App\Models\FeatureState;

/**
 * The product in modules, submodules and tables. The owner turns any of these on or off from the
 * control console. Off hides the menu, refuses the routes and hides the tables; the stored rows are kept.
 *
 * A feature is on unless a feature_states row says otherwise, so a fresh install has everything on.
 * Core areas (dashboard, messages, notifications, settings, users and system) are never listed here:
 * they always stay on, because the owner and the administrators need them.
 */
final class Modules
{
    /**
     * module key => [label, icon, submodules].
     * submodule key => [label, [route-name prefixes], [tables]].
     */
    public const REGISTRY = [
        'sourcing' => ['Sourcing', 'cols', [
            'rfqs' => ['Requests & information requests', ['rfqs.', 'rfis.'], ['rfqs', 'rfq_items', 'rfq_invitations', 'rfq_questions', 'rfis', 'rfi_responses']],
            'compare' => ['Quotation comparison', ['compare.'], ['quotes', 'quote_items', 'bafo_rounds', 'auctions', 'auction_bids']],
            'catman' => ['Category management', ['catman.'], ['category_plans']],
        ]],
        'orders' => ['Orders & delivery', 'box', [
            'po' => ['Purchase orders', ['orders.'], ['purchase_orders', 'purchase_order_items', 'goods_receipts', 'goods_receipt_items', 'delivery_schedule_lines']],
            'requisitions' => ['Requisitions', ['requisitions.'], ['requisitions', 'requisition_items', 'requisition_approvals']],
            'approvals' => ['Approvals', ['approvals.'], ['approvals', 'approval_rules', 'approval_delegations']],
            'buying' => ['Guided buying', ['buying.'], ['buying_policies']],
            'transport' => ['Transportation', ['transport.'], ['carriers', 'shipments', 'purchase_order_shipment']],
        ]],
        'contracts' => ['Contracts', 'clip', [
            'contracts' => ['Contracts', ['contracts.'], ['contracts', 'contract_items', 'contract_releases', 'contract_release_items', 'contract_amendments', 'contract_clauses', 'contract_templates', 'contract_signatures']],
            'documents' => ['Contract documents', ['cdocs.'], ['contract_documents']],
        ]],
        'finance' => ['Finance', 'file', [
            'invoices' => ['Invoices & receipts', ['invoices.'], ['invoices', 'invoice_items', 'credit_notes', 'credit_note_lines']],
            'services' => ['Service acceptance', ['services.'], ['service_acts', 'service_act_lines']],
            'payments' => ['Payment runs', ['payruns.'], ['payment_runs', 'payment_run_items']],
            'accounting' => ['Tax & accounts', ['finance.', 'accounting.'], ['ledger_accounts', 'tax_codes', 'cost_centers', 'projects']],
            'controlling' => ['Controlling', ['controlling.'], []],
            'projects' => ['Project system', ['projects.'], ['project_milestones']],
        ]],
        'spend' => ['Spend analytics', 'chart', [
            'spend' => ['Spend & budgets', ['spend.'], ['budgets']],
            'savings' => ['Savings', ['savings.'], []],
            'analysis' => ['Spend analysis', ['spendlab.'], []],
        ]],
        'marketplace' => ['Marketplace', 'store', [
            'market' => ['Marketplace & catalogue', ['market.', 'catalogue.', 'categories.'], ['products', 'offers', 'markets', 'stores', 'market_orders', 'market_order_items', 'cart_items', 'categories', 'warehouses', 'stock_levels', 'stock_moves', 'stock_counts', 'stock_count_lines']],
            'workers' => ['Field workers', ['workers.'], ['worker_tasks']],
            'inventory' => ['Inventory management', ['inventory.'], []],
            'ewm' => ['Warehouse management', ['ewm.'], ['storage_bins', 'warehouse_tasks']],
        ]],
        'suppliers' => ['Suppliers', 'building', [
            'directory' => ['Supplier directory & 360', ['suppliers.', 'sup360.'], ['suppliers', 'supplier_documents', 'supplier_scorecards', 'supplier_actions']],
            'registration' => ['Registration & qualification', ['supreg.', 'assessments.'], ['field_assessments', 'qualification_questions', 'supplier_qualifications', 'qualification_answers']],
            'risk' => ['Supplier risk', ['risk.'], ['supplier_risk_scores', 'risk_alerts']],
            'network' => ['Business network', ['network.'], ['network_connections', 'network_events']],
        ]],
        'insight' => ['Insight', 'pulse', [
            'monitoring' => ['Monitoring, SLA & KPI', ['monitoring.', 'sla.', 'kpi.'], []],
            'assistant' => ['Assistant & Ask 48Source', ['assistant.', 'ask'], ['assistant_messages', 'assistant_notes', 'assistant_reviews']],
            'hcm' => ['Workforce', ['hcm.'], ['employees', 'leave_requests']],
        ]],
    ];

    /** @var array<string, bool>|null */
    private static ?array $off = null;

    private static function off(): array
    {
        if (self::$off === null) {
            try {
                self::$off = FeatureState::where('enabled', false)->pluck('enabled', 'key')->map(fn () => true)->all();
            } catch (\Throwable) {
                self::$off = [];
            }
        }

        return self::$off;
    }

    public static function forget(): void
    {
        self::$off = null;
    }

    /** Is this feature on? Pass a module ("finance"), a submodule ("finance.invoices") or a table ("table.invoices"). */
    public static function enabled(string $key): bool
    {
        $off = self::off();
        if (isset($off[$key])) {
            return false;
        }
        $parts = explode('.', $key);
        if ($parts[0] === 'table') {
            [$mod, $sub] = self::ownerOfTable($parts[1] ?? '');

            return $mod === null || (! isset($off[$mod]) && ! isset($off["$mod.$sub"]) && ! isset($off[$key]));
        }
        if (count($parts) === 2) {
            return ! isset($off[$parts[0]]);
        }

        return true;
    }

    /** The module and submodule a route belongs to, or [null, null] for a core route. */
    public static function featureOfRoute(string $routeName): array
    {
        if ($routeName === '') {
            return [null, null];
        }
        foreach (self::REGISTRY as $mod => [, , $subs]) {
            foreach ($subs as $sub => [, $prefixes]) {
                foreach ($prefixes as $p) {
                    if ($routeName === $p || str_starts_with($routeName, $p)) {
                        return [$mod, $sub];
                    }
                }
            }
        }

        return [null, null];
    }

    public static function routeAllowed(string $routeName): bool
    {
        [$mod, $sub] = self::featureOfRoute($routeName);

        return $mod === null || self::enabled("$mod.$sub");
    }

    public static function ownerOfTable(string $table): array
    {
        foreach (self::REGISTRY as $mod => [, , $subs]) {
            foreach ($subs as $sub => [, , $tables]) {
                if (in_array($table, $tables, true)) {
                    return [$mod, $sub];
                }
            }
        }

        return [null, null];
    }

    public static function setState(string $key, bool $enabled): void
    {
        if ($enabled) {
            FeatureState::where('key', $key)->delete();
        } else {
            FeatureState::updateOrCreate(['key' => $key], ['enabled' => false, 'updated_at' => now()]);
        }
        self::$off = null;
    }

    /** How many submodules of a module are on. */
    public static function onCount(string $module): array
    {
        $subs = self::REGISTRY[$module][2] ?? [];
        $on = 0;
        foreach (array_keys($subs) as $sub) {
            if (self::enabled("$module.$sub")) {
                $on++;
            }
        }

        return [$on, count($subs)];
    }

    public static function knownKey(string $key): bool
    {
        $parts = explode('.', $key);
        if ($parts[0] === 'table') {
            return self::ownerOfTable($parts[1] ?? '')[0] !== null;
        }
        if (count($parts) === 1) {
            return isset(self::REGISTRY[$parts[0]]);
        }

        return isset(self::REGISTRY[$parts[0]][2][$parts[1]]);
    }
}
