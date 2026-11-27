<?php

namespace Tests\Feature;

use App\Exceptions\BusinessRule;
use App\Livewire\Finance;
use App\Livewire\Orders\Show as OrderShow;
use App\Livewire\Requisitions\Form as RequisitionForm;
use App\Models\Category;
use App\Models\CostCenter;
use App\Models\LedgerAccount;
use App\Models\Project;
use App\Models\PurchaseOrder;
use App\Models\Requisition;
use App\Models\TaxCode;
use App\Services\FinanceService;
use App\Services\InvoiceService;
use App\Services\PurchaseOrderService;
use App\Services\RequisitionService;
use App\Support\Setting;
use App\Support\Tax;
use Livewire\Livewire;
use Tests\TestCase;

class TaxAndAccountsTest extends TestCase
{
    private function finance(): FinanceService
    {
        return app(FinanceService::class);
    }

    /** An order raised by awarding a two-item request (10 pcs at 100, 2.5 t at 200). */
    private function awardedOrder(?callable $prepare = null): PurchaseOrder
    {
        $buyer = $this->buyer();
        $su = $this->supplierUser();
        $rfq = $this->openRfq($buyer, [$su]);
        if ($prepare) {
            $rfq->loadMissing('category');
            $prepare($rfq);
        }
        $q = $this->quote($rfq, $su, ['100', '200']);

        return app(\App\Services\AwardService::class)->award($this->closeRfq($rfq), $q, $buyer)->fresh()->load('items', 'buyer');
    }

    private function masters(): array
    {
        $admin = $this->admin();

        return [
            'cc' => CostCenter::create(['code' => 'CC-2100', 'name' => 'Tower construction', 'budget_cents' => 1000000]),
            'cc2' => CostCenter::create(['code' => 'CC-3200', 'name' => 'IT office']),
            'proj' => Project::create(['code' => 'PRJ-EGT', 'name' => 'Eastgate Tower']),
            'gl' => LedgerAccount::create(['code' => '7110', 'name' => 'Construction materials']),
            'v18' => TaxCode::where('code', 'V18')->firstOrFail(),
            'ex' => TaxCode::where('code', 'EX')->firstOrFail(),
            'rc' => TaxCode::where('code', 'RC18')->firstOrFail(),
            'admin' => $admin,
        ];
    }

    public function test_tax_is_whole_cent_arithmetic_rounded_half_up(): void
    {
        $this->assertSame(1800, Tax::of(10000, 1800));
        $this->assertSame(0, Tax::of(10000, 0));
        $this->assertSame(1, Tax::of(3, 1800));      // 0.54 -> 1
        $this->assertSame(0, Tax::of(2, 1800));      // 0.36 -> 0
        $this->assertSame(8, Tax::of(105, 750));     // 7.875 -> 8
        $this->assertSame(2548800, Tax::of(14160000, 1800));
        $this->assertSame('18%', Tax::percent(1800));
        $this->assertSame('7.5%', Tax::percent(750));
        $this->assertSame('0.05%', Tax::percent(5));
        $this->assertSame(750, Tax::parsePercent('7,5'));
        $this->assertSame(1800, Tax::parsePercent(' 18% '));
        $this->assertNull(Tax::parsePercent('101'));
        $this->assertNull(Tax::parsePercent('abc'));
        $this->assertNull(Tax::parsePercent('-5'));
    }

    public function test_the_migration_adds_the_usual_tax_codes_and_no_default(): void
    {
        $this->assertSame(['EX', 'RC18', 'V0', 'V18'], TaxCode::orderBy('code')->pluck('code')->all());
        $this->assertNull($this->finance()->defaultTax());
        $this->assertFalse($this->finance()->requiresCostCenter());
    }

    public function test_a_new_order_carries_no_tax_until_a_default_is_chosen(): void
    {
        $po = $this->awardedOrder();
        $this->assertSame(0, $po->tax_cents);
        $this->assertSame($po->total_cents, $po->payableCents());
        $this->assertTrue($po->items->every(fn ($i) => $i->tax_code_id === null && $i->tax_cents === 0));
    }

