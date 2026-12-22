<?php

namespace Tests\Feature;

use App\Exceptions\BusinessRule;
use App\Livewire\Hcm\Create;
use App\Livewire\Hcm\Joining;
use App\Livewire\Hcm\Org;
use App\Livewire\Hcm\People;
use App\Livewire\Hcm\Positions;
use App\Livewire\Hcm\Setup;
use App\Livewire\Hcm\Show;
use App\Livewire\Hcm\TimeOff;
use App\Models\ActivityLog;
use App\Models\Approval;
use App\Models\ApprovalDelegation;
use App\Models\Checklist;
use App\Models\ChecklistItem;
use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeDocument;
use App\Models\Holiday;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Position;
use App\Models\User;
use App\Services\ApprovalService;
use App\Services\ChecklistService;
use App\Services\TimeOffService;
use App\Services\WorkforceService;
use App\Support\Perm;
use App\Support\Setting;
use App\Support\Translator;
use App\Support\WorkTime;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** Workforce: people, the org chart, time off, positions with an approval limit, checklists, documents and settings. */
class WorkforceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        // A Wednesday, so that weeks and weekends in the tests are always the same.
        $this->travelTo(Carbon::parse('2027-03-10 10:00:00'));
    }

    private function refuses(callable $fn, string $needle): void
    {
        try {
            $fn();
            $this->fail("Expected a refusal containing: {$needle}");
        } catch (BusinessRule $e) {
            $this->assertStringContainsString($needle, $e->getMessage());
        }
    }

    private function emp(array $d = [], ?User $user = null): Employee
    {
        static $n = 0;
        $n++;

        $e = app(WorkforceService::class)->save($this->admin(), $d + ['name' => "Person {$n}", 'email' => "person{$n}@example.test", 'join_date' => '2025-01-06']);
        if ($user) {
            $e->update(['user_id' => $user->id]);
        }

        return $e->fresh();
    }

    private function type(string $code): LeaveType
    {
        return LeaveType::where('code', $code)->firstOrFail();
    }

    public function test_an_employee_is_added_with_an_account_and_a_checklist(): void
    {
        $admin = $this->admin();
        $svc = app(WorkforceService::class);
        $pos = $svc->savePosition($admin, ['name' => 'Buyer', 'grade' => '3', 'limit' => '10000']);
        $dep = $svc->saveDepartment($admin, ['name' => 'Procurement']);
        $boss = $this->emp(['name' => 'Leyla Huseynova']);
        $this->actingAs($this->buyer())->get(route('hcm.create'))->assertForbidden();
        $this->actingAs($admin)->get(route('hcm.create'))->assertOk()->assertSee('User account')->assertSee('the role of the position');

        $page = Livewire::actingAs($admin)->test(Create::class)->set('f.name', 'Aysel Karimova')->set('f.email', 'Aysel.Karimova@Example.test')->set('f.position_id', (string) $pos->id)->set('f.department_id', (string) $dep->id)
            ->set('f.manager_id', (string) $boss->id)->set('f.join_date', '2027-03-22')->set('f.probation', '3')->assertSee('22 Jun 2027')->assertSee('10,000')
            ->call('go', 3)->assertSet('step', 3)->assertSee('Comes from the position')->assertSee('Procurement specialist')->call('save')->assertHasNoErrors();
        $e = Employee::where('name', 'Aysel Karimova')->firstOrFail();
        $page->assertRedirect(route('hcm.show', $e->id));
        $this->assertSame(['Buyer', 'Procurement', $boss->id, '2027-06-22'], [$e->position, $e->department, $e->manager_id, $e->probation_until->toDateString()]);
        $this->assertMatchesRegularExpression('~^E-\d{4}$~', $e->number);
        $this->assertNotSame($boss->number, $e->number);
        $this->assertSame(1000000, $e->limitCents());
        $this->assertSame('position', $e->limitSource());
        // The account exists, but the invitation waits for the first day.
        $u = $e->user;
        $this->assertSame(['invited', 'buyer', 'Procurement', null], [$u->status, $u->role, $u->department, $u->invited_at]);
        // The role is the one of the position, and nothing was chosen by hand.
        $this->assertSame('Procurement specialist', $u->roleLabel());
        $list = Checklist::where('employee_id', $e->id)->where('kind', 'joining')->firstOrFail();
        $state = fn () => $list->fresh()->items->mapWithKeys(fn ($i) => [$i->auto ?: $i->text => $i->done_at !== null])->all();
        $this->assertSame(['position' => true, 'contract' => false, 'account' => true, 'invite' => false], array_slice($state(), 0, 4, true));
        $this->assertSame(['Starts', '22 Mar'], array_slice($e->shown(), 1, 2));

        $this->travelTo(Carbon::parse('2027-03-22 08:00:00'));
        $this->assertSame(1, app(ChecklistService::class)->runDue()['invited']);
        $this->assertNotNull($u->fresh()->invited_at);
        $this->assertTrue($state()['invite']);
        $this->assertSame('Probation', $e->fresh()->shown()[1]);

        // Without an email there is no person, and the address of a supplier's user or of somebody already in Workforce is refused.
        Livewire::actingAs($admin)->test(Create::class)->set('f.name', 'No Mail')->call('go', 2)->assertSet('step', 1)->call('save');
        $this->assertNull(Employee::where('name', 'No Mail')->first());
        Livewire::actingAs($admin)->test(Create::class)->set('f.name', 'Dup Mail')->set('f.email', $this->supplierUser()->email)->call('save');
        Livewire::actingAs($admin)->test(Create::class)->set('f.name', 'Dup Mail')->set('f.email', $u->email)->call('save');
        $this->assertNull(Employee::where('name', 'Dup Mail')->first());
        // A company account that has no place in Workforce yet is taken: only the job is added.
        $loose = $this->buyer();
        Livewire::actingAs($admin)->test(Create::class)->set('f.name', $loose->name)->set('f.email', $loose->email)->assertSee('That user is taken')->set('f.position_id', (string) $pos->id)->call('save')->assertHasNoErrors();
        $this->assertSame([$loose->id, 1], [Employee::where('email', $loose->email)->value('user_id'), User::where('email', $loose->email)->count()]);
        $this->assertSame('Procurement specialist', $loose->fresh()->roleLabel());
    }

    public function test_changes_go_to_the_history_and_a_reporting_circle_is_refused(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);
        $svc = app(WorkforceService::class);
        $top = $this->emp(['name' => 'Elchin Top']);
        $mid = $this->emp(['name' => 'Rashad Mid', 'manager_id' => $top->id]);
        $low = $this->emp(['name' => 'Kamran Low', 'manager_id' => $mid->id, 'department' => 'ignored']);
        $this->refuses(fn () => $svc->save($admin, ['name' => 'Elchin Top', 'manager_id' => $low->id], $top), 'circle');
        $this->refuses(fn () => $svc->save($admin, ['name' => 'Elchin Top', 'manager_id' => $top->id], $top), 'circle');
        $this->refuses(fn () => $svc->save($admin, ['name' => 'X'], null), 'needs a name');
        $this->refuses(fn () => $svc->save($admin, ['name' => 'Other', 'email' => $mid->email], null), 'already has this work email');

        $buyer = $svc->savePosition($admin, ['name' => 'Buyer', 'limit' => '10000']);
        $senior = $svc->savePosition($admin, ['name' => 'Senior buyer', 'limit' => '25000']);
        $dep = $svc->saveDepartment($admin, ['name' => 'Procurement', 'head_id' => $mid->id]);
        $user = $this->buyer();
        $low->update(['user_id' => $user->id]);
        Livewire::actingAs($admin)->test(Show::class, ['employee' => $low->id])->call('edit')->assertSet('f.name', 'Kamran Low')->set('f.position_id', (string) $buyer->id)->set('f.department_id', (string) $dep->id)->call('save')->assertHasNoErrors();
        Livewire::actingAs($admin)->test(Show::class, ['employee' => $low->id])->call('edit')->set('f.position_id', (string) $senior->id)->set('f.manager_id', (string) $top->id)->set('f.limit', '40000')->call('save');
        $low->refresh();
        $this->assertSame(['Senior buyer', 'Procurement', $top->id, 4000000, 'own'], [$low->position, $low->department, $low->manager_id, $low->limitCents(), $low->limitSource()]);
        $this->assertSame(['Senior buyer', 'Procurement'], [$user->fresh()->position, $user->fresh()->department]);
        $history = $svc->history($low)->pluck('action')->all();
        foreach (['Position changed to Senior buyer, was Buyer', 'Manager changed to Elchin Top, was Rashad Mid', 'Own approval limit set to 40000.00', 'Department changed to Procurement'] as $line) {
            $this->assertContains($line, $history);
        }
        Livewire::actingAs($admin)->test(Show::class, ['employee' => $low->id])->set('tab', 'history')->assertSee('Position changed to Senior buyer, was Buyer');
        // A new name of a department or position reaches everybody who has it.
        $svc->saveDepartment($admin, ['name' => 'Purchasing'], $dep);
        $svc->savePosition($admin, ['name' => 'Lead buyer', 'limit' => '25000'], $senior);
        $this->assertSame(['Lead buyer', 'Purchasing'], [$low->fresh()->position, $low->fresh()->department]);
        $this->assertSame('Purchasing', $user->fresh()->department);
        $this->refuses(fn () => $svc->removeDepartment($dep->fresh()), 'People still work');
        $this->refuses(fn () => $svc->removePosition($senior->fresh()), 'People still hold');
        $svc->removePosition($buyer);
        $this->assertNull(Position::find($buyer->id));
    }

    public function test_time_off_counts_working_days_and_keeps_the_balance(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);
        $time = app(TimeOffService::class);
        $e = $this->emp();
        Holiday::create(['name' => 'Novruz', 'from_on' => '2027-03-22', 'to_on' => '2027-03-24']);
        // Monday 15 to Friday 26 March: ten week days, three of them are days nobody works.
        $this->assertSame(7, WorkTime::workingDays('2027-03-15', '2027-03-26'));
        $this->assertSame(0, WorkTime::workingDays('2027-03-13', '2027-03-14'));

        $annual = $this->type('annual');
        $r = $time->request($admin, $e, ['type_id' => $annual->id, 'from_on' => '2027-03-15', 'to_on' => '2027-03-26', 'note' => 'Family trip']);
        $this->assertSame(['pending', 7, 'annual'], [$r->status, $r->days, $r->kind]);
        $this->assertSame(['entitled' => 26, 'carried' => 5, 'taken' => 0, 'booked' => 0, 'waiting' => 7, 'left' => 26], $time->balance($e, $annual));
        $this->refuses(fn () => $time->request($admin, $e, ['type_id' => $annual->id, 'from_on' => '2027-03-26', 'to_on' => '2027-03-29']), 'already has time off');
        $this->refuses(fn () => $time->request($admin, $e, ['type_id' => $annual->id, 'from_on' => '2027-03-13', 'to_on' => '2027-03-14']), 'no working day');
        $this->refuses(fn () => $time->request($admin, $e, ['type_id' => $annual->id, 'from_on' => '2027-05-03', 'to_on' => '2027-05-31']), 'Not enough days left: 19 left, 21 asked for.');
        $this->refuses(fn () => $time->request($admin, $e, ['type_id' => $annual->id, 'from_on' => '2027-05-10', 'to_on' => '2027-05-03']), 'last day cannot be before');
        $this->refuses(fn () => $time->decide($admin, $r, false, ''), 'Say why');

        $time->decide($admin, $r, true);
        $this->assertSame([0, 7, 0, 19], array_values(array_slice($time->balance($e, $annual), 2)));
        $this->refuses(fn () => $time->decide($admin, $r->fresh(), true), 'already decided');
        // Sickness is recorded, not asked for, and has no limit.
        $sick = $time->request($admin, $e, ['type_id' => $this->type('sick')->id, 'from_on' => '2027-03-09', 'to_on' => '2027-03-10']);
        $this->assertSame(['approved', 2, $admin->id], [$sick->status, $sick->days, $sick->decided_by]);
        $this->assertSame([$e->id], $time->awayIds());
        $this->assertNull($time->balance($e, $this->type('sick'))['left']);
        $this->assertSame('Away', $e->shown(true)[1]);

        // The person joined in 2025, so five unused days of last year came along. Next year the same happens again.
        $this->travelTo(Carbon::parse('2028-02-01 10:00:00'));
        $this->assertSame([26, 5, 26], [$time->balance($e, $annual)['entitled'], $time->balance($e, $annual)['carried'], $time->balance($e, $annual)['left']]);
        $this->travelTo(Carbon::parse('2027-03-10 10:00:00'));

        // A cancelled request gives the days back.
        $time->cancel($admin, $r->fresh());
        $this->assertSame(26, $time->balance($e, $annual)['left']);
        $this->assertSame(21, $time->balance($this->emp(['join_date' => '2027-02-01']), $annual)['left']);
        $this->refuses(fn () => $time->cancel($admin, $r->fresh()), 'Only time off that is waiting');
        // Saturday becomes a working day in the settings.
        Livewire::actingAs($admin)->test(Setup::class)->call('toggleDay', 6);
        $this->assertSame(1, WorkTime::workingDays('2027-03-13', '2027-03-14'));
    }

    public function test_an_approver_needs_a_stand_in_and_the_limit_decides_what_they_approve(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);
        $time = app(TimeOffService::class);
        Perm::set('buyer', 'orders', 'VCEA');
        Perm::set(Perm::CUSTOM.\App\Support\CompanyRoles::id('procurement'), 'orders', 'VCEA');
        [$anna, $boris, $asker] = [$this->buyer(), $this->buyer(), $this->buyer()];
        $svc = app(WorkforceService::class);
        $pos = $svc->savePosition($admin, ['name' => 'Buyer', 'limit' => '1000']);
        $e = $this->emp(['name' => 'Anna Approver', 'position_id' => $pos->id], $anna);
        $step = fn (int $cents) => Approval::create(['subject_type' => 'purchase_order', 'subject_id' => 1, 'round' => 1, 'step' => 1, 'role' => 'buyer', 'label' => 'Department head', 'status' => 'pending',
            'amount_cents' => $cents, 'currency' => 'USD', 'reference' => 'PO-TEST', 'title' => 'Test order', 'requested_by' => $asker->id]);
        $approvals = app(ApprovalService::class);

        // Up to the limit of the position she decides; above it the document waits for somebody else.
        $this->assertTrue($approvals->canDecide($step(100000), $anna->fresh()));
        $big = $step(150000);
        $this->assertFalse($approvals->canDecide($big, $anna->fresh()));
        $this->assertTrue($approvals->canDecide($big, $boris->fresh()));
        $this->assertTrue($approvals->withinLimit($admin, $big));
        // Her own limit wins over the position, and a position without a limit holds nobody back.
        Livewire::actingAs($admin)->test(Show::class, ['employee' => $e->id])->set('tab', 'authority')->assertSee('From the position')->call('saveLimit', '2000')->assertSee('Own limit');
        $this->assertTrue($approvals->canDecide($big, $anna->fresh()));
        Livewire::actingAs($admin)->test(Show::class, ['employee' => $e->id])->call('saveLimit', '');
        Livewire::actingAs($admin)->test(Positions::class)->call('editPosition', $pos->id)->assertSet('p.limit', '1000.00')->set('p.no_limit', true)->call('savePosition')->assertSee('No limit');
        $this->assertTrue($approvals->canDecide($big, $anna->fresh()));
        $this->assertSame('unlimited', $e->fresh()->limitSource());

        // Her time off cannot be approved until somebody stands in.
        $r = $time->request($admin, $e, ['type_id' => $this->type('annual')->id, 'from_on' => '2027-03-15', 'to_on' => '2027-03-19']);
        $in = $time->insight($r);
        $this->assertSame([true, null], [$in['approver'], $in['standIn']]);
        $this->assertSame(21, $in['after']);
        Livewire::actingAs($admin)->test(TimeOff::class)->assertSee('Anna Approver')->assertSee('This person approves documents.')->call('approve', $r->id);
        $this->assertSame('pending', $r->fresh()->status);
        Livewire::actingAs($admin)->test(TimeOff::class)->set("standIn.{$r->id}", (string) $boris->id)->call('approve', $r->id);
        $this->assertSame(['approved', $boris->id], [$r->fresh()->status, $r->fresh()->stand_in_id]);
        $d = ApprovalDelegation::firstOrFail();
        $this->assertSame([$anna->id, $boris->id, '2027-03-15', '2027-03-19'], [$d->user_id, $d->delegate_id, $d->starts_on->toDateString(), $d->ends_on->toDateString()]);

        // While she is away and covered nobody is listed; without the stand-in she is.
        $this->travelTo(Carbon::parse('2027-03-16 10:00:00'));
        $this->assertCount(0, $time->unattended());
        Livewire::actingAs($admin)->test(Positions::class)->assertSee('Everybody is covered')->assertSee($boris->name)->call('removeStandIn', $d->id)->assertSee('Away with no stand-in')->assertSee('Anna Approver')
            ->call('startStandIn', $anna->id, '2027-03-19')->assertSet('sin.ends_on', '2027-03-19')->set('sin.delegate_id', (string) $boris->id)->call('saveStandIn')->assertSee('Everybody is covered');
        // With the rule off in the settings an approver can go without one.
        Livewire::actingAs($admin)->test(Setup::class)->call('toggleStandIn');
        $next = $time->request($admin, $e, ['type_id' => $this->type('annual')->id, 'from_on' => '2027-04-05', 'to_on' => '2027-04-06']);
        $this->assertSame('approved', $time->decide($admin, $next, true)->status);
        // A decline carries its reason.
        $third = $time->request($admin, $e, ['type_id' => $this->type('annual')->id, 'from_on' => '2027-05-03', 'to_on' => '2027-05-04']);
        Livewire::actingAs($admin)->test(TimeOff::class)->call('askDecline', $third->id)->set('note', 'Tender week')->call('decline');
        $this->assertSame(['declined', 'Tender week'], [$third->fresh()->status, $third->fresh()->decision_note]);
    }

    public function test_the_calendars_show_who_is_away(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);
        $time = app(TimeOffService::class);
        $dep = app(WorkforceService::class)->saveDepartment($admin, ['name' => 'Procurement']);
        $a = $this->emp(['name' => 'Aysel Away', 'department_id' => $dep->id]);
        $b = $this->emp(['name' => 'Babek Here', 'department_id' => $dep->id]);
        Holiday::create(['name' => 'Company day', 'from_on' => '2027-03-17', 'to_on' => '2027-03-17']);
        $time->decide($admin, $time->request($admin, $a, ['type_id' => $this->type('annual')->id, 'from_on' => '2027-03-11', 'to_on' => '2027-03-16']), true);
        $time->request($admin, $a, ['type_id' => $this->type('unpaid')->id, 'from_on' => '2027-03-29', 'to_on' => '2027-03-30']);

        $cal = $time->calendar(Carbon::parse('2027-03-08'), 28);
        $this->assertCount(28, $cal['days']);
        $this->assertSame(['Aysel Away'], collect($cal['rows'])->map(fn ($r) => $r['employee']->name)->all());
        $cells = $cal['rows'][0]['cells'];
        $this->assertNull($cells[2]);
        $this->assertSame(['annual', false, true, false, 6], [$cells[3]['code'], $cells[3]['wait'], $cells[3]['start'], $cells[3]['end'], $cells[3]['len']]);
        $this->assertTrue($cells[8]['end']);
        $this->assertSame(['unpaid', true], [$cells[21]['code'], $cells[21]['wait']]);
        $this->assertTrue($cal['days'][5]['off']);
        $this->assertSame('Company day', $cal['days'][9]['holiday']);
        $this->assertTrue($cal['days'][2]['today']);
        // A day off is not counted as "away"; a waiting request is not counted either.
        $this->assertSame([0, 1, 1, 0, 0, 1, 1, 0], array_slice($cal['totals'], 2, 8));
        $this->assertSame(0, $cal['totals'][21]);
        // With a department chosen everybody of it has a row.
        $this->assertCount(2, $time->calendar(Carbon::parse('2027-03-08'), 28, $dep->id)['rows']);

        $page = Livewire::actingAs($admin)->test(TimeOff::class)->assertSee('8 Mar - 4 Apr 2027')->assertSee('Aysel Away')->assertDontSee('Babek Here')->assertSeeHtml('k-annual')->assertSeeHtml('class="k-unpaid wait');
        $page->call('move', 1)->assertSet('from', '2027-03-22')->assertSee('22 Mar - 18 Apr 2027')->call('now')->assertSet('from', '')->call('setView', 'month')->assertSee('March 2027')->call('move', 1)->assertSee('April 2027')
            ->set('dept', (string) $dep->id)->assertSee('Babek Here');
        // One person's year.
        $year = $time->year($a, 2027);
        $this->assertCount(12, $year);
        $this->assertSame(['annual', null, 'unpaid'], [$year[2]['days'][10]['mark']['code'], $year[2]['days'][9]['mark'], $year[2]['days'][28]['mark']['code']]);
        Livewire::actingAs($admin)->test(Show::class, ['employee' => $a->id])->set('tab', 'timeoff')->assertSee('The year at a glance')->assertSeeHtml('k-annual')->assertSee('days left of')->call('shiftYear', 1)->assertSet('year', 2028);
    }

    public function test_the_org_chart_is_drawn_from_the_managers(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);
        $svc = app(WorkforceService::class);
        $top = $this->emp(['name' => 'Elchin Top']);
        $mid = $this->emp(['name' => 'Rashad Mid', 'manager_id' => $top->id]);
        $low = $this->emp(['name' => 'Kamran Low', 'manager_id' => $mid->id]);
        $this->emp(['name' => 'Gunel Low', 'manager_id' => $mid->id]);
        $this->emp(['name' => 'Lonely One']);

        $tree = $svc->tree([$top->id]);
        $this->assertSame([1, 1], [count($tree['roots']), $tree['loose']]);
        $root = $tree['roots'][0];
        $this->assertSame(['Elchin Top', 3, 1, true], [$root['e']->name, $root['below'], $root['direct'], $root['open']]);
        $this->assertSame(['Rashad Mid', 2, false, []], [$root['kids'][0]['e']->name, $root['kids'][0]['below'], $root['kids'][0]['open'], $root['kids'][0]['kids']]);
        $this->assertSame(1, $svc->withoutManager()->count());

        $page = Livewire::actingAs($admin)->test(Org::class)->assertSee('Elchin Top')->assertSee('Rashad Mid')->assertDontSee('Kamran Low')->assertSee('people have no manager and lead nobody');
        $page->call('toggle', $mid->id)->assertSee('Kamran Low')->assertSee('Gunel Low')->call('closeAll')->assertDontSee('Rashad Mid')->call('openAll')->assertSee('Gunel Low');
        // Departments: a head, a parent, and no circle.
        $page->call('editDepartment')->set('d.name', 'Procurement')->set('d.head_id', (string) $mid->id)->call('saveDepartment')->assertSee('Procurement');
        $dep = Department::where('name', 'Procurement')->firstOrFail();
        $sub = $svc->saveDepartment($admin, ['name' => 'Contracts', 'parent_id' => $dep->id]);
        $this->refuses(fn () => $svc->saveDepartment($admin, ['name' => 'Procurement', 'parent_id' => $sub->id], $dep), 'part of itself');
        $this->refuses(fn () => $svc->saveDepartment($admin, ['name' => 'Contracts']), 'already exists');
        $this->refuses(fn () => $svc->removeDepartment($dep), 'part of this one');
        Livewire::actingAs($admin)->test(Org::class)->call('editDepartment', $sub->id)->call('removeDepartment');
        $this->assertNull(Department::find($sub->id));
        // The list finds people by what is wrong with them.
        Livewire::actingAs($admin)->test(People::class)->assertSee('Kamran Low')->set('f', ['st' => ['nomanager']])->assertSee('Lonely One')->assertDontSee('Kamran Low');
        Livewire::actingAs($admin)->test(People::class)->set('q', 'gunel')->assertSee('Gunel Low')->assertDontSee('Kamran Low')->call('export')->assertFileDownloaded();
        Livewire::actingAs($admin)->test(People::class)->set('f', ['st' => ['noaccount']])->assertSee($low->name);
    }

    public function test_a_departure_runs_its_checklist_and_closes_the_account_after_the_last_day(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);
        $svc = app(WorkforceService::class);
        $lists = app(ChecklistService::class);
        $bossUser = $this->buyer();
        $boss = $this->emp(['name' => 'Rashad Boss'], $bossUser);
        $user = $this->buyer();
        $e = $this->emp(['name' => 'Ramin Leaver', 'manager_id' => $boss->id], $user);
        $report = $this->emp(['name' => 'Junior One', 'manager_id' => $e->id]);
        $dep = $svc->saveDepartment($admin, ['name' => 'Category', 'head_id' => $e->id]);
        $rfq = $this->openRfq($user, [$this->supplierUser()]);

        $page = Livewire::actingAs($admin)->test(Show::class, ['employee' => $e->id])->call('startDepart')->set('out.last_day', '2027-03-31')->set('out.reason', '')->call('depart');
        $this->assertNull($e->fresh()->last_day);
        $page->set('out.reason', 'Resigned')->call('depart')->assertSee('Last working day')->assertSee('Cancel departure');
        $e->refresh();
        $this->assertSame(['active', '2027-03-31', 'Leaves'], [$e->status, $e->last_day->toDateString(), $e->shown()[1]]);
        $list = Checklist::where('employee_id', $e->id)->where('kind', 'leaving')->firstOrFail();
        $state = fn () => $lists->sync($list->fresh())->items->mapWithKeys(fn ($i) => [$i->auto ?: $i->text => $i->done_at !== null])->all();
        $this->assertSame(['lastday' => true, 'handover' => false, 'reports' => false, 'account_off' => false], array_slice($state(), 0, 4, true));
        Livewire::actingAs($admin)->test(Joining::class)->assertSee('Ramin Leaver')->assertSee('Open documents handed over')->assertSee('Equipment and passes returned');

        // People tick their own steps; the system steps follow what really happened.
        $manual = $list->items()->whereNull('auto')->first();
        Livewire::actingAs($admin)->test(Joining::class)->call('tick', $manual->id);
        $this->assertSame($admin->id, $manual->fresh()->done_by);
        Livewire::actingAs($admin)->test(Joining::class)->call('tick', $list->items()->where('auto', 'handover')->value('id'));
        $this->assertFalse($state()['handover']);
        $report->update(['manager_id' => $boss->id]);
        $this->assertTrue($state()['reports']);

        // The day after the last day: out of the workforce, account closed, open work with the manager.
        $this->travelTo(Carbon::parse('2027-04-01 00:30:00'));
        $this->assertSame(1, $lists->runDue()['left']);
        $e->refresh();
        $this->assertSame(['left', 'disabled', $bossUser->id], [$e->status, $user->fresh()->status, $rfq->fresh()->buyer_id]);
        $this->assertNull($dep->fresh()->head_id);
        $this->assertSame(['lastday' => true, 'handover' => true, 'reports' => true, 'account_off' => true], array_slice($state(), 0, 4, true));
        $this->assertContains('Left the organisation', $svc->history($e)->pluck('action')->all());
        Livewire::actingAs($admin)->test(People::class)->assertDontSee('Ramin Leaver')->set('f', ['st' => ['left']])->assertSee('Ramin Leaver');
        $this->refuses(fn () => $svc->depart($admin, $e, '2027-05-01', 'Again'), 'already left');

        // A departure can be taken back before the day, and the steps for people can be changed.
        $svc->depart($admin, $report, '2027-06-30', 'End of contract');
        Livewire::actingAs($admin)->test(Show::class, ['employee' => $report->id])->call('stay');
        $this->assertNull($report->fresh()->last_day);
        $this->assertSame(0, Checklist::where('employee_id', $report->id)->whereNull('closed_at')->count());
        Livewire::actingAs($admin)->test(Joining::class)->call('editSteps', 'leaving')->assertSet('steps.0.text', 'Equipment and passes returned')->call('addStep')->set('steps.2.text', 'Exit talk')->set('steps.2.owner', 'manager')->set('steps.2.days', '-2')
            ->call('dropStep', 0)->call('saveSteps');
        $this->assertSame([['Leave left over counted', 'hr', -3], ['Exit talk', 'manager', -2]], $lists->steps('leaving'));
        $new = $lists->start($admin, $report, 'leaving');
        $this->assertSame(6, $new->items->count());
    }

    public function test_documents_are_kept_with_the_person_and_identity_papers_are_restricted(): void
    {
        Storage::fake('files');
        $admin = $this->admin();
        $e = $this->emp(['name' => 'Leyla Papers']);
        $page = Livewire::actingAs($admin)->test(Show::class, ['employee' => $e->id])->set('tab', 'documents')->assertSee('No documents yet')->call('startDocument')->call('saveDocument')->assertHasErrors('file');
        $page->set('file', UploadedFile::fake()->create('Employment contract.pdf', 120, 'application/pdf'))->set('doc.kind', 'contract')->call('saveDocument')->assertHasNoErrors()->assertSee('Employment contract');
        $page->call('startDocument')->set('file', UploadedFile::fake()->create('safety.pdf', 80, 'application/pdf'))->set('doc.kind', 'certificate')->set('doc.name', 'Safety induction')->set('doc.valid_until', '2027-03-30')->call('saveDocument')->assertSee('Safety induction');
        $page->call('startDocument')->set('file', UploadedFile::fake()->create('id.pdf', 50, 'application/pdf'))->set('doc.kind', 'identity')->call('saveDocument');
        $page->call('startDocument')->set('file', UploadedFile::fake()->create('virus.exe', 50))->call('saveDocument')->assertHasErrors('file');
        [$contract, $cert, $id] = EmployeeDocument::orderBy('id')->get()->all();
        $this->assertSame([false, false, true, 20], [$contract->restricted, $cert->restricted, $id->restricted, $cert->daysLeft()]);
        Storage::disk('files')->assertExists($contract->path);

        $this->actingAs($admin)->get(route('hcm.document', $id->id))->assertOk();
        Perm::set('admin', 'users', 'VCEXD');
        $this->actingAs($admin->fresh())->get(route('hcm.document', $contract->id))->assertOk();
        $this->actingAs($admin->fresh())->get(route('hcm.document', $id->id))->assertForbidden();
        $this->actingAs($this->buyer())->get(route('hcm.document', $contract->id))->assertForbidden();
        Perm::set('admin', 'users', 'VCEAXD');
        // An expiring paper is on the overview and finds the person in the list.
        $this->actingAs($admin->fresh())->get(route('hcm.index'))->assertOk()->assertSee('Documents expiring within 30 days, or expired');
        Livewire::actingAs($admin->fresh())->test(People::class)->set('f', ['st' => ['expiring']])->assertSee('Leyla Papers');
        Livewire::actingAs($admin->fresh())->test(Show::class, ['employee' => $e->id])->set('tab', 'documents')->call('removeDocument', $cert->id)->assertDontSee('Safety induction');
        Storage::disk('files')->assertMissing($cert->path);
    }

    public function test_the_settings_keep_the_kinds_of_time_off_and_the_days_off(): void
    {
        $admin = $this->admin();
        $page = Livewire::actingAs($admin)->test(Setup::class)->assertSee('Annual')->assertSee('Recorded only')->call('editType')->set('t.name', 'Study leave')->set('t.days', '10')->set('t.paid', false)->set('t.carry', '50')->call('saveType')->assertSee('Study leave');
        $study = LeaveType::where('name', 'Study leave')->firstOrFail();
        $this->assertSame(['studylea', 10, false, 10], [$study->code, $study->days_per_year, $study->paid, $study->carry_over_days]);
        $page->call('editType')->set('t.name', 'Annual')->call('saveType');
        $this->assertSame(1, LeaveType::where('name', 'Annual')->count());
        $e = $this->emp();
        app(TimeOffService::class)->request($admin, $e, ['type_id' => $study->id, 'from_on' => '2027-03-15', 'to_on' => '2027-03-15']);
        $page->call('editType', $study->id)->call('removeType');
        $this->assertNotNull($study->fresh());
        $page->set('t.is_active', false)->call('saveType');
        $this->assertFalse(app(TimeOffService::class)->types()->contains('id', $study->id));

        $page->call('startHoliday')->set('h.name', 'Novruz')->set('h.from_on', '2027-03-22')->set('h.to_on', '2027-03-24')->call('saveHoliday')->assertSee('Novruz');
        $page->call('startHoliday')->set('h.name', 'Bad')->set('h.from_on', '2027-03-22')->set('h.to_on', '2027-03-20')->call('saveHoliday');
        $this->assertSame(1, Holiday::count());
        $page->call('removeHoliday', Holiday::value('id'));
        $this->assertSame(0, Holiday::count());
        // At least one working day stays, and new numbers follow the prefix.
        foreach ([1, 2, 3, 4, 5] as $d) {
            $page->call('toggleDay', $d);
        }
        $this->assertSame([5], WorkTime::week());
        $page->set('prefix', 'NW-')->call('savePrefix');
        $this->assertStringStartsWith('NW-0001', $this->emp()->number);
        $page->set('prefix', 'not allowed!')->call('savePrefix');
        $this->assertSame('NW-', Setting::get('workforce.number_prefix'));
        // Only somebody with Approve changes the rules.
        Perm::set('admin', 'users', 'VCEXD');
        Livewire::actingAs($admin->fresh())->test(Setup::class)->call('toggleStandIn')->assertForbidden();
        Livewire::actingAs($admin->fresh())->test(Positions::class)->call('editPosition')->assertForbidden();
    }

    public function test_every_page_opens_shares_one_bar_and_speaks_three_languages(): void
    {
        Storage::fake('files');
        $admin = $this->admin();
        $this->actingAs($admin);
        $svc = app(WorkforceService::class);
        $time = app(TimeOffService::class);
        $pos = $svc->savePosition($admin, ['name' => 'Buyer', 'grade' => '3', 'limit' => '10000']);
        $dep = $svc->saveDepartment($admin, ['name' => 'Procurement']);
        $user = $this->buyer();
        Perm::set('buyer', 'orders', 'VCEA');
        Perm::set(Perm::CUSTOM.\App\Support\CompanyRoles::id('procurement'), 'orders', 'VCEA');
        $boss = $this->emp(['name' => 'Rashad Boss', 'position_id' => $pos->id, 'department_id' => $dep->id], $user);
        $e = $this->emp(['name' => 'Kamran Low', 'manager_id' => $boss->id, 'position_id' => $pos->id, 'department_id' => $dep->id, 'probation_until' => '2027-03-20', 'phone' => '+994 12 000 00 00']);
        $time->request($admin, $boss, ['type_id' => $this->type('annual')->id, 'from_on' => '2027-03-15', 'to_on' => '2027-03-19', 'note' => 'Trip']);
        $time->request($admin, $e, ['type_id' => $this->type('sick')->id, 'from_on' => '2027-03-09', 'to_on' => '2027-03-11']);
        Holiday::create(['name' => 'Novruz', 'from_on' => '2027-03-22', 'to_on' => '2027-03-24']);
        EmployeeDocument::create(['employee_id' => $e->id, 'kind' => 'certificate', 'name' => 'Safety', 'path' => 'x/y.pdf', 'original_name' => 'y.pdf', 'valid_until' => '2027-03-01']);
        app(ChecklistService::class)->start($admin, $e, 'joining');
        $svc->depart($admin, $boss, '2027-06-30', 'Retired');

        $urls = ['overview' => route('hcm.index'), 'people' => route('hcm.people'), 'structure' => route('hcm.structure'), 'org' => route('hcm.org'), 'timeoff' => route('hcm.timeoff'), 'positions' => route('hcm.positions'), 'roles' => route('hcm.roles'), 'joining' => route('hcm.joining'), 'signins' => route('hcm.signins'), 'setup' => route('hcm.setup')];
        $html = [];
        foreach ($urls as $key => $url) {
            $page = $this->get($url)->assertOk();
            $bar = \Illuminate\Support\Str::betweenFirst($page->getContent(), '<nav class="tabs"', '</nav>');
            $this->assertSame([10, 1], [substr_count($bar, 'class="tab'), substr_count($bar, 'aria-current="page"')], $key);
            $html[$key] = $page->getContent();
            $this->actingAs($this->buyer())->get($url)->assertForbidden();
            $this->actingAs($admin);
        }
        $html['create'] = $this->get(route('hcm.create'))->assertOk()->getContent();
        foreach (['overview', 'timeoff', 'documents', 'authority', 'history'] as $tab) {
            $html["show {$tab}"] = $this->get(route('hcm.show', ['employee' => $e->id, 'tab' => $tab]))->assertOk()->getContent();
            $html["boss {$tab}"] = $this->get(route('hcm.show', ['employee' => $boss->id, 'tab' => $tab]))->assertOk()->getContent();
        }
        $this->get(route('hcm.show', 999999))->assertNotFound();
        $names = array_merge(Employee::pluck('name')->all(), User::pluck('name')->all(), ['Buyer', 'Procurement', 'Novruz', 'Safety', 'Trip', 'Retired', 'y.pdf']);
        foreach ($html as $where => $page) {
            $main = substr($page, (int) strpos($page, '<main'));
            $main = substr($main, 0, (int) strpos($main, '</main>'));
            foreach (['az', 'ru'] as $locale) {
                $left = array_values(array_filter(Translator::untranslated($main, $locale), fn ($t) => ! in_array(trim($t, ' ",.'), $names, true) && ! in_array(trim($t), $names, true) && ! str_contains($t, '@') && ! preg_match('~ago$|^\+?\d|from now$|^E-\d|^[a-z]+ \d+ (month|year|day|week)|^\d+ (month|year|day|week)s?$~', $t)));
                $this->assertSame([], $left, $locale.' '.$where);
            }
        }
        foreach (['Not enough days left: 14 left, 21 asked for.', 'Position changed to Senior buyer, was Buyer', 'Kamran Low asks for time off: 15 Mar - 19 Mar 2027.', 'Time off approved: Annual, 15 Mar - 19 Mar 2027', '3 employees added from staff accounts.',
            'Leaving on 31 Mar 2027: Resigned', 'Kamran Low was added.', 'This person approves documents. Choose who stands in while they are away.'] as $text) {
            foreach (['az', 'ru'] as $locale) {
                $this->assertNotSame($text, Translator::text($text, $locale), $locale.': '.$text);
            }
        }
    }
    public function test_the_job_fields_of_a_person_follow_each_other_in_every_form(): void
    {
        $admin = $this->admin();
        $svc = app(WorkforceService::class);
        $group = \App\Models\Company::create(['name' => 'Group', 'code' => 'GRP', 'is_group' => true]);
        $north = \App\Models\Company::create(['name' => 'North', 'code' => 'NOR', 'parent_id' => $group->id]);
        $south = \App\Models\Company::create(['name' => 'South', 'code' => 'SOU', 'parent_id' => $group->id]);
        $nSite = \App\Models\Site::create(['company_id' => $north->id, 'name' => 'North yard', 'code' => 'N1', 'type' => 'warehouse', 'address' => 'North road 1', 'is_active' => true]);
        $sSite = \App\Models\Site::create(['company_id' => $south->id, 'name' => 'South yard', 'code' => 'S1', 'type' => 'warehouse', 'address' => 'South road 1', 'is_active' => true]);
        [$buyerPos, $keeperPos, $accPos] = [$svc->savePosition($admin, ['name' => 'Buyer']), $svc->savePosition($admin, ['name' => 'Storekeeper']), $svc->savePosition($admin, ['name' => 'Accountant'])];
        $nFin = Department::create(['name' => 'Finance', 'company_id' => $north->id]);
        $sFin = Department::create(['name' => 'Finance', 'company_id' => $south->id]);
        $sStore = Department::create(['name' => 'Warehouse', 'company_id' => $south->id]);
        $head = $svc->save($admin, ['name' => 'Hana Head', 'email' => 'hana@example.test', 'department_id' => $sStore->id, 'position_id' => $keeperPos->id]);
        $sStore->update(['head_id' => $head->id]);
        $svc->save($admin, ['name' => 'Sami Store', 'email' => 'sami@example.test', 'department_id' => $sStore->id, 'position_id' => $keeperPos->id]);
        $svc->save($admin, ['name' => 'Nina North', 'email' => 'nina@example.test', 'department_id' => $nFin->id, 'position_id' => $accPos->id]);
        $e = $svc->save($admin, ['name' => 'Emil Mover', 'email' => 'emil@example.test', 'department_id' => $nFin->id, 'position_id' => $buyerPos->id, 'site_id' => $nSite->id]);

        // The edit window opens on the company of the person and offers only its departments, sites and people.
        $page = Livewire::actingAs($admin)->test(Show::class, ['employee' => $e->id])->call('edit')->assertSet('f.company_id', (string) $north->id)
            ->assertViewHas('departments', fn ($d) => $d->keys()->all() === [$nFin->id])->assertViewHas('sites', fn ($d) => $d->keys()->all() === [$nSite->id])
            // In Finance of North people are accountants; the position the person already holds stays among the choices.
            ->assertViewHas('positions', fn ($d) => $d->keys()->sort()->values()->all() === collect([$buyerPos->id, $accPos->id])->sort()->values()->all())
            ->assertViewHas('managers', fn ($rows) => collect($rows)->pluck('name')->contains('Nina North') && ! collect($rows)->pluck('name')->contains('Sami Store') && collect($rows)->firstWhere('name', 'Nina North')['sub'] === 'Accountant · Finance');
        // Another company starts the job again.
        $page->set('f.company_id', (string) $south->id)->assertSet('f.department_id', '')->assertSet('f.position_id', '')->assertSet('f.site_id', '')->assertSet('f.manager_id', '')
            ->assertViewHas('departments', fn ($d) => $d->keys()->sort()->values()->all() === [$sFin->id, $sStore->id])->assertViewHas('sites', fn ($d) => $d->keys()->all() === [$sSite->id]);
        // The department brings its head as the manager and its own positions.
        $page->set('f.position_id', (string) $accPos->id)->set('f.department_id', (string) $sStore->id)->assertSet('f.manager_id', (string) $head->id)->assertSet('f.position_id', '')
            ->assertViewHas('positions', fn ($d) => $d->keys()->sort()->values()->all() === collect([$buyerPos->id, $keeperPos->id])->sort()->values()->all())
            ->set('f.position_id', (string) $keeperPos->id)->set('f.site_id', (string) $sSite->id)->call('save')->assertSet('modal', null);
        $e->refresh();
        $this->assertSame([$sStore->id, $keeperPos->id, $sSite->id, $head->id, 'Storekeeper'], [$e->department_id, $e->position_id, $e->site_id, $e->manager_id, $e->user?->roleLabel() ?? 'Storekeeper']);
        // What does not belong together is refused, whatever the browser sends.
        Livewire::actingAs($admin)->test(Show::class, ['employee' => $e->id])->call('edit')->set('f.department_id', (string) $nFin->id)->set('f.company_id', (string) $south->id)->set('f.department_id', (string) $nFin->id)->call('save')->assertSet('modal', 'edit');
        $this->assertSame($sStore->id, $e->fresh()->department_id);
        Livewire::actingAs($admin)->test(Show::class, ['employee' => $e->id])->call('edit')->set('f.site_id', (string) $nSite->id)->call('save')->assertSet('modal', 'edit');

        // The same in the window of the Structure page: the department decides the positions and the sites.
        Livewire::actingAs($admin)->test(\App\Livewire\Hcm\Structure::class)->call('editPerson', $e->id)->assertViewHas('sites', fn ($d) => $d->keys()->all() === [$sSite->id])
            ->set('f.department_id', (string) $nFin->id)->assertSet('f.site_id', '')->assertSet('f.position_id', (string) $keeperPos->id)->assertViewHas('sites', fn ($d) => $d->keys()->all() === [$nSite->id])
            ->assertViewHas('positions', fn ($d) => $d->has($accPos->id) && $d->has($keeperPos->id) && ! $d->has($buyerPos->id));
        // Two departments with the same name are told apart by their company wherever departments are listed.
        $this->assertSame(['Finance · North', 'Finance · South', 'Warehouse · South'], \App\Support\JobOptions::departmentsNamed()->values()->all());
        // On the account page the job of a company person is shown, and changed in Workforce.
        $u = User::create(['name' => 'Emil Mover', 'email' => 'emil.account@example.test', 'password' => 'secret-Pass-123', 'role' => 'buyer', 'status' => 'active']);
        $e->update(['user_id' => $u->id]);
        Livewire::actingAs($admin)->test(\App\Livewire\Users\Show::class, ['user' => $u->id])->call('edit')->assertSee('Change the job in Workforce')->assertSee('The job of a company person is kept in Workforce.');
    }
}
