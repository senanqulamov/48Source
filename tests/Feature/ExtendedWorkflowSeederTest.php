<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Database\Seeders\ExtendedWorkflowSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExtendedWorkflowSeederTest extends TestCase
{
    public function test_extension_populates_new_modules_and_is_repeatable(): void
    {
        Storage::fake('files');
        $this->seed(DatabaseSeeder::class);
        $tables = ['companies', 'sites', 'company_user', 'cost_centers', 'projects', 'ledger_accounts', 'warehouses', 'stock_levels', 'stock_moves', 'stock_counts', 'stock_count_lines', 'approval_rules', 'approvals', 'approval_delegations', 'qualification_questions', 'supplier_qualifications', 'qualification_answers', 'service_acts', 'service_act_lines', 'credit_notes', 'credit_note_lines', 'contract_documents', 'contract_amendments', 'contract_clauses', 'contract_templates', 'api_keys', 'webhooks', 'integration_logs'];
        $counts = [];
        foreach ($tables as $table) {
            $counts[$table] = DB::table($table)->count();
            $this->assertGreaterThan(0, $counts[$table], $table);
        }
        $this->assertTrue(DB::table('approvals')->where('status', 'pending')->exists());
        $this->assertFalse(DB::table('approvals')->whereColumn('requested_by', 'approver_id')->exists());
        $this->assertFalse(DB::table('webhooks')->where('is_active', true)->exists());
        $this->assertFalse(DB::table('api_keys')->whereNull('revoked_at')->exists());
        $this->assertFalse(DB::table('integration_logs')->where('status', 'pending')->exists());
        foreach (DB::table('offers')->get() as $offer) {
            $levels = DB::table('stock_levels')->where('offer_id', $offer->id);
            $this->assertSame((int) $offer->stock_milli, (int) $levels->sum('on_hand_milli') - (int) $levels->sum('reserved_milli'));
        }
        foreach (DB::table('contract_documents')->get() as $document) {
            Storage::disk('files')->assertExists($document->path);
            $this->assertSame((int) $document->size, strlen(Storage::disk('files')->get($document->path)));
        }
        $original = DB::table('purchase_orders')->orderBy('id')->pluck('total_cents', 'id')->all();
        $this->seed(ExtendedWorkflowSeeder::class);
        $this->seed(DatabaseSeeder::class);
        foreach ($counts as $table => $count) {
            $this->assertSame($count, DB::table($table)->count(), $table);
        }
        $this->assertSame($original, DB::table('purchase_orders')->orderBy('id')->pluck('total_cents', 'id')->all());
    }

    public function test_extension_preserves_untracked_local_contract(): void
    {
        Storage::fake('files');
        // Reproduce a database seeded before update 13, then edited through the app.
        $this->seed([
            \Database\Seeders\ReferenceCatalogSeeder::class,
            \Database\Seeders\BusinessIdentitySeeder::class,
            \Database\Seeders\MarketplaceInventorySeeder::class,
            \Database\Seeders\ProcurementTransactionSeeder::class,
            \Database\Seeders\OperationalHistorySeeder::class,
        ]);
        DB::table('workflow_fixture_records')->insert([
            'batch' => \Database\Seeders\Support\Fixture::BATCH,
            'table_name' => 'seed_batch', 'record_id' => 1, 'created_at' => now(),
        ]);
        $contract = (array) DB::table('contracts')->first();
        unset($contract['id']);
        $contract['number'] = 'CT-LOCAL-TEST';
        $contract['status'] = 'active';
        $id = DB::table('contracts')->insertGetId($contract);
        $before = (array) DB::table('contracts')->where('id', $id)->first();

        $this->seed(ExtendedWorkflowSeeder::class);
        $this->assertSame($before, (array) DB::table('contracts')->where('id', $id)->first());
        $this->assertFalse(DB::table('contract_documents')->where('contract_id', $id)->exists());
        $this->assertFalse(DB::table('contract_amendments')->where('contract_id', $id)->exists());
        $this->assertFalse(DB::table('workflow_fixture_records')->where('table_name', 'contracts')->where('record_id', $id)->exists());
        $this->assertTrue(DB::table('workflow_fixture_records')->where('batch', 'extended-workflows-v1')->where('table_name', 'seed_batch')->exists());
    }
}