    public function test_a_new_order_takes_the_default_tax_and_the_category_account(): void
    {
        $m = $this->masters();
        $this->finance()->saveRules($m['admin'], 'V18', false);
        $po = $this->awardedOrder(function ($rfq) use ($m) {
            $rfq->update(['category_id' => Category::create(['name' => 'Steel', 'slug' => 'steel-t', 'ledger_account_id' => $m['gl']->id])->id]);
            $rfq->items()->first()->update(['cost_center_id' => $m['cc']->id, 'project_id' => $m['proj']->id]);
        });
        $po->load('items');
        $expected = $po->items->sum(fn ($i) => Tax::of($i->total_cents, 1800));
        $this->assertGreaterThan(0, $expected);
        $this->assertSame($expected, $po->tax_cents);
        $this->assertSame($po->total_cents + $expected, $po->payableCents());
        $first = $po->items->first();
        $this->assertSame('standard', $first->tax_kind);
        $this->assertSame(1800, $first->tax_rate_bp);
        $this->assertSame($m['cc']->id, $first->cost_center_id);
        $this->assertSame($m['proj']->id, $first->project_id);
        $this->assertSame($m['gl']->id, $first->ledger_account_id);
    }

    public function test_the_buyer_changes_tax_and_assignment_per_line_and_totals_follow(): void
    {
        $m = $this->masters();
        $this->finance()->saveRules($m['admin'], 'V18', false);
        $po = $this->awardedOrder();
        $buyer = $po->buyer;
        $lines = [];
        foreach ($po->items as $n => $i) {
            $lines[$i->id] = ['tax_code_id' => $n === 0 ? $m['ex']->id : $m['rc']->id, 'cost_center_id' => $m['cc']->id, 'project_id' => '', 'ledger_account_id' => $m['gl']->id];
        }
        $po = $this->finance()->assign($po, $buyer, $lines)->load('items');
        $reverse = $po->items->skip(1)->sum(fn ($i) => Tax::of($i->total_cents, 1800));
        $this->assertSame(0, $po->tax_cents, 'Exempt and reverse-charge lines add nothing to the amount payable.');
        $this->assertSame($reverse, $po->reverse_tax_cents);
        $this->assertSame($po->total_cents, $po->payableCents());
        $this->assertTrue($po->items->every(fn ($i) => $i->cost_center_id === $m['cc']->id && $i->ledger_account_id === $m['gl']->id));

        // Another buyer and the supplier cannot change it.
        $this->expectException(BusinessRule::class);
        $this->finance()->assign($po, $this->buyer(), $lines);
    }

    public function test_only_active_values_can_be_chosen(): void
    {
        $m = $this->masters();
        $po = $this->awardedOrder();
        $m['cc2']->update(['is_active' => false]);
        $id = $po->items->first()->id;
        try {
            $this->finance()->assign($po, $po->buyer, [$id => ['cost_center_id' => $m['cc2']->id]]);
            $this->fail('A switched-off cost centre was accepted.');
        } catch (BusinessRule $e) {
            $this->assertStringContainsString('active cost centre', $e->getMessage());
        }
        $this->expectException(BusinessRule::class);
        $this->finance()->assign($po, $po->buyer, [$id => ['tax_code_id' => 999999]]);
    }

    public function test_a_required_cost_centre_blocks_issuing_the_order_and_submitting_a_requisition(): void
    {
        $m = $this->masters();
        $this->finance()->saveRules($m['admin'], '', true);
        $po = $this->awardedOrder();
        $this->assertSame('draft', $po->status);
        try {
            app(PurchaseOrderService::class)->advance($po, $po->buyer);
            $this->fail('The order was issued without a cost centre.');
        } catch (BusinessRule $e) {
            $this->assertStringContainsString('cost centre', $e->getMessage());
        }
        $this->finance()->assign($po, $po->buyer, $po->items->mapWithKeys(fn ($i) => [$i->id => ['cost_center_id' => $m['cc']->id]])->all());
        $this->assertSame('issued', app(PurchaseOrderService::class)->advance($po->fresh(), $po->buyer)->status);

        $buyer = $this->buyer();
        $svc = app(RequisitionService::class);
        $req = $svc->save($buyer, ['title' => 'Helmets'], [['name' => 'Helmet', 'quantity' => '10', 'unit' => 'pcs', 'est_price' => '5']]);
        try {
            $svc->submit($req, $buyer);
            $this->fail('The requisition was submitted without a cost centre.');
        } catch (BusinessRule $e) {
            $this->assertStringContainsString('Helmet', $e->getMessage());
        }
        $req = $svc->save($buyer, ['title' => 'Helmets'], [['name' => 'Helmet', 'quantity' => '10', 'unit' => 'pcs', 'est_price' => '5', 'cost_center_id' => $m['cc']->id, 'project_id' => $m['proj']->id]], $req);
        $this->assertNotSame('draft', $svc->submit($req, $buyer)->status);
        $this->assertSame($m['cc']->id, $req->items()->first()->cost_center_id);
    }

