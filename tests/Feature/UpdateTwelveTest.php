<?php

namespace Tests\Feature;

use App\Exceptions\BusinessRule;
use App\Livewire\Companies;
use App\Livewire\ContractDocuments;
use App\Livewire\Contracts\Show;
use App\Models\Approval;
use App\Models\Company;
use App\Models\Contract;
use App\Models\ContractClause;
use App\Models\ContractSignature;
use App\Models\User;
use App\Services\ApprovalService;
use App\Services\CompanyService;
use App\Services\ContractDocumentService;
use App\Services\ContractService;
use App\Services\ContractTextService;
use App\Services\ReminderService;
use App\Services\RequisitionService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** Approval reminders, amendments through approval, buyers limited to companies, clause library, templates, confirmations. */
class UpdateTwelveTest extends TestCase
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

    /** @return array{0:User,1:User,2:Contract} a draft contract: ceiling 1,000.00, one item at 700.00 */
    private function draft(): array
    {
        $buyer = $this->buyer();
        $su = $this->supplierUser();
        $c = app(ContractService::class)->save($buyer, ['supplier_id' => $su->supplier_id, 'title' => 'Steel framework', 'ceiling' => '1000.00', 'payment_terms' => 'Net 30', 'starts_on' => now()->subDay()->toDateString(), 'ends_on' => now()->addMonths(6)->toDateString()],
            [['name' => 'Rebar 16 mm', 'unit' => 't', 'price' => '700.00']]);

        return [$buyer, $su, $c];
    }

    public function test_approvers_are_reminded_once_when_a_step_waits_too_long(): void
    {
        $admin = $this->admin();
        app(ApprovalService::class)->saveRule($admin, ['document' => 'contract', 'min' => '0', 'role' => 'admin', 'label' => 'Legal review']);
        [$buyer, , $c] = $this->draft();
        $step = app(ApprovalService::class)->request($c, $buyer)->first();
        $count = fn () => $admin->notifications()->where('data', 'like', '%has waited too long for Legal review%')->count();

        app(ReminderService::class)->run();
        $this->assertSame(0, $count());
        Approval::whereKey($step->id)->update(['updated_at' => now()->subDays(3)]);
        app(ReminderService::class)->run();
        app(ReminderService::class)->run();
        $this->assertSame(1, $count());
    }

    public function test_an_amendment_waits_for_approval_when_a_rule_asks_for_it(): void
    {
        [$buyer, , $c] = $this->draft();
        $c = app(ContractService::class)->activate($c)->fresh();
        $admin = $this->admin();
        $docs = app(ContractDocumentService::class);
        $approvals = app(ApprovalService::class);

        // Without a rule an amendment goes in force directly.
        $first = $docs->draftAmendment($c, $buyer, ['reason' => 'Longer project', 'ends_on' => now()->addMonths(8)->toDateString()]);
        $this->assertSame('applied', $docs->applyAmendment($first, $buyer)->status);

        $approvals->saveRule($admin, ['document' => 'contract_amendment', 'min' => '0', 'role' => 'admin', 'label' => 'Legal review']);
        $am = $docs->draftAmendment($c->fresh(), $buyer, ['reason' => 'More volume', 'ceiling' => '2500.00']);
        $this->refuses(fn () => $docs->applyAmendment($am, $buyer), 'needs approval before it is put in force');
        $step = $approvals->request($am, $buyer)->first();
        $this->assertSame(['contract_amendment', 250000], [$step->subject_type, $step->amount_cents]);
        $this->refuses(fn () => $docs->applyAmendment($am->fresh(), $buyer), 'approval');

        Livewire::actingAs($admin)->test(Show::class, ['number' => $c->number])->set('tab', 'amendments')->assertSee('Legal review')->call('decideAmendment', $am->id, true)->assertHasNoErrors();
        $this->assertSame('applied', $docs->applyAmendment($am->fresh(), $buyer)->status);
        $this->assertSame(250000, $c->fresh()->ceiling_cents);
    }

    public function test_a_buyer_assigned_to_companies_can_use_only_those(): void
    {
        $admin = $this->admin();
        $service = app(CompanyService::class);
        $a = $service->saveCompany($admin, ['name' => 'Aldermoor Holdings', 'currency' => 'AZN']);
        $b = $service->saveCompany($admin, ['name' => 'Aldermoor Logistics LLC', 'currency' => 'USD']);
        $buyer = $this->buyer();
        $other = $this->buyer();
        $lines = [['name' => 'Chair', 'quantity' => '4', 'unit' => 'pcs', 'est_price' => '50']];

        // Nobody is assigned: every buyer sees every company.
        $this->assertCount(2, $service->options($buyer));
        $this->refuses(fn () => $service->setUsers($buyer, $a, [$buyer->id]), 'administrator');
        $this->assertSame(1, $service->setUsers($admin, $b, [$buyer->id, $admin->id, 999999]));

        $this->assertSame([$b->id], $service->options($buyer)->pluck('id')->all());
        $this->assertEquals($b->id, $service->defaults($buyer)['company_id']);
        $this->assertCount(2, $service->options($other));
        $this->assertCount(2, $service->options($admin));
        $this->refuses(fn () => app(RequisitionService::class)->save($buyer, ['title' => 'Office chairs', 'company_id' => $a->id], $lines), 'You are not assigned to Aldermoor Holdings');
        $req = app(RequisitionService::class)->save($buyer, ['title' => 'Office chairs', 'company_id' => $b->id], $lines);
        $this->assertSame($b->id, $req->company_id);
        // A document that already carries a company keeps it when it is edited.
        $old = app(RequisitionService::class)->save($other, ['title' => 'Desks', 'company_id' => $a->id], $lines);
        $service->setUsers($admin, $b, [$buyer->id, $other->id]);
        $this->assertSame($a->id, app(RequisitionService::class)->save($other, ['title' => 'Desks and lamps', 'company_id' => $a->id], $lines, $old)->company_id);

        Livewire::actingAs($admin)->test(Companies::class)->assertSee('2 assigned')->call('people', $a->id)->assertSee('Who may use this company')->set('members', [(string) $buyer->id])->call('savePeople')->assertSet('modal', null);
        $this->assertSame(2, Company::find($a->id)->users()->count() + 1);
        $this->assertCount(2, $service->options($buyer));
    }

    public function test_clauses_build_templates_and_a_template_gives_a_draft_its_text(): void
    {
        [$buyer, $su, $c] = $this->draft();
        $texts = app(ContractTextService::class);

        $this->refuses(fn () => $texts->saveClause($su, ['title' => 'Payment', 'body' => 'Payment within thirty days.']), 'cannot change contract texts');
        $this->refuses(fn () => $texts->saveClause($buyer, ['title' => 'Pa', 'body' => 'Payment within thirty days.']), '3 to 160');
        $pay = $texts->saveClause($buyer, ['title' => 'Payment', 'category' => 'Payment', 'body' => 'The buyer pays {{supplier}} on terms {{payment_terms}} in {{currency}}, up to {{ceiling}}.']);
        $term = $texts->saveClause($buyer, ['title' => 'Term', 'body' => 'Contract {{number}} runs from {{start}} to {{end}}.']);
        $off = $texts->saveClause($buyer, ['title' => 'Old penalty', 'body' => 'A clause that is no longer used.']);
        $texts->toggleClause($buyer, $off);

        $this->refuses(fn () => $texts->saveTemplate($buyer, ['name' => 'Supply', 'clause_ids' => []]), 'at least one clause');
        $tpl = $texts->saveTemplate($buyer, ['name' => 'Supply agreement', 'clause_ids' => [$term->id, $pay->id, $off->id, 999]]);
        $this->assertSame([$term->id, $pay->id, $off->id], $tpl->clause_ids);
        $this->refuses(fn () => $texts->deleteClause($buyer, $pay), 'used in a template');

        $text = $texts->applyTemplate($c, $buyer, $tpl)->terms;
        $this->assertStringContainsString("1. Term\nContract {$c->number} runs from ".$c->starts_on->format('j M Y'), $text);
        $this->assertStringContainsString("2. Payment\nThe buyer pays {$su->supplier->name} on terms Net 30 in {$c->currency}, up to ", $text);
        $this->assertStringNotContainsString('Old penalty', $text);
        $this->assertStringNotContainsString('{{', $text);

        $active = app(ContractService::class)->activate($c->fresh())->fresh();
        $this->refuses(fn () => $texts->applyTemplate($active, $buyer, $tpl), 'only while the contract is a draft');

        Livewire::actingAs($buyer)->test(ContractDocuments::class)->set('tab', 'clauses')->assertSee('Old penalty')->call('clause')->set('d.title', 'Warranty')->set('d.body', 'Goods are under warranty for twelve months.')->call('saveClause')->assertSet('modal', null)
            ->set('tab', 'templates')->assertSee('Supply agreement')->call('tpl', $tpl->id)->assertSet('picked', [$term->id, $pay->id, $off->id])->call('moveClause', $pay->id, -1)->assertSet('picked', [$pay->id, $term->id, $off->id])->call('saveTpl')->assertSet('modal', null);
        $this->assertSame([$pay->id, $term->id, $off->id], $tpl->fresh()->clause_ids);
        $this->assertTrue(ContractClause::where('title', 'Warranty')->exists());
        Livewire::actingAs($su)->test(ContractDocuments::class)->assertForbidden();

        $this->assertSame(6, $texts->addUsual($buyer));
        $this->assertSame(0, $texts->addUsual($buyer));
        $this->assertStringNotContainsString('{{', $texts->compose($active, \App\Models\ContractTemplate::where('name', 'Supply agreement')->firstOrFail()));
    }

    public function test_both_sides_confirm_a_signed_copy_with_their_password(): void
    {
        Storage::fake('local');
        [$buyer, $su, $c] = $this->draft();
        $c = app(ContractService::class)->activate($c)->fresh();
        $docs = app(ContractDocumentService::class);
        $texts = app(ContractTextService::class);
        $buyer->forceFill(['password' => bcrypt('Correct-horse-1')])->save();
        $su->forceFill(['password' => bcrypt('Battery-staple-2')])->save();
        $pdf = fn (string $name) => UploadedFile::fake()->create($name, 40, 'application/pdf');
        $draft = $docs->upload($c, $buyer, $pdf('draft.pdf'), ['kind' => 'draft']);
        $signed = $docs->upload($c, $buyer, $pdf('signed.pdf'), ['kind' => 'signed', 'title' => 'Signed contract']);

        $this->refuses(fn () => $texts->confirm($draft, $buyer, 'Correct-horse-1'), 'Only a signed copy or an annex');
        $this->refuses(fn () => $texts->confirm($signed, $buyer, 'wrong'), 'password is not correct');
        $this->refuses(fn () => $texts->confirm($signed, $this->buyer(), 'x'), 'Only the owner of the contract and the supplier');
        $this->refuses(fn () => $texts->confirm($signed, $this->supplierUser(), 'x'), 'Only the owner of the contract and the supplier');

        $sig = $texts->confirm($signed, $buyer, 'Correct-horse-1', '10.0.0.7');
        $this->assertSame(['buyer', $buyer->name, '10.0.0.7', hash('sha256', Storage::disk('local')->get($signed->path))], [$sig->party, $sig->name, $sig->ip, $sig->file_hash]);
        $this->refuses(fn () => $texts->confirm($signed, $buyer, 'Correct-horse-1'), 'already confirmed');

        Livewire::actingAs($su)->test(Show::class, ['number' => $c->number])->set('tab', 'documents')->assertSee('Confirmed by the buyer')->assertDontSee('draft.pdf')
            ->call('sign', $signed->id)->assertSee('not a qualified electronic signature')->set('password', 'nope')->call('confirmSign')->assertSet('modal', 'sign')
            ->set('password', 'Battery-staple-2')->call('confirmSign')->assertSet('modal', null)->assertSee('Confirmed by the supplier');
        $this->assertSame(2, ContractSignature::where('contract_document_id', $signed->id)->count());

        // A new version is a new file: it has to be confirmed again.
        $v2 = $docs->upload($c, $buyer, $pdf('signed-2.pdf'), [], $signed);
        $this->refuses(fn () => $texts->confirm($signed->fresh(), $su, 'Battery-staple-2'), 'newer version');
        $this->assertSame(0, $v2->signatures()->count());
    }

    public function test_the_new_pages_have_no_english_text_left_in_other_languages(): void
    {
        $admin = $this->admin();
        $pages = [
            [\App\Livewire\Market\Stock::class, ['levels', 'moves', 'reorder', 'counts', 'whs', 'analysis']],
            [\App\Livewire\Approvals::class, ['inbox', 'sent', 'all', 'rules', 'standins', 'pace']],
            [Companies::class, ['companies', 'sites']],
            [\App\Livewire\Integrations::class, ['overview', 'keys', 'hooks', 'log']],
            [\App\Livewire\SupplierRegistration::class, ['apps', 'form']],
            [\App\Livewire\Services::class, ['acts', 'credit']],
            [ContractDocuments::class, ['files', 'renew', 'clauses', 'templates']],
        ];
        foreach ($pages as [$class, $tabs]) {
            foreach ($tabs as $tab) {
                $html = Livewire::actingAs($admin)->test($class)->set('tab', $tab)->html();
                foreach (['az', 'ru'] as $locale) {
                    $left = array_values(array_filter(\App\Support\Translator::untranslated($html, $locale), fn ($t) => ! preg_match('/^(Authorization: Bearer <key>|Excel \(\.xlsx\)|[^a-z]*)$/', $t) && ! str_contains($t, $admin->name)));
                    $this->assertSame([], $left, class_basename($class).' '.$tab.' '.$locale);
                }
            }
        }
    }
}
