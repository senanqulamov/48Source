<?php

namespace Tests\Feature;

use App\Livewire\Approvals;
use App\Livewire\Market\Stock;
use App\Livewire\Orders\Index as Orders;
use App\Livewire\Orders\Show as OrderShow;
use App\Models\Approval;
use App\Models\Market;
use App\Models\SavedView;
use App\Models\Store;
use App\Models\User;
use App\Services\ApprovalService;
use App\Services\AwardService;
use App\Services\PurchaseOrderService;
use App\Services\ReceiptService;
use App\Services\SellerService;
use App\Services\StockService;
use App\Support\DocFlow;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;
use Tests\TestCase;

/** Document flow, order fulfilment, saved views, stock analysis and approval performance. */
class UpdateFourteenTest extends TestCase
{
    /** @return array{0:User,1:User,2:User,3:\App\Models\PurchaseOrder} buyer, winning supplier, losing supplier, order */
    private function order(): array
    {
        $buyer = $this->buyer();
        $win = $this->supplierUser();
        $lose = $this->supplierUser();
        $rfq = $this->openRfq($buyer, [$win, $lose]);
        $q = $this->quote($rfq, $win, ['100', '200']);
        $this->quote($rfq, $lose, ['120', '240']);
        Auth::setUser($buyer);
        $po = app(AwardService::class)->award($this->closeRfq($rfq), $q, $buyer);

        return [$buyer, $win, $lose, $po->fresh()];
    }

    public function test_the_document_flow_shows_the_chain_and_only_what_a_person_may_see(): void
    {
        [$buyer, $win, $lose, $po] = $this->order();
        $flow = DocFlow::for($po, $buyer);
        $stages = collect($flow['stages'])->keyBy('label');
        $this->assertSame(['Requisition', 'Request for quotation', 'Quotations', 'Purchase order', 'Receipt', 'Invoice', 'Payment'], $stages->keys()->all());
        $this->assertSame('done', $stages['Request for quotation']['state']);
        $this->assertCount(2, $stages['Quotations']['nodes']);
        $this->assertSame('won', $stages['Quotations']['nodes'][0]['status']);
        $this->assertTrue($stages['Purchase order']['nodes'][0]['here']);
        $this->assertNull($stages['Purchase order']['nodes'][0]['url']);
        $this->assertSame('todo', $stages['Receipt']['state']);
        $this->assertSame('Purchase order', $flow['next']);

        // The supplier sees neither the requisition nor the other supplier's quotation.
        $mine = collect(DocFlow::for($po, $win)['stages'])->keyBy('label');
        $this->assertFalse($mine->has('Requisition'));
        $this->assertCount(1, $mine['Your quotation']['nodes']);
        $this->assertStringNotContainsString($lose->supplier->name, json_encode($mine));

        // After issue, acknowledgement and a full receipt the next step is the invoice.
        $orders = app(PurchaseOrderService::class);
        $orders->advance($po, $buyer);
        $orders->advance($po->fresh(), $win);
        $po = $po->fresh()->load('items');
        app(ReceiptService::class)->record($po, $buyer, $po->items->mapWithKeys(fn ($i) => [$i->id => \App\Support\Money::qtyInput($i->quantity_milli)])->all());
        $flow = DocFlow::for($po->fresh(), $buyer);
        $this->assertSame('Invoice', $flow['next']);
        $this->assertSame('done', collect($flow['stages'])->firstWhere('label', 'Receipt')['state']);

        Livewire::actingAs($buyer)->test(OrderShow::class, ['number' => $po->number])->assertSee('Document flow')->assertSee('Still to receive')->assertSee('Received and invoiced')->assertSee($po->rfq->number);
        $rfqFlow = DocFlow::for($po->rfq, $buyer);
        $this->assertSame($po->number, collect($rfqFlow['stages'])->firstWhere('label', 'Purchase order')['nodes'][0]['number']);
    }

