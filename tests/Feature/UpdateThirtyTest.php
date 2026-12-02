<?php

namespace Tests\Feature;

use App\Exceptions\BusinessRule;
use App\Livewire\Catalogue;
use App\Livewire\Orders\Show as OrderShow;
use App\Livewire\PaymentRuns;
use App\Livewire\Reports;
use App\Livewire\Suppliers\Show as SupplierShow;
use App\Models\Category;
use App\Models\CostCenter;
use App\Models\Currency;
use App\Models\PaymentRun;
use App\Models\Project;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Services\AwardService;
use App\Services\BudgetService;
use App\Services\CatalogueService;
use App\Services\ContractService;
use App\Services\InvoiceService;
use App\Services\PaymentRunService;
use App\Services\PurchaseOrderService;
use App\Services\RateService;
use App\Services\ReceiptService;
use App\Services\ScheduleService;
use App\Services\SupplierInsightService;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;
use Tests\TestCase;

/** Measured scorecards, exchange rates, budgets by cost centre and project, payment runs, the catalogue, delivery schedules, risk and the audit pack. */
class UpdateThirtyTest extends TestCase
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

    /** An order of two lines (10 x 100.00 and 2 x 200.00 = 1,400.00) that the supplier has acknowledged. */
    private function order(array $rfq = []): array
    {
        $buyer = $this->buyer();
        $win = $this->supplierUser();
        $lose = $this->supplierUser();
        $r = $this->openRfq($buyer, [$win, $lose], $rfq);
        $q = $this->quote($r, $win, ['100', '200']);
        $this->quote($r, $lose, ['120', '240']);
        Auth::setUser($buyer);
        $po = app(AwardService::class)->award($this->closeRfq($r), $q, $buyer);
        app(PurchaseOrderService::class)->advance($po, $buyer);
        app(PurchaseOrderService::class)->advance($po->fresh(), $win);
        Auth::setUser($buyer);

        return [$buyer, $win, $po->fresh()->load('items'), $r->fresh()];
    }

    private function currencies(): void
    {
        foreach (['USD' => 'US dollar', 'AZN' => 'Azerbaijani manat', 'EUR' => 'Euro'] as $code => $name) {
            Currency::firstOrCreate(['code' => $code], ['name' => $name, 'active' => true]);
        }
    }

    public function test_exchange_rates_let_budgets_add_orders_in_other_currencies(): void
    {
        $this->currencies();
        $admin = $this->admin();
        $rates = app(RateService::class);
        $rates->setBase($admin, 'AZN');
        $this->refuses(fn () => $rates->set($admin, 'AZN', '1'), 'base currency needs no rate');
        $this->refuses(fn () => $rates->set($admin, 'USD', 'abc'), 'number above zero');
        $rates->set($admin, 'USD', '1.7');
        $this->assertSame(17000, $rates->toBase(10000, 'USD'));
        $this->assertSame(10000, $rates->convert(17000, 'AZN', 'USD'));
        $this->assertNull($rates->convert(100, 'EUR', 'AZN'));
        $this->assertSame(['total' => 17500, 'missing' => ['EUR']], $rates->sum(['USD' => 10000, 'AZN' => 500, 'EUR' => 900]));
        // An older rate holds for its own time.
        $rates->set($admin, 'USD', '1.5', now()->subYear()->toDateString());
        $this->assertSame(1500000, $rates->rate('USD', now()->subMonths(6)->toDateString()));
        $this->assertSame(1700000, $rates->rate('USD'));

        // A budget in manat counts a dollar order at the rate: 1,500.00 USD = 2,550.00 AZN.
        $parent = Category::create(['name' => 'Steel', 'slug' => 'steel']);
        [, , $po] = $this->order(['category_id' => $parent->id]);
        $this->assertSame('USD', $po->currency);
        $budgets = app(BudgetService::class);
        $budgets->set((int) now()->format('Y'), $parent->id, 500000, 'AZN');
        $row = $budgets->rows((int) now()->format('Y'))[0];
        $this->assertSame([255000, [], 51], [$row['used'], $row['missing'], $row['pct']]);
        $po->replicate(['number'])->forceFill(['number' => 'PO-T-EUR', 'currency' => 'EUR'])->save();
        $this->assertSame(['EUR'], $budgets->rows((int) now()->format('Y'))[0]['missing']);

        Livewire::actingAs($admin)->test(Reports::class, ['page' => 'spend'])->set('tab', 'rates')->assertSee('1 USD = 1.7 AZN')->assertSee('No rate')->assertSee('Base currency')
            ->set('r', ['currency' => 'EUR', 'rate' => '1.85', 'from' => ''])->call('saveRate')->assertSee('1 EUR = 1.85 AZN');
        Livewire::actingAs($admin)->test(Reports::class, ['page' => 'spend'])->set('tab', 'budgets')->assertDontSee('Not counted, no exchange rate');
    }

    public function test_cost_centres_and_projects_have_budgets_that_order_lines_use(): void
    {
        $this->currencies();
        $admin = $this->admin();
        [$buyer, , $po] = $this->order();
        $cc = CostCenter::create(['code' => 'CC-10', 'name' => 'Site works']);
        $pr = Project::create(['code' => 'PRJ-1', 'name' => 'Block C']);
        $po->items[0]->forceFill(['cost_center_id' => $cc->id, 'project_id' => $pr->id])->save();
        $budgets = app(BudgetService::class);
        Livewire::actingAs($admin)->test(Reports::class, ['page' => 'spend'])->set('tab', 'centres')->assertSee('No cost centre has a budget')
            ->call('lineBudget', 'centre')->set('lb.id', $cc->id)->set('lb.amount', '1500')->call('saveLineBudget')->assertSee('CC-10')->assertSee('66%')
            ->call('lineBudget', 'project')->set('lb.id', $pr->id)->set('lb.amount', '900')->call('saveLineBudget')->assertSee('PRJ-1')->assertSee('Over');
        $lines = $budgets->lines((int) now()->format('Y'));
        $this->assertSame([100000, 50000], [$lines['centres'][0]['used'], $lines['centres'][0]['left']]);
        $this->assertSame(-10000, $lines['projects'][0]['left']);

        // A second order on the same cost centre: 1,000.00 more does not fit the 500.00 that is left.
        [$buyer2, , $second] = [null, null, null];
        $b = $this->buyer();
        $w = $this->supplierUser();
        $r = $this->openRfq($b, [$w]);
        $q = $this->quote($r, $w, ['100', '200']);
        Auth::setUser($b);
        $draft = app(AwardService::class)->award($this->closeRfq($r), $q, $b)->load('items');
        $draft->items[0]->forceFill(['cost_center_id' => $cc->id])->save();
        $budgets->setMode('block');
        $this->refuses(fn () => app(PurchaseOrderService::class)->advance($draft->fresh(), $b), 'budget of cost centre CC-10');
        $budgets->setMode('warn');
        $orders = app(PurchaseOrderService::class);
        $orders->advance($draft->fresh(), $b);
        $this->assertStringContainsString('$500.00 is left of $1,500.00', (string) $orders->budgetWarning);
    }

    public function test_a_scorecard_is_prefilled_from_deliveries_receipts_prices_and_invoices(): void
    {
        [$buyer, $win, $po] = $this->order();
        // Shipped, received with a tenth of the first line rejected, delivered a day early, and invoiced at a wrong price.
        app(PurchaseOrderService::class)->advance($po, $win);
        Auth::setUser($buyer);
        app(ReceiptService::class)->record($po->fresh(), $buyer, [$po->items[0]->id => '9', $po->items[1]->id => '2'], [$po->items[0]->id => '1']);
        $po->forceFill(['status' => 'delivered', 'delivered_at' => now(), 'expected_at' => now()->addDay()])->save();
        Auth::setUser($win);
        app(InvoiceService::class)->submit($po->fresh()->load('items'), $win, ['supplier_ref' => 'S-1', 'issued_on' => now()->toDateString()], [$po->items[0]->id => ['quantity' => '9', 'price' => '130.00']]);

        $period = now()->format('Y').'-Q'.now()->quarter;
        $m = app(SupplierInsightService::class)->measured(Supplier::find($win->supplier_id), $period);
        $this->assertSame(['100% on time', 5], [$m['delivery']['figure'], $m['delivery']['mark']]);
        // 1 of 12.5 rejected is 8%: weak.
        $this->assertSame(['8.3% rejected', 2], [$m['quality']['figure'], $m['quality']['mark']]);
        // 1,500.00 against the other quotation of 1,800.00: 16.6% below.
        $this->assertSame(['16.6% below the other quotations', 5], [$m['price']['figure'], $m['price']['mark']]);
        $this->assertSame(['1 of 1 invoices did not match', 1], [$m['service']['figure'], $m['service']['mark']]);
        // A supplier without records gets no marks, and the person decides.
        $this->assertNull(app(SupplierInsightService::class)->measured(Supplier::factory()->create(), $period)['delivery']['mark']);

        Auth::setUser($this->admin());
        Livewire::actingAs($this->admin())->test(SupplierShow::class, ['supplier' => $win->supplier_id])->call('open', 'card')->assertSee('What the records of this quarter say')->assertSee('8.3% rejected')
            ->call('useMeasured')->assertSet('card.delivery', 5)->assertSet('card.quality', 2)->assertSet('card.price', 5)->assertSet('card.service', 1)->call('saveCard');
        $this->assertSame(33, Supplier::find($win->supplier_id)->scorecards()->sole()->score_tenths);
    }

    public function test_a_payment_run_pays_approved_invoices_with_the_early_discount(): void
    {
        $this->currencies();
        [$buyer, $win, $po] = $this->order();
        $admin = $this->admin();
        app(ReceiptService::class)->record($po, $buyer, [$po->items[0]->id => '10', $po->items[1]->id => '2']);
        Auth::setUser($win);
        $inv = app(InvoiceService::class)->submit($po->fresh()->load('items'), $win, ['supplier_ref' => 'S-9', 'issued_on' => now()->toDateString()], [$po->items[0]->id => ['quantity' => '10', 'price' => '100.00'], $po->items[1]->id => ['quantity' => '2', 'price' => '200.00']]);
        Auth::setUser($admin);
        $inv = app(InvoiceService::class)->approve($inv->fresh(), $admin);
        $runs = app(PaymentRunService::class);
        $supplier = Supplier::find($win->supplier_id);
        $this->refuses(fn () => $runs->setTerms($admin, $supplier, 'AZ00', '2', ''), 'both the discount and the number of days');
        $runs->setTerms($admin, $supplier, 'AZ21NABZ00000000137010001944', '2', '10');

        // 2% of 1,400.00 when paid within ten days of the invoice date.
        $this->assertSame(2800, $runs->candidates('USD', now()->addMonth()->toDateString(), now()->addDays(3)->toDateString())->sole()['discount']);
        $this->assertSame(0, $runs->discount($inv->fresh(), now()->addDays(11)->toDateString()));
        $this->refuses(fn () => $runs->create($admin, now()->subDay()->toDateString(), 'USD', [$inv->id]), 'cannot be in the past');
        $this->refuses(fn () => $runs->create($admin, now()->addDay()->toDateString(), 'USD', []), 'at least one approved invoice');

        Livewire::actingAs($admin)->test(PaymentRuns::class)->assertSee('Approved and waiting for payment')->call('start')->assertSee('S-9')->set('pick.'.$inv->id, true)->call('create')->assertSee('Early-payment discount');
        $run = PaymentRun::sole();
        $this->assertSame([140000, 2800, 137200, 'draft'], [$run->total_cents, $run->discount_cents, $run->payCents(), $run->status]);
        // The invoice is taken: it cannot go into a second run.
        $this->assertCount(0, $runs->candidates('USD', '9999-12-31'));
        // Four eyes, then the bank file, then paid.
        $this->refuses(fn () => $runs->bankFile($run, $admin), 'Approve the run');
        $this->refuses(fn () => $runs->approve($run, $admin), 'someone other than the person who created it');
        $runs->approve($run, $buyer);
        $csv = $this->actingAs($admin)->get(route('payruns.file', $run))->assertOk()->getContent();
        $this->assertStringContainsString('AZ21NABZ00000000137010001944,USD,1372.00', $csv);
        $this->assertStringContainsString('S-9', $csv);
        $this->assertSame('paid', $runs->markPaid($run->fresh(), $admin)->status);
        $this->assertSame('paid', $inv->fresh()->status);
        $this->refuses(fn () => $runs->cancel($run->fresh(), $admin), 'paid run cannot be cancelled');

        Livewire::actingAs($win)->test(PaymentRuns::class)->assertForbidden();
        $this->refuses(fn () => $runs->create($win, now()->addDay()->toDateString(), 'USD', [$inv->id]), 'cannot work with payment runs');
    }

    public function test_people_order_contract_items_from_the_catalogue_without_a_buyer(): void
    {
        $contracts = app(ContractService::class);
        $catalogue = app(CatalogueService::class);
        $buyer = $this->buyer();
        $requester = $this->buyer();
        $sup = $this->supplierUser();
        Auth::setUser($buyer);
        $c = $contracts->save($buyer, ['supplier_id' => $sup->supplier_id, 'title' => 'Office supplies', 'ceiling' => '9000.00', 'starts_on' => now()->subDay()->toDateString(), 'ends_on' => now()->addYear()->toDateString()],
            [['name' => 'Printer paper A4', 'unit' => 'box', 'price' => '25.00'], ['name' => 'Toner black', 'unit' => 'pcs', 'price' => '80.00']]);
        $this->refuses(fn () => $catalogue->open($c, $buyer, true, null), 'Only an active contract');
        $c = $contracts->activate($c)->fresh()->load('items');
        // Nothing is listed until a buyer opens the contract.
        $this->assertCount(0, $catalogue->items());
        $catalogue->open($c, $buyer, true, 50000);
        $this->assertCount(2, $catalogue->items());
        $this->assertCount(1, $catalogue->items('toner'));
        [$paper, $toner] = $c->items->all();

        Auth::setUser($requester);
        $this->refuses(fn () => $catalogue->order($requester, [$toner->id => '10']), 'you can order up to $500.00 at a time');
        $this->refuses(fn () => $catalogue->order($requester, [$toner->id => '']), 'at least one item');
        Livewire::actingAs($requester)->test(Catalogue::class)->assertSee('Printer paper A4')->assertSee('$25.00')->set('qty.'.$paper->id, '4')->set('qty.'.$toner->id, '2')
            ->call('open', 'basket')->assertSee('$160.00')->assertSee('$260.00')->call('order')->assertHasNoErrors();
        $ro = $c->releases()->sole();
        $this->assertSame([26000, $requester->id, 'issued'], [$ro->total_cents, $ro->created_by, $ro->status]);
        $this->assertSame(26000, $c->fresh()->released_cents);
        // The owner of the contract hears about it, and the supplier accepts it like any release order.
        $this->assertSame(1, $buyer->notifications()->where('data', 'like', '%from the catalogue%')->count());
        Auth::setUser($sup);
        $contracts->moveRelease($ro, $sup, 'accepted');
        $this->assertSame(26000, PurchaseOrder::where('contract_release_id', $ro->id)->sole()->total_cents);

        // Closed again, or for a supplier, there is nothing to order.
        $catalogue->open($c, $buyer, false, null);
        $this->assertCount(0, $catalogue->items());
        Livewire::actingAs($sup)->test(Catalogue::class)->assertForbidden();
        $this->refuses(fn () => $catalogue->order($sup, [$paper->id => '1']), 'cannot order from the catalogue');
    }

    public function test_an_order_line_can_arrive_on_several_dates_each_delivered_due_or_late(): void
    {
        [$buyer, $win, $po] = $this->order();
        $schedules = app(ScheduleService::class);
        [$a, $b] = $po->items->all();
        $soon = now()->addDays(2)->toDateString();
        $later = now()->addDays(20)->toDateString();
        $this->refuses(fn () => $schedules->save($po, $buyer, [$a->id => [['due_on' => $soon, 'quantity' => '4']]]), 'add up to 4');
        $this->refuses(fn () => $schedules->save($po, $win, []), 'cannot change the delivery schedule');
        Livewire::actingAs($buyer)->test(OrderShow::class, ['number' => $po->number])->assertSee('Split into deliveries')->call('editSchedule')->call('addDelivery', $a->id)
            ->set("plan.{$a->id}.0", ['due_on' => $soon, 'quantity' => '4'])->set("plan.{$a->id}.1", ['due_on' => $later, 'quantity' => '6'])->set("plan.{$b->id}", [])
            ->call('saveSchedule')->assertHasNoErrors()->assertSee('2 deliveries');
        $this->assertSame($later, $po->fresh()->expected_at->toDateString());
        $this->assertSame(['due', 'due'], array_column($schedules->lines($po->fresh()), 'state'));

        // The supplier is reminded once about the date that is near.
        $this->assertSame(1, $schedules->remind());
        $this->assertSame(0, $schedules->remind());
        $this->assertSame(1, $win->notifications()->where('data', 'like', '%Delivery due on%')->count());

        // Five arrive: the first date is delivered, the second partly.
        app(ReceiptService::class)->record($po->fresh(), $buyer, [$a->id => '5']);
        $this->assertSame([['done', 4000], ['part', 1000]], array_map(fn ($l) => [$l['state'], $l['received']], $schedules->lines($po->fresh())));
        // Three weeks later the rest is late, and the buyer is told once.
        $this->travel(21)->days();
        $late = $schedules->lines($po->fresh())[1];
        $this->assertSame(['late', 1], [$late['state'], $late['days']]);
        $this->assertSame(1, $schedules->remind());
        $this->assertSame(1, $buyer->notifications()->where('data', 'like', '%is late%')->count());
        Livewire::actingAs($win)->test(OrderShow::class, ['number' => $po->number])->assertSee('Late')->assertDontSee('Change');
    }

    public function test_risk_counts_concentration_and_disputes_and_tells_the_administrators_once(): void
    {
        $this->currencies();
        [$buyer, $win, $po] = $this->order();
        $admin = $this->admin();
        Supplier::factory()->count(2)->create();
        $s = Supplier::find($win->supplier_id)->load('documents', 'scorecards', 'actions');
        $service = app(SupplierInsightService::class);
        $risk = $service->risk($s);
        $this->assertContains("100% of this year's spend goes to this supplier.", $risk['reasons']);
        (new \App\Models\Invoice)->forceFill(['number' => 'INV-T-D', 'supplier_ref' => 'D-1', 'purchase_order_id' => $po->id, 'supplier_id' => $s->id, 'submitted_by' => $win->id, 'status' => 'disputed', 'currency' => 'USD', 'total_cents' => 100, 'issued_on' => now()])->save();
        $s->update(['status' => 'active']);
        $risk = $service->risk($s->fresh()->load('documents', 'scorecards', 'actions'));
        $this->assertContains('1 invoice is in dispute.', $risk['reasons']);
        $this->assertSame('high', $risk['level']);
        $this->assertSame(1, $service->alertRisk());
        $this->assertSame(0, $service->alertRisk());
        $this->assertSame(1, $admin->notifications()->where('data', 'like', '%high-risk supplier%')->count());
    }

    public function test_the_audit_pack_holds_the_whole_story_of_a_request(): void
    {
        [$buyer, $win, $po, $rfq] = $this->order();
        $zipped = $this->actingAs($buyer)->get(route('rfqs.audit', $rfq))->assertOk()->assertHeader('Content-Type', 'application/zip')->getContent();
        $file = tempnam(sys_get_temp_dir(), 'pack');
        file_put_contents($file, $zipped);
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($file));
        $html = (string) $zip->getFromName('index.html');
        $zip->close();
        unlink($file);
        foreach (['Audit pack '.$rfq->number, '3. Suppliers invited', $win->supplier->name, $po->number, 'Reason for the award', '6. Everything that was done, in order', 'Order moved to Issued', $buyer->name] as $needle) {
            $this->assertStringContainsString(e($needle), $html, $needle);
        }
        // Both quotations with their totals, lowest first.
        $this->assertMatchesRegularExpression('~\$1,500\.00.*\$1,800\.00~s', $html);
        $this->assertSame(1, \App\Models\ActivityLog::where('action', 'Exported the audit pack')->count());

        // Not for a buyer who cannot see the request, and never for a supplier.
        $this->actingAs($this->buyer())->get(route('rfqs.audit', $rfq))->assertNotFound();
        $this->actingAs($win)->get(route('rfqs.audit', $rfq))->assertForbidden();
        // While bids are sealed the pack shows no prices.
        $sealed = $this->openRfq($buyer, [$win], ['sealed' => true]);
        $this->quote($sealed, $win, ['100', '200']);
        $page = \App\Support\AuditPack::page($sealed->fresh(), $buyer);
        $this->assertStringContainsString('The bids are still sealed', $page);
        $this->assertStringNotContainsString('1,400.00', $page);
    }

    public function test_a_rate_saved_twice_for_one_day_is_corrected(): void
    {
        $user = \App\Models\User::factory()->create(['role' => 'admin']);
        \App\Models\Currency::firstOrCreate(['code' => 'EUR'], ['name' => 'Euro', 'active' => true]);
        \App\Models\Currency::firstOrCreate(['code' => 'USD'], ['name' => 'US dollar', 'active' => true]);
        $rates = app(\App\Services\RateService::class);
        $rates->setBase($user, 'EUR');
        $rates->set($user, 'USD', '1.7', '2026-11-01');
        $rates->set($user, 'USD', '1.71', '2026-11-01');
        $this->assertSame(1, \App\Models\ExchangeRate::where('currency', 'USD')->count());
        $this->assertSame(1710000, $rates->rate('USD', '2026-11-02'));
    }

    public function test_search_finds_a_payment_run_for_the_buyer_side_only(): void
    {
        $admin = \App\Models\User::factory()->create(['role' => 'admin']);
        \App\Models\PaymentRun::create(['number' => 'PR-2026-0042', 'pay_on' => now()->addDay()->toDateString(), 'currency' => 'AZN', 'created_by' => $admin->id, 'total_cents' => 125000]);
        \Livewire\Livewire::actingAs($admin)->test(\App\Livewire\Search::class)->set('q', 'PR-2026-0042')->assertSee('Payment run PR-2026-0042');
        $supplier = \App\Models\User::factory()->create(['role' => 'supplier', 'supplier_id' => \App\Models\Supplier::factory()->create()->id]);
        \Livewire\Livewire::actingAs($supplier)->test(\App\Livewire\Search::class)->set('q', 'PR-2026-0042')->assertDontSee('Payment run PR-2026-0042');
    }
}
