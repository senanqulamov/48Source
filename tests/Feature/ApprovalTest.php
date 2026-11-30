<?php

namespace Tests\Feature;

use App\Exceptions\BusinessRule;
use App\Livewire\Approvals;
use App\Livewire\Orders\Show as OrderShow;
use App\Models\Approval;
use App\Models\ApprovalRule;
use App\Models\Contract;
use App\Models\PurchaseOrder;
use App\Models\RolePermission;
use App\Models\User;
use App\Services\ApprovalService;
use App\Services\AwardService;
use App\Services\ContractService;
use App\Services\InvoiceService;
use App\Services\PurchaseOrderService;
use App\Services\ReceiptService;
use App\Support\Perm;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;
use Tests\TestCase;

class ApprovalTest extends TestCase
{
    private function refuses(callable $fn, string $needle): void
    {
        try {
            $fn();
            $this->fail("Expected a refusal containing: {$needle}");
        } catch (BusinessRule $e) {
            $this->assertStringContainsString($needle, $e->getMessage());
        }
    }

    private function approvals(): ApprovalService
    {
        return app(ApprovalService::class);
    }

    private function rule(string $document, string $min, string $role, string $label, bool $mismatch = false): ApprovalRule
    {
        return $this->approvals()->saveRule($this->admin(), ['document' => $document, 'min' => $min, 'role' => $role, 'label' => $label, 'only_mismatch' => $mismatch]);
    }

    /** A draft order worth 1,500.00 (10 x 100 + 2.5 x 200). @return array{0:User,1:User,2:PurchaseOrder} */
    private function order(): array
    {
        $buyer = $this->buyer();
        $su = $this->supplierUser();
        $rfq = $this->openRfq($buyer, [$su]);
        $q = $this->quote($rfq, $su, ['100', '200']);
        Auth::setUser($buyer);
        $po = app(AwardService::class)->award($this->closeRfq($rfq), $q, $buyer);

        return [$buyer, $su, $po->fresh()];
    }

    public function test_without_rules_everything_works_as_before(): void
    {
        [$buyer, , $po] = $this->order();
        $this->assertFalse($this->approvals()->needed($po));
        $this->assertSame('issued', app(PurchaseOrderService::class)->advance($po, $buyer)->status);
        $this->refuses(fn () => $this->approvals()->request($po->fresh(), $buyer), 'too late');
    }

    public function test_an_order_above_the_limit_cannot_be_issued_before_every_step_is_approved(): void
    {
        $this->rule('purchase_order', '1000', 'buyer', 'Department head');
        $this->rule('purchase_order', '1500', 'admin', 'Finance controller');
        $this->rule('purchase_order', '5000', 'admin', 'Managing director');
        [$buyer, , $po] = $this->order();
        $orders = app(PurchaseOrderService::class);

        $this->assertSame(['Department head', 'Finance controller'], $this->approvals()->rulesFor($po)->pluck('label')->all());
        $this->refuses(fn () => $orders->advance($po, $buyer), 'needs approval before it is issued');
        $this->refuses(fn () => $this->approvals()->request($po, $this->buyer()), 'Only the owner');

        $steps = $this->approvals()->request($po, $buyer, 'Urgent for site A');
        $this->assertSame(['pending', 'waiting'], $steps->pluck('status')->all());
        $this->assertSame(150000, $steps->first()->amount_cents);
        $this->refuses(fn () => $orders->advance($po, $buyer), 'waiting for approval');
        $this->refuses(fn () => $this->approvals()->request($po, $buyer), 'already waiting');

        // Nobody approves their own request; a buyer needs the Approve permission on orders.
        $this->refuses(fn () => $this->approvals()->decide($steps[0], $buyer, true), 'yourself');
        $other = $this->buyer();
        $this->refuses(fn () => $this->approvals()->decide($steps[0], $other, true), 'another approver');
        RolePermission::updateOrCreate(['role' => 'buyer', 'module' => 'orders'], ['abilities' => 'VCEA']);
        Perm::flush();
        $this->assertTrue($this->approvals()->canDecide($steps[0], $other->fresh()));
        $this->approvals()->decide($steps[0], $other->fresh(), true);
        $this->assertSame('pending', $this->approvals()->status($po));

        // The second step is for administrators only.
        $second = $this->approvals()->steps($po)[1];
        $this->assertSame('pending', $second->status);
        $this->refuses(fn () => $this->approvals()->decide($second, $other->fresh(), true), 'another approver');
        $this->approvals()->decide($second, $this->admin(), true, 'Within budget');
        $this->assertSame('approved', $this->approvals()->status($po));
        $this->assertSame('issued', $orders->advance($po->fresh(), $buyer)->status);
    }

