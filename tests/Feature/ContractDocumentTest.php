<?php

namespace Tests\Feature;

use App\Exceptions\BusinessRule;
use App\Livewire\ContractDocuments;
use App\Livewire\Contracts\Show;
use App\Models\Contract;
use App\Models\ContractDocument;
use App\Models\User;
use App\Services\ContractDocumentService;
use App\Services\ContractService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ContractDocumentTest extends TestCase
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

    /** @return array{0:User,1:User,2:Contract} an active contract: ceiling 1,000.00, one item at 700.00 */
    private function contract(): array
    {
        $buyer = $this->buyer();
        $su = $this->supplierUser();
        $c = app(ContractService::class)->save($buyer, ['supplier_id' => $su->supplier_id, 'title' => 'Steel framework', 'ceiling' => '1000.00', 'starts_on' => now()->subDay()->toDateString(), 'ends_on' => now()->addMonths(6)->toDateString()],
            [['name' => 'Rebar 16 mm', 'unit' => 't', 'price' => '700.00']]);

        return [$buyer, $su, app(ContractService::class)->activate($c)->fresh()];
    }

    public function test_documents_are_kept_in_versions_and_drafts_stay_with_the_buyer(): void
    {
        Storage::fake('files');
        [$buyer, $su, $c] = $this->contract();
        $docs = app(ContractDocumentService::class);
        $pdf = fn (string $name) => UploadedFile::fake()->create($name, 40, 'application/pdf');

        $this->refuses(fn () => $docs->upload($c, $su, $pdf('a.pdf'), []), 'cannot change this contract');
        $this->refuses(fn () => $docs->upload($c, $buyer, UploadedFile::fake()->create('a.exe', 5), []), 'PDF, Word, JPG or PNG');
        $draft = $docs->upload($c, $buyer, $pdf('contract-draft.pdf'), ['kind' => 'draft']);
        $this->assertSame(['contract-draft', 1, true], [$draft->title, $draft->version, $draft->is_current]);
        $v2 = $docs->upload($c, $buyer, $pdf('contract-draft-2.pdf'), ['note' => 'Clause 4 changed'], $draft);
        $this->assertSame([2, $draft->id, true, false], [$v2->version, $v2->group_id, $v2->is_current, $draft->fresh()->is_current]);
        $signed = $docs->upload($c, $buyer, $pdf('signed.pdf'), ['kind' => 'signed', 'title' => 'Signed contract']);

        // The supplier sees the signed copy, not the drafts.
        $this->actingAs($su)->get(route('contracts.document', ['number' => $c->number, 'document' => $signed->id]))->assertOk();
        $this->actingAs($su)->get(route('contracts.document', ['number' => $c->number, 'document' => $v2->id]))->assertNotFound();
        $this->actingAs($this->supplierUser())->get(route('contracts.document', ['number' => $c->number, 'document' => $signed->id]))->assertNotFound();
        $this->actingAs($buyer)->get(route('contracts.document', ['number' => $c->number, 'document' => $v2->id]))->assertOk();

        // Removing the newest version makes the one before current again; a signed copy in force is kept.
        $docs->remove($v2, $buyer);
        $this->assertTrue($draft->fresh()->is_current);
        $this->refuses(fn () => $docs->remove($signed, $buyer), 'signed copy of a contract in force is kept');
        $this->assertSame(2, ContractDocument::count());
    }

    public function test_an_amendment_changes_the_contract_and_keeps_what_it_said_before(): void
    {
        [$buyer, $su, $c] = $this->contract();
        $docs = app(ContractDocumentService::class);
        $item = $c->items()->sole();
        $end = now()->addYear()->toDateString();

        $this->refuses(fn () => $docs->draftAmendment($c, $buyer, ['reason' => 'Extend the contract by six months']), 'Nothing changes');
        $this->refuses(fn () => $docs->draftAmendment($c, $buyer, ['reason' => 'short', 'ends_on' => $end]), 'at least 10 characters');
        $this->refuses(fn () => $docs->draftAmendment($c, $buyer, ['reason' => 'Extend the contract by six months', 'ends_on' => now()->subMonth()->toDateString()]), 'cannot be in the past');
        $c->update(['released_cents' => 60000]);
        $this->refuses(fn () => $docs->draftAmendment($c, $buyer, ['reason' => 'Lower the ceiling a lot', 'ceiling' => '500']), 'below what was already released');
        $this->refuses(fn () => $docs->draftAmendment($c, $su, ['reason' => 'Extend the contract by six months', 'ends_on' => $end]), 'cannot change this contract');

        $am = $docs->draftAmendment($c, $buyer, ['reason' => 'Extend by six months and raise the price', 'ends_on' => $end, 'ceiling' => '2500', 'prices' => [$item->id => '735.50']]);
        $this->assertSame([1, 'draft', ['ends_on' => $end, 'ceiling_cents' => 250000, 'prices' => [$item->id => 73550]]], [$am->sequence, $am->status, $am->changes]);
        $this->assertSame(70000, $item->fresh()->unit_price_cents);

        $applied = $docs->applyAmendment($am, $buyer);
        $c->refresh();
        $this->assertSame(['applied', 2, $end, 250000, 73550], [$applied->status, $c->version, $c->ends_on->format('Y-m-d'), $c->ceiling_cents, $item->fresh()->unit_price_cents]);
        $this->assertSame([100000, 70000], [$applied->before['ceiling_cents'], $applied->before['prices'][$item->id]]);
        $this->assertSame(['Ceiling', '$1,000.00', '$2,500.00'], $docs->describe($applied, $c)[1]);
        $this->assertTrue($su->notifications()->get()->contains(fn ($n) => str_contains(json_encode($n->data), 'was amended')));
        $this->refuses(fn () => $docs->applyAmendment($applied, $buyer), 'already decided');

        $second = $docs->draftAmendment($c, $buyer, ['reason' => 'Remove the ceiling altogether', 'no_ceiling' => true]);
        $this->assertSame(2, $second->sequence);
        $this->assertSame('cancelled', $docs->cancelAmendment($second, $buyer)->status);
        $this->assertSame(250000, $c->fresh()->ceiling_cents);
    }

    public function test_the_contract_page_and_the_documents_page_work(): void
    {
        Storage::fake('files');
        [$buyer, $su, $c] = $this->contract();
        $item = $c->items()->sole();

        $page = Livewire::actingAs($buyer)->test(Show::class, ['number' => $c->number])->set('tab', 'documents')->assertSee('No documents yet');
        $page->call('document')->set('file', UploadedFile::fake()->create('signed.pdf', 30, 'application/pdf'))->set('d.kind', 'signed')->set('d.title', 'Signed contract')->call('saveDocument')->assertSet('modal', null)->assertSee('Signed contract');
        $doc = ContractDocument::sole();
        $page->call('document', $doc->id)->set('file', UploadedFile::fake()->create('signed-v2.pdf', 30, 'application/pdf'))->call('saveDocument')->assertSee('signed-v2.pdf');
        $this->assertSame(2, ContractDocument::where('group_id', $doc->id)->count());

        $page->set('tab', 'amendments')->assertSee('No amendments')->call('amendment')->set('d.reason', 'Raise the price after the index change')->set("d.prices.{$item->id}", '720')->call('saveAmendment')->assertSet('modal', null)->assertSee('Amendment 1');
        $am = $c->amendments()->sole();
        $page->call('applyAmendment', $am->id)->assertSee('Version 2');
        $this->assertSame(72000, $item->fresh()->unit_price_cents);

        Livewire::actingAs($su)->test(Show::class, ['number' => $c->number])->set('tab', 'documents')->assertSee('Signed contract')->assertDontSee('Upload document')->set('tab', 'amendments')->assertSee('Amendment 1')->assertDontSee('Amend contract');
        Livewire::actingAs($buyer)->test(ContractDocuments::class)->assertSee('Signed contract')->assertSee($c->number)->set('status', 'all')->assertSee('signed.pdf')->call('export')->assertFileDownloaded();
        $c->update(['ends_on' => now()->addDays(20)]);
        Livewire::actingAs($buyer)->test(ContractDocuments::class)->set('tab', 'renew')->assertSee('Steel framework')->assertSee('20 days left');
        $this->actingAs($su)->get(route('cdocs.index'))->assertForbidden();
    }
}
