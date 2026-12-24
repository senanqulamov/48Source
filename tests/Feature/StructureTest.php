<?php

namespace Tests\Feature;

use App\Exceptions\BusinessRule;
use App\Livewire\Hcm\Structure;
use App\Models\Company;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Models\Requisition;
use App\Services\CompanyService;
use App\Services\PurchaseLine;
use App\Services\RequisitionService;
use App\Services\StructureService;
use App\Services\WorkforceService;
use App\Support\Translator;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;
use Tests\TestCase;

class StructureTest extends TestCase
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

    private function person(string $name, array $more = []): Employee
    {
        return Employee::create(['name' => $name, 'email' => strtolower(str_replace(' ', '.', $name)).'@example.test'] + $more);
    }

    public function test_a_holding_takes_the_companies_and_has_one_top(): void
    {
        $admin = $this->admin();
        Auth::setUser($admin);
        $companies = app(CompanyService::class);
        $svc = app(StructureService::class);
        $a = $companies->saveCompany($admin, ['name' => 'Aldermoor Works', 'currency' => 'AZN']);
        $b = $companies->saveCompany($admin, ['name' => 'Brindle Hotels', 'currency' => 'AZN']);
        $boss = $this->person('Greta Holm');

        $this->assertNull($svc->group());
        $group = $svc->saveGroup($admin, ['name' => 'Northgate Group', 'currency' => 'AZN', 'head_id' => $boss->id, 'take' => true], $companies);
        $this->assertTrue($group->is_group);
        $this->assertSame($boss->id, $group->head_id);
        $this->assertSame([$group->id, $group->id], [$a->fresh()->parent_id, $b->fresh()->parent_id]);

        // One top only; a company hangs under the holding and nowhere else; the holding has no parent.
        $this->refuses(fn () => $companies->saveCompany($admin, ['name' => 'Second Group', 'currency' => 'AZN', 'is_group' => true]), 'already a holding');
        $this->refuses(fn () => $companies->saveCompany($admin, ['name' => 'Aldermoor Works', 'currency' => 'AZN', 'parent_id' => $b->id], $a), 'part of the holding');
        $this->refuses(fn () => $companies->saveCompany($admin, ['name' => 'Aldermoor Works', 'currency' => 'AZN', 'head_id' => 999999], $a), 'head');
        $alone = $companies->saveCompany($admin, ['name' => 'Aldermoor Works', 'currency' => 'AZN', 'parent_id' => ''], $a);
        $this->assertNull($alone->parent_id);
        // The plain company form sends no structure fields and keeps them.
        $companies->saveCompany($admin, ['name' => 'Brindle Hotels and Resorts', 'currency' => 'AZN'], $b);
        $this->assertSame($group->id, $b->fresh()->parent_id);
        $renamed = $svc->saveGroup($admin, ['name' => 'Northgate Holding'], $companies);
        $this->assertSame([$group->id, 'Northgate Holding', $boss->id], [$renamed->id, $renamed->name, $renamed->head_id]);

        $tree = $svc->tree();
        $this->assertSame($group->id, $tree['group']->id);
        $this->assertSame(1, $tree['loose']);
        $this->refuses(fn () => $companies->deleteCompany($admin, $group->fresh()), 'Move the companies');
    }

    public function test_departments_belong_to_a_company_and_people_are_placed_in_them(): void
    {
        $admin = $this->admin();
        $buyer = $this->buyer();
        Auth::setUser($admin);
        $companies = app(CompanyService::class);
        $work = app(WorkforceService::class);
        $svc = app(StructureService::class);
        $a = $companies->saveCompany($admin, ['name' => 'Aldermoor Works', 'currency' => 'AZN']);
        $b = $companies->saveCompany($admin, ['name' => 'Brindle Hotels', 'currency' => 'AZN']);

        // The same name may exist once in each company.
        $fa = $work->saveDepartment($admin, ['name' => 'Finance', 'company_id' => $a->id]);
        $fb = $work->saveDepartment($admin, ['name' => 'Finance', 'company_id' => $b->id]);
        $this->refuses(fn () => $work->saveDepartment($admin, ['name' => 'Finance', 'company_id' => $a->id]), 'already exists');
        $this->assertSame([$a->id, $b->id], [$fa->company_id, $fb->company_id]);
        // A department inside another follows it, also when the outer one moves to another company.
        $pay = $work->saveDepartment($admin, ['name' => 'Payables', 'company_id' => $b->id, 'parent_id' => $fa->id]);
        $this->assertSame($a->id, $pay->company_id);
        $work->saveDepartment($admin, ['name' => 'Finance A', 'company_id' => $b->id], $fa);
        $this->assertSame($b->id, $pay->fresh()->company_id);
        $this->assertSame(['Finance A', 'Payables', 'Finance'], array_map(fn ($r) => $r[0]->name, $svc->departments(Department::where('company_id', $b->id)->orderByDesc('id')->get()->sortBy(fn ($d) => $d->parent_id ? 1 : ($d->name === 'Finance' ? 2 : 0))->values())));

        $pos = Position::create(['name' => 'Accountant']);
        $e = $this->person('Ines Varga', ['user_id' => $buyer->id]);
        $this->refuses(fn () => $svc->place($this->supplierUser(), $e, ['department_id' => $pay->id]), 'not allowed');
        $this->refuses(fn () => $svc->place($admin, $e, ['department_id' => 999999]), 'department');
        $svc->place($admin, $e, ['department_id' => $pay->id, 'position_id' => $pos->id]);
        $this->assertSame([$pay->id, 'Payables', 'Accountant'], [$e->fresh()->department_id, $e->fresh()->department, $e->fresh()->position]);
        $this->assertSame(['Payables', 'Accountant'], [$buyer->fresh()->department, $buyer->fresh()->position]);
        $this->assertSame(1, $svc->tree()['people'][$b->id]);
        $this->assertSame(['Ines Varga'], $svc->people($b->fresh(), null)->pluck('name')->all());
    }

    public function test_heads_of_the_company_and_the_holding_take_purchase_steps(): void
    {
        $admin = $this->admin();
        $buyer = $this->buyer();
        $chief = $this->buyer();
        $owner = $this->buyer();
        Auth::setUser($admin);
        $companies = app(CompanyService::class);
        $co = $companies->saveCompany($admin, ['name' => 'Aldermoor Works', 'currency' => 'AZN', 'head_id' => $this->person('Chief One', ['user_id' => $chief->id])->id]);
        app(StructureService::class)->saveGroup($admin, ['name' => 'Northgate Group', 'currency' => 'AZN', 'head_id' => $this->person('Owner One', ['user_id' => $owner->id])->id, 'take' => true], $companies);
        $line = new PurchaseLine;
        $line->saveRule($admin, ['step' => 'award', 'doer' => 'company_head']);
        $line->saveRule($admin, ['step' => 'payment', 'doer' => 'buyer', 'checker' => 'group_head']);

        Auth::setUser($buyer);
        $req = app(RequisitionService::class)->save($buyer, ['title' => 'Pumps', 'company_id' => $co->id], [['name' => 'Pump', 'quantity' => '2', 'unit' => 'pcs', 'est_price' => '90']]);
        $steps = collect((new PurchaseLine)->forDoc($req)['steps'])->keyBy('key');
        $this->assertSame([$chief->name, 'Head of the company'], [$steps['award']['doer']['label'], $steps['award']['doer']['sub']]);
        $this->assertSame($owner->name, $steps['payment']['checker']['label']);

        // Without a head the step says so and points at the structure.
        Company::whereKey($co->id)->update(['head_id' => null]);
        $none = collect((new PurchaseLine)->forDoc(Requisition::find($req->id))['steps'])->firstWhere('key', 'award')['doer'];
        $this->assertSame(['Head of the company', 'No head chosen', 'structure'], [$none['label'], $none['sub'], $none['open']]);
        $this->assertSame(route('hcm.structure'), PurchaseLine::link($none, $admin));
    }

    public function test_the_page_shows_and_edits_the_whole_tree(): void
    {
        $admin = $this->admin();
        $buyer = $this->buyer();
        Auth::setUser($admin);
        $companies = app(CompanyService::class);
        $co = $companies->saveCompany($admin, ['name' => 'Aldermoor Works', 'currency' => 'AZN']);
        $e = $this->person('Ines Varga', ['user_id' => $buyer->id]);

        $page = Livewire::actingAs($admin)->test(Structure::class)->assertOk()->assertSee('Set up the holding')->assertSee('Aldermoor Works')
            ->call('editGroup')->set('f.name', 'Northgate Group')->call('saveGroup')->assertSee('Northgate Group')->assertDontSee('Set up the holding')
            ->call('editCompany')->set('f.name', 'Brindle Hotels')->set('f.head_id', (string) $e->id)->call('saveCompany')->assertSee('Brindle Hotels')->assertSee('Head:');
        $b = Company::where('name', 'Brindle Hotels')->first();
        $this->assertSame([Company::where('is_group', true)->value('id'), $e->id], [$b->parent_id, $b->head_id]);

        $page->call('editSite')->set('f.name', 'Hotel store')->set('f.address', '4 Quay Street')->set('f.keeper_id', (string) $buyer->id)->call('saveSite')->assertSee('Hotel store')->assertSee('Keeper:')
            ->call('editDepartment')->set('f.name', 'Kitchen')->set('f.head_id', (string) $e->id)->call('saveDepartment')->assertSee('Kitchen');
        $dep = Department::where('name', 'Kitchen')->first();
        $this->assertSame([$b->id, $e->id], [$dep->company_id, $dep->head_id]);
        $this->assertSame($buyer->id, $b->sites()->first()->keeper_id);

        $page->call('pick', 'd:'.$dep->id)->assertSee('Nobody here yet')
            ->call('addPerson')->set('f.employee_id', (string) $e->id)->call('savePerson')->assertSee('Ines Varga')->assertSee('Head of department')
            ->call('editPerson', $e->id)->set('f.department_id', '')->call('savePerson')->assertSee('Nobody here yet')
            ->call('editDepartment', $dep->id)->call('removeDepartment')->assertDontSee('Kitchen');

        // The page belongs to Workforce: a buyer and a supplier have no such page.
        Livewire::actingAs($buyer)->test(Structure::class)->assertForbidden();
        $this->actingAs($this->supplierUser())->get(route('hcm.structure'))->assertForbidden();
        $this->actingAs($admin)->get(route('hcm.org'))->assertOk();
    }

    public function test_everything_in_the_document_flow_opens_something(): void
    {
        $admin = $this->admin();
        $buyer = $this->buyer();
        $s = $this->supplierUser();
        $e = $this->person('Buyer Person', ['user_id' => $buyer->id]);
        $rfq = $this->openRfq($buyer, [$s]);
        $quote = $this->quote($rfq, $s, [100, 200]);
        $rfq = $this->closeRfq($rfq);
        Auth::setUser($buyer);
        $po = app(\App\Services\AwardService::class)->award($rfq, $quote, $buyer, 'Best price');
        $po->update(['status' => 'issued', 'issued_at' => now()->subDay()]);

        // The person under a stage and the stage itself open a drawer first; the drawer has the button to the exact page.
        $html = $this->actingAs($admin)->get(route('rfqs.show', $rfq))->assertOk()->getContent();
        $this->assertStringContainsString("class=\"flow-wa\" x-on:click=\"\$dispatch('peek', { key: 'user:{$buyer->id}' })\"", $html);
        $this->assertStringContainsString("class=\"flow-rl flow-rb\" x-on:click=\"\$dispatch('peek', { key: 'money' })\"", $html);
        $peek = Livewire::actingAs($admin)->test(\App\Livewire\Line\Peek::class, ['type' => 'rfq', 'docId' => $rfq->id]);
        $peek->call('show', 'user:'.$buyer->id)->assertSee($buyer->name)->assertSee(route('hcm.show', $e->id), false);
        $peek->call('show', 'money')->assertSee(route('orders.show', $po), false);
        $peek->call('show', 'sup')->assertSee(route('suppliers.show', $po->supplier_id), false);
        $peek->call('show', 'user:999999')->assertSet('key', '')->call('show', 'drop table')->assertSet('key', '');

        $line = (new PurchaseLine)->forDoc($po->fresh());
        $person = collect($line['steps'])->firstWhere('key', 'order')['doer'];
        $this->assertSame(route('hcm.show', $e->id), PurchaseLine::link($person, $admin));
        // Somebody without Workforce gets a chat with the person; a person without a workforce record opens the account.
        $other = $this->buyer();
        $this->assertSame(route('messages.with', $buyer->id), PurchaseLine::link($person, $other));
        $e->delete();
        $this->assertSame(route('users.show', $buyer->id), PurchaseLine::link(['kind' => 'user', 'uid' => $other->id, 'ids' => [$other->id], 'label' => 'x', 'sub' => ''], $admin) === route('users.show', $other->id) ? route('users.show', $buyer->id) : '');
        $this->assertNull(PurchaseLine::link($person, $s));
        $this->actingAs($s)->get(route('quotes.form', ['number' => $rfq->number]))->assertOk()->assertDontSee('flow-wa');
    }
}