    public function test_a_rejection_needs_a_reason_and_the_order_can_be_sent_again(): void
    {
        $this->rule('purchase_order', '0', 'admin', 'Head of procurement');
        [$buyer, , $po] = $this->order();
        $admin = $this->admin();
        $step = $this->approvals()->request($po, $buyer)->first();

        $this->refuses(fn () => $this->approvals()->decide($step, $admin, false, 'no'), 'Say why');
        $this->approvals()->decide($step, $admin, false, 'Price is above the contract price');
        $this->assertSame('rejected', $this->approvals()->status($po));
        $this->refuses(fn () => app(PurchaseOrderService::class)->advance($po, $buyer), 'rejected');
        $this->assertTrue($buyer->notifications()->get()->contains(fn ($n) => str_contains(json_encode($n->data), 'was not approved: Price is above')));
        $this->refuses(fn () => $this->approvals()->decide($step->fresh(), $admin, true), 'already decided');

        $again = $this->approvals()->request($po, $buyer)->first();
        $this->assertSame(2, $again->round);
        $this->approvals()->decide($again, $admin, true);
        $this->assertTrue($this->approvals()->isCleared($po));
    }

    public function test_an_approval_is_void_when_the_amount_changes_afterwards(): void
    {
        $this->rule('purchase_order', '0', 'admin', 'Head of procurement');
        [$buyer, , $po] = $this->order();
        $this->approvals()->decide($this->approvals()->request($po, $buyer)->first(), $this->admin(), true);
        $this->assertSame('approved', $this->approvals()->status($po));

        $po->update(['total_cents' => $po->total_cents + 100]);
        $this->assertSame('changed', $this->approvals()->status($po->fresh()));
        $this->refuses(fn () => app(PurchaseOrderService::class)->advance($po->fresh(), $buyer), 'amount changed');
        $this->assertTrue($this->approvals()->canRequest($po->fresh(), $buyer));
    }

    public function test_a_contract_waits_for_approval_before_it_is_activated(): void
    {
        $this->rule('contract', '0', 'admin', 'Legal review');
        $buyer = $this->buyer();
        $contract = app(ContractService::class)->save($buyer, ['supplier_id' => $this->supplierUser()->supplier_id, 'title' => 'Steel framework', 'ceiling' => '1000.00', 'starts_on' => now()->subDay()->toDateString(), 'ends_on' => now()->addMonths(6)->toDateString()],
            [['name' => 'Rebar 16 mm', 'unit' => 't', 'price' => '700.00']]);

        $this->refuses(fn () => app(ContractService::class)->activate($contract), 'needs approval before it is activated');
        $step = $this->approvals()->request($contract, $buyer)->first();
        $this->assertSame(['contract', 100000, 'Steel framework'], [$step->subject_type, $step->amount_cents, $step->title]);
        $this->approvals()->decide($step, $this->admin(), true);
        $this->assertSame('active', app(ContractService::class)->activate($contract->fresh())->status);
        $this->refuses(fn () => $this->approvals()->request($contract->fresh(), $buyer), 'too late');
    }

    public function test_an_invoice_that_does_not_match_is_released_by_its_last_approver(): void
    {
        $this->rule('invoice', '0', 'admin', 'Budget owner', true);
        [$buyer, $su, $po] = $this->order();
        $orders = app(PurchaseOrderService::class);
        $orders->advance($po, $buyer);
        Auth::setUser($su);
        $orders->advance($po->fresh(), $su);
        [$a, $b] = $po->items->all();
        Auth::setUser($buyer);
        app(ReceiptService::class)->record($po->fresh(), $buyer, [$a->id => '10', $b->id => '2.5']);
        Auth::setUser($su);
        $invoices = app(InvoiceService::class);
        $ok = $invoices->submit($po->fresh()->load('items'), $su, ['supplier_ref' => 'S-1', 'issued_on' => now()->toDateString()], [$a->id => ['quantity' => '5', 'price' => '100']]);
        $bad = $invoices->submit($po->fresh()->load('items'), $su, ['supplier_ref' => 'S-2', 'issued_on' => now()->toDateString()], [$a->id => ['quantity' => '5', 'price' => '120']]);
        $this->assertSame(['matched', 'disputed'], [$ok->status, $bad->status]);

        // A matching invoice needs no approval under this rule.
        $this->assertFalse($this->approvals()->needed($ok));
        $this->assertSame('approved', $invoices->approve($ok, $buyer)->status);

        $this->refuses(fn () => $invoices->approve($bad, $buyer, 'The higher price was agreed by phone'), 'needs approval before it is approved for payment');
        $this->refuses(fn () => $this->approvals()->request($bad, $buyer, 'ok'), 'Explain why');
        $step = $this->approvals()->request($bad, $buyer, 'The higher price was agreed by phone')->first();
        $admin = $this->admin();
        $this->approvals()->decide($step, $admin, true);
        $bad->refresh();
        $this->assertSame(['approved', $admin->id, 'The higher price was agreed by phone'], [$bad->status, $bad->decided_by, $bad->decision_note]);
        $this->assertSame('paid', $invoices->markPaid($bad, $buyer)->status);
    }

