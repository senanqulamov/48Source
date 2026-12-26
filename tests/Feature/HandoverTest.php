<?php

namespace Tests\Feature;

use App\Exceptions\BusinessRule;
use App\Livewire\Line\Card;
use App\Livewire\Line\Peek;
use App\Livewire\Orders\Index as OrderIndex;
use App\Livewire\Orders\Show as OrderShow;
use App\Livewire\Requisitions\Show as RequisitionShow;
use App\Livewire\Rfqs\Show as RfqShow;
use App\Models\Company;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Handover;
use App\Models\PurchaseOrder;
use App\Models\Requisition;
use App\Models\Site;
use App\Models\User;
use App\Services\AwardService;
use App\Services\HandoverService;
use App\Services\PurchaseLine;
use App\Services\ReceiptService;
use App\Services\RequisitionService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

/** After the receipt: the goods wait at the site, are handed over to the person who asked, and that person confirms. */
class HandoverTest extends TestCase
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
     * A request of a department, bought through a request for quotation and received in full at a site with a keeper.
     *
     * @return array{po:PurchaseOrder,req:Requisition,buyer:User,asker:User,mate:User,keeper:User,site:Site,admin:User}
     */
    private function received(bool $receive = true): array
    {
        $admin = $this->admin();
        $buyer = $this->buyer();
        $asker = $this->buyer();
        $mate = $this->buyer();
        $keeper = $this->buyer();
        $n = Company::count() + 1;
        $co = Company::create(['code' => 'HX'.$n, 'name' => 'Handover Works '.$n, 'currency' => 'USD']);
        $dep = Department::create(['name' => 'Maintenance', 'company_id' => $co->id]);
        foreach ([$asker, $mate] as $u) {
            Employee::create(['name' => $u->name, 'email' => $u->email, 'user_id' => $u->id, 'department_id' => $dep->id]);
        }
        $site = Site::create(['company_id' => $co->id, 'code' => 'HX-'.$n, 'name' => 'North yard', 'type' => 'warehouse', 'address' => 'Yard road 1', 'keeper_id' => $keeper->id]);
        Auth::setUser($asker);
        $req = app(RequisitionService::class)->save($asker, ['title' => 'Pump spares'], [['name' => 'Seal', 'quantity' => '10', 'unit' => 'pcs', 'est_price' => '20']]);
        $s = $this->supplierUser();
        $rfq = $this->openRfq($buyer, [$s]);
        $quote = $this->quote($rfq, $s, [100, 200]);
        $rfq = $this->closeRfq($rfq);
        $req->update(['rfq_id' => $rfq->id, 'status' => 'converted', 'department_id' => $dep->id, 'submitted_at' => now()->subDays(9), 'decided_at' => now()->subDays(8)]);
        Auth::setUser($buyer);
        $po = app(AwardService::class)->award($rfq, $quote, $buyer, 'Best price');
        $po->update(['status' => 'in_transit', 'issued_at' => now()->subDays(5), 'acknowledged_at' => now()->subDays(4), 'site_id' => $site->id, 'company_id' => $co->id]);
        if ($receive) {
            app(ReceiptService::class)->record($po->fresh(), $buyer, $po->items->mapWithKeys(fn ($i) => [$i->id => \App\Support\Money::qtyInput($i->quantity_milli)])->all());
        }

        return ['po' => $po->fresh()->load('items'), 'req' => $req->fresh(), 'buyer' => $buyer, 'asker' => $asker, 'mate' => $mate, 'keeper' => $keeper, 'site' => $site, 'admin' => $admin];
    }

    private function step(PurchaseOrder $po, string $key): array
    {
        return collect((new PurchaseLine)->forDoc($po->fresh())['steps'])->firstWhere('key', $key);
    }

    public function test_goods_are_handed_over_in_parts_and_confirmed_beside_the_invoice(): void
    {
        ['po' => $po, 'req' => $req, 'buyer' => $buyer, 'asker' => $asker, 'mate' => $mate, 'keeper' => $keeper] = $this->received();
        $svc = app(HandoverService::class);
        [$a, $b] = [$po->items[0], $po->items[1]];

        // Received in full: the keeper holds the hand-over, and the invoice is open at the same time.
        $line = (new PurchaseLine)->forDoc($po);
        $this->assertSame('invoice', $line['now']['key']);
        $this->assertSame(['handover'], array_column($line['also'], 'key'));
        $this->assertSame($keeper->name, $line['also'][0]['doer']['label']);
        $this->assertSame('todo', $this->step($po, 'confirm')['state']);
        $this->assertTrue((new PurchaseLine)->waitsFor($line, $keeper));
        $this->assertSame('handover', (new PurchaseLine)->work($keeper)->sole()['now']['key']);
        $this->assertSame(['warn', 'Waiting for hand-over'], HandoverService::state($svc->totals($po)));

        // Only the keeper, the buyer or an administrator hand over, only to the person who asked or a colleague of the department, and never more than is there.
        $this->refuses(fn () => $svc->give($po, $asker, $asker->id, [$a->id => '1']), 'Only the keeper of the site');
        $this->refuses(fn () => $svc->give($po, $keeper, $buyer->id, [$a->id => '1']), 'colleague of the same department');
        $this->refuses(fn () => $svc->give($po, $keeper, $asker->id, [$a->id => '11']), 'is at the site');
        $this->refuses(fn () => $svc->give($po, $keeper, $asker->id, []), 'at least one item');
        $this->assertSame([$asker->id, $mate->id], $svc->receivers($po)->pluck('id')->sort()->values()->all());

        // A part is handed over: both steps are open, each with its own person.
        $h = $svc->give($po, $keeper, $asker->id, [$a->id => '4'], 'First boxes');
        $this->assertStringStartsWith('HO-', $h->number);
        $this->assertSame(['handover', 'confirm'], array_column((new PurchaseLine)->forDoc($po->fresh())['also'], 'key'));
        $this->assertSame($asker->name, $this->step($po, 'confirm')['doer']['label']);
        $this->assertSame('confirm', (new PurchaseLine)->work($asker)->sole()['now']['key']);
        $this->assertSame(4000, $svc->lines($po)[$a->id]['handed']);
        $this->assertSame(6000, $svc->lines($po)[$a->id]['at']);
        $this->assertTrue($asker->unreadNotifications()->where('data', 'like', '%'.$h->number.'%')->exists());

        // Confirming is for the receiver, the requester or an administrator.
        $this->refuses(fn () => $svc->confirm($h, $mate), 'can confirm');
        $svc->confirm($h, $asker);
        $this->assertSame('confirmed', $h->fresh()->status);
        $this->refuses(fn () => $svc->confirm($h->fresh(), $asker), 'already closed');
        $this->assertSame(['warn', 'Partly handed over'], HandoverService::state($svc->totals($po)));

        // The rest goes to a colleague, who sends it back: a note is needed, and the goods are at the site again.
        $h2 = $svc->give($po, $buyer, $mate->id, [$a->id => '6', $b->id => \App\Support\Money::qtyInput($b->quantity_milli)]);
        $this->assertSame(['info', 'Waiting for confirmation'], HandoverService::state($svc->totals($po)));
        $this->refuses(fn () => $svc->sendBack($h2, $mate, ' '), 'missing or damaged');
        $svc->sendBack($h2, $mate, 'One box is open');
        $this->assertSame('returned', $h2->fresh()->status);
        $this->assertSame(6000, $svc->lines($po)[$a->id]['at']);
        $this->assertSame('now', $this->step($po, 'handover')['state']);

        // Handed over again and confirmed: both steps are done, and the invoice was never held up.
        $h3 = $svc->give($po, $keeper, $asker->id, [$a->id => '6', $b->id => \App\Support\Money::qtyInput($b->quantity_milli)]);
        $svc->confirm($h3, $asker);
        $line = (new PurchaseLine)->forDoc($po->fresh());
        $this->assertSame([], $line['also']);
        $this->assertSame('done', $this->step($po, 'handover')['state']);
        $this->assertSame('done', $this->step($po, 'confirm')['state']);
        $this->assertSame('invoice', $line['now']['key']);
        $this->assertSame(['ok', 'Handed over and confirmed'], HandoverService::state($svc->totals($po)));
        $this->assertSame(0, $svc->waiting($this->admin())->count());
    }

    public function test_the_people_whose_hands_the_goods_pass_through_see_the_order(): void
    {
        ['po' => $po, 'asker' => $asker, 'mate' => $mate, 'keeper' => $keeper] = $this->received();
        $see = fn (User $u) => PurchaseOrder::visibleTo($u)->whereKey($po->id)->exists();
        $this->assertTrue($see($keeper));
        $this->assertTrue($see($asker));
        $this->assertFalse($see($mate));
        app(HandoverService::class)->give($po, $keeper, $mate->id, [$po->items[0]->id => '1']);
        $this->assertTrue($see($mate));
        $this->assertFalse($see($this->buyer()));

        // The keeper of the site records receipts too.
        ['po' => $late, 'keeper' => $k2] = $this->received(false);
        $grn = app(ReceiptService::class)->record($late, $k2, [$late->items[0]->id => '2']);
        $this->assertSame($k2->id, $grn->received_by);
    }

    public function test_an_order_without_a_request_has_nobody_to_hand_over_to(): void
    {
        $buyer = $this->buyer();
        $s = $this->supplierUser();
        $rfq = $this->openRfq($buyer, [$s]);
        $quote = $this->quote($rfq, $s, [100, 200]);
        $rfq = $this->closeRfq($rfq);
        Auth::setUser($buyer);
        $po = app(AwardService::class)->award($rfq, $quote, $buyer, 'Best price');
        $po->update(['status' => 'in_transit']);
        app(ReceiptService::class)->record($po->fresh(), $buyer, [$po->items[0]->id => '10']);
        $keys = array_column((new PurchaseLine)->forDoc($po->fresh())['steps'], 'key');
        $this->assertNotContains('handover', $keys);
        $this->assertNotContains('confirm', $keys);
        $this->refuses(fn () => app(HandoverService::class)->give($po->fresh(), $buyer, $buyer->id, [$po->items[0]->id => '1']), 'without a request');
        Livewire::actingAs($buyer)->test(OrderShow::class, ['number' => $po->number])->set('tab', 'receipts')->assertSee('Receipts and invoices')->assertDontSee('Hand-overs');
    }

    public function test_the_windows_of_the_steps_hand_over_and_confirm(): void
    {
        ['po' => $po, 'req' => $req, 'asker' => $asker, 'keeper' => $keeper, 'admin' => $admin] = $this->received();
        $a = $po->items[0];

        // The keeper hands over from the card of the steps on the order.
        $card = Livewire::actingAs($keeper)->test(Card::class, ['type' => 'purchase_order', 'docId' => $po->id])->assertSee('Hand-over')->assertSee('Hand over')
            ->call('handOver')->assertSet('modal', 'handover')->assertSet('hto', (string) $asker->id)->assertSee('Hand over the goods')->assertSee($asker->name);
        $card->set('hq', [$a->id => '3'])->call('saveHandover')->assertSet('modal', null)->assertDispatched('line-changed');
        $h = Handover::sole();
        $this->assertSame([$keeper->id, $asker->id, 'open'], [$h->given_by, $h->receiver_id, $h->status]);

        // The person who asked confirms on the page of the request, where the same card stands; the flow and the drawer open the same window.
        $mine = Livewire::actingAs($asker)->test(Card::class, ['type' => 'requisition', 'docId' => $req->id])->assertSee('Confirm')
            ->dispatch('line-act', what: 'cf')->assertSet('modal', 'confirm')->assertSee($h->number)->assertSee('Not right, send back');
        $mine->call('sendBack')->assertSet('modal', 'confirm');
        $mine->call('confirmHandover')->assertSet('modal', null);
        $this->assertSame('confirmed', $h->fresh()->status);
        // Nothing waits for the requester any more, and the keeper has no hand-over to confirm.
        Livewire::actingAs($asker)->test(Card::class, ['type' => 'requisition', 'docId' => $req->id])->call('confirmOpen')->assertSet('modal', null);
        Livewire::actingAs($asker)->test(Card::class, ['type' => 'requisition', 'docId' => $req->id])->call('handOver')->assertSet('modal', null);
    }

    public function test_the_pages_put_tabs_on_top_and_show_the_purchase_at_a_glance(): void
    {
        ['po' => $po, 'req' => $req, 'asker' => $asker, 'keeper' => $keeper, 'site' => $site, 'admin' => $admin] = $this->received();
        app(HandoverService::class)->give($po, $keeper, $asker->id, [$po->items[0]->id => '2']);

        // The order: the overview holds the flow, the glance and the items; the steps, the receipts and the terms have tabs of their own.
        $page = Livewire::actingAs($admin)->test(OrderShow::class, ['number' => $po->number])
            ->assertSeeInOrder(['Overview', 'Process', 'Receipts, hand-overs, invoices', 'Terms', 'History', 'Document flow', 'The purchase at a glance', 'Handed over', 'Items'])
            ->assertDontSee('Order progress')->assertDontSee('Record receipt');
        $page->set('tab', 'process')->assertSee('Order progress')->assertDontSee('Document flow');
        $page->set('tab', 'receipts')->assertSee('Receipts, hand-overs and invoices')->assertSee('Hand-overs')->assertSee(Handover::sole()->number)->assertSee('Waiting for confirmation')->assertSee('At the site');
        $page->set('tab', 'terms')->assertSee('Payment terms');
        $page->set('tab', 'nothing')->assertSee('Document flow');
        $this->actingAs($admin)->get(route('orders.show', [$po, 'tab' => 'receipts']))->assertOk()->assertSee('Hand-overs');
        // A supplier sees the order as before: the old strip of facts, and no hand-overs.
        $sup = User::where('supplier_id', $po->supplier_id)->first();
        Livewire::actingAs($sup)->test(OrderShow::class, ['number' => $po->number])->assertSee('Order total')->assertDontSee('The purchase at a glance')->set('tab', 'receipts')->assertDontSee('Hand-overs');

        // The request and the RFQ have the same tabs on top and the same glance.
        Livewire::actingAs($admin)->test(RequisitionShow::class, ['number' => $req->number])->assertSeeInOrder(['Overview', 'Process', 'History', 'Document flow', 'The purchase at a glance', 'Items'])
            ->assertDontSee('Requisition progress')->set('tab', 'process')->assertSee('Requisition progress')->assertSee('Approval chain');
        $rfqPage = Livewire::actingAs($admin)->test(RfqShow::class, ['number' => $po->rfq->number])->assertSeeInOrder(['Overview', 'Process', 'Items', 'Tools', 'Activity', 'Document flow', 'The purchase at a glance', 'Details'])->assertDontSee('Request progress');
        $rfqPage->set('tab', 'process')->assertSee('Request progress');

        // The glance: six parts, each opens a drawer with the button to the exact page.
        $peek = Livewire::actingAs($admin)->test(Peek::class, ['type' => 'purchase_order', 'docId' => $po->id])
            ->assertSeeInOrder(['For whom', $asker->name, 'For what', 'Pump spares', 'Bought by', 'Supplier', 'Deliver to', 'North yard', 'Order total']);
        $peek->call('show', 'need')->assertSee('Asked by')->assertSee(route('requisitions.show', ['number' => $req->number]), false);
        $peek->call('show', 'site')->assertSee('Yard road 1')->assertSee($keeper->name)->assertSee('Goods at this site');
        $peek->call('show', 'goods')->assertSee('Partly handed over')->assertSee(Handover::sole()->number)->assertSee('Confirm')->call('act', 'cf')->assertSet('key', '')->assertDispatched('line-act');
        $peek->call('show', 'dlv')->assertSee('Order issued')->assertSee('Received');
        $peek->call('show', 'src')->assertSee('Invited suppliers')->assertSee(route('rfqs.show', $po->rfq), false);
        $peek->call('show', 'dep')->assertSee('Maintenance')->assertSee($asker->name);
        $this->actingAs($admin)->get(route('rfqs.compare', $po->rfq))->assertOk()->assertSee('The purchase at a glance');
    }

    public function test_every_page_of_a_purchase_has_the_process_tab_and_the_glance(): void
    {
        ['po' => $po, 'buyer' => $buyer, 'asker' => $asker, 'admin' => $admin] = $this->received();
        $sup = User::where('supplier_id', $po->supplier_id)->first();
        $inv = app(\App\Services\InvoiceService::class)->submit($po->fresh()->load('items'), $sup, ['supplier_ref' => 'HX-INV-1', 'issued_on' => now()->toDateString()], [$po->items[0]->id => ['quantity' => '2', 'price' => '100']]);
        $contract = fn (array $more) => \App\Models\Contract::create($more + ['number' => 'CT-HX-'.(\App\Models\Contract::count() + 1), 'supplier_id' => $po->supplier_id, 'owner_id' => $buyer->id, 'title' => 'Seal framework', 'status' => 'active', 'currency' => 'USD', 'starts_on' => now()->subDay(), 'ends_on' => now()->addYear()]);

        // The invoice: tabs on top, the glance of its order, and the steps of the purchase in Process.
        $this->assertSame(['purchase_order', $po->id], PurchaseLine::behind($inv, $admin));
        $page = Livewire::actingAs($admin)->test(\App\Livewire\Invoices\Show::class, ['number' => $inv->number])
            ->assertSeeInOrder(['Overview', 'Process', 'Document flow', 'The purchase at a glance', 'side by side'])->assertDontSee('Invoice progress');
        $page->set('tab', 'process')->assertSee('Invoice progress')->assertDontSee('side by side');
        $page->set('tab', 'nothing')->assertSee('side by side');
        $this->actingAs($admin)->get(route('invoices.show', ['number' => $inv->number, 'tab' => 'process']))->assertOk()->assertSee('Who does what')->assertSee('Hand-over');
        // The supplier keeps the invoice page without the steps and the glance of the buyer.
        $this->assertNull(PurchaseLine::behind($inv, $sup));
        $this->actingAs($sup)->get(route('invoices.show', ['number' => $inv->number, 'tab' => 'process']))->assertOk()->assertSee('Invoice progress')->assertDontSee('Who does what')->assertDontSee('The purchase at a glance');

        // A contract made from the request shows the steps of that request; one made from an order, those of the order.
        $fromRfq = $contract(['rfq_id' => $po->rfq_id]);
        $this->assertSame(['rfq', $po->rfq_id], PurchaseLine::behind($fromRfq, $admin));
        $this->assertSame($asker->name, app(PurchaseLine::class)->forDoc($fromRfq)['steps'][0]['doer']['label']);
        $fromOrder = $contract(['rfq_id' => $po->rfq_id, 'purchase_order_id' => $po->id]);
        $this->assertSame(['purchase_order', $po->id], PurchaseLine::behind($fromOrder, $admin));
        $page = Livewire::actingAs($admin)->test(\App\Livewire\Contracts\Show::class, ['number' => $fromOrder->number])
            ->assertSeeInOrder(['Overview', 'Process', 'Price list', 'Release orders', 'Document flow', 'The purchase at a glance', 'Period'])->assertDontSee('Contract progress')->assertDontSee('No history yet');
        $page->set('tab', 'process')->assertSee('Contract progress')->assertSee('In force until')->assertDontSee('made on its own')->assertDontSee('No history yet')->assertDontSee('Document flow');
        $this->actingAs($admin)->get(route('contracts.show', ['number' => $fromOrder->number, 'tab' => 'process']))->assertOk()->assertSee('Who does what');
        // A contract made on its own has no purchase behind it, and says so.
        $alone = $contract([]);
        $this->assertNull(PurchaseLine::behind($alone, $admin));
        $this->assertNull(app(PurchaseLine::class)->forDoc($alone));
        $this->actingAs($admin)->get(route('contracts.show', ['number' => $alone->number, 'tab' => 'process']))->assertOk()->assertSee('Contract progress')->assertSee('made on its own')->assertDontSee('Who does what');
        $this->actingAs($admin)->get(route('contracts.show', ['number' => $alone->number]))->assertOk()->assertSee('Document flow')->assertDontSee('The purchase at a glance');

        // The comparison of the quotations has the same two things.
        $this->actingAs($admin)->get(route('rfqs.compare', $po->rfq))->assertOk()->assertSeeInOrder(['Comparison', 'Process', 'The purchase at a glance'])->assertDontSee('Request progress');
        $this->actingAs($admin)->get(route('rfqs.compare', [$po->rfq, 'tab' => 'process']))->assertOk()->assertSee('Request progress')->assertSee('Who does what')->assertDontSee('The purchase at a glance');
    }

    public function test_the_glance_shows_only_what_exists_at_the_stage(): void
    {
        $admin = $this->admin();
        $buyer = $this->buyer();
        $s = $this->supplierUser();
        $rfq = $this->openRfq($buyer, [$s]);

        // Open for quotes: there is no supplier and no order total yet.
        $peek = Livewire::actingAs($admin)->test(Peek::class, ['type' => 'rfq', 'docId' => $rfq->id])->assertSee('Sourcing')->assertSee('1 supplier(s) invited')->assertDontSee('Order total');
        $this->assertNotContains('Supplier', array_column(app(\App\Services\PurchasePeek::class)->for($rfq, $admin)->tiles(), 'label'));
        $peek->call('show', 'src')->assertSee('Not chosen yet. It is chosen at the award, after the deadline.');
        $peek->call('show', 'sup')->assertSet('key', '');
        $peek->call('show', 'money')->assertSee('Not known yet. It comes from the quotation that wins.');

        // Awarded: the supplier and the order total appear.
        $quote = $this->quote($rfq, $s, [100, 200]);
        $rfq = $this->closeRfq($rfq);
        Auth::setUser($buyer);
        $po = app(AwardService::class)->award($rfq, $quote, $buyer, 'Best price');
        $labels = array_column(app(\App\Services\PurchasePeek::class)->for($rfq->fresh(), $admin)->tiles(), 'label');
        $this->assertContains('Supplier', $labels);
        $this->assertContains('Order total', $labels);
        $this->assertNotContains('Sourcing', $labels);
        Livewire::actingAs($admin)->test(Peek::class, ['type' => 'rfq', 'docId' => $rfq->id])->call('show', 'sup')->assertSee($po->supplier->name)->assertSee('Open the supplier');
        // A supplier has no glance.
        Livewire::actingAs($s)->test(Peek::class, ['type' => 'rfq', 'docId' => $rfq->id])->assertForbidden();
    }

    public function test_purchase_orders_list_the_goods_at_the_sites(): void
    {
        ['po' => $po, 'asker' => $asker, 'keeper' => $keeper, 'site' => $site, 'admin' => $admin] = $this->received();
        DB::table('goods_receipts')->update(['received_on' => now()->subDays(5)->toDateString()]);
        $svc = app(HandoverService::class);
        $row = $svc->waiting($admin)->sole();
        $this->assertSame([$po->id, 3], [$row['po']->id, $row['late']]);

        $page = Livewire::actingAs($admin)->test(OrderIndex::class)->assertSee('At the site')->set('status', 'site')
            ->assertSee($po->number)->assertSee('Pump spares')->assertSee($asker->name)->assertSee('North yard')->assertSee('Late')->assertSee('Hand over');
        $page->set('q', 'nothing like this')->assertDontSee($po->number)->set('q', 'north')->assertSee($po->number);
        $page->set('q', '')->set('f', ['site' => [(string) $site->id]])->assertSee($po->number);
        // The keeper sees it too; somebody else sees nothing.
        Livewire::actingAs($keeper)->test(OrderIndex::class)->set('status', 'site')->assertSee($po->number);
        Livewire::actingAs($this->buyer())->test(OrderIndex::class)->set('status', 'site')->assertDontSee($po->number);

        // Handed over in full: it waits for the confirmation, then leaves the list.
        $h = $svc->give($po, $keeper, $asker->id, $po->items->mapWithKeys(fn ($i) => [$i->id => \App\Support\Money::qtyInput($i->quantity_milli)])->all());
        Livewire::actingAs($admin)->test(OrderIndex::class)->set('status', 'site')->assertSee($po->number)->assertSee('To confirm');
        $svc->confirm($h, $asker);
        Livewire::actingAs($admin)->test(OrderIndex::class)->set('status', 'site')->assertDontSee($po->number)->assertSee('Nothing is waiting at the sites');
    }

    public function test_old_receipts_count_as_handed_over(): void
    {
        ['po' => $po, 'asker' => $asker, 'keeper' => $keeper] = $this->received();
        ['po' => $fresh] = $this->received();
        DB::table('goods_receipts')->where('purchase_order_id', $po->id)->update(['received_on' => now()->subDays(20)->toDateString()]);

        $this->assertSame(1, HandoverService::settleHistory(7));
        $h = Handover::sole();
        $this->assertSame([$po->id, 'confirmed', $keeper->id, $asker->id], [$h->purchase_order_id, $h->status, $h->given_by, $h->receiver_id]);
        $this->assertSame((int) $po->items->sum('quantity_milli'), (int) $h->items()->sum('quantity_milli'));
        // Done once, and the next hand-over takes the next number.
        $this->assertSame(0, HandoverService::settleHistory(7));
        $next = app(HandoverService::class)->give($fresh, $this->admin(), app(HandoverService::class)->requisition($fresh)->requester_id, [$fresh->items[0]->id => '1']);
        $this->assertNotSame($h->number, $next->number);
        $this->assertSame('done', $this->step($po, 'confirm')['state']);
    }

    public function test_the_marketplace_menu_has_one_page_for_stock_and_one_for_markets(): void
    {
        $admin = $this->admin();
        $nav = collect(\App\Support\Nav::for($admin));
        $group = $nav->first(fn ($g) => collect($g[1])->contains('route', 'market.stock'));
        $this->assertSame('Marketplace', $group[0]);
        $this->assertSame(['market.products', 'market.stock', 'markets.index', 'market.orders.index'], collect($group[1])->pluck('route')->all());
        $this->assertSame('Stock', collect($group[1])->firstWhere('route', 'market.stock')['label']);
        $source = $nav->first(fn ($g) => collect($g[1])->contains('route', 'categories.index'));
        $this->assertTrue(collect($source[1])->contains('route', 'rfqs.index'));
        $this->assertSame('Marketplace', \App\Support\Nav::groupOf($admin, 'inventory.index'));
        $this->assertSame('Marketplace', \App\Support\Nav::groupOf($admin, 'ewm.index'));

        // The three stock pages share one row of tabs, and the old addresses still open.
        foreach (['market.stock', 'inventory.index', 'ewm.index'] as $route) {
            $this->actingAs($admin)->get(route($route))->assertOk()->assertSee('<h1 class="ph-t">Stock</h1>', false)
                ->assertSeeInOrder(['Stock levels', 'Movements', 'Reorder list', 'Value and ABC', 'Bins and tasks']);
        }
        $this->actingAs($admin)->get(route('market.stock', ['tab' => 'moves']))->assertOk();
        $this->actingAs($admin)->get(route('markets.index'))->assertOk()->assertSee('As buyers see them');
        $this->actingAs($admin)->get(route('market.places'))->assertOk();
    }
}
