<?php

namespace Tests\Feature;

use App\Livewire\Market\Admin;
use App\Livewire\Market\Shop;
use App\Models\Category;
use App\Models\Market;
use App\Models\Offer;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\Store;
use App\Support\ProductSpecs;
use Database\Seeders\ProductSpecSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Products carry a SAP-style specification sheet that buyers see and administrators edit. */
class ProductSpecsTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_generator_builds_a_grouped_and_deterministic_spec_sheet(): void
    {
        $rows = ProductSpecs::build('CAT-TST1', 'Copper cable NYY 3×2.5 mm²', 'pcs', 'Electrical & automation', 'Cables & conductors');
        $this->assertEqualsCanonicalizing(
            ['technical', 'identification', 'compliance', 'packaging'],
            array_values(array_unique(array_column($rows, 'group')))
        );
        $labels = array_column($rows, 'label');
        $this->assertContains('Conductor cross-section', $labels);
        $this->assertContains('Country of origin', $labels);
        $this->assertContains('Conforms to', $labels);

        // Same input always yields the same sheet.
        $this->assertSame($rows, ProductSpecs::build('CAT-TST1', 'Copper cable NYY 3×2.5 mm²', 'pcs', 'Electrical & automation', 'Cables & conductors'));
    }

    public function test_a_service_has_no_packaging_block(): void
    {
        $rows = ProductSpecs::build('CAT-SVC', 'Structural assessment service', 'service', 'Professional services', 'Engineering services');
        $this->assertNotContains('packaging', array_column($rows, 'group'));
        $this->assertContains('Service type', array_column($rows, 'label'));
    }

    public function test_the_seeder_fills_products_and_is_idempotent(): void
    {
        $grp = Category::create(['name' => 'Electrical & automation', 'slug' => 'ea']);
        $cat = Category::create(['name' => 'Lighting', 'slug' => 'lighting', 'parent_id' => $grp->id]);
        $p = Product::create(['sku' => 'CAT-SEED', 'name' => 'LED panel 600×600 40 W', 'category_id' => $cat->id, 'unit' => 'pcs', 'status' => 'active']);

        $this->assertSame(1, ProductSpecSeeder::generate());
        $this->assertGreaterThan(5, ProductAttribute::where('product_id', $p->id)->count());
        $this->assertSame(0, ProductSpecSeeder::generate());
    }

    public function test_the_product_drawer_shows_the_specification(): void
    {
        $cat = Category::create(['name' => 'Steel', 'slug' => 'steel']);
        $market = Market::create(['name' => 'North', 'city' => 'Baku', 'status' => 'active']);
        $store = Store::create(['market_id' => $market->id, 'name' => 'Alpha', 'status' => 'active']);
        $p = Product::create(['sku' => 'RB-12', 'name' => 'B500B reinforcing bar 12 mm', 'category_id' => $cat->id, 'unit' => 't', 'status' => 'active']);
        Offer::create(['product_id' => $p->id, 'store_id' => $store->id, 'price_cents' => 50000, 'stock_milli' => 10000, 'lead_days' => 3, 'moq_milli' => 1000]);
        ProductAttribute::create(['product_id' => $p->id, 'group' => 'technical', 'label' => 'Nominal size', 'value' => '12', 'uom' => 'mm', 'sort' => 0]);
        ProductAttribute::create(['product_id' => $p->id, 'group' => 'identification', 'label' => 'Country of origin', 'value' => 'Germany', 'sort' => 0]);

        Livewire::actingAs($this->buyer())->test(Shop::class)
            ->call('show', $p->id)
            ->assertSee('Technical specification')->assertSee('Identification')
            ->assertSee('Nominal size')->assertSee('Country of origin')->assertSee('Germany')
            ->assertSee('Where to buy');
    }

    public function test_an_admin_can_add_and_remove_a_specification(): void
    {
        $cat = Category::create(['name' => 'Steel', 'slug' => 'steel']);
        $p = Product::create(['sku' => 'RB-12', 'name' => 'Rebar', 'category_id' => $cat->id, 'unit' => 't', 'status' => 'active']);

        $page = Livewire::actingAs($this->admin())->test(Admin::class)
            ->call('viewProduct', $p->id)
            ->set('spec.group', 'technical')->set('spec.label', 'Yield strength')->set('spec.value', '500')->set('spec.uom', 'MPa')
            ->call('addSpec')->assertHasNoErrors();

        $this->assertDatabaseHas('product_attributes', ['product_id' => $p->id, 'label' => 'Yield strength', 'value' => '500', 'uom' => 'MPa']);

        $id = (int) ProductAttribute::where('product_id', $p->id)->where('label', 'Yield strength')->value('id');
        $page->call('removeSpec', $id);
        $this->assertDatabaseMissing('product_attributes', ['id' => $id]);
    }
}