    public function test_a_person_saves_views_of_a_list_and_one_opens_by_default(): void
    {
        [$buyer, , , $po] = $this->order();
        $page = Livewire::actingAs($buyer)->test(Orders::class);
        $page->set('viewName', 'x')->call('saveView');
        $this->assertSame(0, SavedView::count());
        $page->set('status', 'draft')->set('q', 'PO-')->call('toggleCol', 'buyer')->set('viewName', 'My drafts')->call('saveView')->assertSet('viewName', '')->assertSee('My drafts');
        $view = SavedView::firstOrFail();
        $this->assertSame(['draft', 'PO-', ['buyer']], [$view->state['status'], $view->state['q'], $view->state['hide']]);

        $page->call('clearFilters')->assertSet('status', '')->call('applyView', $view->id)->assertSet('status', 'draft')->assertSet('q', 'PO-')->assertSet('hide', ['buyer']);
        // Saving under the same name replaces it.
        $page->set('status', 'issued')->set('viewName', 'My drafts')->call('saveView');
        $this->assertSame([1, 'issued'], [SavedView::count(), $view->fresh()->state['status']]);

        // A default view is applied when the page opens, and only for its owner.
        Livewire::actingAs($buyer)->test(Orders::class)->assertSet('status', '')->call('defaultView', $view->id);
        Livewire::actingAs($buyer)->test(Orders::class)->assertSet('status', 'issued');
        $other = $this->buyer();
        Livewire::actingAs($other)->test(Orders::class)->assertSet('status', '')->assertDontSee('My drafts')->call('applyView', $view->id)->assertSet('status', '')->call('deleteView', $view->id);
        $this->assertSame(1, SavedView::count());
        Livewire::actingAs($buyer)->test(Orders::class)->call('deleteView', $view->id);
        $this->assertSame(0, SavedView::count());
    }

    public function test_the_stock_analysis_ranks_products_by_value(): void
    {
        $store = Store::create(['name' => 'Alpha Store', 'market_id' => Market::firstOrCreate(['name' => 'Central Market'])->id])->fresh();
        $seller = User::factory()->create(['role' => 'seller', 'store_id' => $store->id])->fresh();
        $stock = app(StockService::class);
        $main = $stock->mainWarehouse($store->id);
        $make = fn (string $sku) => app(SellerService::class)->saveOffer($store, ['sku' => $sku, 'name' => "Product {$sku}", 'unit' => 'pcs', 'price' => '10.00', 'stock' => '0', 'moq' => '1']);
        // 900.00, 80.00 and 20.00 of stock: the first carries 90% of the value.
        $stock->receive($seller, $make('BIG'), $main, '90', '10.00');
        $stock->receive($seller, $make('MID'), $main, '8', '10.00');
        $stock->receive($seller, $make('LOW'), $main, '2', '10.00');
        $make('NONE');

        $an = $stock->analysis($store->id);
        $this->assertSame(100000, $an['total']);
        $this->assertSame(['Product BIG', 'A'], [$an['top'][0]['name'], $an['top'][0]['class']]);
        $this->assertSame(['A' => 1, 'B' => 1, 'C' => 2], array_map(fn ($g) => $g['n'], $an['abc']));
        $this->assertSame(3, $an['deadCount']);
        $this->assertNull($an['daysOfStock']);
        $this->assertSame(0, $an['noCost']);

        Livewire::actingAs($seller)->test(Stock::class)->set('tab', 'analysis')->assertSee('Where the value is')->assertSee('Product BIG')->assertSee('Not sold for 90 days');
    }

    public function test_approval_performance_shows_how_long_decisions_take(): void
    {
        [$buyer, , , $po] = $this->order();
        $admin = $this->admin();
        $approvals = app(ApprovalService::class);
        $approvals->saveRule($admin, ['document' => 'purchase_order', 'min' => '0', 'role' => 'admin', 'label' => 'Finance controller']);
        $step = $approvals->request($po, $buyer)->first();
        Approval::whereKey($step->id)->update(['created_at' => now()->subHours(30), 'updated_at' => now()->subHours(30)]);

        $pace = $approvals->pace($admin);
        $this->assertSame([0, 1, 0], [$pace['decided'], $pace['waiting'], $pace['late']]);
        $this->assertSame(1, $pace['buckets']['1 to 3 days']);
        $this->assertSame($po->number, $pace['oldest'][0]['reference']);

        $approvals->decide($step->fresh(), $admin, true);
        $pace = $approvals->pace($admin);
        $this->assertSame([1, 30, 0], [$pace['decided'], $pace['hours'], $pace['waiting']]);
        $this->assertSame(['Finance controller', 1, 30], [$pace['steps'][0]['label'], $pace['steps'][0]['decided'], $pace['steps'][0]['hours']]);
        $this->assertSame($admin->name, $pace['people'][0]['name']);
        // A buyer sees only what they sent or decided, and no list of approvers.
        $this->assertSame([1, []], [$approvals->pace($buyer)['decided'], $approvals->pace($buyer)['people']]);
        $this->assertSame(0, $approvals->pace($this->buyer())['decided']);

        Livewire::actingAs($admin)->test(Approvals::class)->set('tab', 'pace')->assertSee('Average time to decide')->assertSee('Finance controller')->assertSee('30 h');
    }

