<?php

namespace Tests\Feature;

use App\Livewire\Catman\Index as Catman;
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
        foreach (['catman.index' => 'Category management', 'inventory.index' => 'Inventory management', 'controlling.index' => 'Controlling', 'projects.index' => 'Project system'] as $route => $title) {
            $this->actingAs($admin)->get(route($route))->assertOk()->assertSee('<h1 class="ph-t">'.$title.'</h1>', false);
        }
    }

    public function test_the_new_pages_are_in_the_admin_menu(): void
    {
        $nav = collect(\App\Support\Nav::for($this->admin()))->flatMap(fn ($g) => collect($g[1])->pluck('route'))->all();
        foreach (['catman.index', 'inventory.index', 'controlling.index', 'projects.index'] as $route) {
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
            ->call('savePlan')
            ->assertSet('modal', null);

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
}
