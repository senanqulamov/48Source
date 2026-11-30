<?php

namespace Tests\Feature;

use App\Exceptions\BusinessRule;
use App\Livewire\Market\Stock;
use App\Models\Market;
use App\Models\MarketOrder;
use App\Models\Offer;
use App\Models\StockCount;
use App\Models\StockLevel;
use App\Models\StockMove;
use App\Models\Store;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\MarketService;
use App\Services\SellerService;
use App\Services\StockService;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;
use Tests\TestCase;

class StockControlTest extends TestCase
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

    /** @return array{0:Store,1:User} */
    private function store(string $name = 'Alpha Store'): array
    {
        $store = Store::create(['name' => $name, 'market_id' => Market::firstOrCreate(['name' => 'Central Market'])->id])->fresh();

        return [$store, User::factory()->create(['role' => 'seller', 'store_id' => $store->id])->fresh()];
    }

    private function offer(Store $store, string $sku = 'RB-16', string $stock = '100'): Offer
    {
        return app(SellerService::class)->saveOffer($store, ['sku' => $sku, 'name' => "Product {$sku}", 'unit' => 'pcs', 'price' => '10.00', 'stock' => $stock, 'moq' => '1']);
    }

    private function stock(): StockService
    {
        return app(StockService::class);
    }

    public function test_a_new_product_opens_stock_in_the_main_warehouse(): void
    {
        [$store] = $this->store();
        $offer = $this->offer($store, 'RB-16', '100');

        $wh = Warehouse::where('store_id', $store->id)->sole();
        $this->assertTrue($wh->is_default);
        $level = StockLevel::where('offer_id', $offer->id)->sole();
        $this->assertSame([100000, 0, $wh->id], [$level->on_hand_milli, $level->reserved_milli, $level->warehouse_id]);
        $this->assertSame('opening', StockMove::where('offer_id', $offer->id)->sole()->type);
        $this->assertSame(100000, $offer->fresh()->stock_milli);
    }

    public function test_receiving_adds_stock_and_keeps_a_moving_average_cost(): void
    {
        [$store, $seller] = $this->store();
        $offer = $this->offer($store, 'RB-16', '0');
        $wh = $this->stock()->mainWarehouse($store->id);

        $this->stock()->receive($seller, $offer, $wh, '10', '4.00', 'DN-1');
        $this->assertSame(400, $offer->fresh()->avg_cost_cents);
        $this->stock()->receive($seller, $offer, $wh, '30', '5.00');
        // (10 x 4.00 + 30 x 5.00) / 40 = 4.75
        $this->assertSame(475, $offer->fresh()->avg_cost_cents);
        $this->stock()->receive($seller, $offer, $wh, '3', '4.99');
        // (40 x 4.75 + 3 x 4.99) / 43 = 4.7667 -> 4.77
        $this->assertSame(477, $offer->fresh()->avg_cost_cents);
        $this->assertSame(43000, $offer->fresh()->stock_milli);
        $this->assertSame('DN-1', StockMove::where('type', 'receipt')->oldest('id')->first()->reference);

        $this->refuses(fn () => $this->stock()->receive($seller, $offer, $wh, '0'), 'above zero');
        $this->refuses(fn () => $this->stock()->receive($seller, $offer, $wh, 'abc'), 'not a number');
        $this->refuses(fn () => $this->stock()->receive($seller, $offer, $wh, '1', 'x'), 'cost is not a number');
    }

    public function test_adjustments_and_write_offs_need_a_reason_and_cannot_go_below_zero(): void
    {
        [$store, $seller] = $this->store();
        $offer = $this->offer($store, 'RB-16', '10');
        $wh = $this->stock()->mainWarehouse($store->id);

        $this->refuses(fn () => $this->stock()->adjust($seller, $offer, $wh, '-2', ''), 'reason');
        $this->stock()->adjust($seller, $offer, $wh, '-2', 'Display sample');
        $this->stock()->adjust($seller, $offer, $wh, '+1.5', 'Found on the shelf');
        $this->assertSame(9500, $offer->fresh()->stock_milli);
        $this->refuses(fn () => $this->stock()->writeOff($seller, $offer, $wh, '20', 'Broken'), 'not that much on hand');
        $this->stock()->writeOff($seller, $offer, $wh, '0.5', 'Broken');
        $this->assertSame(9000, $offer->fresh()->stock_milli);
        $this->assertSame(-500, StockMove::where('type', 'write_off')->sole()->quantity_milli);
        $this->assertSame(9000, StockMove::latest('id')->first()->balance_milli);
    }

    public function test_a_transfer_moves_stock_without_changing_what_buyers_can_order(): void
    {
        [$store, $seller] = $this->store();
        $offer = $this->offer($store, 'RB-16', '10');
        $main = $this->stock()->mainWarehouse($store->id);
        $shop = $this->stock()->saveWarehouse($seller, $store->id, ['name' => 'Shop floor']);
        $this->assertSame('WH-02', $shop->code);
        $this->assertFalse($shop->is_default);

        $ref = $this->stock()->transfer($seller, $offer, $main, $shop, '4', 'Refill');
        $this->assertSame(10000, $offer->fresh()->stock_milli);
        $this->assertSame([6000, 4000], [StockLevel::where('warehouse_id', $main->id)->value('on_hand_milli'), StockLevel::where('warehouse_id', $shop->id)->value('on_hand_milli')]);
        $this->assertSame(2, StockMove::where('reference', $ref)->count());
        $this->refuses(fn () => $this->stock()->transfer($seller, $offer, $main, $main, '1'), 'different warehouse');
        $this->refuses(fn () => $this->stock()->transfer($seller, $offer, $main, $shop, '7'), 'not that much on hand');

        // A warehouse with stock cannot be closed; the main one cannot be closed at all.
        $this->refuses(fn () => $this->stock()->closeWarehouse($seller, $shop), 'Move or write off');
        $this->refuses(fn () => $this->stock()->closeWarehouse($seller, $main), 'another main warehouse');
        $this->stock()->transfer($seller, $offer, $shop, $main, '4');
        $this->assertSame('closed', $this->stock()->closeWarehouse($seller, $shop)->status);
        $this->refuses(fn () => $this->stock()->receive($seller, $offer, $shop->fresh(), '1'), 'is closed');
    }

    public function test_an_order_reserves_stock_delivery_takes_it_out_and_cancelling_frees_it(): void
    {
        [$store, $seller] = $this->store();
        $offer = $this->offer($store, 'RB-16', '10');
        $main = $this->stock()->mainWarehouse($store->id);
        $buyer = $this->buyer();
        $market = app(MarketService::class);

        $market->add($buyer, $offer, '4');
        $order = $market->checkout($buyer, 'Site A')->first();
        $level = StockLevel::where('offer_id', $offer->id)->sole();
        $this->assertSame([10000, 4000], [$level->on_hand_milli, $level->reserved_milli]);
        $this->assertSame(6000, $offer->fresh()->stock_milli);
        $this->assertSame(['Main warehouse'], array_values($this->stock()->pickedFrom($order)));

        // Reserved goods cannot be written off or moved away.
        $this->refuses(fn () => $this->stock()->writeOff($seller, $offer, $main, '7', 'Broken'), 'reserved for orders');

        Auth::setUser($seller);
        $market->advance($order->fresh(), $seller);
        $market->advance($order->fresh(), $seller);
        $this->assertSame([10000, 4000], [$level->fresh()->on_hand_milli, $level->fresh()->reserved_milli]);
        $market->advance($order->fresh(), $seller);
        $this->assertSame('delivered', $order->fresh()->status);
        $this->assertSame([6000, 0], [$level->fresh()->on_hand_milli, $level->fresh()->reserved_milli]);
        $this->assertSame(6000, $offer->fresh()->stock_milli);
        $this->assertSame(-4000, StockMove::where('type', 'sale')->sole()->quantity_milli);

        $market->add($buyer, $offer->fresh(), '6');
        $second = $market->checkout($buyer, 'Site A')->first();
        $this->assertSame(0, $offer->fresh()->stock_milli);
        $market->cancel($second, $buyer, 'Ordered twice');
        $this->assertSame([6000, 0], [$level->fresh()->on_hand_milli, $level->fresh()->reserved_milli]);
        $this->assertSame(6000, $offer->fresh()->stock_milli);
        $this->assertSame(1, StockMove::where('type', 'release')->count());
    }

    public function test_an_order_is_reserved_across_warehouses_main_first(): void
    {
        [$store, $seller] = $this->store();
        $offer = $this->offer($store, 'RB-16', '3');
        $main = $this->stock()->mainWarehouse($store->id);
        $depot = $this->stock()->saveWarehouse($seller, $store->id, ['name' => 'Depot']);
        $this->stock()->receive($seller, $offer, $depot, '5');
        $this->assertSame(8000, $offer->fresh()->stock_milli);

        $buyer = $this->buyer();
        app(MarketService::class)->add($buyer, $offer->fresh(), '7');
        $order = app(MarketService::class)->checkout($buyer, 'Site A')->first();
        $this->assertSame(3000, StockLevel::where('warehouse_id', $main->id)->value('reserved_milli'));
        $this->assertSame(4000, StockLevel::where('warehouse_id', $depot->id)->value('reserved_milli'));
        $this->assertSame('Main warehouse, Depot', $this->stock()->pickedFrom($order)[$offer->id]);
        $this->assertSame(1000, $offer->fresh()->stock_milli);
    }

    public function test_a_stock_count_posts_one_movement_per_difference(): void
    {
        [$store, $seller] = $this->store();
        $a = $this->offer($store, 'AA-1', '10');
        $b = $this->offer($store, 'BB-2', '20');
        $wh = $this->stock()->mainWarehouse($store->id);

        $count = $this->stock()->startCount($seller, $wh);
        $this->assertSame(2, $count->lines()->count());
        $this->refuses(fn () => $this->stock()->startCount($seller, $wh), 'already open');
        $lines = $count->lines()->get()->keyBy('offer_id');
        $this->stock()->saveCount($seller, $count, [$lines[$a->id]->id => '8']);
        $this->refuses(fn () => $this->stock()->postCount($seller, $count->fresh()), 'Count every product');
        $this->refuses(fn () => $this->stock()->saveCount($seller, $count->fresh(), [$lines[$b->id]->id => '-1']), 'not a number');
        $this->stock()->saveCount($seller, $count->fresh(), [$lines[$b->id]->id => '20']);
        $posted = $this->stock()->postCount($seller, $count->fresh());

        $this->assertSame('posted', $posted->status);
        $this->assertSame([8000, 20000], [$a->fresh()->stock_milli, $b->fresh()->stock_milli]);
        $move = StockMove::where('type', 'count')->where('stock_count_id', $count->id)->sole();
        $this->assertSame([-2000, $a->id, $count->number], [$move->quantity_milli, $move->offer_id, $move->reference]);
        $this->refuses(fn () => $this->stock()->postCount($seller, $posted), 'already closed');
    }

    public function test_reorder_levels_put_a_product_on_the_reorder_list_and_tell_the_seller(): void
    {
        [$store, $seller] = $this->store();
        $offer = $this->offer($store, 'RB-16', '10');
        $wh = $this->stock()->mainWarehouse($store->id);
        $level = StockLevel::where('offer_id', $offer->id)->sole();

        $this->refuses(fn () => $this->stock()->setLevels($seller, $level, '8', '5'), 'cannot be below');
        $this->stock()->setLevels($seller, $level, '8', '30');
        $this->assertSame('ok', $level->fresh()->state());
        $before = $seller->notifications()->count();
        $this->stock()->writeOff($seller, $offer, $wh, '4', 'Broken');
        $this->assertSame('low', $level->fresh()->state());
        $this->assertSame(24000, $level->fresh()->suggested());
        $this->assertSame($before + 1, $seller->notifications()->count());
        // Told once, when the level is crossed; not again on every further movement.
        $this->stock()->writeOff($seller, $offer, $wh, '1', 'Broken');
        $this->assertSame($before + 1, $seller->notifications()->count());
        $this->stock()->writeOff($seller, $offer, $wh, '5', 'Broken');
        $this->assertSame('out', $level->fresh()->state());
    }

    public function test_the_price_list_posts_a_typed_stock_number_and_a_blank_leaves_stock_alone(): void
    {
        [$store] = $this->store();
        $offer = $this->offer($store, 'RB-16', '10');
        $sell = app(SellerService::class);

        $sell->saveOffer($store, ['sku' => 'RB-16', 'price' => '12.00', 'stock' => ''], $offer);
        $this->assertSame([10000, 1200], [$offer->fresh()->stock_milli, $offer->fresh()->price_cents]);
        $sell->saveOffer($store, ['sku' => 'RB-16', 'price' => '12.00', 'stock' => '25'], $offer);
        $this->assertSame(25000, $offer->fresh()->stock_milli);
        $sell->saveOffer($store, ['sku' => 'RB-16', 'price' => '12.00', 'stock' => '7'], $offer);
        $this->assertSame(7000, $offer->fresh()->stock_milli);
        $this->assertSame([15000, -18000], StockMove::where('type', 'count')->orderBy('id')->pluck('quantity_milli')->all());

        // A stock number written straight onto an offer (seeding, old code) is mirrored too.
        $offer->fresh()->update(['stock_milli' => 9000]);
        $this->assertSame(9000, (int) StockLevel::where('offer_id', $offer->id)->sum('on_hand_milli'));
    }

    public function test_a_seller_manages_only_the_own_store_and_an_admin_any_store(): void
    {
        [$store, $seller] = $this->store('Alpha Store');
        [$other, $rival] = $this->store('Beta Store');
        $mine = $this->offer($store, 'AA-1', '10');
        $theirs = $this->offer($other, 'BB-2', '10');
        $wh = $this->stock()->mainWarehouse($other->id);

        $this->refuses(fn () => $this->stock()->receive($seller, $theirs, $wh, '1'), 'cannot change the stock');
        $this->refuses(fn () => $this->stock()->receive($rival, $theirs, $this->stock()->mainWarehouse($store->id), '1'), 'another store');
        $this->refuses(fn () => $this->stock()->receive($this->buyer(), $theirs, $wh, '1'), 'cannot change the stock');
        $this->stock()->receive($this->admin(), $theirs, $wh, '1');
        $this->assertSame(11000, $theirs->fresh()->stock_milli);

        Livewire::actingAs($seller)->test(Stock::class)->assertOk()->assertSee('Product AA-1')->assertDontSee('Product BB-2')->assertDontSee('Beta Store');
        Livewire::actingAs($this->admin())->test(Stock::class)->assertOk()->assertSee('Product AA-1')->assertSee('Product BB-2')->assertSee('Beta Store');
        $this->actingAs($this->buyer())->get(route('market.stock'))->assertForbidden();
        $this->actingAs($this->supplierUser())->get(route('market.stock'))->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'market_worker', 'store_id' => $store->id])->fresh())->get(route('market.stock'))->assertForbidden();
    }

    public function test_the_page_posts_movements_counts_and_warehouses(): void
    {
        [$store, $seller] = $this->store();
        $offer = $this->offer($store, 'RB-16', '10');
        $wh = $this->stock()->mainWarehouse($store->id);
        $level = StockLevel::where('offer_id', $offer->id)->sole();

        $page = Livewire::actingAs($seller)->test(Stock::class);
        $page->call('move', 'receipt', $level->id)->assertSet('modal', 'move')->set('m.qty', '5')->set('m.cost', '3.00')->call('postMove')->assertSet('modal', null);
        $this->assertSame(15000, $offer->fresh()->stock_milli);
        $page->call('move', 'adjust', $level->id)->set('m.qty', '-1')->call('postMove')->assertSet('modal', 'move');
        $this->assertSame(15000, $offer->fresh()->stock_milli);
        $page->set('m.reason', 'Sample')->call('postMove')->assertSet('modal', null);
        $this->assertSame(14000, $offer->fresh()->stock_milli);

        $page->call('show', $level->id)->assertSet('modal', 'card')->assertSee('In every warehouse')->assertSee('Last movements');
        $page->call('levels', $level->id)->set('form.reorder', '20')->set('form.target', '50')->call('saveLevels')->assertSet('modal', null);
        $this->assertSame(20000, $level->fresh()->reorder_milli);
        $page->set('tab', 'reorder')->assertSee('Product RB-16')->assertSee('Suggested order');

        $page->call('warehouse')->set('form.name', 'Depot')->call('saveWarehouse')->assertSet('modal', null);
        $depot = Warehouse::where('name', 'Depot')->sole();
        $page->set('tab', 'whs')->assertSee('Depot')->call('makeDefault', $depot->id);
        $this->assertTrue($depot->fresh()->is_default);
        $this->assertFalse($wh->fresh()->is_default);

        $page->call('startCount', $wh->id)->assertSet('modal', 'count')->assertSet('tab', 'counts');
        $count = StockCount::sole();
        $line = $count->lines()->sole();
        $page->set("counted.{$line->id}", '12')->call('saveCount', true)->assertSet('modal', null);
        $this->assertSame(['posted', 12000], [$count->fresh()->status, $offer->fresh()->stock_milli]);

        foreach (['levels', 'moves', 'reorder', 'counts', 'whs'] as $tab) {
            $this->actingAs($seller)->get(route('market.stock', ['tab' => $tab]))->assertOk();
            $this->actingAs($this->admin())->get(route('market.stock', ['tab' => $tab]))->assertOk();
        }
        Livewire::actingAs($seller)->test(Stock::class)->set('tab', 'moves')->call('export')->assertFileDownloaded();
    }

    public function test_orders_placed_before_stock_control_still_deliver_and_cancel(): void
    {
        [$store, $seller] = $this->store();
        $offer = $this->offer($store, 'RB-16', '10');
        // An offer that has no stock rows yet, as left by older data: the first order adopts its stock number.
        StockMove::query()->delete();
        StockLevel::query()->delete();
        $buyer = $this->buyer();
        app(MarketService::class)->add($buyer, $offer->fresh(), '3');
        $order = app(MarketService::class)->checkout($buyer, 'Site A')->first();
        $this->assertSame(7000, $offer->fresh()->stock_milli);
        $this->assertSame([10000, 3000], [(int) StockLevel::sum('on_hand_milli'), (int) StockLevel::sum('reserved_milli')]);
        $this->assertInstanceOf(MarketOrder::class, app(MarketService::class)->cancel($order, $buyer, 'Changed plans'));
        $this->assertSame(10000, $offer->fresh()->stock_milli);
    }
}
