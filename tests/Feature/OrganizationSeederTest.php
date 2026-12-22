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
        $staff = User::whereIn('role', ['admin', 'buyer', 'market_worker'])->count();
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
        Livewire::actingAs($admin)->test(Create::class)->set('f.name', 'Nora Lind')->set('f.email', 'nora.lind@example.test')->set('account', false)->call('save')->assertHasNoErrors();
        $e = Employee::where('name', 'Nora Lind')->sole();
        $this->assertSame('nora.lind@example.test', User::findOrFail($e->user_id)->email);

        // An account made for a colleague shows in Workforce once; a supplier's person does not.
        $svc = app(\App\Services\WorkforceService::class);
        $buyer = $this->buyer();
        $this->assertSame($svc->ensure($buyer)->id, $svc->ensure($buyer)->id);
        $this->assertSame(1, Employee::where('user_id', $buyer->id)->count());
        $this->assertNull($svc->ensure($this->supplierUser()));
    }
}
