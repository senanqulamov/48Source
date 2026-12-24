<?php

namespace Tests\Feature;

use App\Exceptions\BusinessRule;
use App\Livewire\Companies;
use App\Livewire\Orders\Show as OrderShow;
use App\Livewire\Requisitions\Form as RequisitionForm;
use App\Models\Company;
use App\Models\Requisition;
use App\Models\Site;
use App\Services\AwardService;
use App\Services\CompanyService;
use App\Services\PurchaseOrderService;
use App\Services\RequisitionService;
use App\Services\RfqService;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;
use Tests\TestCase;

class CompanyTest extends TestCase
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

    private function service(): CompanyService
    {
        return app(CompanyService::class);
    }

    /** @return array{0:Company,1:Site,2:Company,3:Site} */
    private function structure(): array
    {
        $admin = $this->admin();
        $a = $this->service()->saveCompany($admin, ['name' => 'Aldermoor Holdings', 'tax_number' => '1401234561', 'address' => 'Nizami St 96', 'city' => 'Baku', 'currency' => 'azn']);
        $b = $this->service()->saveCompany($admin, ['name' => 'Aldermoor Logistics LLC', 'currency' => 'USD']);
        $s1 = $this->service()->saveSite($admin, ['company_id' => $a->id, 'name' => 'Head office', 'type' => 'office', 'address' => 'Nizami St 96, Baku', 'contact_name' => 'Leyla', 'contact_phone' => '+994 12 555 01 01']);
        $s2 = $this->service()->saveSite($admin, ['company_id' => $b->id, 'name' => 'Ganja depot', 'type' => 'depot', 'address' => 'Ataturk Ave 44, Ganja']);

        return [$a, $s1, $b, $s2];
    }

    public function test_companies_and_sites_get_codes_and_validate(): void
    {
        [$a, $s1, $b, $s2] = $this->structure();
        $admin = $this->admin();
        $this->assertSame(['CO-01', 'AZN', true], [$a->code, $a->currency, $a->is_default]);
        $this->assertSame(['CO-02', false], [$b->code, $b->is_default]);
        $this->assertSame(['ST-01', 'ST-02'], [$s1->code, $s2->code]);

        $this->refuses(fn () => $this->service()->saveCompany($admin, ['name' => 'Copy', 'tax_number' => '1401234561']), 'already has this tax number');
        $this->refuses(fn () => $this->service()->saveCompany($admin, ['name' => 'X']), 'legal name');
        $this->refuses(fn () => $this->service()->saveCompany($admin, ['name' => 'Good name', 'code' => 'CO-01']), 'already used');
        $this->refuses(fn () => $this->service()->saveSite($admin, ['company_id' => $a->id, 'name' => 'No address', 'address' => '']), 'delivery address');
        $this->refuses(fn () => $this->service()->saveSite($admin, ['company_id' => 0, 'name' => 'Nowhere', 'address' => 'Some street 1']), 'Choose the company');
        $this->refuses(fn () => $this->service()->saveCompany($this->buyer(), ['name' => 'Not allowed']), 'Only an administrator');

        $this->refuses(fn () => $this->service()->toggleCompany($admin, $a), 'another default');
        $this->service()->makeDefault($admin, $b);
        $this->assertFalse($a->fresh()->is_default);
        $this->assertFalse($this->service()->toggleCompany($admin, $a->fresh())->is_active);
    }

    public function test_a_site_must_belong_to_the_chosen_company_and_be_active(): void
    {
        [$a, $s1, $b, $s2] = $this->structure();
        $this->assertSame(['company_id' => $a->id, 'site_id' => $s1->id], $this->service()->pick(['company_id' => $a->id, 'site_id' => $s1->id]));
        $this->assertSame(['company_id' => $b->id, 'site_id' => $s2->id], $this->service()->pick(['site_id' => (string) $s2->id]));
        $this->assertSame(['company_id' => null, 'site_id' => null], $this->service()->pick([]));
        $this->refuses(fn () => $this->service()->pick(['company_id' => $a->id, 'site_id' => $s2->id]), 'does not belong');
        $this->service()->toggleSite($this->admin(), $s1);
        $this->refuses(fn () => $this->service()->pick(['company_id' => $a->id, 'site_id' => $s1->id]), 'active delivery site');
        // A site that is already on the document stays, even after it was switched off.
        $this->assertSame($s1->id, $this->service()->pick(['company_id' => $a->id, 'site_id' => $s1->id], $a->id, $s1->id)['site_id']);
    }

    public function test_company_and_site_travel_from_the_requisition_to_the_order_and_its_pdf(): void
    {
        [$a, $s1, $b, $s2] = $this->structure();
        $buyer = $this->buyer();
        $admin = $this->admin();
        $su = $this->supplierUser();

        $req = app(RequisitionService::class)->save($buyer, ['title' => 'Office chairs', 'company_id' => $a->id, 'site_id' => $s1->id], [['name' => 'Chair', 'quantity' => '4', 'unit' => 'pcs', 'est_price' => '50']]);
        $this->assertSame([$a->id, $s1->id], [$req->company_id, $req->site_id]);
        app(RequisitionService::class)->submit($req, $buyer);
        app(RequisitionService::class)->decide($req->fresh(), $admin, true);
        $rfq = app(RequisitionService::class)->convert($req->fresh(), $buyer);
        $this->assertSame([$a->id, $s1->id, 'Head office, Nizami St 96, Baku'], [$rfq->company_id, $rfq->site_id, $rfq->delivery_location]);

        Auth::setUser($buyer);
        $rfq = app(RfqService::class)->save($buyer, ['title' => $rfq->title, 'type' => 'invited', 'category_id' => null, 'currency' => 'USD', 'budget' => null, 'deadline_at' => now()->addDays(5)->format('Y-m-d H:i'), 'delivery_location' => '', 'required_by' => null,
            'scoring_preset' => 'balanced', 'sealed' => false, 'company_id' => $b->id, 'site_id' => $s2->id, 'items' => [['name' => 'Chair', 'quantity' => '4', 'unit' => 'pcs', 'target_price' => '50']], 'suppliers' => [$su->supplier_id]], $rfq);
        $this->assertSame([$b->id, $s2->id, 'Ganja depot, Ataturk Ave 44, Ganja'], [$rfq->company_id, $rfq->site_id, $rfq->delivery_location]);
        app(RfqService::class)->publish($rfq);
        $q = $this->quote($rfq->fresh()->load('items'), $su, ['45']);
        Auth::setUser($buyer);
        $po = app(AwardService::class)->award($this->closeRfq($rfq->fresh()), $q, $buyer);
        $this->assertSame([$b->id, $s2->id, 'Ganja depot, Ataturk Ave 44, Ganja'], [$po->company_id, $po->site_id, $po->delivery_location]);

        // The buyer moves the draft order to another site; the address follows.
        $this->refuses(fn () => $this->service()->setOrderSite($po, $this->buyer(), ['company_id' => $a->id, 'site_id' => $s1->id]), 'Only the buyer');
        Livewire::actingAs($buyer)->test(OrderShow::class, ['number' => $po->number])->set('tab', 'terms')->assertSee('Aldermoor Logistics LLC')->assertSee('Change delivery site')
            ->call('place')->assertSet('pl.site_id', (string) $s2->id)->set('pl.company_id', (string) $a->id)->assertSet('pl.site_id', '')->set('pl.site_id', (string) $s1->id)->call('savePlace')->assertSet('modal', null);
        $po->refresh();
        $this->assertSame([$a->id, $s1->id, 'Head office, Nizami St 96, Baku'], [$po->company_id, $po->site_id, $po->delivery_location]);

        $pdf = $this->actingAs($buyer)->get(route('orders.pdf', $po));
        $pdf->assertOk();
        app(PurchaseOrderService::class)->advance($po, $buyer);
        $this->refuses(fn () => $this->service()->setOrderSite($po->fresh(), $buyer, ['company_id' => $b->id, 'site_id' => $s2->id]), 'only while the order is a draft');
        // The supplier sees where to deliver, not the buyer's company structure page.
        Livewire::actingAs($su)->test(OrderShow::class, ['number' => $po->number])->set('tab', 'terms')->assertSee('Head office, Nizami St 96, Baku')->assertSee('Leyla')->assertDontSee('Change delivery site');

        // Rows in use cannot be deleted, only switched off.
        $this->refuses(fn () => $this->service()->deleteSite($admin, $s1), 'on documents');
        $this->refuses(fn () => $this->service()->deleteCompany($admin, $a), 'on documents');
    }

    public function test_forms_offer_the_default_company_and_work_without_any_company(): void
    {
        $buyer = $this->buyer();
        Livewire::actingAs($buyer)->test(RequisitionForm::class)->assertDontSee('Delivery site')->set('f.title', 'Paper')->set('items.0.name', 'A4 paper')->set('items.0.quantity', '10')->call('save');
        $this->assertNull(Requisition::sole()->company_id);

        [$a, $s1] = $this->structure();
        Livewire::actingAs($buyer)->test(RequisitionForm::class)->assertSee('Delivery site')->assertSet('f.company_id', (string) $a->id)->assertSet('f.site_id', (string) $s1->id)
            ->set('f.title', 'Toner')->set('items.0.name', 'Toner')->set('items.0.quantity', '2')->call('save');
        $this->assertSame($s1->id, Requisition::where('title', 'Toner')->sole()->site_id);
    }

    public function test_the_page_is_for_administrators_and_edits_both_lists(): void
    {
        $admin = $this->admin();
        $page = Livewire::actingAs($admin)->test(Companies::class)->assertSee('No companies yet');
        $page->call('company')->set('form.name', 'Aldermoor Holdings')->set('form.currency', 'AZN')->call('saveCompany')->assertSet('modal', null)->assertSee('Aldermoor Holdings');
        $co = Company::sole();
        $page->call('site', null, $co->id)->set('form.name', 'Head office')->call('saveSite')->assertSet('modal', 'site')->set('form.address', 'Nizami St 96, Baku')->call('saveSite')->assertSet('modal', null);
        $site = Site::sole();
        $page->set('tab', 'sites')->assertSee('Head office')->call('toggleSite', $site->id);
        $this->assertFalse($site->fresh()->is_active);
        $page->call('export')->assertFileDownloaded();
        $page->call('removeSite', $site->id);
        $this->assertSame(0, Site::count());
        $page->set('tab', 'companies')->call('removeCompany', $co->id);
        $this->assertSame(0, Company::count());

        $this->actingAs($admin)->get(route('companies.index', ['tab' => 'sites']))->assertOk();
        $this->actingAs($this->buyer())->get(route('companies.index'))->assertForbidden();
        $this->actingAs($this->supplierUser())->get(route('companies.index'))->assertForbidden();
    }
}
