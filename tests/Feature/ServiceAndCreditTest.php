<?php

namespace Tests\Feature;

use App\Exceptions\BusinessRule;
use App\Livewire\Services;
use App\Models\CreditNote;
use App\Models\PurchaseOrder;
use App\Models\ServiceAct;
use App\Models\User;
use App\Services\AwardService;
use App\Services\CreditNoteService;
use App\Services\InvoiceService;
use App\Services\PurchaseOrderService;
use App\Services\ReceiptService;
use App\Services\RfqService;
use App\Services\ServiceActService;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;
use Tests\TestCase;

class ServiceAndCreditTest extends TestCase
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

    /**
     * An acknowledged order with a goods line (10 pcs at 20.00) and a service line (22 days at 100.00).
     *
     * @return array{0:User,1:User,2:PurchaseOrder}
     */
    private function order(): array
    {
        $buyer = $this->buyer();
        $su = $this->supplierUser();
        Auth::setUser($buyer);
        $rfq = app(RfqService::class)->save($buyer, ['title' => 'Crane hire and slings', 'type' => 'invited', 'category_id' => null, 'currency' => 'USD', 'budget' => null, 'deadline_at' => now()->addDays(5)->format('Y-m-d H:i'), 'delivery_location' => 'Site', 'required_by' => null,
            'scoring_preset' => 'balanced', 'sealed' => false, 'items' => [['name' => 'Lifting sling', 'quantity' => '10', 'unit' => 'pcs', 'target_price' => ''], ['name' => 'Crane with operator', 'quantity' => '22', 'unit' => 'day', 'target_price' => '', 'service' => true]], 'suppliers' => [$su->supplier_id]]);
        app(RfqService::class)->publish($rfq);
        $rfq = $rfq->fresh()->load('items');
        $this->assertSame(['goods', 'service'], $rfq->items->pluck('kind')->all());
        $q = $this->quote($rfq, $su, ['20', '100']);
        Auth::setUser($buyer);
        $po = app(AwardService::class)->award($this->closeRfq($rfq), $q, $buyer);
        $this->assertSame(['goods', 'service'], $po->items->pluck('kind')->all());
        app(PurchaseOrderService::class)->advance($po, $buyer);
        Auth::setUser($su);
        app(PurchaseOrderService::class)->advance($po->fresh(), $su);
        app(PurchaseOrderService::class)->advance($po->fresh(), $su);

        return [$buyer, $su, $po->fresh()->load('items')];
    }

    public function test_work_is_reported_by_the_supplier_and_accepted_in_part_by_the_buyer(): void
    {
        [$buyer, $su, $po] = $this->order();
        [$goods, $service] = $po->items->all();
        $acts = app(ServiceActService::class);

        // A service line cannot be received as goods, and a goods line cannot be reported as work.
        $this->refuses(fn () => app(ReceiptService::class)->record($po, $buyer, [$service->id => '5']), 'is a service');
        $this->refuses(fn () => $acts->report($po, $su, [$goods->id => '5']), 'at least one service line');
        $this->refuses(fn () => $acts->report($po, $su, [$service->id => '30']), 'only 22 day is left');
        $this->refuses(fn () => $acts->report($po, $this->supplierUser(), [$service->id => '5']), 'Only the supplier or the buyer');
        $this->refuses(fn () => $acts->report($po, $su, [$service->id => '5'], ['period_from' => now()->toDateString(), 'period_to' => now()->subDay()->toDateString()]), 'ends before it starts');

        $act = $acts->report($po, $su, [$service->id => '10'], ['period_from' => now()->subDays(10)->toDateString(), 'period_to' => now()->toDateString(), 'note' => 'First ten days']);
        $this->assertSame(['submitted', 10000], [$act->status, $act->lines()->sole()->claimed_milli]);
        // What waits for a decision cannot be reported twice.
        $this->refuses(fn () => $acts->report($po, $su, [$service->id => '13']), 'only 12 day is left');
        $this->assertSame(0, app(ReceiptService::class)->received($po)[$service->id]);

        $line = $act->lines()->sole();
        $this->refuses(fn () => $acts->accept($act, $su, []), 'Only the buyer');
        $this->refuses(fn () => $acts->accept($act, $buyer, [$line->id => '11']), 'between 0 and 10');
        $this->refuses(fn () => $acts->accept($act, $buyer, [$line->id => '8']), 'why not everything is accepted');
        $this->refuses(fn () => $acts->accept($act, $buyer, [$line->id => '0'], 'Nothing was done at all'), 'Reject the act instead');
        $partly = $acts->accept($act, $buyer, [$line->id => '8'], 'Two days the crane was not on site');
        $this->assertSame(['partly', 8000], [$partly->status, $partly->lines()->sole()->accepted_milli]);
        $this->assertSame(8000, app(ReceiptService::class)->received($po->fresh()->load('items'))[$service->id]);
        $this->refuses(fn () => $acts->accept($partly, $buyer), 'already decided');

        // Only accepted work can be invoiced: the three-way match uses it like a receipt.
        Auth::setUser($su);
        $inv = app(InvoiceService::class)->submit($po->fresh()->load('items'), $su, ['supplier_ref' => 'S-1', 'issued_on' => now()->toDateString()], [$service->id => ['quantity' => '8', 'price' => '100']]);
        $this->assertSame('matched', $inv->status);
        $over = app(InvoiceService::class)->submit($po->fresh()->load('items'), $su, ['supplier_ref' => 'S-2', 'issued_on' => now()->toDateString()], [$service->id => ['quantity' => '4', 'price' => '100']]);
        $this->assertSame('disputed', $over->status);

        $second = $acts->report($po, $su, [$service->id => '14']);
        $this->refuses(fn () => $acts->reject($second, $buyer, 'no'), 'at least 10 characters');
        $this->assertSame('rejected', $acts->reject($second, $buyer, 'The timesheet is not signed')->status);
        $this->assertSame(8000, $acts->accepted($po)[$service->id]);
    }

    public function test_the_buyer_can_record_acceptance_directly_and_a_fully_accepted_order_is_delivered(): void
    {
        [$buyer, , $po] = $this->order();
        [$goods, $service] = $po->items->all();
        $this->assertSame('in_transit', $po->status);
        Auth::setUser($buyer);
        app(ReceiptService::class)->record($po, $buyer, [$goods->id => '10']);
        $this->assertSame('in_transit', $po->fresh()->status);
        $act = app(ServiceActService::class)->report($po->fresh()->load('items'), $buyer, [$service->id => '22']);
        $this->assertSame(['accepted', $buyer->id], [$act->status, $act->decided_by]);
        $this->assertSame('delivered', $po->fresh()->status);
    }

    public function test_a_credit_note_is_requested_sent_applied_and_reduces_what_is_paid(): void
    {
        [$buyer, $su, $po] = $this->order();
        [$goods] = $po->items->all();
        Auth::setUser($buyer);
        app(ReceiptService::class)->record($po, $buyer, [$goods->id => '10']);
        Auth::setUser($su);
        $inv = app(InvoiceService::class)->submit($po->fresh()->load('items'), $su, ['supplier_ref' => 'S-1', 'issued_on' => now()->toDateString()], [$goods->id => ['quantity' => '10', 'price' => '20']]);
        $line = $inv->items()->sole();
        $credit = app(CreditNoteService::class);
        $this->assertSame(20000, $credit->toPayCents($inv));

        $this->refuses(fn () => $credit->create($inv, $buyer, [$line->id => ['quantity' => '2']], ['reason' => 'short']), 'at least 10 characters');
        $this->refuses(fn () => $credit->create($inv, $buyer, [$line->id => ['quantity' => '11']], ['reason' => 'Two slings were damaged']), 'between 0 and 10');
        $this->refuses(fn () => $credit->create($inv, $buyer, [$line->id => ['quantity' => '2', 'price' => '25']], ['reason' => 'Two slings were damaged']), 'not above $20.00');
        $this->refuses(fn () => $credit->create($inv, $this->buyer(), [$line->id => ['quantity' => '2']], ['reason' => 'Two slings were damaged']), 'Only the buyer or the supplier');

        $cn = $credit->create($inv, $buyer, [$line->id => ['quantity' => '2']], ['reason' => 'Two slings were damaged']);
        $this->assertSame(['requested', 4000], [$cn->status, $cn->total_cents]);
        $this->assertTrue($su->notifications()->get()->contains(fn ($n) => str_contains(json_encode($n->data), 'credit note for')));
        $this->refuses(fn () => $credit->apply($cn, $buyer), 'has not sent the credit note yet');
        $this->assertSame(20000, $credit->toPayCents($inv));

        $this->refuses(fn () => $credit->submit($cn, $su, ''), 'number of your credit note');
        $sent = $credit->submit($cn, $su, 'CN-778');
        $this->assertSame(['submitted', 'CN-778'], [$sent->status, $sent->supplier_ref]);
        $this->refuses(fn () => $credit->apply($sent, $su), 'Only the buyer');
        $this->assertSame('applied', $credit->apply($sent, $buyer)->status);
        $this->assertSame([4000, 16000], [$credit->appliedCents($inv), $credit->toPayCents($inv)]);

        // A price correction on the whole quantity; together the credits cannot exceed the line.
        $this->refuses(fn () => $credit->create($inv, $buyer, [$line->id => ['quantity' => '10', 'price' => '17']], ['reason' => 'Price above the order price']), 'more than the line was invoiced for');
        $second = $credit->create($inv, $su, [$line->id => ['quantity' => '10', 'price' => '1.50']], ['reason' => 'Price above the order price', 'supplier_ref' => 'CN-779']);
        $this->assertSame(['submitted', 1500], [$second->status, $second->total_cents]);
        $this->refuses(fn () => $credit->cancel($second, $buyer, ''), 'short reason');
        $this->assertSame('cancelled', $credit->cancel($second, $buyer, 'Agreed otherwise')->status);
        $this->assertSame(16000, $credit->toPayCents($inv));
        $this->assertSame([$line->id => 4000], $credit->credited($inv));
    }

    public function test_the_page_serves_buyer_and_supplier_and_hides_other_companies(): void
    {
        [$buyer, $su, $po] = $this->order();
        [$goods, $service] = $po->items->all();

        $page = Livewire::actingAs($su)->test(Services::class)->assertSee('Report work done')->assertSee('No acceptance acts yet');
        $page->call('newAct', $po->number)->assertSet('modal', 'act')->assertSet('a.order', $po->number)->assertSee('Crane with operator')->assertDontSee('Lifting sling')
            ->set("a.qty.{$service->id}", '5')->set('a.note', 'Week one')->call('saveAct')->assertSet('modal', null)->assertSee('Waiting for acceptance');
        $act = ServiceAct::sole();

        Livewire::actingAs($buyer)->test(Services::class)->assertSee($act->number)->call('showAct', $act->id)->assertSet('modal', 'showAct')->assertSee('Week one')
            ->set('acc.'.$act->lines()->sole()->id, '4')->call('acceptAct')->assertSet('modal', 'showAct')->set('note', 'One day the operator was missing')->call('acceptAct')->assertSet('modal', null);
        $this->assertSame('partly', $act->fresh()->status);

        Auth::setUser($su);
        $inv = app(InvoiceService::class)->submit($po->fresh()->load('items'), $su, ['supplier_ref' => 'S-9', 'issued_on' => now()->toDateString()], [$service->id => ['quantity' => '4', 'price' => '100']]);
        $line = $inv->items()->sole();
        Livewire::actingAs($buyer)->withQueryParams(['invoice' => $inv->number])->test(Services::class)->assertSet('modal', 'note')->assertSet('c.invoice', $inv->number)
            ->set("c.lines.{$line->id}.quantity", '1')->set('c.reason', 'One day was invoiced twice')->call('saveNote')->assertSet('modal', null);
        $cn = CreditNote::sole();
        Livewire::actingAs($su)->test(Services::class)->set('tab', 'credit')->assertSee($cn->number)->call('showNote', $cn->id)->set('c.supplier_ref', 'CN-1')->call('submitNote')->assertSet('modal', null);
        Livewire::actingAs($buyer)->test(Services::class)->set('tab', 'credit')->call('showNote', $cn->id)->call('applyNote')->assertSet('modal', null)->call('export')->assertFileDownloaded();
        $this->assertSame('applied', $cn->fresh()->status);

        // The invoice page shows the credit note and the reduced amount.
        $this->actingAs($buyer)->get(route('invoices.show', $inv))->assertOk()->assertSee('Credit notes')->assertSee('To pay: $300.00')->assertSee($cn->number);
        $this->actingAs($buyer)->get(route('orders.show', [$po, 'tab' => 'receipts']))->assertOk()->assertSee('Record acceptance');

        // Another supplier and another buyer see none of it.
        $stranger = Livewire::actingAs($this->supplierUser())->test(Services::class)->assertDontSee($act->number);
        try {
            $stranger->call('showAct', $act->id);
            $this->fail('Another supplier opened the act.');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
            $this->assertTrue(true);
        }
        Livewire::actingAs($this->buyer())->test(Services::class)->assertDontSee($act->number);
        $this->actingAs(User::factory()->create(['role' => 'seller'])->fresh())->get(route('services.index'))->assertForbidden();
    }
}
