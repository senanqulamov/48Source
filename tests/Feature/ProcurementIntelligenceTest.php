<?php

namespace Tests\Feature;

use App\Livewire\Buying\Index as Buying;
use App\Livewire\Network\Index as Network;
use App\Models\BuyingPolicy;
use App\Models\NetworkConnection;
use App\Models\RiskAlert;
use App\Models\Supplier;
use App\Models\SupplierRiskScore;
use App\Services\RiskService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProcurementIntelligenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_four_pages_render_for_an_administrator(): void
    {
        $admin = $this->admin();
        foreach (['spendlab.index' => 'Spend analysis', 'buying.index' => 'Guided buying', 'risk.index' => 'Supplier risk', 'network.index' => 'Business network'] as $route => $title) {
            $this->actingAs($admin)->get(route($route))->assertOk()->assertSee('<h1 class="ph-t">'.$title.'</h1>', false);
        }
    }

    public function test_the_new_pages_are_in_the_admin_menu(): void
    {
        $nav = collect(\App\Support\Nav::for($this->admin()))->flatMap(fn ($g) => collect($g[1])->pluck('route'))->all();
        foreach (['spendlab.index', 'buying.index', 'risk.index', 'network.index'] as $route) {
            $this->assertContains($route, $nav);
        }
    }

    public function test_the_owner_can_turn_a_new_module_off_and_its_route_is_refused(): void
    {
        \App\Support\Modules::setState('orders.buying', false);
        $this->assertFalse(\App\Support\Modules::routeAllowed('buying.index'));
        $this->assertTrue(\App\Support\Modules::routeAllowed('spendlab.index'));
        \App\Support\Modules::setState('orders.buying', true);
        $this->assertTrue(\App\Support\Modules::routeAllowed('buying.index'));
    }

    public function test_risk_is_scored_and_a_blocked_supplier_raises_a_compliance_alert(): void
    {
        $good = Supplier::factory()->create(['status' => 'active', 'rating_tenths' => 48]);
        $blocked = Supplier::factory()->create(['status' => 'blocked', 'rating_tenths' => 10]);

        app(RiskService::class)->recompute();

        $this->assertDatabaseHas('supplier_risk_scores', ['supplier_id' => $good->id]);
        $blockedScore = SupplierRiskScore::where('supplier_id', $blocked->id)->first();
        $this->assertNotNull($blockedScore);
        $this->assertSame('high', $blockedScore->band);
        $this->assertGreaterThan(SupplierRiskScore::where('supplier_id', $good->id)->value('total'), $blockedScore->total);
        $this->assertDatabaseHas('risk_alerts', ['supplier_id' => $blocked->id, 'kind' => 'compliance', 'status' => 'open']);
    }

    public function test_an_alert_is_closed_when_its_cause_is_gone(): void
    {
        $s = Supplier::factory()->create(['status' => 'blocked']);
        app(RiskService::class)->recompute();
        $this->assertDatabaseHas('risk_alerts', ['supplier_id' => $s->id, 'kind' => 'compliance', 'status' => 'open']);

        $s->update(['status' => 'active']);
        app(RiskService::class)->recompute();
        $this->assertDatabaseHas('risk_alerts', ['supplier_id' => $s->id, 'kind' => 'compliance', 'status' => 'closed']);
    }

    public function test_an_administrator_saves_and_removes_a_buying_policy(): void
    {
        $admin = $this->admin();
        $cat = \App\Models\Category::factory()->create();

        Livewire::actingAs($admin)->test(Buying::class)
            ->call('edit')
            ->set('f.category_id', $cat->id)
            ->set('f.channel', 'contract')
            ->set('f.require_quotes', 3)
            ->set('f.threshold', '5000')
            ->call('save')
            ->assertSet('modal', null);

        $this->assertDatabaseHas('buying_policies', ['category_id' => $cat->id, 'channel' => 'contract', 'require_quotes' => 3, 'threshold_cents' => 500000]);

        $id = BuyingPolicy::first()->id;
        Livewire::actingAs($admin)->test(Buying::class)->call('delete', $id);
        $this->assertDatabaseMissing('buying_policies', ['id' => $id]);
    }

    public function test_a_buyer_without_edit_cannot_save_a_policy(): void
    {
        $viewer = $this->buyer();
        \App\Support\Perm::set('buyer', 'buying', 'V');
        Livewire::actingAs($viewer)->test(Buying::class)->call('save')->assertForbidden();
    }

    public function test_connecting_a_supplier_records_the_connection_and_an_event(): void
    {
        $admin = $this->admin();
        $s = Supplier::factory()->create(['status' => 'active']);

        Livewire::actingAs($admin)->test(Network::class)->call('connect', $s->id, 'connected');

        $this->assertDatabaseHas('network_connections', ['supplier_id' => $s->id, 'status' => 'connected']);
        $this->assertDatabaseHas('network_events', ['supplier_id' => $s->id, 'detail' => 'Connection connected']);
        $this->assertSame('connected', NetworkConnection::where('supplier_id', $s->id)->value('status'));
    }
}
