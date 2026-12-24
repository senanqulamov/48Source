<?php

namespace Tests\Feature;

use App\Livewire\Catman\Index as Catman;
use App\Models\SavingsInitiative;
use App\Models\WbsElement;
use App\Livewire\Controlling\Index as Controlling;
use App\Livewire\Projects\Index as Projects;
use App\Models\Category;
use App\Models\CostCenter;
use App\Models\Project;
use App\Models\ProjectMilestone;
use App\Models\Market;
use App\Models\Store;
use App\Models\StockLevel;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProcurementPlanningTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_four_pages_render_for_an_administrator(): void
    {
        $admin = $this->admin();
        foreach (['catman.index' => 'Category management', 'inventory.index' => 'Stock', 'controlling.index' => 'Controlling', 'projects.index' => 'Project system'] as $route => $title) {
            $this->actingAs($admin)->get(route($route))->assertOk()->assertSee('<h1 class="ph-t">'.$title.'</h1>', false);
        }
    }

    public function test_the_new_pages_are_in_the_admin_menu(): void
    {
        $nav = collect(\App\Support\Nav::for($this->admin()))->flatMap(fn ($g) => collect($g[1])->pluck('route'))->all();
        // The value of the stock is a tab of the stock page, so the menu holds the stock page.
        foreach (['catman.index', 'market.stock', 'controlling.index', 'projects.index'] as $route) {
            $this->assertContains($route, $nav);
        }
    }

    public function test_the_owner_can_turn_controlling_off(): void
    {
        \App\Support\Modules::setState('finance.controlling', false);
        $this->assertFalse(\App\Support\Modules::routeAllowed('controlling.index'));
        $this->assertTrue(\App\Support\Modules::routeAllowed('projects.index'));
        \App\Support\Modules::setState('finance.controlling', true);
        $this->assertTrue(\App\Support\Modules::routeAllowed('controlling.index'));
    }

    public function test_a_category_plan_is_saved(): void
    {
        $admin = $this->admin();
        $cat = Category::factory()->create();

        Livewire::actingAs($admin)->test(Catman::class)
            ->call('openCategory', $cat->id)
            ->set('f.strategy', 'strategic')
            ->set('f.target', '50000')
            ->set('f.note', 'Dual-source and lock prices')
            ->call('savePlan');

        $this->assertDatabaseHas('category_plans', ['category_id' => $cat->id, 'strategy' => 'strategic', 'target_saving_cents' => 5000000]);
    }

    public function test_a_cost_centre_budget_is_set_and_a_centre_is_added(): void
    {
        $admin = $this->admin();
        $cc = CostCenter::create(['code' => 'CC-1', 'name' => 'Ops', 'is_active' => true]);

        Livewire::actingAs($admin)->test(Controlling::class)
            ->call('openCentre', $cc->id)
            ->set('budget', '100000')
            ->call('saveBudget');
        $this->assertSame(10000000, (int) $cc->fresh()->budget_cents);

        Livewire::actingAs($admin)->test(Controlling::class)
            ->set('nc.code', 'CC-2')->set('nc.name', 'IT')->call('addCentre');
        $this->assertDatabaseHas('cost_centers', ['code' => 'CC-2', 'name' => 'IT']);
    }

    public function test_a_project_budget_milestone_and_project_are_managed(): void
    {
        $admin = $this->admin();
        $pr = Project::create(['code' => 'PRJ-1', 'name' => 'Plant', 'is_active' => true]);

        $c = Livewire::actingAs($admin)->test(Projects::class)
            ->call('openProject', $pr->id)
            ->set('budget', '200000')->call('saveBudget')
            ->set('ms.title', 'Award main contract')->set('ms.due_on', now()->addDays(20)->toDateString())->call('addMilestone');
        $this->assertSame(20000000, (int) $pr->fresh()->budget_cents);
        $this->assertDatabaseHas('project_milestones', ['project_id' => $pr->id, 'title' => 'Award main contract', 'status' => 'open']);

        $m = ProjectMilestone::first();
        $c->call('completeMilestone', $m->id);
        $this->assertSame('done', $m->fresh()->status);

        Livewire::actingAs($admin)->test(Projects::class)->set('np.code', 'PRJ-2')->set('np.name', 'Depot')->call('addProject');
        $this->assertDatabaseHas('projects', ['code' => 'PRJ-2', 'name' => 'Depot']);
    }

    public function test_inventory_values_stock_and_flags_reorder(): void
    {
        $store = Store::create(['name' => 'Depot Co', 'market_id' => Market::firstOrCreate(['name' => 'Central Market'])->id]);
        User::factory()->create(['role' => 'seller', 'store_id' => $store->id]);
        $offer = app(\App\Services\SellerService::class)->saveOffer($store, ['sku' => 'RB-16', 'name' => 'Helmet', 'unit' => 'pcs', 'price' => '10.00', 'stock' => '100', 'moq' => '1']);
        // Put the reorder point above what is on hand so the item needs replenishment.
        StockLevel::where('offer_id', $offer->id)->update(['reorder_milli' => 200000]);

        $o = app(InventoryService::class)->overview();
        $this->assertSame(100000, $o['value']); // 100 units * 1000 cents price
        $this->assertSame(1, $o['below']);
        $this->assertCount(1, app(InventoryService::class)->reorderWorklist());
    }

    public function test_a_savings_initiative_moves_through_the_pipeline(): void
    {
        $admin = $this->admin();
        $cat = Category::factory()->create();

        $c = Livewire::actingAs($admin)->test(Catman::class)
            ->call('openCategory', $cat->id)
            ->set('inf.title', 'Consolidate to two suppliers')
            ->set('inf.lever', 'consolidate')
            ->set('inf.target', '40000')
            ->call('addInitiative');
        $this->assertDatabaseHas('savings_initiatives', ['category_id' => $cat->id, 'title' => 'Consolidate to two suppliers', 'lever' => 'consolidate', 'target_cents' => 4000000, 'stage' => 'identified']);

        $i = SavingsInitiative::first();
        $c->call('advanceInitiative', $i->id);
        $this->assertSame('in_progress', $i->fresh()->stage);
        $c->call('advanceInitiative', $i->id);
        $this->assertSame('realized', $i->fresh()->stage);
    }

    public function test_a_wbs_element_is_added_and_drives_earned_value(): void
    {
        $admin = $this->admin();
        $pr = Project::create(['code' => 'PRJ-9', 'name' => 'Plant', 'budget_cents' => 10000000, 'is_active' => true]);

        Livewire::actingAs($admin)->test(Projects::class)
            ->call('openProject', $pr->id)
            ->set('wf.code', '1.1')->set('wf.name', 'Design')->set('wf.budget', '40000')->set('wf.progress', 50)->call('addWbs')
            ->set('wf.code', '1.2')->set('wf.name', 'Build')->set('wf.budget', '60000')->set('wf.progress', 0)->call('addWbs');

        $this->assertDatabaseHas('wbs_elements', ['project_id' => $pr->id, 'code' => '1.1', 'budget_cents' => 4000000, 'progress' => 50]);

        // Earned value: budget-weighted progress = (40k*50 + 60k*0) / 100k = 20%.
        $wbs = WbsElement::where('project_id', $pr->id)->get();
        $evm = Projects::evm($pr->fresh(), 1500000, $wbs, collect());
        $this->assertSame(20, $evm['progress']);
        $this->assertSame(2000000, $evm['ev']); // 20% of 10,000,000 budget
        $this->assertSame(1.33, $evm['cpi']); // 2,000,000 / 1,500,000
    }

    public function test_inventory_abc_classifies_stock_by_value(): void
    {
        $store = Store::create(['name' => 'Depot Co', 'market_id' => Market::firstOrCreate(['name' => 'Central Market'])->id]);
        User::factory()->create(['role' => 'seller', 'store_id' => $store->id]);
        $seller = app(\App\Services\SellerService::class);
        $seller->saveOffer($store, ['sku' => 'A1', 'name' => 'Big', 'unit' => 'pcs', 'price' => '100.00', 'stock' => '100', 'moq' => '1']);
        $seller->saveOffer($store, ['sku' => 'C1', 'name' => 'Small', 'unit' => 'pcs', 'price' => '1.00', 'stock' => '5', 'moq' => '1']);

        $abc = app(InventoryService::class)->abc();
        $this->assertSame(2, $abc['A']['n'] + $abc['B']['n'] + $abc['C']['n']); // the two offers are classified
        $this->assertSame(1, $abc['A']['n']); // the high-value item is class A
        $this->assertGreaterThan(0, $abc['A']['v']);
    }
}
