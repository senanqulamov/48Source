<?php

namespace Database\Seeders;

use Database\Seeders\Support\Fixture;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/** Additive, local-only extension of the existing tracked workflow dataset. */
class ExtendedWorkflowSeeder extends Seeder
{
    private const BATCH = 'extended-workflows-v1';

    private array $files = [];

    private function tracked(string $table)
    {
        return DB::table($table)->whereIn('id', DB::table('workflow_fixture_records')
            ->where('batch', Fixture::BATCH)->where('table_name', $table)->select('record_id'));
    }

    private function add(string $table, array $values): int
    {
        $id = DB::table($table)->insertGetId(Fixture::stamped($values));
        DB::table('workflow_fixture_records')->insert([
            'batch' => self::BATCH, 'table_name' => $table, 'record_id' => $id, 'created_at' => now(),
        ]);

        return $id;
    }

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }
        if (! Schema::hasTable('workflow_fixture_records')) {
            throw new RuntimeException('Run migrations first.');
        }
        if (! DB::table('workflow_fixture_records')->where('batch', Fixture::BATCH)->where('table_name', 'seed_batch')->exists()) {
            throw new RuntimeException('Install the original workflow dataset first.');
        }
        if (DB::table('workflow_fixture_records')->where('batch', self::BATCH)->where('table_name', 'seed_batch')->exists()) {
            return;
        }
        // Keep the fixture-only guard for identities and transactional records.
        // Contracts may have been created manually while testing the local application.
        // The contracts() phase only reads tracked contracts and never adopts untracked ones.
        foreach (['users', 'suppliers', 'stores', 'rfqs', 'requisitions', 'purchase_orders', 'invoices', 'market_orders'] as $table) {
            if (DB::table($table)->whereNotIn('id', $this->tracked($table)->select('id'))->exists()) {
                throw new RuntimeException("Untracked records in {$table}; use a dedicated fixture database.");
            }
        }
        $untrackedContracts = DB::table('contracts')->whereNotIn('id', $this->tracked('contracts')->select('id'))->count();
        if ($untrackedContracts > 0) {
            Fixture::note('Safety', "Skipping {$untrackedContracts} untracked contract(s); existing contracts will not be changed.");
        }
        foreach (['companies', 'sites', 'company_user', 'cost_centers', 'projects', 'ledger_accounts', 'approval_rules', 'approvals', 'approval_delegations', 'qualification_questions', 'supplier_qualifications', 'service_acts', 'credit_notes', 'contract_clauses', 'contract_templates', 'contract_documents', 'contract_amendments', 'contract_signatures', 'api_keys', 'webhooks', 'integration_logs', 'stock_counts'] as $table) {
            if (! Schema::hasTable($table) || DB::table($table)->exists()) {
                throw new RuntimeException("Missing or already populated {$table}; extension will not overwrite it.");
            }
        }
        try {
            DB::transaction(function (): void {
                $admin = $this->tracked('users')->where('role', 'admin')->first();
                $buyers = $this->tracked('users')->where('role', 'buyer')->orderBy('id')->get();
                if (! $admin || $buyers->isEmpty()) {
                    throw new RuntimeException('Fixture users are missing.');
                }
                $this->organization($buyers);
                $this->stock();
                $this->qualifications($admin->id);
                $this->approvals($admin->id, $buyers);
                $this->serviceAndCredit($admin->id);
                $this->contracts($admin->id);
                $this->integrations($admin->id);
                DB::table('workflow_fixture_records')->insert(['batch' => self::BATCH, 'table_name' => 'seed_batch', 'record_id' => 1, 'created_at' => now()]);
            });
        } catch (\Throwable $e) {
            foreach ($this->files as $path) {
                Storage::disk('files')->delete($path);
            }
            throw $e;
        }
        Fixture::note('Extension', 'Connected new-module fixtures installed. Existing amounts and identities retained.');
    }

    private function organization($buyers): void
    {
        // One legal entity with regional receiving sites keeps original cross-department workflows visible.
        $company = $this->add('companies', ['code' => 'WF-AZ', 'name' => 'Caspian Industrial Operations MMC', 'city' => 'Bakı', 'currency' => 'AZN', 'is_default' => true]);
        $sites = [];
        foreach (['Bakı', 'Sumqayıt', 'Gəncə'] as $i => $city) {
            $sites[$city] = $this->add('sites', ['company_id' => $company, 'code' => 'WF-S'.($i + 1), 'name' => $city.' receiving centre', 'type' => 'warehouse', 'address' => $city.' industrial zone', 'receiving_hours' => '09:00-17:00']);
        }
        $ledger = $this->add('ledger_accounts', ['code' => 'WF-6100', 'name' => 'Operating supplies and services', 'type' => 'expense']);
        $this->add('ledger_accounts', ['code' => 'WF-1500', 'name' => 'Equipment and capital assets', 'type' => 'asset']);
        $this->add('ledger_accounts', ['code' => 'WF-2400', 'name' => 'Input VAT', 'type' => 'tax']);
        $centers = [];
        $projects = [];
        foreach ($buyers->groupBy('department') as $department => $group) {
            $code = count($centers) + 1;
            $centers[$department] = $this->add('cost_centers', ['code' => 'WF-CC'.$code, 'name' => $department, 'owner_id' => $group->first()->id, 'budget_cents' => 150000000]);
            $projects[$department] = $this->add('projects', ['code' => 'WF-P'.$code, 'name' => $department.' annual operating programme', 'manager_id' => $group->first()->id, 'ends_on' => now()->addMonths(6)->toDateString()]);
        }
        foreach ($buyers as $buyer) {
            $this->add('company_user', ['company_id' => $company, 'user_id' => $buyer->id]);
        }
        $users = $buyers->keyBy('id');
        foreach ($this->tracked('rfqs')->get() as $rfq) {
            $buyer = $users->get($rfq->buyer_id);
            $site = $sites[$rfq->delivery_location] ?? reset($sites);
            $assignment = ['cost_center_id' => $centers[$buyer->department], 'project_id' => $projects[$buyer->department]];
            $scope = ['company_id' => $company, 'site_id' => $site];
            DB::table('rfqs')->where('id', $rfq->id)->whereNull('company_id')->update($scope);
            DB::table('rfq_items')->where('rfq_id', $rfq->id)->whereNull('cost_center_id')->whereNull('project_id')->update($assignment);
            foreach ($this->tracked('requisitions')->where('rfq_id', $rfq->id)->get() as $req) {
                DB::table('requisitions')->where('id', $req->id)->whereNull('company_id')->update($scope);
                DB::table('requisition_items')->where('requisition_id', $req->id)->whereNull('cost_center_id')->whereNull('project_id')->update($assignment);
            }
            foreach ($this->tracked('purchase_orders')->where('rfq_id', $rfq->id)->get() as $po) {
                DB::table('purchase_orders')->where('id', $po->id)->whereNull('company_id')->update($scope);
                DB::table('purchase_order_items')->where('purchase_order_id', $po->id)->whereNull('cost_center_id')->whereNull('project_id')->whereNull('ledger_account_id')->update($assignment + ['ledger_account_id' => $ledger]);
            }
        }
        // Do not retroactively apply VAT or change payable amounts of original orders/invoices.
    }

    private function stock(): void
    {
        foreach ($this->tracked('stores')->get() as $store) {
            $wh = DB::table('warehouses')->where('store_id', $store->id)->where('is_default', true)->first();
            $wid = $wh?->id ?? $this->add('warehouses', ['store_id' => $store->id, 'code' => 'WH-01', 'name' => 'Main warehouse', 'is_default' => true]);
            foreach (DB::table('offers')->where('store_id', $store->id)->get() as $offer) {
                // Existing migration backfill is authoritative; fill only missing levels.
                if (DB::table('stock_levels')->where('offer_id', $offer->id)->exists()) {
                    continue;
                }
                $open = DB::table('market_order_items as i')->join('market_orders as o', 'o.id', '=', 'i.market_order_id')->where('i.offer_id', $offer->id)->whereIn('o.status', ['placed', 'confirmed', 'ready'])->get(['i.quantity_milli', 'o.id as order_id']);
                $reserved = (int) $open->sum('quantity_milli');
                $onHand = (int) $offer->stock_milli + $reserved;
                $base = ['store_id' => $store->id, 'offer_id' => $offer->id, 'warehouse_id' => $wid];
                $this->add('stock_levels', $base + ['on_hand_milli' => $onHand, 'reserved_milli' => $reserved, 'reorder_milli' => 10000, 'target_milli' => 100000]);
                if ($onHand > 0) {
                    $this->add('stock_moves', $base + ['type' => 'opening', 'quantity_milli' => $onHand, 'balance_milli' => $onHand, 'reason' => 'Opening fixture balance']);
                }
                foreach ($open as $line) {
                    $this->add('stock_moves', $base + ['type' => 'reserve', 'reserved_milli' => $line->quantity_milli, 'balance_milli' => $onHand, 'market_order_id' => $line->order_id, 'reason' => 'Outstanding marketplace order']);
                }
            }
            $levels = DB::table('stock_levels')->where('warehouse_id', $wid)->get();
            if ($levels->isEmpty()) {
                continue;
            }
            $keeper = $this->tracked('users')->where('store_id', $store->id)->where('role', 'seller')->value('id');
            $count = $this->add('stock_counts', ['number' => 'SC-WF'.$store->id, 'store_id' => $store->id, 'warehouse_id' => $wid, 'status' => 'counting', 'started_by' => $keeper]);
            foreach ($levels as $i => $level) {
                $this->add('stock_count_lines', ['stock_count_id' => $count, 'offer_id' => $level->offer_id, 'system_milli' => $level->on_hand_milli, 'counted_milli' => $i % 2 === 0 ? $level->on_hand_milli : null]);
            }
        }
    }

    private function qualifications(int $admin): void
    {
        $questions = [];
        foreach (['Registered business and tax documentation verified?', 'Can you supply warranty and technical compliance records?', 'Do you maintain a documented delivery quality process?'] as $i => $text) {
            $questions[$i] = ['id' => $this->add('qualification_questions', ['section' => 'Compliance', 'text' => $text, 'type' => 'yes_no', 'weight' => 1, 'position' => $i + 1]), 'text' => $text];
        }
        foreach ($this->tracked('suppliers')->orderBy('id')->get() as $i => $supplier) {
            $user = $this->tracked('users')->where('role', 'supplier')->where('supplier_id', $supplier->id)->value('id');
            $active = $supplier->status === 'active';
            $status = $active ? 'approved' : ($i % 2 ? 'submitted' : 'draft');
            $q = $this->add('supplier_qualifications', ['supplier_id' => $supplier->id, 'status' => $status, 'submitted_by' => $status === 'draft' ? null : $user, 'submitted_at' => $status === 'draft' ? null : now()->subDays(3), 'reviewed_by' => $active ? $admin : null, 'reviewed_at' => $active ? now()->subDay() : null, 'score' => $active ? 100 : null, 'review_note' => $active ? 'Fixture compliance review completed.' : null]);
            foreach ($questions as $question) {
                $this->add('qualification_answers', ['supplier_qualification_id' => $q, 'qualification_question_id' => $question['id'], 'section' => 'Compliance', 'question' => $question['text'], 'type' => 'yes_no', 'weight' => 1, 'value' => $status === 'draft' ? null : 'yes', 'verdict' => $active ? 'ok' : null]);
            }
        }
    }

    private function approvals(int $admin, $buyers): void
    {
        // Only the purchase-order rule is enabled, and completed orders retain approved history.
        $drafts = $this->tracked('purchase_orders')->where('status', 'draft')->orderBy('total_cents')->get();
        $threshold = (int) ($drafts->first()?->total_cents ?? 500000);
        foreach (['purchase_order', 'contract', 'invoice', 'contract_amendment'] as $type) {
            $this->add('approval_rules', ['document' => $type, 'min_cents' => $type === 'purchase_order' ? $threshold : 500000, 'role' => 'admin', 'label' => 'Financial review', 'is_active' => $type === 'purchase_order' && $drafts->isNotEmpty()]);
        }
        foreach ($this->tracked('purchase_orders')->where('status', '!=', 'cancelled')->orderBy('id')->get() as $po) {
            $pending = $po->status === 'draft';
            $this->add('approvals', ['subject_type' => 'purchase_order', 'subject_id' => $po->id, 'step' => 1, 'role' => 'admin', 'label' => 'Financial review', 'status' => $pending ? 'pending' : 'approved', 'amount_cents' => $po->total_cents, 'currency' => $po->currency, 'reference' => $po->number, 'title' => 'Purchase order review', 'supplier_id' => $po->supplier_id, 'requested_by' => $po->buyer_id, 'approver_id' => $pending ? null : $admin, 'decided_at' => $pending ? null : ($po->issued_at ?? $po->created_at), 'comment' => $pending ? null : 'Fixture procurement review completed.', 'created_at' => $po->created_at, 'updated_at' => $po->issued_at ?? $po->created_at]);
        }
        if ($buyers->count() >= 2) {
            $this->add('approval_delegations', ['user_id' => $buyers[0]->id, 'delegate_id' => $buyers[1]->id, 'starts_on' => now()->addDays(7)->toDateString(), 'ends_on' => now()->addDays(14)->toDateString(), 'reason' => 'Planned annual leave']);
        }
    }

    private function serviceAndCredit(int $admin): void
    {
        // Only classify genuine service-unit lines on unreceived orders; never reclassify received goods.
        foreach ($this->tracked('purchase_orders')->whereIn('status', ['in_transit', 'acknowledged'])->get() as $po) {
            if (DB::table('goods_receipts')->where('purchase_order_id', $po->id)->exists() || DB::table('invoices')->where('purchase_order_id', $po->id)->exists()) {
                continue;
            }
            $lines = DB::table('purchase_order_items')->where('purchase_order_id', $po->id)->where('unit', 'service')->get();
            if ($lines->isEmpty()) {
                continue;
            }
            $supplier = $this->tracked('users')->where('supplier_id', $po->supplier_id)->where('role', 'supplier')->value('id');
            foreach ($lines as $line) {
                DB::table('purchase_order_items')->where('id', $line->id)->update(['kind' => 'service']);
                DB::table('rfq_items')->where('id', $line->rfq_item_id)->update(['kind' => 'service']);
                DB::table('requisition_items')->whereIn('requisition_id', $this->tracked('requisitions')->where('rfq_id', $po->rfq_id)->select('id'))->where('name', $line->name)->where('unit', 'service')->update(['kind' => 'service']);
            }
            $accepted = $po->status === 'in_transit' && $po->id % 2 === 0;
            $act = $this->add('service_acts', ['number' => 'SA-WF'.$po->id, 'purchase_order_id' => $po->id, 'supplier_id' => $po->supplier_id, 'status' => $accepted ? 'partly' : 'submitted', 'submitted_by' => $supplier, 'decided_by' => $accepted ? $po->buyer_id : null, 'decided_at' => $accepted ? now() : null, 'decision_note' => $accepted ? 'Partial milestone accepted; remaining work is outstanding.' : null, 'period_from' => now()->subDays(7)->toDateString(), 'period_to' => now()->toDateString(), 'note' => 'Service completion submitted for inspection.']);
            foreach ($lines as $line) {
                $this->add('service_act_lines', ['service_act_id' => $act, 'purchase_order_item_id' => $line->id, 'claimed_milli' => $line->quantity_milli, 'accepted_milli' => $accepted ? intdiv((int) $line->quantity_milli, 2) : null]);
            }
        }
        foreach ($this->tracked('invoices')->where('status', 'approved')->orderBy('id')->limit(12)->get() as $i => $inv) {
            $line = DB::table('invoice_items')->where('invoice_id', $inv->id)->where('quantity_milli', '>=', 1000)->first();
            if (! $line) {
                continue;
            }
            $po = $this->tracked('purchase_orders')->find($inv->purchase_order_id);
            $qty = 1000;
            $net = Fixture::qtyTotal($line->unit_price_cents, $qty);
            $tax = (int) $line->tax_cents === 0 ? 0 : intdiv($net * (int) $line->tax_rate_bp + 5000, 10000);
            $cn = $this->add('credit_notes', ['number' => 'CN-WF'.$inv->id, 'invoice_id' => $inv->id, 'purchase_order_id' => $po->id, 'supplier_id' => $inv->supplier_id, 'status' => 'requested', 'reason' => 'One invoiced unit requires a supplier credit.', 'currency' => $inv->currency, 'total_cents' => $net, 'tax_cents' => $tax, 'requested_by' => $po->buyer_id]);
            $this->add('credit_note_lines', ['credit_note_id' => $cn, 'invoice_item_id' => $line->id, 'quantity_milli' => $qty, 'unit_price_cents' => $line->unit_price_cents, 'total_cents' => $net, 'tax_cents' => $tax]);
        }
    }

    private function contracts(int $admin): void
    {
        $clauses = [];
        foreach (['Delivery' => 'Supplier shall deliver the agreed items at the designated receiving site.', 'Payment' => 'Payment terms: {{payment_terms}}. Payment is subject to accepted delivery and a valid invoice.', 'Quality' => 'Goods and services shall meet the agreed specifications and warranty requirements.'] as $title => $body) {
            $clauses[] = $this->add('contract_clauses', ['category' => 'Commercial', 'title' => $title, 'body' => $body]);
        }
        $this->add('contract_templates', ['name' => 'Standard supply agreement', 'description' => 'Local fixture template for recurring procurement', 'clause_ids' => json_encode($clauses, JSON_THROW_ON_ERROR)]);
        foreach ($this->tracked('contracts')->where('status', 'active')->orderBy('id')->limit(20)->get() as $contract) {
            // Use real downloadable fixture files, never claim an actual signature.
            $text = "Fixture annex - {$contract->number}\nDelivery and quality requirements for this supply agreement.\nSynthetic sample - not a legally executed document.\nAny recorded confirmation is fictional fixture history.";
            $path = 'workflow-fixtures/extended/contract-'.$contract->id.'-'.bin2hex(random_bytes(8)).'.pdf';
            $pdf = $this->pdf($text);
            if (Storage::disk('files')->exists($path)) {
                throw new RuntimeException('Fixture document path already exists.');
            }
            $this->files[] = $path;
            if (! Storage::disk('files')->put($path, $pdf)) {
                throw new RuntimeException('Could not write fixture annex.');
            }
            $doc = $this->add('contract_documents', ['contract_id' => $contract->id, 'kind' => 'annex', 'title' => 'Delivery and quality annex', 'path' => $path, 'original_name' => 'delivery-annex.pdf', 'size' => strlen($pdf), 'uploaded_by' => $contract->owner_id]);
            DB::table('contract_documents')->where('id', $doc)->update(['group_id' => $doc]);
            if ($contract->id % 2 === 0) {
                $owner = $this->tracked('users')->find($contract->owner_id);
                $this->add('contract_signatures', ['contract_document_id' => $doc, 'user_id' => $owner->id, 'party' => 'buyer', 'name' => $owner->name, 'file_hash' => hash('sha256', $pdf), 'signed_at' => now()]);
            }
            $this->add('contract_amendments', ['contract_id' => $contract->id, 'sequence' => 1, 'status' => 'draft', 'reason' => 'Proposed extension of supply period', 'changes' => json_encode(['ends_on' => \Carbon\Carbon::parse($contract->ends_on)->addMonth()->toDateString()], JSON_THROW_ON_ERROR), 'created_by' => $contract->owner_id]);
        }
    }

    private function pdf(string $text): string
    {
        $stream = 'BT /F1 12 Tf 50 780 Td 18 TL ';
        foreach (explode("\n", $text) as $line) {
            $stream .= '('.str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $line).") Tj T*\n";
        }
        $stream .= 'ET';
        $objects = ['<< /Type /Catalog /Pages 2 0 R >>', '<< /Type /Pages /Kids [3 0 R] /Count 1 >>', '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>', '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>', '<< /Length '.strlen($stream)." >>\nstream\n{$stream}\nendstream"];
        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $i => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($i + 1)." 0 obj\n{$object}\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 6\n0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf."trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";
    }

    private function integrations(int $admin): void
    {
        // Revoked key, disabled receiver and historical local-only logs. Never make network calls.
        $key = $this->add('api_keys', ['name' => 'Accounting sandbox (revoked)', 'prefix' => 'fixture', 'token_hash' => hash('sha256', random_bytes(32)), 'can_write' => false, 'calls' => 0, 'revoked_at' => now(), 'created_by' => $admin]);
        $hook = $this->add('webhooks', ['name' => 'Accounting sandbox (disabled)', 'url' => 'https://example.invalid/48source', 'secret' => Crypt::encryptString(bin2hex(random_bytes(32))), 'events' => json_encode(['order.issued'], JSON_THROW_ON_ERROR), 'is_active' => false]);
        foreach ($this->tracked('purchase_orders')->whereNotNull('issued_at')->orderBy('id')->limit(15)->get() as $po) {
            $this->add('integration_logs', ['direction' => 'out', 'channel' => 'webhook', 'event' => 'order.issued', 'reference' => $po->number, 'status' => 'failed', 'message' => 'Synthetic local history; receiver disabled, no network request made.', 'webhook_id' => $hook, 'attempts' => 0]);
        }
    }
}
