<?php

namespace Database\Seeders;

use App\Models\ApprovalDelegation;
use App\Models\Company;
use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeDocument;
use App\Models\Holiday;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\LineAssignment;
use App\Models\LineRule;
use App\Models\Position;
use App\Models\Requisition;
use App\Models\Site;
use App\Models\User;
use App\Services\ChecklistService;
use App\Services\MessageService;
use App\Services\WorkforceService;
use Database\Seeders\Support\Fixture;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * The organisation that the rest of the fixtures live in: one holding, its companies, their sites and departments,
 * and every staff account placed in them with a position, a manager and a place of work.
 * Then everything that hangs on people: who does what on a purchase, the company and department of every
 * purchase, time off, joining checklists, personal documents, messages and sign-ins.
 * Runs last and once: it reads the users and the purchases the earlier phases made.
 */
class OrganizationSeeder extends Seeder
{
    /**
     * unit code => [name, city, sites [code, name, type, address], departments [name, people, family, inside]].
     * "Office" families are filled with the office accounts, "field" families with the people who work on site.
     */
    private const UNITS = [
        'WF-GRP' => ['Caspian Industrial Group', 'Bakı', [['WF-HQ', 'Head office', 'office', 'Neftçilər prospekti 153, Bakı']], [
            ['Group management', 3, 'board', null], ['Group procurement', 8, 'buying', null], ['Group finance', 6, 'finance', null], ['Internal audit', 3, 'audit', null], ['Information technology', 4, 'it', null]]],
        'WF-AZ' => ['Caspian Industrial Operations MMC', 'Bakı', [], [
            ['Management', 2, 'lead', null], ['Procurement', 12, 'buying', null], ['Operations', 13, 'ops', null], ['Engineering', 12, 'eng', null], ['Finance', 5, 'finance', null],
            ['Facilities', 8, 'facility', null], ['Warehouse', 8, 'store', null]]],
        'WF-CON' => ['Caspian Construction MMC', 'Sumqayıt', [['WF-C1', 'Sumqayıt construction yard', 'warehouse', 'Sumqayıt industrial zone, plot 14'], ['WF-C2', 'Block B building site', 'site', 'Sumqayıt, 12th district']], [
            ['Management', 2, 'lead', null], ['Site construction', 8, 'build', null], ['Design and engineering', 6, 'eng', null], ['Procurement', 5, 'buying', null], ['Health and safety', 3, 'safety', null],
            ['Finance', 3, 'finance', null], ['Concrete works', 4, 'concrete', 'Site construction'], ['Site store', 3, 'store', null]]],
        'WF-HOS' => ['Caspian Hospitality MMC', 'Bakı', [['WF-H1', 'Hotel central store', 'store', 'Bakı, Bulvar 2'], ['WF-H2', 'Kitchen cold store', 'store', 'Bakı, Bulvar 2, service wing']], [
            ['Management', 2, 'lead', null], ['Purchasing', 3, 'buying', null], ['Finance', 2, 'finance', null], ['Kitchen', 6, 'kitchen', null], ['Housekeeping', 5, 'house', null], ['Front office', 4, 'front', null]]],
        'WF-LOG' => ['Caspian Logistics MMC', 'Gəncə', [['WF-L1', 'Gəncə depot', 'depot', 'Gəncə, Nizami prospekti 201'], ['WF-L2', 'Fleet workshop', 'other', 'Gəncə industrial zone']], [
            ['Management', 2, 'lead', null], ['Finance', 2, 'finance', null], ['Fleet', 6, 'fleet', null], ['Dispatch', 4, 'dispatch', null], ['Warehouse operations', 5, 'store', null]]],
    ];

    private const FIELD = ['facility', 'store', 'concrete', 'kitchen', 'house', 'front', 'fleet', 'dispatch'];

    /** family => positions after the head, taken in turn. */
    private const JOBS = [
        'board' => ['Chief operating officer', 'Executive assistant'], 'lead' => ['Deputy director'], 'buying' => ['Senior buyer', 'Buyer', 'Category manager', 'Buyer', 'Procurement analyst'],
        'finance' => ['Financial controller', 'Accountant', 'Accounts payable specialist'], 'audit' => ['Auditor'], 'it' => ['System administrator', 'IT specialist'],
        'ops' => ['Operations coordinator', 'Planner', 'Supervisor'], 'eng' => ['Senior engineer', 'Engineer', 'Technician'], 'facility' => ['Facilities technician'],
        'store' => ['Warehouse keeper', 'Storekeeper', 'Forklift operator'], 'build' => ['Site engineer', 'Foreman', 'Site engineer'], 'safety' => ['Safety officer'], 'concrete' => ['Concrete worker'],
        'kitchen' => ['Chef', 'Cook', 'Cook'], 'house' => ['Housekeeper'], 'front' => ['Receptionist'], 'fleet' => ['Driver', 'Driver', 'Mechanic'], 'dispatch' => ['Dispatcher'],
    ];