    public function test_the_invoice_takes_tax_from_the_order_line_and_the_code_locks(): void
    {
        $m = $this->masters();
        $this->finance()->saveRules($m['admin'], 'V18', false);
        $po = $this->awardedOrder();
        $orders = app(PurchaseOrderService::class);
        $orders->advance($po, $po->buyer);
        $supplierUser = \App\Models\User::where('role', 'supplier')->where('supplier_id', $po->supplier_id)->firstOrFail();
        $orders->advance($po->fresh(), $supplierUser);
        $po = $po->fresh()->load('items');
        $lines = $po->items->mapWithKeys(fn ($i) => [$i->id => ['quantity' => \App\Support\Money::qtyInput($i->quantity_milli), 'price' => \App\Support\Money::input($i->unit_price_cents)]])->all();
        $inv = app(InvoiceService::class)->submit($po, $supplierUser, ['supplier_ref' => 'A-1', 'issued_on' => now()->toDateString()], $lines)->load('items');
        $this->assertSame($po->total_cents, $inv->total_cents, 'The invoice total stays net.');
        $this->assertSame($po->tax_cents, $inv->tax_cents);
        $this->assertSame($inv->total_cents + $inv->tax_cents, $inv->payableCents());
        $this->assertTrue($inv->items->every(fn ($l) => $l->tax_rate_bp === 1800 && $l->tax_code_id === $m['v18']->id));

        $this->assertTrue($this->finance()->taxLocked($po));
        $id = $po->items->first()->id;
        // The cost centre can still change; the tax code cannot.
        $this->finance()->assign($po, $po->buyer, [$id => ['tax_code_id' => $m['v18']->id, 'cost_center_id' => $m['cc']->id]]);
        $this->assertSame($m['cc']->id, $po->items()->find($id)->cost_center_id);
        $this->expectException(BusinessRule::class);
        $this->finance()->assign($po->fresh()->load('items'), $po->buyer, [$id => ['tax_code_id' => $m['ex']->id]]);
    }

    public function test_master_lists_validate_and_protect_rows_in_use(): void
    {
        $m = $this->masters();
        $f = $this->finance();
        $new = $f->save($m['admin'], 'tax', ['code' => 'v7', 'name' => 'VAT 7.5%', 'rate' => '7,5', 'kind' => 'standard']);
        $this->assertSame('V7', $new->code);
        $this->assertSame(750, $new->rate_bp);
        foreach ([['code' => 'V18', 'name' => 'Again', 'rate' => '18'], ['code' => '', 'name' => 'x', 'rate' => '1'], ['code' => 'A B', 'name' => 'x', 'rate' => '1'], ['code' => 'Z1', 'name' => 'x', 'rate' => '0'], ['code' => 'Z2', 'name' => 'x', 'rate' => '120']] as $bad) {
            try {
                $f->save($m['admin'], 'tax', $bad + ['kind' => 'standard']);
                $this->fail('Accepted: '.json_encode($bad));
            } catch (BusinessRule) {
                $this->assertTrue(true);
            }
        }
        $f->saveRules($m['admin'], 'V18', false);
        $po = $this->awardedOrder();
        // A code used on an order keeps its rate; it cannot be deleted; the default cannot be switched off.
        foreach ([fn () => $f->save($m['admin'], 'tax', ['code' => 'V18', 'name' => 'VAT', 'rate' => '20', 'kind' => 'standard'], $m['v18']->id), fn () => $f->delete($m['admin'], 'tax', $m['v18']->id), fn () => $f->toggle($m['admin'], 'tax', $m['v18']->id)] as $refused) {
            try {
                $refused();
                $this->fail('A protected change was accepted.');
            } catch (BusinessRule) {
                $this->assertTrue(true);
            }
        }
        $this->assertSame(1800, $m['v18']->fresh()->rate_bp);
        // The name of a used code may change; an unused row can be deleted.
        $f->save($m['admin'], 'tax', ['code' => 'V18', 'name' => 'VAT standard', 'rate' => '18', 'kind' => 'standard'], $m['v18']->id);
        $f->delete($m['admin'], 'tax', $new->id);
        $this->assertNull(TaxCode::find($new->id));
        // A buyer cannot change the lists.
        $this->expectException(BusinessRule::class);
        $f->save($this->buyer(), 'cc', ['code' => 'CC-9', 'name' => 'Nope']);
    }

    public function test_changing_a_tax_code_later_does_not_change_existing_orders(): void
    {
        $m = $this->masters();
        $f = $this->finance();
        $f->saveRules($m['admin'], 'V18', false);
        $po = $this->awardedOrder();
        $tax = $po->tax_cents;
        $f->saveRules($m['admin'], 'EX', false);
        $f->toggle($m['admin'], 'tax', $m['v18']->id);
        $this->assertSame($tax, $f->retotal($po->fresh())->tax_cents);
        $this->assertSame(1800, $po->items()->first()->tax_rate_bp);
    }