    public function test_a_stand_in_decides_while_the_approver_is_away(): void
    {
        $this->rule('purchase_order', '0', 'admin', 'Head of procurement');
        [$buyer, , $po] = $this->order();
        $admin = $this->admin();
        $standIn = $this->buyer();
        $step = $this->approvals()->request($po, $buyer)->first();
        $this->assertFalse($this->approvals()->canDecide($step, $standIn));

        $this->refuses(fn () => $this->approvals()->saveDelegation($admin, ['user_id' => $admin->id, 'delegate_id' => $admin->id, 'starts_on' => today()->toDateString(), 'ends_on' => today()->toDateString()]), 'another person');
        $this->refuses(fn () => $this->approvals()->saveDelegation($admin, ['user_id' => $admin->id, 'delegate_id' => $standIn->id, 'starts_on' => today()->toDateString(), 'ends_on' => today()->subDay()->toDateString()]), 'cannot be before');
        $this->approvals()->saveDelegation($admin, ['user_id' => $admin->id, 'delegate_id' => $standIn->id, 'starts_on' => today()->toDateString(), 'ends_on' => today()->addDays(3)->toDateString(), 'reason' => 'Leave']);
        $this->assertTrue($this->approvals()->canDecide($step, $standIn));
        $this->assertSame(1, $this->approvals()->inbox($standIn)->count());
        // Standing in never lets the requester approve the own document.
        $this->approvals()->saveDelegation($admin, ['user_id' => $admin->id, 'delegate_id' => $buyer->id, 'starts_on' => today()->toDateString(), 'ends_on' => today()->addDays(3)->toDateString()]);
        $this->assertFalse($this->approvals()->canDecide($step, $buyer));
        $this->approvals()->decide($step, $standIn, true);
        $this->assertSame('approved', $this->approvals()->status($po));
    }

    public function test_only_an_administrator_changes_the_rules(): void
    {
        $this->refuses(fn () => $this->approvals()->saveRule($this->buyer(), ['document' => 'contract', 'role' => 'admin', 'label' => 'Legal']), 'Only an administrator');
        $admin = $this->admin();
        $this->refuses(fn () => $this->approvals()->saveRule($admin, ['document' => 'x', 'role' => 'admin', 'label' => 'Legal']), 'Choose the document');
        $this->refuses(fn () => $this->approvals()->saveRule($admin, ['document' => 'contract', 'role' => 'supplier', 'label' => 'Legal']), 'Choose who approves');
        $this->refuses(fn () => $this->approvals()->saveRule($admin, ['document' => 'contract', 'role' => 'admin', 'label' => 'Legal', 'min' => 'abc']), 'not a number');
        $this->assertSame(3, $this->approvals()->addUsualRules($admin));
        $this->refuses(fn () => $this->approvals()->addUsualRules($admin), 'already');
        $this->assertSame(2500000, ApprovalRule::where('document', 'purchase_order')->value('min_cents'));

        Livewire::actingAs($this->buyer())->test(Approvals::class)->set('tab', 'rules')->assertSee('Head of procurement')->assertDontSee('Add rule')->call('rule')->assertForbidden();
    }

    public function test_the_approvals_page_lists_and_decides(): void
    {
        $this->rule('purchase_order', '0', 'admin', 'Head of procurement');
        [$buyer, $su, $po] = $this->order();
        $admin = $this->admin();
        $step = $this->approvals()->request($po, $buyer, 'Please approve today')->first();

        Livewire::actingAs($buyer)->test(Approvals::class)->assertSee('Nothing is waiting for you')->set('tab', 'sent')->assertSee($po->number)->set('tab', 'all')->assertSet('tab', 'inbox');
        $page = Livewire::actingAs($admin)->test(Approvals::class)->assertSee($po->number)->assertSee('Head of procurement');
        $page->call('show', $step->id)->assertSet('modal', 'step')->assertSee('Please approve today')->assertSee('Steps')
            ->call('decide', false)->assertSet('modal', 'step')->set('comment', 'Not in the budget')->call('decide', false)->assertSet('modal', null);
        $this->assertSame('rejected', $step->fresh()->status);

        // The order page shows the box, lets the owner send again and the approver decide there.
        Livewire::actingAs($buyer)->test(OrderShow::class, ['number' => $po->number])->assertSee('Approval')->assertSee('Not in the budget')->assertSee('Send for approval again')->call('requestApproval');
        $this->assertSame('pending', $this->approvals()->status($po));
        Livewire::actingAs($admin)->test(OrderShow::class, ['number' => $po->number])->assertSee('Approve')->call('decideApproval', true);
        $this->assertSame('approved', $this->approvals()->status($po));
        Livewire::actingAs($buyer)->test(OrderShow::class, ['number' => $po->number])->call('advance');
        $this->assertSame('issued', $po->fresh()->status);

        foreach (['inbox', 'sent', 'all', 'rules', 'standins'] as $tab) {
            $this->actingAs($admin)->get(route('approvals.index', ['tab' => $tab]))->assertOk();
        }
        $this->actingAs($buyer)->get(route('approvals.index', ['tab' => 'standins']))->assertOk();
        $this->actingAs($su)->get(route('approvals.index'))->assertForbidden();
        Livewire::actingAs($admin)->test(Approvals::class)->set('tab', 'all')->call('export')->assertFileDownloaded();
        $this->assertSame(2, Approval::count());
        $this->assertInstanceOf(Contract::class, new Contract);
    }
}