    /** position => [grade, approval limit in the smallest unit, no limit]. Positions not named here approve nothing. */
    private const AUTHORITY = ['Chief executive officer' => [1, null, true], 'Chief operating officer' => [2, 100000000, false], 'General director' => [2, 50000000, false], 'Deputy director' => [3, 20000000, false],
        'Financial controller' => [4, 5000000, false], 'Senior buyer' => [5, 2000000, false], 'Category manager' => [5, 2000000, false], 'Buyer' => [6, 500000, false]];

    public function run(): void
    {
        if (app()->environment(['production', 'staging']) || Company::where('is_group', true)->exists()) {
            return;
        }
        $admin = User::where('role', 'admin')->orderBy('id')->first();
        if (! $admin || ! Company::exists()) {
            return;
        }
        Auth::setUser($admin);
        DB::transaction(function () use ($admin): void {
            $this->fieldStaff();
            app(WorkforceService::class)->seedFromUsers();
            [$units, $deps] = $this->structure();
            $people = $this->place($units, $deps, $admin);
            $this->purchases($units, $people);
            $this->rules($units, $deps, $people, $admin);
            $this->workforce($people, $admin);
            $this->messages($people, $admin);
            $this->signIns();
        }, attempts: 1);
        Auth::logout();
        Fixture::note('Organisation', '1 holding, 4 companies, '.Site::count().' sites, '.Department::count().' departments, '.Employee::count().' people, each of them a user.');
    }

    /** @return array{0: array<string, Company>, 1: array<string, array<int, array{0: Department, 1: string}>>} */
    private function structure(): array
    {
        $units = [];
        $deps = [];
        $group = null;
        foreach (self::UNITS as $code => [$name, $city, $sites, $departments]) {
            $unit = Company::firstOrNew(['code' => $code]);
            $unit->fill(['name' => $name, 'city' => $city, 'currency' => 'AZN', 'is_active' => true, 'is_group' => $code === 'WF-GRP', 'parent_id' => $code === 'WF-GRP' ? null : $group?->id,
                'address' => $unit->address ?: $city.', Azərbaycan', 'tax_number' => $unit->tax_number ?: '99'.str_pad((string) (crc32($code) % 100000000), 8, '0', STR_PAD_LEFT)])->save();
            $group ??= $unit;
            $units[$code] = $unit;
            foreach ($sites as [$siteCode, $siteName, $type, $address]) {
                Site::firstOrCreate(['code' => $siteCode], ['company_id' => $unit->id, 'name' => $siteName, 'type' => $type, 'address' => $address, 'receiving_hours' => $type === 'office' ? '09:00-18:00' : '08:00-17:00']);
            }
            foreach ($departments as [$depName, $count, $family, $inside]) {
                $parent = $inside ? collect($deps[$code])->first(fn ($d) => $d[0]->name === $inside)[0]->id : null;
                $deps[$code][] = [Department::create(['name' => $depName, 'company_id' => $unit->id, 'parent_id' => $parent]), $family, $count];
            }
        }
        // Cost centres made by an earlier phase carry department names: give the matching departments their centre.
        foreach (DB::table('cost_centers')->get(['id', 'name']) as $cc) {
            Department::where('name', $cc->name)->whereNull('cost_center_id')->limit(1)->update(['cost_center_id' => $cc->id]);
        }

        return [$units, $deps];
    }

    /**
     * Every staff account gets a department, a position, a manager, a site and a first day.
     *
     * @return array<int, array{e: Employee, unit: string, dep: Department, family: string, head: bool}> keyed by user id
     */
    /**
     * The people of the company who work on site: storekeepers, drivers, cooks, technicians. They are company accounts
     * like everybody else in Workforce. The staff of the marketplace stores are not: they belong to their store.
     */
    private function fieldStaff(): void
    {
        if (User::where('email', 'like', 'workflow.staff.%')->exists()) {
            return;
        }
        $now = Fixture::now();
        $seats = 0;
        foreach (self::UNITS as [, , , $departments]) {
            foreach ($departments as [, $count, $family]) {
                $seats += in_array($family, self::FIELD, true) ? $count : 0;
            }
        }
        for ($i = 0; $i < $seats; $i++) {
            Fixture::insert('users', Fixture::stamped(['name' => BusinessIdentitySeeder::person($i + 520), 'email' => "workflow.staff.$i@example.test", 'password' => Fixture::passwordHash(),
                'role' => 'buyer', 'status' => 'active', 'department' => 'Operations', 'email_verified_at' => $now], $now), true);
        }
    }

