<?php

namespace Tests\Feature;

use App\Livewire\Ewm\Index as Ewm;
use App\Livewire\Hcm\Index as Hcm;
use App\Livewire\Transport\Index as Transport;
use App\Models\Carrier;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\Market;
use App\Models\Shipment;
use App\Models\Store;
use App\Models\Warehouse;
use App\Models\WarehouseTask;
use App\Services\TransportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LogisticsPeopleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_three_pages_render_for_an_administrator(): void
    {
        $admin = $this->admin();
        foreach (['ewm.index' => 'Warehouse management', 'transport.index' => 'Transportation', 'hcm.index' => 'Workforce'] as $route => $title) {
            $this->actingAs($admin)->get(route($route))->assertOk()->assertSee('<h1 class="ph-t">'.$title.'</h1>', false);
        }
    }

    public function test_the_new_pages_are_in_the_admin_menu(): void
    {
        $nav = collect(\App\Support\Nav::for($this->admin()))->flatMap(fn ($g) => collect($g[1])->pluck('route'))->all();
        foreach (['ewm.index', 'transport.index', 'hcm.index'] as $route) {
            $this->assertContains($route, $nav);
        }
    }

    public function test_the_owner_can_turn_transportation_off(): void
    {
        \App\Support\Modules::setState('orders.transport', false);
        $this->assertFalse(\App\Support\Modules::routeAllowed('transport.index'));
        $this->assertTrue(\App\Support\Modules::routeAllowed('ewm.index'));
        \App\Support\Modules::setState('orders.transport', true);
        $this->assertTrue(\App\Support\Modules::routeAllowed('transport.index'));
    }

    public function test_warehouse_bins_and_tasks_are_managed(): void
    {
        $admin = $this->admin();
        $store = Store::create(['name' => 'Depot', 'market_id' => Market::firstOrCreate(['name' => 'Central'])->id]);
        $wh = Warehouse::create(['store_id' => $store->id, 'code' => 'W1', 'name' => 'Main', 'is_default' => true, 'status' => 'active']);

        Livewire::actingAs($admin)->test(Ewm::class)
            ->set('bin.warehouse_id', $wh->id)->set('bin.code', 'A-01')->set('bin.bin_type', 'picking')->call('addBin');
        $this->assertDatabaseHas('storage_bins', ['warehouse_id' => $wh->id, 'code' => 'A-01', 'bin_type' => 'picking']);

        Livewire::actingAs($admin)->test(Ewm::class)
            ->set('task.warehouse_id', $wh->id)->set('task.kind', 'move')->set('task.reference', 'REL-1')->call('addTask');
        $task = WarehouseTask::first();
        $this->assertSame('move', $task->kind);

        Livewire::actingAs($admin)->test(Ewm::class)->call('assign', $task->id)->call('complete', $task->id);
        $this->assertSame('done', $task->fresh()->status);
        $this->assertSame($admin->id, $task->fresh()->assignee_id);
    }

    public function test_a_carrier_is_added_and_a_shipment_moves_to_delivered_on_time(): void
    {
        $admin = $this->admin();
        Livewire::actingAs($admin)->test(Transport::class)->set('c.name', 'Caspian Logistics')->set('c.mode', 'road')->call('addCarrier');
        $this->assertDatabaseHas('carriers', ['name' => 'Caspian Logistics', 'mode' => 'road']);

        $sh = Shipment::create(['reference' => 'SHP-1', 'mode' => 'road', 'status' => 'planned', 'planned_delivery' => now()->addDays(5)->toDateString()]);
        $c = Livewire::actingAs($admin)->test(Transport::class);
        $c->call('advance', $sh->id);
        $this->assertSame('in_transit', $sh->fresh()->status);
        $c->call('advance', $sh->id);
        $this->assertSame('delivered', $sh->fresh()->status);
        $this->assertTrue($sh->fresh()->onTime()); // delivered today, planned in 5 days
    }

    public function test_a_shipment_is_created_from_orders_via_the_service(): void
    {
        $sh = app(TransportService::class)->create(['mode' => 'sea', 'destination' => 'Baku', 'freight_cents' => 150000], []);
        $this->assertDatabaseHas('shipments', ['id' => $sh->id, 'mode' => 'sea', 'destination' => 'Baku', 'freight_cents' => 150000, 'status' => 'planned']);
        $this->assertStringStartsWith('SHP', $sh->reference);
    }

    public function test_the_workforce_is_seeded_and_an_employee_and_leave_are_managed(): void
    {
        $admin = $this->admin();
        Livewire::actingAs($admin)->test(Hcm::class)->call('seedFromUsers');
        $this->assertDatabaseHas('employees', ['user_id' => $admin->id, 'name' => $admin->name]);

        Livewire::actingAs($admin)->test(Hcm::class)->call('newEmployee')
            ->set('e.name', 'Aysu N.')->set('e.department', 'Procurement')->set('e.position', 'Buyer')->set('e.limit', '50000')->call('saveEmployee');
        $emp = Employee::where('name', 'Aysu N.')->first();
        $this->assertNotNull($emp);
        $this->assertSame(5000000, (int) $emp->approval_limit_cents);

        Livewire::actingAs($admin)->test(Hcm::class)->call('openEmployee', $emp->id)
            ->set('lv.kind', 'annual')->set('lv.from_on', now()->addDays(3)->toDateString())->set('lv.to_on', now()->addDays(7)->toDateString())->call('addLeave');
        $lv = LeaveRequest::first();
        $this->assertSame('pending', $lv->status);

        Livewire::actingAs($admin)->test(Hcm::class)->call('decideLeave', $lv->id, 'approve');
        $this->assertSame('approved', $lv->fresh()->status);
    }
}
