<?php

namespace Tests\Feature;

use App\Exceptions\BusinessRule;
use App\Livewire\Approvals;
use App\Livewire\Line\Card;
use App\Livewire\Requisitions\Index as RequisitionIndex;
use App\Livewire\Requisitions\Show as RequisitionShow;
use App\Models\ApprovalDelegation;
use App\Models\Company;
use App\Models\Department;
use App\Models\Employee;
use App\Models\LineRule;
use App\Models\Position;
use App\Models\Requisition;
use App\Models\Rfq;
use App\Models\User;
use App\Services\AwardService;
use App\Services\PurchaseLine;
use App\Services\RequisitionService;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;
use Tests\TestCase;

class PurchaseLineTest extends TestCase
{
    private function line(): PurchaseLine
    {
        return new PurchaseLine;
    }

    private function request(User $by, array $data = []): Requisition
    {
        return app(RequisitionService::class)->save($by, $data + ['title' => 'Safety helmets'], [['name' => 'Helmet', 'quantity' => '10', 'unit' => 'pcs', 'est_price' => '20']]);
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

    public function test_a_request_walks_the_line_and_says_who_has_it_now(): void
    {
        $admin = $this->admin();
        $buyer = $this->buyer();
        Auth::setUser($buyer);
        $dep = Department::create(['name' => 'Engineering']);
        Employee::create(['name' => $buyer->name, 'email' => $buyer->email, 'user_id' => $buyer->id, 'department_id' => $dep->id]);
        $req = $this->request($buyer);

        // A new request takes the department of the person who asks, and waits for that person.
        $this->assertSame($dep->id, $req->department_id);
        $line = $this->line()->forDoc($req);
        $this->assertSame(['request', 'need', 'sourcing', 'award', 'order', 'delivery', 'receipt', 'handover', 'confirm', 'invoice', 'payment'], array_column($line['steps'], 'key'));
        $this->assertSame('request', $line['now']['key']);
        $this->assertSame($buyer->name, $line['now']['doer']['label']);
        $this->assertTrue($this->line()->waitsFor($line, $buyer));
        $this->assertFalse($this->line()->waitsFor($line, $admin));

        // Sent for approval: the need waits for the approval chain, not for the requester.
        app(RequisitionService::class)->submit($req, $buyer);
        $line = $this->line()->forDoc($req->fresh());
        $this->assertSame('need', $line['now']['key']);
        $this->assertSame('group', $line['now']['doer']['kind']);
        $this->assertFalse($this->line()->waitsFor($line, $buyer));
        $this->assertTrue($this->line()->waitsFor($line, $admin));
        $this->assertSame(1, $this->line()->work($admin)->count());

        // Approved: sourcing is open, and the person who approved is shown on the step that is done.
        Auth::setUser($admin);
        app(RequisitionService::class)->decide($req->fresh(), $admin, true);
        $line = $this->line()->forDoc($req->fresh());
        $this->assertSame('sourcing', $line['now']['key']);
        $this->assertSame($admin->name, collect($line['steps'])->firstWhere('key', 'need')['doer']['label']);
        $this->assertSame('done', collect($line['steps'])->firstWhere('key', 'need')['state']);
    }

    public function test_the_order_step_goes_to_the_supplier_and_is_late_after_the_expected_date(): void
    {
        $buyer = $this->buyer();
        $s = $this->supplierUser();
        $rfq = $this->openRfq($buyer, [$s]);
        $quote = $this->quote($rfq, $s, [100, 200]);
        $rfq = $this->closeRfq($rfq);
        $line = $this->line()->forDoc($rfq);
        $this->assertSame(['sourcing', 'award', 'order', 'delivery', 'receipt', 'invoice', 'payment'], array_column($line['steps'], 'key'));
        $this->assertSame('award', $line['now']['key']);
        $this->assertSame($buyer->name, $line['now']['doer']['label']);

        Auth::setUser($buyer);
        $po = app(AwardService::class)->award($rfq, $quote, $buyer, 'Best price');
        $this->assertSame('order', $this->line()->forDoc($po)['now']['key']);

        $po->update(['status' => 'issued', 'issued_at' => now()->subDays(20), 'expected_at' => now()->subDays(5)]);
        $line = $this->line()->forDoc($po->fresh());
        $this->assertSame('delivery', $line['now']['key']);
        $this->assertSame('supplier', $line['now']['doer']['kind']);
        $this->assertTrue($line['now']['late']);
        $this->assertGreaterThanOrEqual(4, $line['now']['days']);
        // A late delivery lands with the buyer who follows it.
        $this->assertTrue($this->line()->waitsFor($line, $buyer));
        $this->assertSame($rfq->number, $this->line()->work($buyer)->first()['doc']['number']);

        // With a keeper on the receiving site, the receipt is the keeper's step.
        $keeper = $this->buyer();
        $co = \App\Models\Company::create(['code' => 'ALD', 'name' => 'Aldermoor Works']);
        Auth::setUser($this->admin());
        $site = app(\App\Services\CompanyService::class)->saveSite(Auth::user(), ['company_id' => $co->id, 'code' => 'S1', 'name' => 'Main store', 'type' => 'warehouse', 'address' => '12 Dock Road', 'keeper_id' => (string) $keeper->id]);
        $this->assertSame($keeper->id, $site->keeper_id);
        $po->update(['site_id' => $site->id]);
        $this->assertSame($keeper->name, collect($this->line()->forDoc($po->fresh())['steps'])->firstWhere('key', 'receipt')['doer']['label']);

        $po->update(['status' => 'delivered', 'delivered_at' => now()]);
        $line = $this->line()->forDoc($po->fresh());
        $this->assertSame('invoice', $line['now']['key']);
        $this->assertSame('done', collect($line['steps'])->firstWhere('key', 'receipt')['state']);
    }

    public function test_rules_choose_the_person_by_company_amount_and_position(): void
    {
        $admin = $this->admin();
        $buyer = $this->buyer();
        $lead = $this->buyer();
        $co = Company::create(['code' => 'ALD', 'name' => 'Aldermoor Works']);
        $pos = Position::create(['name' => 'Head of procurement']);
        Employee::create(['name' => $lead->name, 'email' => $lead->email, 'user_id' => $lead->id, 'position_id' => $pos->id]);
        Auth::setUser($admin);

        $this->refuses(fn () => $this->line()->saveRule($buyer, ['step' => 'sourcing', 'doer' => 'buyer']), 'administrator');
        $this->refuses(fn () => $this->line()->saveRule($admin, ['step' => 'sourcing', 'doer' => 'position']), 'position');
        $this->refuses(fn () => $this->line()->saveRule($admin, ['step' => 'sourcing', 'doer' => 'buyer', 'days' => '0']), 'days');
        // From 500 on, sourcing in this company belongs to the head of procurement, with three days for it.
        $rule = $this->line()->saveRule($admin, ['step' => 'sourcing', 'company_id' => $co->id, 'min' => '500', 'doer' => 'position', 'doer_id' => $pos->id, 'days' => '3']);
        $this->assertSame(50000, $rule->min_cents);

        Auth::setUser($buyer);
        $small = $this->request($buyer, ['company_id' => $co->id]);
        $big = app(RequisitionService::class)->save($buyer, ['title' => 'Pumps', 'company_id' => $co->id], [['name' => 'Pump', 'quantity' => '10', 'unit' => 'pcs', 'est_price' => '90']]);
        $step = fn (Requisition $r) => collect((new PurchaseLine)->forDoc($r)['steps'])->firstWhere('key', 'sourcing');
        $this->assertSame('Procurement', $step($small)['doer']['label']);
        $this->assertSame($lead->name, $step($big)['doer']['label']);
        $this->assertSame(3, $step($big)['allowed']);

        // The table of the company shows its own line next to the general ones; the general table does not.
        $own = collect($this->line()->table($co->id))->where('step', 'sourcing');
        $this->assertCount(2, $own);
        $this->assertTrue($own->contains('own', true));
        $this->assertCount(1, collect($this->line()->table(null))->where('step', 'sourcing'));

        // While the head is away, the stand-in gets the step too.
        ApprovalDelegation::create(['user_id' => $lead->id, 'delegate_id' => $admin->id, 'starts_on' => now()->subDay(), 'ends_on' => now()->addDay()]);
        $this->assertContains($admin->id, $step($big)['doer']['ids']);

        Auth::setUser($admin);
        $this->line()->removeRule($admin, $rule);
        $this->assertSame('Procurement', $step($big)['doer']['label']);
        $this->assertSame(11, LineRule::count());
    }

    public function test_a_step_is_given_to_a_colleague_and_given_back_to_the_rule(): void
    {
        $admin = $this->admin();
        $buyer = $this->buyer();
        $other = $this->buyer();
        $stranger = $this->buyer();
        Auth::setUser($buyer);
        $req = $this->request($buyer);

        $this->refuses(fn () => $this->line()->assign($req, 'sourcing', $other->id, $stranger), 'administrator');
        $this->refuses(fn () => $this->line()->assign($req, 'sourcing', 999999, $admin), 'colleague');
        $this->line()->assign($req, 'sourcing', $other->id, $admin, 'Knows the supplier');
        $step = collect($this->line()->forDoc($req)['steps'])->firstWhere('key', 'sourcing');
        $this->assertSame($other->name, $step['doer']['label']);
        $this->assertTrue($step['given']);
        $this->assertSame(1, $other->notifications()->count());

        // The person who got the step may pass it on; a step that is done cannot be given.
        $this->line()->assign($req, 'sourcing', $stranger->id, $other);
        $this->line()->release($req, 'sourcing', $admin);
        $this->assertFalse(collect($this->line()->forDoc($req)['steps'])->firstWhere('key', 'sourcing')['given']);
        app(RequisitionService::class)->submit($req, $buyer);
        $this->refuses(fn () => $this->line()->assign($req->fresh(), 'request', $other->id, $admin), 'not done yet');

        // A reminder goes to whoever holds the open step, never to the person who sends it.
        $this->line()->assign($req->fresh(), 'need', $other->id, $admin);
        $this->assertSame(1, $this->line()->remind($req->fresh(), $admin));
        $this->refuses(fn () => $this->line()->remind($req->fresh(), $other), 'reminded');
    }

    public function test_the_pages_show_the_line(): void
    {
        $admin = $this->admin();
        $buyer = $this->buyer();
        Auth::setUser($buyer);
        $dep = Department::create(['name' => 'Engineering']);
        $req = $this->request($buyer, ['department_id' => $dep->id]);
        app(RequisitionService::class)->submit($req, $buyer);

        $this->actingAs($admin)->get(route('requisitions.show', ['number' => $req->number]))->assertOk()
            ->assertSee('With now:')->assertSee('Who does what')->assertSee('For whom')->assertSee('Engineering')->assertSee('Approval of the need');
        Livewire::actingAs($admin)->test(RequisitionIndex::class)->assertSee('With now')->assertSee('For whom')->assertSee('Engineering');
        Livewire::actingAs($admin)->test(Card::class, ['type' => 'requisition', 'docId' => $req->id])
            ->call('give', 'sourcing')->set('to', (string) $buyer->id)->call('save')->assertSee('Given by hand')
            ->call('release', 'sourcing')->assertDontSee('Given by hand')->call('remind')->assertHasNoErrors();
        Livewire::actingAs($this->supplierUser())->test(Card::class, ['type' => 'requisition', 'docId' => $req->id])->assertForbidden();

        // My work lists the step; Who does what shows the table and saves a line.
        Livewire::actingAs($admin)->test(Approvals::class)->assertSee('My work')->assertSee('Steps of purchases')->assertSee($req->number)
            ->set('tab', 'rules')->assertSee('Steps of a purchase')->assertSee('The buyer of the document')->assertSee('Approval rules by amount')
            ->call('lineRule', null, 'award')->set('form.doer', 'user')->set('form.doer_id', (string) $buyer->id)->set('form.days', '4')->call('saveLineRule')->assertSee($buyer->name);
        $this->assertSame(4, LineRule::where('step', 'award')->where('doer', 'user')->value('days'));
        Livewire::actingAs($buyer)->test(Approvals::class)->set('tab', 'rules')->call('lineRule')->assertForbidden();

        // The supplier sees the flow of documents without the names of colleagues.
        $s = $this->supplierUser();
        $rfq = $this->openRfq($buyer, [$s]);
        $this->assertNull(Rfq::find($rfq->id)->deleted_at);
        $this->actingAs($s)->get(route('quotes.form', ['number' => $rfq->number]))->assertOk()->assertDontSee('With now:');
    }
}
