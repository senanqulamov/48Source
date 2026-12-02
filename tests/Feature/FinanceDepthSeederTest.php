<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Database\Seeders\FinanceDepthSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FinanceDepthSeederTest extends TestCase
{
    public function test_finance_examples_are_seeded_once_and_change_no_document(): void
    {
        Storage::fake('files');
        $this->seed(DatabaseSeeder::class);
        $tables = ['exchange_rates', 'payment_runs', 'payment_run_items', 'delivery_schedule_lines'];
        $counts = [];
        foreach ($tables as $table) {
            $counts[$table] = DB::table($table)->count();
            $this->assertGreaterThan(0, $counts[$table], $table);
        }
        $this->assertTrue(DB::table('contracts')->where('catalogue', true)->exists());
        $this->assertFalse(DB::table('projects')->whereNull('budget_cents')->exists());
        $this->assertTrue(DB::table('suppliers')->whereNotNull('early_discount_bp')->exists());
        $this->assertSame(['approved', 'draft', 'paid'], DB::table('payment_runs')->orderBy('status')->pluck('status')->all());

        // A paid run holds only paid invoices, an open run only approved ones, and no invoice is in two runs.
        foreach (DB::table('payment_runs')->get() as $run) {
            $statuses = DB::table('invoices')->whereIn('id', DB::table('payment_run_items')->where('payment_run_id', $run->id)->select('invoice_id'))->distinct()->pluck('status')->all();
            $this->assertSame([$run->status === 'paid' ? 'paid' : 'approved'], $statuses, $run->number);
            $this->assertSame((int) $run->total_cents, (int) DB::table('payment_run_items')->where('payment_run_id', $run->id)->sum('amount_cents'));
        }
        $this->assertSame(DB::table('payment_run_items')->count(), DB::table('payment_run_items')->distinct()->count('invoice_id'));

        // Every split line adds up to the ordered quantity.
        foreach (DB::table('delivery_schedule_lines')->selectRaw('purchase_order_item_id, sum(quantity_milli) as q')->groupBy('purchase_order_item_id')->get() as $row) {
            $this->assertSame((int) DB::table('purchase_order_items')->where('id', $row->purchase_order_item_id)->value('quantity_milli'), (int) $row->q);
        }

        $orders = DB::table('purchase_orders')->orderBy('id')->pluck('total_cents', 'id')->all();
        $invoices = DB::table('invoices')->orderBy('id')->pluck('status', 'id')->all();
        $this->seed(FinanceDepthSeeder::class);
        $this->seed(DatabaseSeeder::class);
        foreach ($counts as $table => $count) {
            $this->assertSame($count, DB::table($table)->count(), $table);
        }
        $this->assertSame($orders, DB::table('purchase_orders')->orderBy('id')->pluck('total_cents', 'id')->all());
        $this->assertSame($invoices, DB::table('invoices')->orderBy('id')->pluck('status', 'id')->all());
    }

    public function test_seeded_pages_open(): void
    {
        Storage::fake('files');
        $this->seed(DatabaseSeeder::class);
        $admin = \App\Models\User::where('role', 'admin')->firstOrFail();
        foreach (['/payment-runs', '/payment-runs?tab=terms', '/catalogue', '/spend?tab=centres', '/spend?tab=rates', '/spend?tab=budgets', '/handbook'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
        $order = \App\Models\PurchaseOrder::whereIn('id', DB::table('delivery_schedule_lines')->select('purchase_order_id'))->firstOrFail();
        $this->actingAs($admin)->get('/orders/'.$order->number)->assertOk()->assertSee('Delivery schedule');
    }
}
