<?php

namespace Database\Seeders;

use App\Models\BuyingPolicy;
use App\Models\Carrier;
use App\Models\Category;
use App\Models\CategoryPlan;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\NetworkConnection;
use App\Models\NetworkEvent;
use App\Models\Project;
use App\Models\ProjectMilestone;
use App\Models\PurchaseOrder;
use App\Models\SavingsInitiative;
use App\Models\Shipment;
use App\Models\StockLevel;
use App\Models\StorageBin;
use App\Models\Supplier;
use App\Models\SupplierDocument;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseTask;
use App\Models\WbsElement;
use App\Services\CategoryStrategy;
use App\Services\RiskService;
use App\Services\WarehouseOps;
use App\Services\WorkforceService;
use Database\Seeders\Support\Fixture;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Additive, local-only data for the planning and logistics modules so none of them opens empty:
 * category strategy and a savings pipeline, guided-buying policies, project WBS and milestones,
 * supplier risk, the business network, warehouse bins and tasks, carriers and shipments, and the
 * workforce with leave. It wires everything to records that already exist, and runs once.
 */
class ModuleDepthSeeder extends Seeder
{
    private const BATCH = 'module-depth-v1';

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }
        foreach (['buying_policies', 'category_plans', 'savings_initiatives', 'wbs_elements', 'storage_bins', 'warehouse_tasks', 'carriers', 'shipments', 'employees', 'leave_requests', 'network_connections'] as $t) {
            if (! Schema::hasTable($t)) {
                return;
            }
        }
        $records = DB::table('workflow_fixture_records');
        if (! (clone $records)->where('batch', Fixture::BATCH)->where('table_name', 'seed_batch')->exists()
            || (clone $records)->where('batch', self::BATCH)->where('table_name', 'seed_batch')->exists()) {
            return;
        }
        // Never mix with records a person entered by hand.
        foreach (['buying_policies', 'carriers', 'shipments', 'employees', 'storage_bins', 'category_plans'] as $table) {
            if (DB::table($table)->exists()) {
                Fixture::note('Safety', "Skipping module examples: {$table} already has records.");

                return;
            }
        }
        $admin = User::where('role', 'admin')->orderBy('id')->first();
        $buyers = User::whereIn('role', ['admin', 'buyer'])->where('status', 'active')->orderBy('id')->get();
        if (! $admin) {
            return;
        }

        DB::transaction(function () use ($admin, $buyers): void {
            $this->categoryStrategy($buyers);
            $this->buyingPolicies();
            $this->projectDepth();
            $this->warehouse($admin);
            $this->transport();
            $this->network();
            DB::table('workflow_fixture_records')->insert(['batch' => self::BATCH, 'table_name' => 'seed_batch', 'record_id' => 1, 'created_at' => now()]);
        });

        // Workforce and risk are built from existing users and records; both are idempotent.
        $this->workforce();
        $this->riskVariety($admin);
        app(RiskService::class)->recompute();

        Fixture::note('Modules', 'Category strategy, savings pipeline, buying policies, project WBS and milestones, warehouse bins and tasks, carriers and shipments, workforce, leave, supplier risk and the business network added.');
    }

    /** A strategy per top category and a savings pipeline spread across the three stages. */
    private function categoryStrategy($buyers): void
    {
        $rows = app(CategoryStrategy::class)->rows(now()->year)->take(10);
        $levers = array_keys(SavingsInitiative::LEVERS);
        $stages = ['realized', 'in_progress', 'identified', 'in_progress', 'identified'];
        foreach ($rows as $i => $r) {
            if ($r['spend'] <= 0 && $r['suppliers'] <= 0) {
                continue;
            }
            CategoryPlan::create([
                'category_id' => $r['category']->id,
                'strategy' => $r['auto'],
                'target_saving_cents' => $r['spend'] > 0 ? intdiv($r['spend'] * 6, 100) : 500000,
                'lead_id' => $buyers->isNotEmpty() ? $buyers[$i % $buyers->count()]->id : null,
                'review_on' => now()->addMonths(2 + ($i % 4))->toDateString(),
                'note' => CategoryStrategy::QUADRANTS[$r['auto']][1],
            ]);
            if ($i < 7) {
                SavingsInitiative::create([
                    'category_id' => $r['category']->id,
                    'title' => [
                        'Consolidate to two suppliers', 'Renegotiate the framework price', 'Substitute a cheaper equivalent',
                        'Cut rush orders through planning', 'Tender the annual volume', 'Standardise the specification', 'Shift to a contract price',
                    ][$i % 7],
                    'lever' => $levers[$i % count($levers)],
                    'target_cents' => $r['spend'] > 0 ? intdiv($r['spend'] * (3 + $i % 5), 100) : 400000,
                    'stage' => $stages[$i % count($stages)],
                    'owner_id' => $buyers->isNotEmpty() ? $buyers[$i % $buyers->count()]->id : null,
                ]);
            }
        }
    }

    /** A buying policy for the top categories, each pointing at the supplier that already wins most of its spend. */
    private function buyingPolicies(): void
    {
        foreach (Category::query()->limit(10)->get() as $i => $category) {
            $topSupplier = PurchaseOrder::query()->join('rfqs', 'rfqs.id', '=', 'purchase_orders.rfq_id')
                ->where('rfqs.category_id', $category->id)->whereNotIn('purchase_orders.status', ['draft', 'cancelled'])
                ->selectRaw('purchase_orders.supplier_id, sum(purchase_orders.total_cents) as s')
                ->groupBy('purchase_orders.supplier_id')->orderByDesc('s')->first();
            $suppliers = PurchaseOrder::query()->join('rfqs', 'rfqs.id', '=', 'purchase_orders.rfq_id')
                ->where('rfqs.category_id', $category->id)->distinct('purchase_orders.supplier_id')->count('purchase_orders.supplier_id');
            BuyingPolicy::create([
                'category_id' => $category->id,
                'channel' => $suppliers >= 3 ? 'rfq' : ($topSupplier ? 'contract' : 'rfq'),
                'preferred_supplier_id' => $topSupplier?->supplier_id,
                'threshold_cents' => [500000, 1000000, 2000000][$i % 3],
                'require_quotes' => $suppliers >= 3 ? 3 : 0,
                'is_active' => true,
            ]);
        }
    }

    /** Each budgeted project gets a three-line work breakdown and a few milestones. */
    private function projectDepth(): void
    {
        $plans = [
            [['1.1', 'Design & engineering', 20, 80], ['1.2', 'Procurement', 45, 45], ['1.3', 'Construction', 35, 10]],
            [['1.1', 'Mobilisation', 15, 100], ['1.2', 'Supply', 55, 60], ['1.3', 'Commissioning', 30, 0]],
        ];
        foreach (Project::whereNotNull('budget_cents')->where('budget_cents', '>', 0)->orderBy('id')->get() as $p => $project) {
            $plan = $plans[$p % count($plans)];
            foreach ($plan as $s => [$code, $name, $pct, $prog]) {
                WbsElement::create([
                    'project_id' => $project->id, 'code' => $code, 'name' => $name,
                    'budget_cents' => intdiv((int) $project->budget_cents * $pct, 100), 'progress' => $prog, 'sort' => $s + 1,
                ]);
            }
            $ms = [
                ['Award main package', now()->subDays(20), 'done'],
                ['First delivery on site', now()->addDays(14), 'open'],
                ['Practical completion', now()->addMonths(3), 'open'],
            ];
            foreach ($ms as [$title, $due, $status]) {
                ProjectMilestone::create([
                    'project_id' => $project->id, 'title' => $title, 'due_on' => $due->toDateString(),
                    'status' => $status, 'done_at' => $status === 'done' ? $due : null,
                ]);
            }
        }
    }

    /** Bins in every warehouse, then put-away tasks from recent receipts plus a pick and a move. */
    private function warehouse(User $admin): void
    {
        foreach (Warehouse::where('status', 'active')->orderBy('id')->get() as $w) {
            foreach ([['RCV-01', 'receiving'], ['A-01-01', 'picking'], ['A-01-02', 'picking'], ['A-02-01', 'picking'], ['BULK-01', 'bulk'], ['SHP-01', 'shipping']] as [$code, $type]) {
                StorageBin::create([
                    'warehouse_id' => $w->id, 'code' => $code, 'bin_type' => $type,
                    'capacity_milli' => 100000, 'used_milli' => random_int(15000, 92000),
                ]);
            }
        }
        app(WarehouseOps::class)->generatePutaway($admin);
        // A couple of outstanding picks and a move, against real stock.
        foreach (StockLevel::with('warehouse')->where('on_hand_milli', '>', 0)->inRandomOrder()->limit(6)->get() as $i => $lvl) {
            $bin = StorageBin::where('warehouse_id', $lvl->warehouse_id)->where('bin_type', 'picking')->first();
            WarehouseTask::create([
                'warehouse_id' => $lvl->warehouse_id, 'kind' => $i % 3 === 0 ? 'move' : 'pick',
                'offer_id' => $lvl->offer_id, 'bin_from_id' => $bin?->id, 'qty_milli' => 3000 + $i * 1500,
                'status' => 'open', 'reference' => $i % 3 === 0 ? null : 'SO-'.(2300 + $i),
            ]);
        }
    }

    /** Carriers, then shipments built from inbound orders with a mix of planned, in transit and delivered. */
    private function transport(): void
    {
        $carriers = collect([
            ['Caspian Logistics', 'CLG', 'road', 44],
            ['Baku Air Cargo', 'BAC', 'air', 39],
            ['Khazar Sea Freight', 'KSF', 'sea', 41],
            ['Silk Road Express', 'SRE', 'road', 37],
        ])->map(fn ($c) => Carrier::create(['name' => $c[0], 'code' => $c[1], 'mode' => $c[2], 'rating_tenths' => $c[3], 'is_active' => true]));

        $inbound = PurchaseOrder::whereIn('status', ['issued', 'acknowledged', 'in_transit', 'delivered'])->with('supplier')->latest('id')->limit(20)->get();
        $plan = [
            ['delivered', -2], ['delivered', 3], ['in_transit', null], ['planned', null],
            ['delivered', -1], ['in_transit', null], ['delivered', 4], ['planned', null],
        ];
        $chunks = $inbound->chunk(2)->values();
        foreach ($plan as $k => [$status, $offset]) {
            if (! isset($chunks[$k])) {
                break;
            }
            $carrier = $carriers[$k % $carriers->count()];
            $shipment = Shipment::create([
                'reference' => 'SHP-'.str_pad((string) (2200 + $k), 5, '0', STR_PAD_LEFT),
                'carrier_id' => $carrier->id, 'mode' => $carrier->mode,
                'origin' => $chunks[$k]->first()->supplier?->name ?? 'Supplier DC', 'destination' => 'Baku distribution hub',
                'status' => $status,
                'planned_pickup' => now()->subDays(6 - $k)->toDateString(),
                'planned_delivery' => now()->subDays(3 - $k)->toDateString(),
                'delivered_at' => $status === 'delivered' ? now()->subDays(max(0, 3 - $k))->addDays($offset ?? 0) : null,
                'freight_cents' => random_int(60000, 320000),
            ]);
            $shipment->orders()->sync($chunks[$k]->pluck('id')->all());
        }
    }

    /** Connect part of the supplier base and log a little exchange activity. */
    private function network(): void
    {
        foreach (Supplier::orderByDesc('rating_tenths')->limit(14)->get() as $i => $s) {
            $status = match (true) {
                $i < 6 => 'connected',
                $i < 9 => 'invited',
                $i === 9 => 'suspended',
                default => null,
            };
            if (! $status) {
                continue;
            }
            NetworkConnection::create(['supplier_id' => $s->id, 'status' => $status, 'since' => $status === 'connected' ? now()->subDays(20 + $i) : null]);
            NetworkEvent::create(['supplier_id' => $s->id, 'kind' => 'message', 'direction' => 'out', 'detail' => 'Connection '.$status, 'created_at' => now()->subDays(20 + $i)]);
        }
    }

    /** A realistic spread of supplier risk: a few suppliers carry weak ratings, expired documents and
     *  late deliveries together (high), a few carry one factor (medium), the rest stay low. */
    private function riskVariety(User $admin): void
    {
        $types = ['tax', 'insurance', 'iso', 'registration', 'bank', 'other'];
        // Only suppliers that actually have delivered orders, so lateness shows as delivery risk.
        $withDeliveries = PurchaseOrder::where('status', 'delivered')->whereNotNull('expected_at')->distinct()->pluck('supplier_id');
        $problem = Supplier::whereIn('id', $withDeliveries)->orderBy('id')->limit(6)->get();
        foreach ($problem->values() as $i => $s) {
            $severe = $i < 3;
            $data = ['rating_tenths' => $severe ? [8, 10, 12][$i] : [20, 26, 23][$i - 3]];
            if ($i < 2) {
                $data['status'] = 'blocked'; // a couple of blocked vendors still on record
            }
            $s->update($data);
            for ($d = 0; $d < ($severe ? 3 : 1); $d++) {
                SupplierDocument::create([
                    'supplier_id' => $s->id, 'type' => $types[($i + $d) % 6], 'title' => 'Expired '.$types[($i + $d) % 6].' certificate',
                    'expires_on' => now()->subDays(20 + $i * 10 + $d * 14)->toDateString(), 'status' => 'verified', 'uploaded_by' => $admin->id,
                ]);
            }
            foreach (PurchaseOrder::where('supplier_id', $s->id)->where('status', 'delivered')->whereNotNull('expected_at')->get() as $j => $po) {
                $po->update(['delivered_at' => \Illuminate\Support\Carbon::parse($po->expected_at)->addDays($severe ? 8 + $j * 3 : 5)]);
            }
        }
    }

    /** Build the workforce from staff accounts, give them authority, and add a little leave. */
    private function workforce(): void
    {
        app(WorkforceService::class)->seedFromUsers();
        $depts = ['Procurement', 'Finance', 'Operations', 'Engineering', 'Logistics'];
        $positions = ['Buyer', 'Category manager', 'Analyst', 'Head of procurement', 'Coordinator'];
        $limits = [2000000, 5000000, 1000000, 20000000, 3000000];
        $heads = [];
        foreach (Employee::orderBy('id')->get() as $i => $emp) {
            $d = $i % count($depts);
            $isHead = ! isset($heads[$d]) && $i >= count($depts);
            $emp->update([
                'department' => $emp->department ?: $depts[$d],
                'position' => $isHead ? 'Head of '.strtolower($depts[$d]) : $positions[$i % count($positions)],
                'approval_limit_cents' => $isHead ? 20000000 : $limits[$i % count($limits)],
                'manager_id' => $heads[$d] ?? null,
            ]);
            if ($isHead) {
                $heads[$d] = $emp->id;
            }
        }
        $sample = Employee::inRandomOrder()->limit(4)->get();
        foreach ($sample as $k => $emp) {
            $from = now()->addDays(3 + $k * 4);
            LeaveRequest::create([
                'employee_id' => $emp->id, 'kind' => ['annual', 'sick', 'annual', 'unpaid'][$k % 4],
                'from_on' => $from->toDateString(), 'to_on' => $from->copy()->addDays(4 + $k)->toDateString(),
                'status' => $k === 0 ? 'approved' : 'pending',
            ]);
        }
    }
}
