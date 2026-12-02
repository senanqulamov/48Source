<?php

namespace Tests\Feature;

use App\Exceptions\BusinessRule;
use App\Livewire\Reports;
use App\Livewire\Requisitions\Show as RequisitionShow;
use App\Models\Category;
use App\Models\Currency;
use App\Services\AwardService;
use App\Services\BudgetService;
use App\Services\PurchaseOrderService;
use App\Services\ReportService;
use App\Services\RequisitionService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

/** Budgets count what is really committed, and can warn or refuse when a document would pass them. */
class UpdateTwentySevenTest extends TestCase
{
    /** @return array{0:Category,1:Category} a parent category with a budget of 1,000.00 and a child under it */
    private function budgeted(string $currency = 'USD'): array
    {
        Currency::firstOrCreate(['code' => $currency], ['name' => $currency, 'active' => true]);
        $parent = Category::create(['name' => 'Construction materials', 'slug' => 'construction-materials']);
        $child = Category::create(['name' => 'Rebar', 'slug' => 'rebar', 'parent_id' => $parent->id]);
        app(BudgetService::class)->set((int) now()->format('Y'), $parent->id, 100000, $currency);

        return [$parent, $child];
    }

    /** A draft order of 500.00 in the child category. */
    private function draftOrder(Category $category): array
    {
        $buyer = $this->buyer();
        $win = $this->supplierUser();
        $rfq = $this->openRfq($buyer, [$win], ['category_id' => $category->id]);
        $q = $this->quote($rfq, $win, ['100', '200']);
        Auth::setUser($buyer);
        $po = app(AwardService::class)->award($this->closeRfq($rfq), $q, $buyer);
        $po->forceFill(['total_cents' => 50000])->save();

        return [$buyer, $po->fresh(), $win];
    }

    public function test_a_budget_counts_orders_of_the_categories_under_it_in_its_own_currency(): void
    {
        [$parent, $child] = $this->budgeted();
        $budgets = app(BudgetService::class);
        [$buyer, $po] = $this->draftOrder($child);
        // A draft order commits nothing yet.
        $this->assertSame(0, $budgets->rows((int) now()->format('Y'))[0]['used']);
        app(PurchaseOrderService::class)->advance($po, $buyer);
        $row = $budgets->rows((int) now()->format('Y'))[0];
        $this->assertSame([50000, 50000, 50, 1, 'USD'], [$row['used'], $row['left'], $row['pct'], $row['under'], $row['currency']]);
        // The figure is the company's: another buyer and the administrator see the same.
        $this->assertSame(50000, app(ReportService::class)->budgets($this->buyer(), (int) now()->format('Y'))[0]['used']);

        // An order in another currency, in another year or cancelled does not count.
        $other = $po->replicate(['number'])->forceFill(['number' => 'PO-T-EUR', 'currency' => 'EUR', 'status' => 'issued']);
        $other->save();
        $old = $po->replicate(['number'])->forceFill(['number' => 'PO-T-OLD', 'status' => 'issued']);
        $old->save();
        DB::table('purchase_orders')->where('id', $old->id)->update(['created_at' => now()->subYears(2)]);
        $po->replicate(['number'])->forceFill(['number' => 'PO-T-CAN', 'status' => 'cancelled'])->save();
        $this->assertSame(50000, $budgets->rows((int) now()->format('Y'))[0]['used']);
        // A release order has no request: it counts through the request its contract came from.
        $contract = \App\Models\Contract::create(['number' => 'CT-T-1', 'supplier_id' => $po->supplier_id, 'owner_id' => $buyer->id, 'rfq_id' => $po->rfq_id, 'title' => 'Rebar framework', 'status' => 'active', 'currency' => 'USD', 'starts_on' => now()->subDay(), 'ends_on' => now()->addYear()]);
        $po->replicate(['number'])->forceFill(['number' => 'PO-T-REL', 'status' => 'acknowledged', 'rfq_id' => null, 'quote_id' => null, 'contract_id' => $contract->id, 'total_cents' => 10000])->save();
        $this->assertSame(60000, $budgets->rows((int) now()->format('Y'))[0]['used']);
        $this->assertSame($parent->id, $budgets->budgetFor($child->id, (int) now()->format('Y'))->category_id);
    }