    public function test_the_flow_of_a_contract_shows_its_order_and_its_release_orders(): void
    {
        [$buyer, $win, , $po] = $this->order();
        $contracts = app(\App\Services\ContractService::class);
        // A contract made from an order carries that order.
        $fromOrder = $contracts->save($buyer, ['supplier_id' => $win->supplier_id, 'title' => 'Framework from the order', 'ceiling' => '5000.00', 'starts_on' => now()->subDay()->toDateString(), 'ends_on' => now()->addYear()->toDateString()], [['name' => 'Rebar 16 mm', 'unit' => 't', 'price' => '700.00']]);
        $fromOrder->forceFill(['purchase_order_id' => $po->id, 'rfq_id' => $po->rfq_id])->save();
        $stages = collect(DocFlow::for($fromOrder->fresh(), $buyer)['stages'])->keyBy('label');
        $this->assertSame($po->number, $stages['Purchase order']['nodes'][0]['number']);
        $this->assertTrue($stages->has('Release orders'));
        // Seen from the order, the contract is in the chain.
        $this->assertSame($fromOrder->number, collect(DocFlow::for($po->fresh(), $buyer)['stages'])->firstWhere('label', 'Contract')['nodes'][0]['number']);

        // A contract on its own has no order, receipt or invoice stage; its release orders are listed.
        $own = $contracts->save($buyer, ['supplier_id' => $win->supplier_id, 'title' => 'Standing supply', 'ceiling' => '9000.00', 'starts_on' => now()->subDay()->toDateString(), 'ends_on' => now()->addYear()->toDateString()], [['name' => 'Cement', 'unit' => 't', 'price' => '100.00']]);
        $own = $contracts->activate($own)->fresh()->load('items');
        $release = $contracts->release($own, $buyer, [$own->items->first()->id => '3']);
        $stages = collect(DocFlow::for($own->fresh(), $buyer)['stages'])->keyBy('label');
        $this->assertFalse($stages->has('Purchase order'));
        $this->assertFalse($stages->has('Invoice'));
        $this->assertSame($release->number, $stages['Release orders']['nodes'][0]['number']);
        // Its chain ends with the delivery of the release orders.
        $this->assertSame('todo', $stages['Delivery']['state']);
        $release->forceFill(['status' => 'delivered', 'delivered_at' => now()])->save();
        $stages = collect(DocFlow::for($own->fresh(), $buyer)['stages'])->keyBy('label');
        $this->assertSame($release->number, $stages['Delivery']['nodes'][0]['number']);
        $this->assertSame('done', $stages['Delivery']['state']);

        // A contract that came out of a request shows the same chain as the request does: order, receipt, invoice, payment.
        $linked = $contracts->save($buyer, ['supplier_id' => $win->supplier_id, 'title' => 'From the request', 'ceiling' => '5000.00', 'starts_on' => now()->subDay()->toDateString(), 'ends_on' => now()->addYear()->toDateString()], [['name' => 'Rebar 16 mm', 'unit' => 't', 'price' => '700.00']]);
        $linked->forceFill(['rfq_id' => $po->rfq_id])->save();
        $labels = array_column(DocFlow::for($linked->fresh(), $buyer)['stages'], 'label');
        $this->assertSame(array_column(DocFlow::for($po->rfq, $buyer)['stages'], 'label'), array_values(array_diff($labels, ['Release orders'])));
        $this->assertSame($po->number, collect(DocFlow::for($linked->fresh(), $buyer)['stages'])->firstWhere('label', 'Purchase order')['nodes'][0]['number']);
        // An order the same request gave another supplier is not part of this contract.
        $linked->forceFill(['supplier_id' => \App\Models\Supplier::where('id', '!=', $win->supplier_id)->value('id')])->save();
        $this->assertNotContains('Purchase order', array_column(DocFlow::for($linked->fresh(), $buyer)['stages'], 'label'));
        Livewire::actingAs($buyer)->test(\App\Livewire\Contracts\Show::class, ['number' => $own->number])->assertSee('Document flow')->assertSee($release->number);
        Livewire::actingAs($win)->test(\App\Livewire\Contracts\Show::class, ['number' => $own->number])->assertSee('Document flow');
    }
}
