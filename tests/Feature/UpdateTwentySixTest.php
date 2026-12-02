<?php

namespace Tests\Feature;

use App\Livewire\Contracts\Show as ContractShow;
use App\Livewire\Market\Stock;
use App\Livewire\Orders\Index as OrdersIndex;
use App\Livewire\Orders\Show as OrderShow;
use App\Models\Market;
use App\Models\Offer;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\StockLevel;
use App\Models\StockMove;
use App\Models\Store;
use App\Models\User;
use App\Services\ContractService;
use App\Services\InvoiceService;
use App\Services\PurchaseOrderService;
use App\Services\ReceiptService;
use App\Services\ReportService;
use App\Services\StockService;
use App\Support\DocFlow;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

/** Release orders that are received, invoiced and paid, and stock that never loses what was there. */
class UpdateTwentySixTest extends TestCase
{
    public function test_an_accepted_release_order_is_a_purchase_order_that_is_received_invoiced_and_paid(): void
    {
        $contracts = app(ContractService::class);
        $buyer = $this->buyer();
        $sup = $this->supplierUser();
        Auth::setUser($buyer);
        $c = $contracts->save($buyer, ['supplier_id' => $sup->supplier_id, 'title' => 'Cement framework', 'ceiling' => '9000.00', 'starts_on' => now()->subDay()->toDateString(), 'ends_on' => now()->addYear()->toDateString(), 'payment_terms' => 'Net 30'], [['name' => 'Cement M400', 'unit' => 't', 'price' => '100.00']]);
        $c = $contracts->activate($c)->fresh()->load('items');
        $ro = $contracts->release($c, $buyer, [$c->items->first()->id => '3'], now()->addDays(10)->toDateString());
        $this->assertNull($ro->order);

        Auth::setUser($sup);
        $contracts->moveRelease($ro, $sup, 'accepted');
        $po = PurchaseOrder::where('contract_release_id', $ro->id)->sole();
        $this->assertSame(['acknowledged', $c->id, null, 30000, $sup->supplier_id, $buyer->id], [$po->status, $po->contract_id, $po->rfq_id, $po->total_cents, $po->supplier_id, $po->buyer_id]);
        $this->assertSame(['Cement M400', 3000, 10000], [$po->items[0]->name, $po->items[0]->quantity_milli, $po->items[0]->unit_price_cents]);
        $this->assertSame('Net 30', $po->payment_terms);

        // The usual order steps: shipped, received in full, invoiced, approved, paid.
        app(PurchaseOrderService::class)->advance($po, $sup);
        Auth::setUser($buyer);
        app(ReceiptService::class)->record($po->fresh(), $buyer, [$po->items[0]->id => '3']);
        $this->assertSame('delivered', $po->fresh()->status);
        $this->assertSame('delivered', $ro->fresh()->status);
        $this->assertNotNull($ro->fresh()->delivered_at);
        Auth::setUser($sup);
        $inv = app(InvoiceService::class)->submit($po->fresh()->load('items'), $sup, ['supplier_ref' => 'CEM-1', 'issued_on' => now()->toDateString()], [$po->items[0]->id => ['quantity' => '3', 'price' => '100.00']]);
        $this->assertSame('matched', $inv->status);
        Auth::setUser($buyer);
        $inv = app(InvoiceService::class)->approve($inv->fresh(), $this->admin());
        $this->assertSame('paid', app(InvoiceService::class)->markPaid($inv->fresh(), $this->admin())->status);

        // The pages that assumed a request behind every order still open.
        Livewire::actingAs($buyer)->test(OrderShow::class, ['number' => $po->number])->assertOk()->assertSee($c->number)->assertSee($ro->number)->assertDontSee('Start a draft framework contract');
        Livewire::actingAs($sup)->test(OrderShow::class, ['number' => $po->number])->assertOk()->assertSee('Cement framework');
        Livewire::actingAs($buyer)->test(OrdersIndex::class)->assertOk()->assertSee($po->number)->assertSee($ro->number);
        Livewire::actingAs($buyer)->test(ContractShow::class, ['number' => $c->number])->set('tab', 'releases')->assertSee($po->number)->assertDontSee('Confirm delivery');
        $this->actingAs($buyer)->get(route('orders.pdf', $po))->assertOk();
        Livewire::actingAs($buyer)->test(\App\Livewire\Dashboard::class)->assertOk();
        Livewire::actingAs($sup)->test(\App\Livewire\Dashboard::class)->assertOk()->assertSee('Cement framework');
        Livewire::actingAs($buyer)->test(\App\Livewire\Search::class)->set('q', $po->number)->assertOk();
        $this->actingAs($this->admin())->get(route('spend.index'))->assertOk();
        Livewire::actingAs($this->admin())->test(\App\Livewire\Reports::class)->assertOk();

        // Contract spend reaches the spend report, and the chain is complete from both ends.
        $this->assertSame(30000, (int) app(ReportService::class)->spend($this->admin(), (int) now()->format('Y'))['total']);
        $labels = fn ($doc) => array_column(array_filter(DocFlow::for($doc, $buyer)['stages'], fn ($s) => $s['nodes']), 'label');
        $this->assertSame(['Contract', 'Release orders', 'Purchase order', 'Receipt', 'Invoice', 'Payment'], $labels($c->fresh()));
        $this->assertSame(['Contract', 'Purchase order', 'Receipt', 'Invoice', 'Payment'], $labels($po->fresh()));
        $this->refuses(fn () => $contracts->fromOrder($po->fresh()->load('items', 'supplier'), $buyer), 'already belongs');
    }