    public function test_an_overrun_is_shown_warned_or_refused_as_the_company_chose(): void
    {
        [, $child] = $this->budgeted();
        $budgets = app(BudgetService::class);
        $requester = $this->buyer();
        Auth::setUser($requester);
        $make = fn () => tap(app(RequisitionService::class)->save($requester, ['title' => 'Rebar for block C', 'justification' => 'Foundation works', 'category_id' => $child->id, 'currency' => 'USD'], [['name' => 'Rebar 16 mm', 'quantity' => '2', 'unit' => 't', 'est_price' => '700.00']]))->refresh();

        // Refuse: 1,400.00 does not fit a budget of 1,000.00.
        $budgets->setMode('block');
        $req = $make();
        try {
            app(RequisitionService::class)->submit($req, $requester);
            $this->fail('The requisition should have been refused.');
        } catch (BusinessRule $e) {
            $this->assertStringContainsString('goes over the '.now()->format('Y').' budget for Construction materials', $e->getMessage());
        }
        $this->assertSame('draft', $req->fresh()->status);
        Livewire::actingAs($requester)->test(RequisitionShow::class, ['number' => $req->number])->assertSee('This request goes over the budget.')->assertSee('It cannot be sent for approval');

        // Warn: it goes through, and everyone who opens it sees the overrun.
        $budgets->setMode('warn');
        $this->assertSame('pending', app(RequisitionService::class)->submit($req->fresh(), $requester)->status);
        Livewire::actingAs($this->admin())->test(RequisitionShow::class, ['number' => $req->number])->assertSee('This request goes over the budget.')->assertDontSee('It cannot be sent for approval');

        // Off: nothing is checked.
        $budgets->setMode('off');
        $this->assertNull($budgets->guard($child->id, 999999999, 'USD', 'Anything'));

        // A request that fits says so.
        $small = tap(app(RequisitionService::class)->save($requester, ['title' => 'Tie wire', 'justification' => 'Foundation works', 'category_id' => $child->id, 'currency' => 'USD'], [['name' => 'Tie wire', 'quantity' => '1', 'unit' => 'roll', 'est_price' => '40.00']]))->refresh();
        Livewire::actingAs($requester)->test(RequisitionShow::class, ['number' => $small->number])->assertSee('This request fits the budget.');
    }

    public function test_issuing_an_order_respects_the_budget_and_tells_the_administrators_when_it_fills(): void
    {
        [, $child] = $this->budgeted();
        $budgets = app(BudgetService::class);
        $admin = $this->admin();
        [$buyer, $po] = $this->draftOrder($child);
        $po->forceFill(['total_cents' => 85000])->save();
        $budgets->setMode('block');
        app(PurchaseOrderService::class)->advance($po->fresh(), $buyer);
        // 85% committed: the administrators hear about it once.
        $this->assertSame(1, $admin->notifications()->where('data', 'like', '%is 85% committed%')->count());

        [$buyer2, $second] = $this->draftOrder($child);
        $second->forceFill(['total_cents' => 30000])->save();
        try {
            app(PurchaseOrderService::class)->advance($second->fresh(), $buyer2);
            $this->fail('The order should have been refused.');
        } catch (BusinessRule $e) {
            $this->assertStringContainsString('$150.00 is left of $1,000.00', $e->getMessage());
        }
        $this->assertSame('draft', $second->fresh()->status);

        // In "warn" mode it is issued, and the service carries the warning for the page.
        $budgets->setMode('warn');
        $orders = app(PurchaseOrderService::class);
        $this->assertSame('issued', $orders->advance($second->fresh(), $buyer2)->status);
        $this->assertStringContainsString('goes over', (string) $orders->budgetWarning);
        $this->assertSame(1, $admin->notifications()->where('data', 'like', '%is used up%')->count());
    }

    public function test_the_budgets_page_shows_the_currency_and_lets_the_right_people_choose_the_control(): void
    {
        $this->budgeted('AZN');
        $admin = $this->admin();
        Livewire::actingAs($admin)->test(Reports::class, ['page' => 'spend'])->set('tab', 'budgets')->assertSee('Construction materials')->assertSee('₼1,000')->assertSee('Refuse until the budget is raised')
            ->call('budgetMode', 'block')->assertHasNoErrors();
        $this->assertSame('block', app(BudgetService::class)->mode());
        $category = Category::create(['name' => 'Cables', 'slug' => 'cables']);
        Livewire::actingAs($admin)->test(Reports::class, ['page' => 'spend'])->set('b', ['category_id' => $category->id, 'amount' => '2500', 'currency' => 'AZN'])->call('saveBudget');
        $this->assertSame(['AZN', 250000], [\App\Models\Budget::where('category_id', $category->id)->value('currency'), (int) \App\Models\Budget::where('category_id', $category->id)->value('amount_cents')]);
        // A supplier has no business here.
        Livewire::actingAs($this->supplierUser())->test(Reports::class, ['page' => 'spend'])->assertForbidden();
    }
}