    public function test_the_finance_page_lists_edits_and_is_admin_only(): void
    {
        $m = $this->masters();
        $this->actingAs($this->buyer())->get(route('finance.index'))->assertForbidden();
        $this->actingAs($m['admin'])->get(route('finance.index'))->assertOk()->assertSee('Tax and account assignment')->assertSee('V18');

        $page = Livewire::actingAs($m['admin'])->test(Finance::class)
            ->assertSee('VAT 18% - standard')->assertSee('Reverse charge')
            ->set('q', 'exempt')->assertSeeHtml('data-c="code">EX</td>')->assertDontSeeHtml('data-c="code">V18</td>')
            ->set('tab', 'cc')->assertSet('q', '')->assertSee('Tower construction')->assertSee('IT office')
            ->call('add')->set('form.code', 'cc-5100')->set('form.name', 'Logistics')->set('form.budget', '2500.50')->call('save')
            ->assertSet('modal', null)->assertSee('CC-5100');
        $this->assertSame(250050, CostCenter::where('code', 'CC-5100')->value('budget_cents'));

        $page->call('toggle', $m['cc2']->id)->assertSee('Switched off');
        $this->assertFalse($m['cc2']->fresh()->is_active);
        $page->call('sortBy', 'name')->call('export', 'csv')->assertFileDownloaded();

        $page->set('defaultTax', 'V18')->set('requireCc', true)->call('saveRules');
        $this->assertSame('V18', Setting::get(FinanceService::DEFAULT_TAX));
        $this->assertTrue($this->finance()->requiresCostCenter());

        $cat = Category::create(['name' => 'Steelwork', 'slug' => 'steel-x']);
        $page->set('tab', 'cat')->assertSee('Steelwork')->call('setAccount', $cat->id, (string) $m['gl']->id);
        $this->assertSame($m['gl']->id, $cat->fresh()->ledger_account_id);
    }

    public function test_the_order_page_shows_net_tax_and_total_and_saves_the_assignment(): void
    {
        $m = $this->masters();
        $this->finance()->saveRules($m['admin'], 'V18', false);
        $po = $this->awardedOrder();
        $page = Livewire::actingAs($po->buyer)->test(OrderShow::class, ['number' => $po->number])
            ->assertSee('Net total')->assertSee('Total payable')->assertSee('Tax and accounts')
            ->call('openAssign')->assertSet('modal', 'assign')
            ->set('asAll.cost_center_id', (string) $m['cc']->id)->call('assignAll')->call('saveAssign')->assertSet('modal', null)
            ->assertSee('CC-2100');
        $this->assertSame(0, $po->items()->whereNull('cost_center_id')->count());

        // The supplier sees the tax, not the internal account assignment, and cannot open the form.
        app(PurchaseOrderService::class)->advance($po->fresh(), $po->buyer);
        $supplierUser = \App\Models\User::where('role', 'supplier')->where('supplier_id', $po->supplier_id)->firstOrFail();
        Livewire::actingAs($supplierUser)->test(OrderShow::class, ['number' => $po->number])
            ->assertSee('Total payable')->assertDontSee('CC-2100')->assertDontSee('Tax and accounts')
            ->call('openAssign')->assertForbidden();
    }

    public function test_the_requisition_form_carries_cost_centre_and_project_to_the_request(): void
    {
        $m = $this->masters();
        $buyer = $this->buyer();
        Livewire::actingAs($buyer)->test(RequisitionForm::class)
            ->assertSee('Cost centre')->assertSee('Project')
            ->set('f.title', 'Rebar')->set('items.0.name', 'Rebar 16 mm')->set('items.0.quantity', '5')->set('items.0.est_price', '100')
            ->set('items.0.cost_center_id', (string) $m['cc']->id)->set('items.0.project_id', (string) $m['proj']->id)
            ->call('addItem')->assertSet('items.1.cost_center_id', (string) $m['cc']->id)
            ->set('items.1.name', 'Wire')->set('items.1.quantity', '1')
            ->call('save');
        $req = Requisition::where('title', 'Rebar')->firstOrFail();
        $this->assertSame([$m['cc']->id, $m['cc']->id], $req->items->pluck('cost_center_id')->all());
        $req->update(['status' => 'approved']);
        $rfq = app(RequisitionService::class)->convert($req->fresh(), $buyer);
        $this->assertSame($m['proj']->id, $rfq->items()->first()->project_id);
        $this->assertSame($m['cc']->id, $rfq->items()->first()->cost_center_id);
    }
}
