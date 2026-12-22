<?php

namespace Tests\Feature;

use App\Livewire\Hcm\Create;
use App\Models\Company;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Requisition;
use App\Models\Site;
use App\Models\User;
use App\Services\PurchaseLine;
use Database\Seeders\RealisticWorkflowSeeder;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class OrganizationSeederTest extends TestCase
{
    public function test_the_fixtures_are_one_connected_organisation_with_current_dates(): void
    {
        $this->seed(RealisticWorkflowSeeder::class);

        // One holding with its companies; every company has a head, sites and departments.
        $group = Company::where('is_group', true)->sole();
        $companies = Company::where('parent_id', $group->id)->get();
        $this->assertCount(4, $companies);
        $this->assertSame(0, Company::where('is_group', false)->whereNull('parent_id')->count());
        foreach ($companies->push($group) as $unit) {
            $this->assertNotNull($unit->head_id, $unit->name);
            $this->assertGreaterThan(0, $unit->sites()->count(), $unit->name);
            $this->assertGreaterThanOrEqual(5, $unit->departments()->count(), $unit->name);
        }
        $this->assertSame(0, Department::whereNull('company_id')->count());
        $this->assertSame(0, Department::whereNull('head_id')->count());
        $this->assertSame(0, Site::where('type', '!=', 'office')->whereNull('keeper_id')->count());

        // Every person is a user and has a place: department, position, manager. Only the chief executive reports to nobody.
        $staff = User::whereIn('role', ['admin', 'buyer'])->count();
        $this->assertSame($staff, Employee::count());
        $this->assertSame(0, Employee::whereNull('user_id')->count());
        $this->assertSame(0, Employee::whereNull('department_id')->orWhereNull('position_id')->count());
        $this->assertSame([$group->head_id], Employee::whereNull('manager_id')->pluck('id')->all());
        $this->assertSame(0, DB::table('users')->join('employees', 'employees.user_id', '=', 'users.id')->whereColumn('users.department', '!=', 'employees.department')->count());

        // Purchases belong to the company and the department of the requester, and pass through several hands.
        $this->assertSame(0, Requisition::whereNull('department_id')->orWhereNull('company_id')->count());
        $this->assertSame(0, DB::table('requisitions')->join('departments', 'departments.id', '=', 'requisitions.department_id')->whereColumn('departments.company_id', '!=', 'requisitions.company_id')->count());
        $this->assertSame(0, DB::table('requisition_approvals')->join('requisitions', 'requisitions.id', '=', 'requisition_approvals.requisition_id')->whereColumn('requisition_approvals.approver_id', 'requisitions.requester_id')->count());
        $lines = (new PurchaseLine)->forRequisitions(Requisition::where('status', 'converted')->orderByDesc('id')->limit(60)->get());
        $open = collect($lines)->filter(fn ($l) => $l['now']);
        $this->assertGreaterThan(10, $open->count());
        $hands = collect($lines)->map(fn ($l) => collect($l['steps'])->pluck('doer.label')->unique()->count());
        $this->assertGreaterThanOrEqual(4, $hands->max());
        // Nothing that is still open has been waiting for months.
        $this->assertLessThanOrEqual(14, $open->max(fn ($l) => $l['now']['late'] ? $l['now']['days'] : 0));

        // Dates: the history ends this week and does not reach back further than about seven months.
        $this->assertGreaterThanOrEqual(now()->subDays(7)->toDateString(), substr((string) DB::table('requisitions')->max('created_at'), 0, 10));
        $this->assertGreaterThanOrEqual(now()->subDays(215)->toDateString(), substr((string) DB::table('requisitions')->min('created_at'), 0, 10));
        $this->assertSame(0, DB::table('purchase_orders')->whereIn('status', ['issued', 'acknowledged', 'in_transit'])->where('expected_at', '<', now()->subDays(14)->toDateString())->count());
        $this->assertGreaterThan(0, DB::table('rfqs')->where('status', 'open')->where('deadline_at', '>', now())->count());

        // What the newer pages show is filled too.
        foreach (['holidays', 'employee_documents', 'checklists', 'conversation_members', 'message_reactions', 'line_assignments', 'sign_ins', 'leave_requests'] as $table) {
            $this->assertGreaterThan(0, DB::table($table)->count(), $table);
        }
        $this->assertGreaterThan(0, DB::table('line_rules')->whereNotNull('company_id')->count());

        // Seeding twice changes nothing.
        $before = [Company::count(), Department::count(), Employee::count()];
        $this->seed(\Database\Seeders\OrganizationSeeder::class);
        $this->assertSame($before, [Company::count(), Department::count(), Employee::count()]);
    }

    public function test_a_person_added_in_workforce_is_always_a_user(): void
    {
        $admin = $this->admin();
        // No email, no person: the account is not optional.
        Livewire::actingAs($admin)->test(Create::class)->set('f.name', 'Nora Lind')->call('save');
        $this->assertSame(0, Employee::where('name', 'Nora Lind')->count());
        Livewire::actingAs($admin)->test(Create::class)->set('f.name', 'Nora Lind')->set('f.email', 'nora.lind@example.test')->call('save')->assertHasNoErrors();
        $e = Employee::where('name', 'Nora Lind')->sole();
        $this->assertSame('nora.lind@example.test', User::findOrFail($e->user_id)->email);

        // An account made for a colleague shows in Workforce once; a supplier's person does not.
        $svc = app(\App\Services\WorkforceService::class);
        $buyer = $this->buyer();
        $this->assertSame($svc->ensure($buyer)->id, $svc->ensure($buyer)->id);
        $this->assertSame(1, Employee::where('user_id', $buyer->id)->count());
        $this->assertNull($svc->ensure($this->supplierUser()));
    }
    public function test_the_seeded_people_have_the_role_of_their_job_and_only_fitting_people_get_a_step(): void
    {
        $this->seed(RealisticWorkflowSeeder::class);

        // Nobody is a plain "buyer" any more: every company person has the role of their position.
        $this->assertSame(0, User::where('role', 'buyer')->whereNull('role_id')->count());
        $this->assertSame(0, \App\Models\Position::whereNull('role_id')->count());
        $role = fn (string $position) => User::where('position', $position)->firstOrFail()->roleLabel();
        $this->assertSame(['Company director', 'Head of department', 'Procurement specialist', 'Finance', 'Storekeeper', 'Field worker', 'Employee'],
            [$role('General director'), $role('Head of finance'), $role('Senior buyer'), $role('Financial controller'), $role('Storekeeper'), $role('Driver'), $role('Engineer')]);
        // Store staff belong to their store, not to Workforce. Sellers and suppliers neither.
        $this->assertSame(0, Employee::whereIn('user_id', User::whereIn('role', ['market_worker', 'seller', 'supplier', 'supplier_worker'])->select('id'))->count());
        $this->assertSame(1, User::where('is_owner', true)->count());

        // The list behind "Give": people whose role does the job, in the company that buys or in the holding.
        $picker = app(\App\Services\PeoplePicker::class);
        $company = Company::where('code', 'WF-AZ')->firstOrFail();
        $review = $picker->fit('review', $company->id);
        $this->assertGreaterThan(2, $review->count());
        $this->assertLessThan(20, $review->count());
        $this->assertSame([], $review->filter(fn ($p) => ! in_array($p->code, ['finance', 'director', 'head'], true))->all());
        $this->assertSame([], $review->filter(fn ($p) => ! in_array($p->company_id, [$company->id, Company::where('is_group', true)->value('id')], true))->all());
        $this->assertSame([], $picker->fit('receipt', $company->id)->filter(fn ($p) => ! in_array($p->code, ['storekeeper', 'head'], true))->all());
        // A head office has no store: its receipts are offered to the storekeepers of the other companies.
        $this->assertGreaterThan(0, $picker->fit('receipt', Company::where('is_group', true)->value('id'))->count());
        $why = $picker->why('review', $company->id, $review->count());
        $this->assertSame([true, $company->name], [$why['own'], $why['company']]);
        $this->assertContains('Finance', $why['roles']);
        $this->assertFalse($picker->why('receipt', Company::where('is_group', true)->value('id'), 1)['own']);

        // The server refuses a person the list would not offer.
        $admin = User::where('role', 'admin')->firstOrFail();
        $req = Requisition::where('status', 'converted')->where('company_id', $company->id)->get()->first(fn ($r) => ! (new PurchaseLine)->forDoc($r)['closed'] && (new PurchaseLine)->forDoc($r)['now'] && (new PurchaseLine)->forDoc($r)['now']['key'] !== 'request');
        $step = (new PurchaseLine)->forDoc($req)['now']['key'];
        $wrong = User::where('position', $step === 'invoice' || $step === 'payment' ? 'Driver' : 'Accountant')->firstOrFail();
        try {
            (new PurchaseLine)->assign($req, $step, $wrong->id, $admin);
            $this->fail('A person whose job it is not was given the step.');
        } catch (\App\Exceptions\BusinessRule $e) {
            $this->assertStringContainsString('cannot be given this step', $e->getMessage());
        }
        $right = $picker->fit(\App\Services\PeoplePicker::job($step, (new PurchaseLine)->forDoc($req)['now']), $company->id)->first();
        (new PurchaseLine)->assign($req, $step, $right->user_id, $admin);
        $this->assertSame($right->user_id, \App\Models\LineAssignment::where('subject_id', $req->id)->where('step', $step)->value('user_id'));
    }

    public function test_the_first_administrator_comes_from_the_seeder_and_rights_are_given_by_admin_or_owner(): void
    {
        // The seeder makes one administrator from the environment, once, and marks it as the owner.
        config(['procurement.admin' => ['email' => 'First.Admin@Example.test', 'password' => 'A-long-Passw0rd-here', 'name' => 'First Admin']]);
        $this->seed(\Database\Seeders\AdminSeeder::class);
        $this->seed(\Database\Seeders\AdminSeeder::class);
        $first = User::where('role', 'admin')->sole();
        $this->assertSame(['first.admin@example.test', true], [$first->email, $first->ownsOrganisation()]);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('A-long-Passw0rd-here', $first->password));
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('users.create'));
        $this->assertArrayNotHasKey('app:create-admin', \Illuminate\Support\Facades\Artisan::all());

        // Nobody is added as an administrator.
        $accounts = app(\App\Services\UserAccounts::class);
        try {
            $accounts->invite($first, ['name' => 'Second', 'email' => 'second@example.test', 'role' => 'admin']);
            $this->fail('A person was added as an administrator.');
        } catch (\App\Exceptions\BusinessRule) {
        }
        // An administrator or the owner gives the rights to a company person, and takes them back.
        [$anna, $boris] = [$this->buyer(), $this->buyer()];
        foreach ([[$anna, $boris], [$this->supplierUser(), $anna]] as [$by, $to]) {
            try {
                $accounts->setAdmin($by, $to, true);
                $this->fail('Somebody who is neither administrator nor owner gave admin rights.');
            } catch (\App\Exceptions\BusinessRule) {
            }
        }
        $accounts->setAdmin($first, $anna, true);
        $this->assertTrue($anna->fresh()->isAdmin());
        $accounts->setAdmin($first, $anna, false);
        $this->assertSame(['buyer', \App\Support\CompanyRoles::id('employee')], [$anna->fresh()->role, $anna->fresh()->role_id]);
        // The owner does not need the admin role to do it, and there is always an owner.
        $accounts->setOwner($first, $boris, true);
        $this->assertTrue($boris->fresh()->allowed('users', 'A'));
        $accounts->setAdmin($boris->fresh(), $anna->fresh(), true);
        $this->assertTrue($anna->fresh()->isAdmin());
        $accounts->setOwner($boris->fresh(), $first, false);
        try {
            $accounts->setOwner($boris->fresh(), $boris->fresh(), false);
            $this->fail('The last owner was removed.');
        } catch (\App\Exceptions\BusinessRule) {
        }
        Livewire::actingAs($first)->test(\App\Livewire\Users\Show::class, ['user' => $anna->id])->call('takeAdmin');
        $this->assertFalse($anna->fresh()->isAdmin());
    }

    public function test_each_module_has_its_own_pages_for_its_people(): void
    {
        $admin = $this->admin();
        $buyer = $this->buyer();
        $sup = $this->supplierUser();
        $market = \App\Models\Market::create(['name' => 'North', 'city' => 'Baku', 'status' => 'active']);
        $store = \App\Models\Store::create(['market_id' => $market->id, 'name' => 'Alpha store', 'status' => 'active']);
        $seller = User::create(['name' => 'Sara Seller', 'email' => 'sara.seller@example.test', 'password' => 'secret-Pass-123', 'role' => 'seller', 'status' => 'active', 'store_id' => $store->id]);
        $this->actingAs($admin);

        // Suppliers: its users, their roles and their sign-ins. Nobody else is on these pages.
        $this->get(route('suppliers.users'))->assertOk()->assertSee('Supplier users')->assertSee($sup->email)->assertDontSee($buyer->email)->assertDontSee($seller->email)->assertSee(route('suppliers.users.create'), false);
        $this->get(route('suppliers.roles'))->assertOk()->assertSee('Supplier roles')->assertSee('Supplier field worker')->assertDontSee('Procurement specialist')->assertDontSee('Seller');
        $this->get(route('suppliers.signins'))->assertOk();
        // Market: sellers and store staff.
        $this->get(route('markets.users'))->assertOk()->assertSee('Sellers & store staff')->assertSee($seller->email)->assertSee('Alpha store')->assertDontSee($sup->email)->assertDontSee($buyer->email);
        $this->get(route('markets.roles'))->assertOk()->assertSee('Market roles')->assertSee('Seller')->assertDontSee('Supplier field worker');
        Livewire::test(\App\Livewire\Users\Create::class, ['scope' => 'market'])->set('f.name', 'Murad Staff')->set('f.email', 'murad.staff@example.test')->call('go', 3)->assertSet('step', 2)->assertHasErrors('f.store_id')
            ->set('f.store_id', (string) $store->id)->call('go', 3)->assertSet('step', 3)->set('f.role', 'market_worker')->call('save')->assertHasNoErrors();
        $this->assertSame(['market_worker', $store->id], [User::where('email', 'murad.staff@example.test')->value('role'), User::where('email', 'murad.staff@example.test')->value('store_id')]);
        // Workforce: the roles of company people and their sign-ins, with a step switched on for a role.
        $this->get(route('hcm.roles'))->assertOk()->assertSee('Company roles')->assertSee('Procurement specialist')->assertSee('May be given the steps')->assertDontSee('Supplier field worker');
        $this->get(route('hcm.signins'))->assertOk();
        $key = \App\Support\Perm::CUSTOM.\App\Support\CompanyRoles::id('employee');
        Livewire::test(\App\Livewire\Users\Roles::class, ['scope' => 'company'])->call('pick', 'supplier')->assertSet('role', \App\Support\Perm::CUSTOM.\App\Support\CompanyRoles::id('procurement'))
            ->call('pick', $key)->call('toggleStep', 'receipt');
        $this->assertTrue(\App\Models\Role::find(\App\Support\CompanyRoles::id('employee'))->does('receipt'));
        // System: every account on one page, each with the module that manages it, and nothing to add.
        $this->get(route('users.index'))->assertOk()->assertSee('Users & roles')->assertSee($sup->email)->assertSee($seller->email)->assertSee($buyer->email)->assertSee('Managed in')->assertDontSee('Add user');
        $this->get('/users/create')->assertNotFound();
        $this->get('/users?tab=roles')->assertRedirect(route('users.roles'));
        // A position gives its role: change the position, and the person changes with it.
        $svc = app(\App\Services\WorkforceService::class);
        $keeper = $svc->savePosition($admin, ['name' => 'Storekeeper']);
        $e = $svc->ensure($buyer);
        $e->update(['position_id' => $keeper->id]);
        $this->assertSame('Storekeeper', $buyer->fresh()->roleLabel());
        $svc->savePosition($admin, ['name' => 'Storekeeper', 'role_id' => \App\Support\CompanyRoles::id('finance')], $keeper);
        $this->assertSame('Finance', $buyer->fresh()->roleLabel());
    }
}
