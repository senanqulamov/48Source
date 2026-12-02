<?php

namespace Database\Seeders;

use Database\Seeders\Support\Fixture;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Additive, local-only examples for exchange rates, project budgets, payment details and runs,
 * the contract catalogue and delivery schedules. It only reads and extends tracked fixture records,
 * never changes an amount or a status of an existing document, and runs once.
 */
class FinanceDepthSeeder extends Seeder
{
    private const BATCH = 'finance-depth-v1';

    private function tracked(string $table)
    {
        return DB::table($table)->whereIn('id', DB::table('workflow_fixture_records')
            ->whereIn('batch', [Fixture::BATCH, 'extended-workflows-v1'])->where('table_name', $table)->select('record_id'));
    }

    private function add(string $table, array $values): int
    {
        $id = DB::table($table)->insertGetId(Fixture::stamped($values));
        DB::table('workflow_fixture_records')->insert(['batch' => self::BATCH, 'table_name' => $table, 'record_id' => $id, 'created_at' => now()]);

        return $id;
    }

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }
        if (! Schema::hasTable('workflow_fixture_records') || ! Schema::hasTable('payment_runs')) {
            return;
        }
        $records = DB::table('workflow_fixture_records');
        if (! (clone $records)->where('batch', Fixture::BATCH)->where('table_name', 'seed_batch')->exists()
            || (clone $records)->where('batch', self::BATCH)->where('table_name', 'seed_batch')->exists()) {
            return;
        }
        // Never mix with records a person entered by hand.
        foreach (['exchange_rates', 'payment_runs', 'delivery_schedule_lines'] as $table) {
            if (DB::table($table)->exists()) {
                Fixture::note('Safety', "Skipping finance examples: {$table} already has records.");

                return;
            }
        }
        $admin = $this->tracked('users')->where('role', 'admin')->orderBy('id')->first();
        $buyer = $this->tracked('users')->where('role', 'buyer')->orderBy('id')->first();
        if (! $admin || ! $buyer) {
            return;
        }
        DB::transaction(function () use ($admin, $buyer): void {
            $this->rates($admin->id);
            $this->projectBudgets();
            $this->categoryBudgets();
            $this->paymentDetails();
            $this->paymentRuns($admin->id, $buyer->id);
            $this->catalogue();
            $this->schedules();
            DB::table('workflow_fixture_records')->insert(['batch' => self::BATCH, 'table_name' => 'seed_batch', 'record_id' => 1, 'created_at' => now()]);
        });
        Fixture::note('Finance', 'Exchange rates, project budgets, payment runs, catalogue contracts and delivery schedules added.');
    }

    /** Two dated rates per foreign currency against the base currency, so a change of rate is visible. */
    private function rates(int $admin): void
    {
        $base = app(\App\Services\RateService::class)->base();
        $samples = ['AZN' => 1000000, 'USD' => 1700000, 'EUR' => 1850000, 'GBP' => 2150000, 'TRY' => 45000, 'RUB' => 18500];
        if (! isset($samples[$base])) {
            return;
        }
        foreach (DB::table('currencies')->where('active', true)->where('code', '!=', $base)->pluck('code') as $code) {
            if (! isset($samples[$code])) {
                continue;
            }
            // Illustrative figures for a test database, not market rates.
            $micro = intdiv($samples[$code] * 1000000, $samples[$base]);
            $this->add('exchange_rates', ['currency' => $code, 'rate_micro' => intdiv($micro * 98, 100), 'valid_from' => now()->subMonths(6)->startOfMonth()->toDateString(), 'created_by' => $admin]);
            $this->add('exchange_rates', ['currency' => $code, 'rate_micro' => $micro, 'valid_from' => now()->subMonth()->startOfMonth()->toDateString(), 'created_by' => $admin]);
        }
    }

    /** Projects get a budget set against what their order lines already carry: one roomy, one tight, one exceeded. */
    private function projectBudgets(): void
    {
        $shape = [160, 105, 80];
        foreach ($this->tracked('projects')->whereNull('budget_cents')->orderBy('id')->get() as $i => $project) {
            $used = (int) DB::table('purchase_order_items')->join('purchase_orders', 'purchase_orders.id', '=', 'purchase_order_items.purchase_order_id')
                ->where('purchase_order_items.project_id', $project->id)->whereNotIn('purchase_orders.status', ['draft', 'cancelled'])
                ->whereYear('purchase_orders.created_at', now()->year)->sum('purchase_order_items.total_cents');
            $budget = $used > 0 ? intdiv($used * $shape[$i % 3], 100) : 50000000;
            // Rounded to whole thousands, as a person would enter it.
            DB::table('projects')->where('id', $project->id)->update(['budget_cents' => max(100000, intdiv($budget, 100000) * 100000)]);
        }
    }

    /** Two category budgets of this year are brought close to what is already committed, so the budget control has something to show. */
    private function categoryBudgets(): void
    {
        $service = app(\App\Services\BudgetService::class);
        $shape = [104, 86];
        foreach (\App\Models\Budget::whereIn('id', $this->tracked('budgets')->select('id'))->where('year', now()->year)->orderBy('id')->limit(2)->get() as $i => $budget) {
            $used = (int) $service->usedWith($budget)['used'];
            if ($used > 0) {
                $budget->update(['amount_cents' => max(100000, intdiv(intdiv($used * $shape[$i], 100), 100000) * 100000)]);
            }
        }
    }

    /** Clearly fictional account numbers; every third supplier offers an early-payment discount. */
    private function paymentDetails(): void
    {
        foreach ($this->tracked('suppliers')->whereNull('bank_account')->orderBy('id')->get() as $i => $supplier) {
            $terms = $i % 3 === 0 ? ['early_discount_bp' => $i % 2 === 0 ? 200 : 150, 'early_discount_days' => 10] : [];
            DB::table('suppliers')->where('id', $supplier->id)->update(['bank_account' => 'AZ00TEST'.str_pad((string) $supplier->id, 20, '0', STR_PAD_LEFT)] + $terms);
        }
    }

    /** One run already paid (from invoices that are paid), one approved and one waiting for approval. */
    private function paymentRuns(int $admin, int $buyer): void
    {
        $paid = $this->tracked('invoices')->where('status', 'paid')->orderByDesc('id')->get()->groupBy('currency')->sortByDesc(fn ($g) => $g->count())->first();
        if ($paid && $paid->count() >= 3) {
            $day = now()->subDays(12);
            $this->run_('PR-W00001', 'paid', $paid->take(4), $day->toDateString(), $buyer, ['approved_by' => $admin, 'approved_at' => $day->copy()->subDay(), 'exported_at' => $day, 'paid_at' => $day]);
        }
        $open = $this->tracked('invoices')->where('status', 'approved')->orderBy('due_on')->get()->groupBy('currency')->sortByDesc(fn ($g) => $g->count())->first();
        if (! $open || $open->count() < 4) {
            return;
        }
        $this->run_('PR-W00002', 'approved', $open->slice(0, 3), now()->addDays(2)->toDateString(), $buyer, ['approved_by' => $admin, 'approved_at' => now()->subHours(3)]);
        $this->run_('PR-W00003', 'draft', $open->slice(3, 3), now()->addDays(5)->toDateString(), $buyer, []);
    }

    private function run_(string $number, string $status, $invoices, string $payOn, int $creator, array $extra): void
    {
        $first = $invoices->first();
        $run = $this->add('payment_runs', ['number' => $number, 'status' => $status, 'pay_on' => $payOn, 'currency' => $first->currency, 'total_cents' => (int) $invoices->sum('total_cents'), 'discount_cents' => 0, 'created_by' => $creator] + $extra);
        foreach ($invoices as $invoice) {
            $this->add('payment_run_items', ['payment_run_id' => $run, 'invoice_id' => $invoice->id, 'supplier_id' => $invoice->supplier_id, 'amount_cents' => (int) $invoice->total_cents, 'discount_cents' => 0]);
        }
    }

    /** A few active contracts with a price list are opened to the catalogue, with a limit per order. */
    private function catalogue(): void
    {
        $ids = $this->tracked('contracts')->where('status', 'active')->where('ends_on', '>', now()->addMonth()->toDateString())
            ->whereIn('id', DB::table('contract_items')->select('contract_id'))->orderBy('id')->limit(4)->pluck('id');
        foreach ($ids as $i => $id) {
            DB::table('contracts')->where('id', $id)->update(['catalogue' => true, 'catalogue_limit_cents' => $i === 0 ? null : 500000]);
        }
    }

    /** Open orders with a larger line get it split into three deliveries: one date already missed, two ahead. */
    private function schedules(): void
    {
        $orders = $this->tracked('purchase_orders')->whereIn('status', ['issued', 'acknowledged', 'in_transit'])->orderByDesc('id')->limit(6)->get();
        foreach ($orders as $order) {
            $days = [now()->subDays(4), now()->addDays(8), now()->addDays(22)];
            $done = false;
            foreach (DB::table('purchase_order_items')->where('purchase_order_id', $order->id)->where('quantity_milli', '>=', 6000)->get() as $item) {
                $part = intdiv((int) $item->quantity_milli, 3000) * 1000;
                foreach ([$part, $part, (int) $item->quantity_milli - 2 * $part] as $n => $quantity) {
                    // The missed date counts as already reported, so seeding sends no notification for it.
                    $this->add('delivery_schedule_lines', ['purchase_order_id' => $order->id, 'purchase_order_item_id' => $item->id, 'due_on' => $days[$n]->toDateString(), 'quantity_milli' => $quantity,
                        'reminded_at' => $n === 0 ? now() : null, 'late_notified_at' => $n === 0 ? now() : null]);
                }
                $done = true;
            }
            if ($done) {
                DB::table('purchase_orders')->where('id', $order->id)->update(['expected_at' => $days[2]->toDateString()]);
            }
        }
    }
}