    private function place(array $units, array $deps, User $admin): array
    {
        $staff = Employee::whereNotNull('user_id')->with('user:id,role,name')->orderBy('user_id')->get();
        $onSite = fn ($e) => str_starts_with((string) $e->email, 'workflow.staff.');
        $office = $staff->filter(fn ($e) => ! $onSite($e) && $e->user_id !== $admin->id)->values();
        $field = $staff->filter($onSite)->values();
        // The buyer account named in the fixture notes stays a working buyer, with purchases of their own.
        $demo = $office->first(fn ($e) => $e->email === 'workflow.buyer.0@example.test');
        $office = $office->reject(fn ($e) => $demo && $e->id === $demo->id)->values();
        $position = function (string $name): Position {
            [$grade, $limit, $none] = self::AUTHORITY[$name] ?? (str_starts_with($name, 'Head of') ? [4, 10000000, false] : [7, null, false]);

            return Position::updateOrCreate(['name' => $name], ['grade' => $grade, 'approval_limit_cents' => $limit, 'no_limit' => $none,
                'role_id' => \App\Support\CompanyRoles::id(\App\Support\CompanyRoles::guess($name))]);
        };
        $people = [];
        $heads = [];
        $now = Fixture::now();
        foreach ($deps as $code => $list) {
            $unit = $units[$code];
            $sites = Site::where('company_id', $unit->id)->orderBy('id')->get();
            foreach ($list as [$dep, $family, $count]) {
                $pool = in_array($family, self::FIELD, true) ? $field : $office;
                for ($n = 0; $n < $count; $n++) {
                    // The administrator runs the systems of the group; the other seats go to the next person in the queue.
                    $e = match (true) {
                        $family === 'it' && $n === 1 => $staff->firstWhere('user_id', $admin->id),
                        $code === 'WF-AZ' && $family === 'buying' && $n === 1 && $demo !== null => $demo,
                        default => $pool->shift() ?? $office->shift() ?? $field->shift(),
                    };
                    if (! $e) {
                        continue;
                    }
                    $title = $n === 0
                        ? match ($family) { 'board' => 'Chief executive officer', 'lead' => 'General director', default => 'Head of '.mb_strtolower($dep->name) }
                        : self::JOBS[$family][($n - 1) % count(self::JOBS[$family])];
                    $site = $sites->isEmpty() ? null : (in_array($family, ['store', 'concrete', 'build', 'fleet', 'kitchen'], true) ? $sites->last() : $sites->first());
                    $seed = crc32($e->email.$code);
                    $e->update(['department_id' => $dep->id, 'position_id' => $position($title)->id, 'site_id' => $site?->id, 'manager_id' => null, 'approval_limit_cents' => null,
                        'join_date' => $now->subDays(120 + $seed % 2400)->toDateString(), 'phone' => '+994 12 '.str_pad((string) ($seed % 10000000), 7, '0', STR_PAD_LEFT),
                        'employment' => $family === 'concrete' || ($seed % 11 === 0) ? 'full_fixed' : 'full_permanent']);
                    DB::table('users')->where('id', $e->user_id)->update(['department' => $dep->name, 'position' => $title, 'created_at' => $now->subDays(120 + $seed % 2400), 'email_verified_at' => $now->subDays(119 + $seed % 2400), 'phone' => $e->phone]);
                    if ($n === 0) {
                        $dep->update(['head_id' => $e->id]);
                        $heads[$dep->id] = $e->id;
                    }
                    $people[$e->user_id] = ['e' => $e, 'unit' => $code, 'dep' => $dep, 'family' => $family, 'head' => $n === 0];
                }
            }
        }
        // The line of command: people report to the head of their department, heads to the director of the company,
        // directors to the chief executive of the holding.
        $chief = collect($people)->first(fn ($p) => $p['family'] === 'board' && $p['head'])['e'];
        foreach ($units as $code => $unit) {
            $mine = collect($people)->where('unit', $code);
            $director = $mine->first(fn ($p) => in_array($p['family'], ['board', 'lead'], true) && $p['head'])['e'];
            $unit->update(['head_id' => $director->id]);
            foreach ($mine as $p) {
                $boss = $p['head'] ? ($p['dep']->parent_id ? $heads[$p['dep']->parent_id] : ($p['e']->id === $director->id ? ($director->id === $chief->id ? null : $chief->id) : $director->id)) : $heads[$p['dep']->id];
                Employee::whereKey($p['e']->id)->update(['manager_id' => $boss]);
            }
            // Whoever keeps the stock of a site receives what is delivered there.
            $keepers = $mine->filter(fn ($p) => $p['family'] === 'store')->values();
            if ($keepers->isEmpty()) {
                $keepers = $mine->filter(fn ($p) => in_array($p['family'], self::FIELD, true) && $p['head'])->values();
            }
            foreach (Site::where('company_id', $unit->id)->where('type', '!=', 'office')->orderBy('id')->get() as $i => $site) {
                $site->update(['keeper_id' => $keepers->isEmpty() ? null : $keepers[$i % $keepers->count()]['e']->user_id]);
            }
        }
        // Access follows the structure: a person works in their own company, the people of the holding in all of them.
        DB::table('company_user')->delete();
        foreach ($people as $userId => $p) {
            foreach ($p['unit'] === 'WF-GRP' ? $units : [$units[$p['unit']]] as $unit) {
                DB::table('company_user')->insert(['company_id' => $unit->id, 'user_id' => $userId, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
        // What an earlier phase made before the structure existed.
        Department::whereNull('company_id')->whereDoesntHave('employees')->delete();
        Position::whereDoesntHave('employees')->delete();

        return $people;
    }

    /**
     * Every purchase belongs to the company and the department of the person who asked for it,
     * and passes through different hands: the head of the department approves the need, a buyer of the company
     * sources and orders, the keeper of the site receives.
     */
    /**
     * Requests that are still on their way: waiting for approval, approved and not yet sourced, and a few sent back.
     * Asked for by people outside procurement, so that "for whom" is a real department.
     */
    private function waiting(array $people): void
    {
        $now = Fixture::now();
        $office = User::whereIn('id', array_keys($people))->where('role', 'buyer')->orderBy('id')->pluck('id')
            ->filter(fn ($id) => $people[$id]['family'] !== 'buying' && ! $people[$id]['head'])->values();
        $sources = DB::table('requisitions')->where('status', 'converted')->orderByDesc('id')->limit(40)->get()->values();
        $last = (int) DB::table('requisitions')->count();
        $plan = [
            ['pending', 0], ['pending', 0], ['pending', 1], ['pending', 1], ['pending', 1], ['pending', 2], ['pending', 4],
            ['approved', 1], ['approved', 1], ['approved', 2], ['approved', 2], ['approved', 5],
            ['rejected', 3], ['rejected', 8], ['rejected', 12],
        ];
        $why = ['Köhnə avadanlıq sıradan çıxıb, əvəzlənməlidir.', 'Yeni obyektin açılışı üçün lazımdır.', 'Ehtiyat tükənir, növbəti ay üçün sifariş.', 'Layihə qrafikinə görə tələb olunur.'];
        $no = ['Bu il üçün büdcədə nəzərdə tutulmayıb.', 'Anbarda kifayət qədər ehtiyat var.', 'Miqdar əsaslandırılmayıb, yenidən hesablayın.'];
        foreach ($plan as $n => [$status, $days]) {
            if ($office->isEmpty() || $sources->isEmpty()) {
                return;
            }
            $src = $sources[($n * 3) % $sources->count()];
            $asked = $now->subDays($days)->setTime(9 + $n % 7, 10 + $n * 3 % 45);
            $decided = $status === 'pending' ? null : min($asked->addHours(4 + $n % 20), $now->subMinutes(30));
            $big = (int) $src->total_cents >= 2500000;
            $id = Fixture::insert('requisitions', Fixture::stamped([
                'number' => sprintf('REQ-%d-W%04d', $now->year, $last + $n + 1),
                'requester_id' => $office[($n * 7) % $office->count()], 'category_id' => $src->category_id,
                'title' => $src->title, 'justification' => $why[$n % count($why)],
                'needed_by' => $now->addDays(18 + $n * 2)->toDateString(), 'currency' => $src->currency,
                'total_cents' => $src->total_cents, 'status' => $status,
                'submitted_at' => $asked->addMinutes(20), 'decided_at' => $decided,
            ], $asked), true);
            foreach (DB::table('requisition_items')->where('requisition_id', $src->id)->get() as $item) {
                $row = (array) $item;
                unset($row['id']);
                DB::table('requisition_items')->insert(['requisition_id' => $id, 'created_at' => $asked, 'updated_at' => $asked] + $row);
            }
            $first = ['pending' => 'pending', 'approved' => 'approved', 'rejected' => 'rejected'][$status];
            Fixture::insert('requisition_approvals', Fixture::stamped([
                'requisition_id' => $id, 'step' => 1, 'role' => 'buyer', 'label' => 'Procurement review', 'status' => $first,
                'approver_id' => $status === 'pending' ? null : $src->requester_id,
                'comment' => $status === 'rejected' ? $no[$n % count($no)] : null, 'decided_at' => $decided,
            ], $asked));
            if ($big && $status !== 'rejected') {
                Fixture::insert('requisition_approvals', Fixture::stamped([
                    'requisition_id' => $id, 'step' => 2, 'role' => 'admin', 'label' => 'Head of procurement',
                    'status' => $status === 'approved' ? 'approved' : 'waiting',
                    'approver_id' => $status === 'approved' ? $src->requester_id : null, 'decided_at' => $status === 'approved' ? $decided : null,
                ], $asked));
            }
        }
    }

    private function purchases(array $units, array $people): void
    {
        $this->waiting($people);
        $siteOf = [];
        $buyersOf = [];
        foreach ($units as $code => $unit) {
            $siteOf[$code] = Site::where('company_id', $unit->id)->orderByRaw("case when type = 'office' then 1 else 0 end")->orderBy('id')->pluck('id')->all();
            $buyersOf[$code] = collect($people)->filter(fn ($p) => $p['unit'] === $code && $p['family'] === 'buying' && ! $p['head'])->keys()->values()->all();
        }
        // A company without buyers of its own is served by the buyers of the holding.
        foreach ($buyersOf as $code => $list) {
            $buyersOf[$code] = $list ?: $buyersOf['WF-GRP'];
        }
        $headOf = [];
        foreach ($people as $userId => $p) {
            if ($p['head']) {
                $headOf[$p['dep']->id] = $userId;
            }
        }
        $heads = [];
        foreach ($units as $code => $unit) {
            $heads[$code] = $unit->fresh()->head?->user_id;
        }
        $director = fn (string $code) => $heads[$code];
        $adminId = User::where('role', 'admin')->orderBy('id')->value('id');
        $place = function (int $userId, int $n) use ($units, $people, $siteOf, $buyersOf): ?array {
            $p = $people[$userId] ?? null;
            if (! $p) {
                return null;
            }

            return ['scope' => ['company_id' => $units[$p['unit']]->id, 'site_id' => $siteOf[$p['unit']][$n % count($siteOf[$p['unit']])] ?? null], 'buyer' => $buyersOf[$p['unit']][$n % count($buyersOf[$p['unit']])]];
        };
        $orders = function (int $rfqId, array $scope, int $buyer): void {
            DB::table('rfqs')->where('id', $rfqId)->update($scope + ['buyer_id' => $buyer]);
            $ids = DB::table('purchase_orders')->where('rfq_id', $rfqId)->pluck('id');
            DB::table('purchase_orders')->whereIn('id', $ids)->update($scope + ['buyer_id' => $buyer]);
            DB::table('invoices')->whereIn('purchase_order_id', $ids)->whereNotNull('decided_by')->update(['decided_by' => $buyer]);
            DB::table('approvals')->where('subject_type', 'purchase_order')->whereIn('subject_id', $ids)->update(['requested_by' => $buyer]);
        };
        foreach (DB::table('requisitions')->get(['id', 'requester_id', 'rfq_id']) as $r) {
            if (! ($at = $place($r->requester_id, $r->id))) {
                continue;
            }
            $dep = $people[$r->requester_id]['dep'];
            DB::table('requisitions')->where('id', $r->id)->update($at['scope'] + ['department_id' => $dep->id]);
            // Nobody approves their own request: it goes to the head of the department, and a head's request to the director.
            $approver = collect([$headOf[$dep->id] ?? null, $director($people[$r->requester_id]['unit']), $director('WF-GRP'), $adminId])->first(fn ($id) => $id && $id !== $r->requester_id);
            if ($approver) {
                DB::table('requisition_approvals')->where('requisition_id', $r->id)->whereNotNull('approver_id')->where('step', 1)->update(['approver_id' => $approver, 'label' => 'Head of the department']);
                DB::table('requisition_approvals')->where('requisition_id', $r->id)->whereNotNull('approver_id')->where('step', '>', 1)->update(['approver_id' => $director('WF-GRP') !== $r->requester_id ? $director('WF-GRP') : $adminId]);
            }
            if ($r->rfq_id) {
                $orders($r->rfq_id, $at['scope'], $at['buyer']);
            }
        }
        foreach (DB::table('rfqs')->whereNotIn('id', DB::table('requisitions')->whereNotNull('rfq_id')->pluck('rfq_id'))->get(['id', 'buyer_id']) as $r) {
            if ($at = $place($r->buyer_id, $r->id)) {
                $orders($r->id, $at['scope'], $at['buyer']);
            }
        }
        foreach (DB::table('purchase_orders')->whereNull('rfq_id')->get(['id', 'buyer_id']) as $o) {
            if ($at = $place($o->buyer_id, $o->id)) {
                DB::table('purchase_orders')->where('id', $o->id)->update($at['scope'] + ['buyer_id' => $at['buyer']]);
            }
        }
        // The keeper of the site is the person who received the goods there.
        foreach (DB::table('goods_receipts')->join('purchase_orders', 'purchase_orders.id', '=', 'goods_receipts.purchase_order_id')->join('sites', 'sites.id', '=', 'purchase_orders.site_id')
            ->whereNotNull('sites.keeper_id')->get(['goods_receipts.id', 'sites.keeper_id']) as $g) {
            DB::table('goods_receipts')->where('id', $g->id)->update(['received_by' => $g->keeper_id]);
        }
        $this->handovers();
    }

    /** After the receipt: older goods were handed over and confirmed; the latest are at the sites or on their way to the people who asked. */
    private function handovers(): void
    {
        \App\Services\HandoverService::settleHistory(14);
        $svc = app(\App\Services\HandoverService::class);
        $admin = User::where('role', 'admin')->orderBy('id')->first();
        $recent = \App\Models\PurchaseOrder::whereNotNull('rfq_id')->whereIn('id', DB::table('goods_receipts')->select('purchase_order_id'))
            ->whereNotIn('id', DB::table('handovers')->select('purchase_order_id'))->with('items')->orderBy('id')->get();
        foreach ($recent as $n => $po) {
            $req = $svc->requisition($po);
            $lines = $svc->lines($po);
            $kind = $n % 4;
            if (! $req || ! $lines || $kind === 0) {
                continue;
            }
            // 1: a part is handed over and waits for confirmation, 2: all of it waits, 3: a part is confirmed and the rest is at the site.
            $qty = collect($lines)->map(fn ($l) => \App\Support\Money::qtyInput($kind === 2 ? $l['at'] : (int) (floor($l['at'] / 2000) * 1000)))->all();
            if (! array_filter($qty, fn ($q) => (float) $q > 0)) {
                continue;
            }
            $by = User::find($po->site_id ? DB::table('sites')->where('id', $po->site_id)->value('keeper_id') : null) ?? $admin;
            $h = $svc->give($po, $svc->mayGive($po, $by) ? $by : $admin, $req->requester_id, $qty);
            $day = \Illuminate\Support\Carbon::parse(DB::table('goods_receipts')->where('purchase_order_id', $po->id)->max('received_on'))->setTime(11, 0)->addDay()->min(now());
            DB::table('handovers')->where('id', $h->id)->update(['created_at' => $day, 'updated_at' => $day]);
            if ($kind === 3) {
                DB::table('handovers')->where('id', $h->id)->update(['status' => 'confirmed', 'confirmed_at' => $day->copy()->addHours(4)->min(now())]);
            }
        }
    }

    /** Who does what: the rule of the group, lines of two companies, and a few steps given by hand. */
    private function rules(array $units, array $deps, array $people, User $admin): void
    {
        $head = fn (string $code, string $department) => collect($people)->first(fn ($p) => $p['unit'] === $code && $p['dep']->name === $department && $p['head'])['e']->user_id;
        $rule = fn (array $a) => LineRule::updateOrCreate(['step' => $a['step'], 'company_id' => $a['company_id'] ?? null, 'category_id' => null, 'min_cents' => $a['min_cents'] ?? 0], $a);
        // For every company: the head of the department approves the need, big awards go past the director, big payments past the chief executive.
        $rule(['step' => 'need', 'doer' => 'chain', 'checker' => 'head', 'days' => 2]);
        $rule(['step' => 'sourcing', 'doer' => 'user', 'doer_id' => $head('WF-GRP', 'Group procurement'), 'min_cents' => 5000000, 'days' => 10]);
        $rule(['step' => 'award', 'doer' => 'buyer', 'checker' => 'company_head', 'min_cents' => 2000000, 'days' => 2]);
        // Finance takes over once the goods are in: the controller of the company checks the invoice, its head of finance pays.
        $rule(['step' => 'invoice', 'doer' => 'position', 'doer_id' => Position::where('name', 'Financial controller')->value('id'), 'checker' => 'chain', 'days' => 5]);
        $rule(['step' => 'payment', 'doer' => 'position', 'doer_id' => Position::where('name', 'Head of finance')->value('id'), 'days' => 14]);
        $rule(['step' => 'payment', 'doer' => 'position', 'doer_id' => Position::where('name', 'Head of finance')->value('id'), 'checker' => 'group_head', 'min_cents' => 10000000, 'days' => 14]);
        // The hotels buy small things themselves and let the kitchen or housekeeping check what arrives.
        $rule(['step' => 'sourcing', 'company_id' => $units['WF-HOS']->id, 'doer' => 'user', 'doer_id' => $head('WF-HOS', 'Purchasing'), 'days' => 5]);
        $rule(['step' => 'receipt', 'company_id' => $units['WF-HOS']->id, 'doer' => 'keeper', 'checker' => 'head', 'days' => 1]);
        // On a building site the engineers check deliveries the same day.
        $rule(['step' => 'receipt', 'company_id' => $units['WF-CON']->id, 'doer' => 'keeper', 'checker' => 'user', 'checker_id' => $head('WF-CON', 'Design and engineering'), 'days' => 1]);
        $rule(['step' => 'order', 'company_id' => $units['WF-CON']->id, 'doer' => 'buyer', 'checker' => 'company_head', 'days' => 1]);

        $buyers = collect($people)->filter(fn ($p) => $p['family'] === 'buying' && ! $p['head'])->keys()->values();
        foreach (Requisition::whereIn('status', ['approved', 'converted'])->orderByDesc('id')->limit(40)->get()->filter(fn ($r) => $r->id % 9 === 0)->take(4)->values() as $i => $req) {
            // Given by hand, but only to somebody whose job it is in the company that buys.
            $step = ['delivery', 'invoice', 'receipt', 'payment'][$i];
            $fit = app(\App\Services\PeoplePicker::class)->fit($step, $req->company_id)->keys();
            LineAssignment::updateOrCreate(['subject_type' => 'requisition', 'subject_id' => $req->id, 'step' => $step],
                ['user_id' => $fit->isNotEmpty() ? $fit[($i + 1) % $fit->count()] : $buyers[$i % $buyers->count()], 'assigned_by' => $admin->id, 'note' => ['Knows this supplier', 'Covers while the buyer is at the site', 'Closest to the warehouse', 'Handles this payment run'][$i]]);
        }
        // Somebody is away right now, so a stand-in shows on the steps of that person.
        $away = $head('WF-AZ', 'Procurement');
        $cover = collect($people)->first(fn ($p) => $p['unit'] === 'WF-AZ' && $p['dep']->name === 'Procurement' && ! $p['head'])['e']->user_id;
        ApprovalDelegation::firstOrCreate(['user_id' => $away, 'delegate_id' => $cover], ['starts_on' => now()->subDays(2)->toDateString(), 'ends_on' => now()->addDays(5)->toDateString(), 'reason' => 'Annual leave']);
    }

    /** Time off, days off, joining checklists and personal documents. */
    private function workforce(array $people, User $admin): void
    {
        $year = (int) now()->year;
        foreach ([$year, $year + 1] as $y) {
            foreach ([['New Year', '01-01', '01-02'], ['Women\'s Day', '03-08', '03-08'], ['Novruz', '03-20', '03-24'], ['Victory Day', '05-09', '05-09'], ['Independence Day', '05-28', '05-28'],
                ['National Salvation Day', '06-15', '06-15'], ['Armed Forces Day', '06-26', '06-26'], ['Victory Day in the Patriotic War', '11-08', '11-08'], ['State Flag Day', '11-09', '11-09'],
                ['World Azerbaijanis Solidarity Day', '12-31', '12-31']] as [$name, $from, $to]) {
                Holiday::firstOrCreate(['name' => $name, 'from_on' => "$y-$from"], ['to_on' => "$y-$to"]);
            }
        }
        LeaveRequest::query()->delete();
        $types = LeaveType::pluck('id', 'code');
        $list = collect($people)->values();
        // [offset in days from today, length, kind, status]: past, current and coming, so every tab of Time off has something.
        $plan = [[-60, 10, 'annual', 'approved'], [-41, 3, 'sick', 'approved'], [-33, 5, 'annual', 'approved'], [-20, 2, 'trip', 'approved'], [-12, 4, 'sick', 'approved'], [-6, 7, 'annual', 'approved'],
            [-2, 7, 'annual', 'approved'], [-1, 3, 'sick', 'approved'], [0, 2, 'trip', 'approved'], [2, 5, 'annual', 'pending'], [4, 1, 'unpaid', 'pending'], [6, 10, 'annual', 'pending'],
            [9, 3, 'trip', 'approved'], [12, 5, 'annual', 'approved'], [15, 2, 'unpaid', 'declined'], [20, 14, 'annual', 'pending'], [26, 5, 'annual', 'approved'], [33, 3, 'trip', 'pending']];
        foreach ($plan as $i => [$offset, $days, $kind, $status]) {
            $p = $list[($i * 7 + 3) % $list->count()];
            $boss = $p['e']->fresh()->manager_id ? Employee::whereKey($p['e']->fresh()->manager_id)->value('user_id') : $admin->id;
            $from = now()->addDays($offset);
            $decided = min($from->copy()->subDays(9), now()->subDay());
            $asked = $status === 'pending' ? now()->subDays(1 + $i % 4) : $decided->copy()->subDays(1 + $i % 3);
            $leave = LeaveRequest::create(['employee_id' => $p['e']->id, 'kind' => $kind === 'trip' ? 'annual' : $kind, 'leave_type_id' => $types[$kind] ?? null, 'from_on' => $from->toDateString(),
                'to_on' => $from->copy()->addDays($days - 1)->toDateString(), 'days' => $days, 'status' => $status, 'requested_by' => $p['e']->user_id,
                'decided_by' => $status === 'pending' ? null : $boss, 'decided_at' => $status === 'pending' ? null : $decided, 'decision_note' => $status === 'declined' ? 'The team is short that week.' : null,
                'note' => ['annual' => 'Family holiday', 'sick' => 'Doctor\'s note attached', 'trip' => 'Supplier visit', 'unpaid' => 'Personal matter'][$kind]]);
            DB::table('leave_requests')->where('id', $leave->id)->update(['created_at' => $asked, 'updated_at' => $decided && $status !== 'pending' ? $decided : $asked]);
        }
        // The newest people are still joining: their checklist is open, with the first steps done.
        $lists = app(ChecklistService::class);
        foreach ($list->sortByDesc(fn ($p) => $p['e']->fresh()->join_date)->take(5)->values() as $i => $p) {
            $e = $p['e']->fresh();
            $e->update(['join_date' => now()->subDays(3 + $i * 6)->toDateString(), 'probation_until' => now()->addDays(85 - $i * 6)->toDateString()]);
            $cl = $lists->start($admin, $e, 'joining');
            foreach ($cl->items()->orderBy('id')->limit($i + 1)->get() as $item) {
                $item->forceFill(['done_at' => now()->subDays(max(0, 2 - $i)), 'done_by' => $admin->id])->save();
            }
        }
        // Papers: a contract for everybody in the lead, certificates that run out for people on sites and in stores.
        foreach ($list as $i => $p) {
            $docs = [];
            if ($p['head'] || $i % 6 === 0) {
                $docs[] = ['contract', 'Employment contract', null, true];
            }
            if (in_array($p['family'], ['store', 'build', 'concrete', 'safety', 'fleet', 'kitchen'], true)) {
                $docs[] = ['certificate', ['store' => 'Forklift licence', 'build' => 'Work at height certificate', 'concrete' => 'Work at height certificate', 'safety' => 'Safety officer certificate', 'fleet' => 'Driving licence, category C',
                    'kitchen' => 'Food hygiene certificate'][$p['family']], now()->addDays([-20, 6, 21, 45, 120, 210, 330][$i % 7])->toDateString(), false];
            }
            foreach ($docs as [$kind, $name, $until, $restricted]) {
                $path = "employees/{$p['e']->id}/".str($name)->slug().'.txt';
                $text = "{$name}\n{$p['e']->name}\nSample document from the fixtures.\n";
                Storage::disk('files')->put($path, $text);
                EmployeeDocument::create(['employee_id' => $p['e']->id, 'kind' => $kind, 'name' => $name, 'path' => $path, 'original_name' => str($name)->slug().'.txt', 'size' => strlen($text), 'valid_until' => $until,
                    'restricted' => $restricted, 'uploaded_by' => $admin->id]);
            }
        }
    }

    /** Colleagues talk to each other: direct chats inside a department and a group for each company. */
    private function messages(array $people, User $admin): void
    {
        $svc = app(MessageService::class);
        $users = User::whereIn('id', array_keys($people))->get()->keyBy('id');
        $said = [['Can you look at the three quotations before noon?', 'Yes. The second one misses the delivery date, I will mark it.', 'Good. Then we choose between the first and the third.'],
            ['The delivery for block B is late again.', 'I called them. The truck leaves tomorrow morning.', 'Thanks, I will tell the site.'],
            ['Do we have budget left for the safety equipment?', 'About a third of the year is left. Send me the request.', 'Sent.'],
            ['Who receives at the yard on Friday?', 'I do. The gate is open from eight.']];
        foreach (collect($people)->groupBy('unit') as $code => $mine) {
            $mine = $mine->values();
            $lead = $users[$mine->first(fn ($p) => $p['head'])['e']->user_id];
            Auth::setUser($lead);
            $group = $svc->group($lead, self::UNITS[$code][0].' team', $mine->take(9)->map(fn ($p) => $p['e']->user_id)->reject(fn ($id) => $id === $lead->id)->values()->all(),
                'Everyday questions of the company', 'Welcome. Use this group for anything the whole team should see.');
            $second = $users[$mine[1]['e']->user_id];
            $reply = $svc->post($group, $second, 'Thank you. The weekly purchase review is on Thursday at ten.');
            $svc->react($reply, $lead, MessageService::REACTIONS[0]);
            foreach ($mine->filter(fn ($p) => ! $p['head'])->take(3)->values() as $i => $p) {
                $a = $users[$p['e']->user_id];
                $b = $users[$mine[($i + 4) % $mine->count()]['e']->user_id];
                if ($a->id === $b->id) {
                    continue;
                }
                $chat = $svc->direct($a, $b);
                foreach ($said[($i + strlen($code)) % count($said)] as $n => $line) {
                    $svc->post($chat, $n % 2 ? $b : $a, $line);
                }
            }
        }
        Auth::setUser($admin);
        // Spread the talk over the last days instead of one second.
        foreach (DB::table('messages')->whereIn('conversation_id', DB::table('conversations')->whereIn('kind', ['direct', 'group'])->pluck('id'))->orderBy('id')->get(['id', 'conversation_id']) as $i => $m) {
            $at = now()->subDays(6 - ($m->conversation_id % 6))->setTime(9 + $i % 8, ($i * 7) % 60);
            DB::table('messages')->where('id', $m->id)->update(['created_at' => $at, 'updated_at' => $at]);
        }
        DB::table('notifications')->where('type', 'like', '%SystemNotice%')->where('created_at', '>=', now()->subMinutes(10))->update(['created_at' => now()->subHours(3)]);
    }

    /** People have been signing in: the security pages and "last seen" show a living system. */
    private function signIns(): void
    {
        $devices = ['Chrome on Windows', 'Safari on iPhone', 'Edge on Windows', 'Chrome on Android', 'Firefox on macOS'];
        $rows = [];
        foreach (User::where('status', 'active')->orderBy('id')->get(['id', 'email', 'role']) as $i => $u) {
            if ($u->role === 'seller' && $i % 3) {
                continue;
            }
            $last = now()->subHours(1 + ($i * 5) % 190)->subMinutes($i % 50);
            DB::table('users')->where('id', $u->id)->update(['last_login_at' => $last, 'last_seen_at' => $last->copy()->addMinutes(20 + $i % 90)]);
            foreach (range(0, $i % 3) as $k) {
                $rows[] = ['user_id' => $u->id, 'email' => $u->email, 'result' => 'ok', 'reason' => null, 'ip' => '10.20.'.($i % 200).'.'.(10 + $k), 'device' => $devices[($i + $k) % 5], 'new_device' => $k === 2,
                    'created_at' => $last->copy()->subDays($k * 2)];
            }
            if ($i % 23 === 0) {
                $rows[] = ['user_id' => $u->id, 'email' => $u->email, 'result' => 'failed', 'reason' => 'Wrong password', 'ip' => '10.20.'.($i % 200).'.9', 'device' => $devices[$i % 5], 'new_device' => false,
                    'created_at' => $last->copy()->subMinutes(3)];
            }
        }
        foreach (array_chunk($rows, 200) as $chunk) {
            DB::table('sign_ins')->insert($chunk);
        }
    }
}
