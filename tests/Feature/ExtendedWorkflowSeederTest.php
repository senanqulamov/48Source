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
        Storage::fake('local');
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
            Storage::disk('local')->assertExists($document->path);
            $this->assertSame((int) $document->size, strlen(Storage::disk('local')->get($document->path)));
        }
        $original = DB::table('purchase_orders')->orderBy('id')->pluck('total_cents', 'id')->all();
        $this->seed(ExtendedWorkflowSeeder::class);
        $this->seed(DatabaseSeeder::class);
        foreach ($counts as $table => $count) {
            $this->assertSame($count, DB::table($table)->count(), $table);
        }
        $this->assertSame($original, DB::table('purchase_orders')->orderBy('id')->pluck('total_cents', 'id')->all());
    }
}