    public function test_stock_typed_into_the_database_is_kept_when_the_first_receipt_arrives(): void
    {
        $store = Store::create(['name' => 'Alpha Store', 'market_id' => Market::firstOrCreate(['name' => 'Central Market'])->id])->fresh();
        $seller = User::factory()->create(['role' => 'seller', 'store_id' => $store->id])->fresh();
        $stock = app(StockService::class);
        // Two products written straight into the tables, the way a bulk import does: stock on the offer, no warehouse row.
        $ids = [];
        foreach (['IMP-1' => 39000, 'IMP-2' => 66000] as $sku => $milli) {
            $product = DB::table('products')->insertGetId(['sku' => $sku, 'name' => "Imported {$sku}", 'unit' => 'pcs', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
            $ids[$sku] = DB::table('offers')->insertGetId(['product_id' => $product, 'store_id' => $store->id, 'price_cents' => 1000, 'currency' => 'USD', 'moq_milli' => 1000, 'stock_milli' => $milli, 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        }
        $this->assertSame(0, StockLevel::whereIn('offer_id', $ids)->count());

        // The first receipt adds to what was there: 39 + 10 = 49, not 10.
        Auth::setUser($seller);
        $first = Offer::find($ids['IMP-1']);
        $stock->receive($seller, $first, $stock->mainWarehouse($store->id), '10');
        $this->assertSame(49000, StockLevel::where('offer_id', $first->id)->sole()->on_hand_milli);
        $this->assertSame(49000, $first->fresh()->stock_milli);
        $this->assertSame(['opening', 'receipt'], StockMove::where('offer_id', $first->id)->orderBy('id')->pluck('type')->all());

        // The stock page lists the other product without anyone touching it first.
        Livewire::actingAs($seller)->test(Stock::class)->assertSee('Imported IMP-2')->assertSee('Imported IMP-1');
        $this->assertSame(66000, StockLevel::where('offer_id', $ids['IMP-2'])->sole()->on_hand_milli);
        $this->assertSame(0, $stock->adoptMissing($store->id));
        // Setting a number on the price list still means exactly that number.
        $stock->setAvailable(Offer::find($ids['IMP-2']), 70000, $seller);
        $this->assertSame(70000, Offer::find($ids['IMP-2'])->stock_milli);
    }

    private function refuses(callable $fn, string $needle): void
    {
        try {
            $fn();
            $this->fail("Expected a refusal containing: {$needle}");
        } catch (\App\Exceptions\BusinessRule $e) {
            $this->assertStringContainsString($needle, $e->getMessage());
        }
    }
}
