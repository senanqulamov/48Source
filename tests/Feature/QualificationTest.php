<?php

namespace Tests\Feature;

use App\Exceptions\BusinessRule;
use App\Livewire\Qualification;
use App\Livewire\SupplierRegistration;
use App\Models\QualificationAnswer;
use App\Models\QualificationQuestion;
use App\Models\Supplier;
use App\Models\SupplierQualification;
use App\Models\User;
use App\Services\QualificationService;
use App\Services\SupplierLifecycleService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class QualificationTest extends TestCase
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

    private function service(): QualificationService
    {
        return app(QualificationService::class);
    }

    /** Three questions: a required document (weight 3), a required yes/no (weight 1) and an optional text (not scored). */
    private function form(User $admin): array
    {
        return [
            $this->service()->saveQuestion($admin, ['section' => 'Company', 'text' => 'State registration certificate', 'type' => 'file', 'weight' => 3]),
            $this->service()->saveQuestion($admin, ['section' => 'Quality', 'text' => 'Do you hold ISO 9001?', 'type' => 'yes_no', 'weight' => 1]),
            $this->service()->saveQuestion($admin, ['section' => 'Quality', 'text' => 'Anything else we should know?', 'type' => 'text', 'weight' => 0, 'is_required' => false]),
        ];
    }

    private function pendingSupplier(): User
    {
        return $this->supplierUser(['status' => 'pending']);
    }

    public function test_the_form_is_designed_by_buyers_with_the_approve_permission(): void
    {
        $admin = $this->admin();
        $this->refuses(fn () => $this->service()->saveQuestion($this->supplierUser(), ['text' => 'A question?']), 'cannot change the qualification form');
        $this->refuses(fn () => $this->service()->saveQuestion($admin, ['text' => 'Hm?']), '5 to 300');
        $this->refuses(fn () => $this->service()->saveQuestion($admin, ['text' => 'How do you deliver?', 'type' => 'choice', 'options' => 'Only one']), 'at least two choices');
        $this->refuses(fn () => $this->service()->saveQuestion($admin, ['text' => 'A weighted question?', 'weight' => 11]), '0 to 10');
        $q = $this->service()->saveQuestion($admin, ['text' => 'How do you deliver?', 'type' => 'choice', 'options' => "Own transport\nCarrier, Carrier"]);
        $this->assertSame(['Own transport', 'Carrier'], $q->options);

        QualificationQuestion::query()->delete();
        $this->assertSame(10, $this->service()->addUsualQuestions($admin));
        $this->refuses(fn () => $this->service()->addUsualQuestions($admin), 'already has questions');
        [$first, $second] = QualificationQuestion::orderBy('position')->get()->all();
        $this->service()->moveQuestion($admin, $second, -1);
        $this->assertSame($second->id, QualificationQuestion::orderBy('position')->value('id'));
    }

    public function test_a_supplier_fills_in_uploads_and_sends_the_form(): void
    {
        Storage::fake('files');
        $admin = $this->admin();
        [$doc, $iso, $extra] = $this->form($admin);
        $su = $this->pendingSupplier();
        $sheet = $this->service()->sheet($su->supplier);
        $rows = $sheet->answers()->get()->keyBy('qualification_question_id');
        $this->assertSame(3, $rows->count());

        $this->refuses(fn () => $this->service()->submit($sheet, $su), 'Still missing: State registration certificate; Do you hold ISO 9001?');
        $this->refuses(fn () => $this->service()->save($sheet, $su, [$rows[$iso->id]->id => 'maybe']), 'needs yes or no');
        $this->refuses(fn () => $this->service()->save($sheet, $su, [], [$rows[$doc->id]->id => UploadedFile::fake()->create('virus.exe', 10)]), 'PDF, JPG or PNG');
        $this->refuses(fn () => $this->service()->save($sheet, $this->supplierUser(), [$rows[$iso->id]->id => 'yes']), 'another company');

        $this->service()->save($sheet, $su, [$rows[$iso->id]->id => 'yes'], [$rows[$doc->id]->id => UploadedFile::fake()->create('certificate.pdf', 120, 'application/pdf')]);
        $file = $rows[$doc->id]->fresh();
        $this->assertSame('certificate.pdf', $file->original_name);
        Storage::disk('files')->assertExists($file->path);
        $sent = $this->service()->submit($sheet->fresh(), $su);
        $this->assertSame('submitted', $sent->status);
        $this->assertTrue($admin->notifications()->get()->contains(fn ($n) => str_contains(json_encode($n->data), 'sent the qualification form')));
        $this->refuses(fn () => $this->service()->save($sent, $su, [$rows[$iso->id]->id => 'no']), 'can no longer be changed');

        // Only the owning supplier and the buyer side can download the document.
        $this->actingAs($su)->get(route('qualification.file', $file->id))->assertOk();
        $this->actingAs($admin)->get(route('qualification.file', $file->id))->assertOk();
        $this->actingAs($this->supplierUser())->get(route('qualification.file', $file->id))->assertForbidden();
    }

    public function test_the_review_scores_approves_returns_and_rejects(): void
    {
        Storage::fake('files');
        $admin = $this->admin();
        [$doc, $iso] = $this->form($admin);
        $su = $this->pendingSupplier();
        $sheet = $this->service()->sheet($su->supplier);
        $rows = $sheet->answers()->get()->keyBy('qualification_question_id');
        $this->service()->save($sheet, $su, [$rows[$iso->id]->id => 'no'], [$rows[$doc->id]->id => UploadedFile::fake()->create('certificate.pdf', 120, 'application/pdf')]);
        $this->refuses(fn () => $this->service()->mark($sheet->fresh(), $admin, $rows[$doc->id]->id, 'ok'), 'waits for review');
        $sheet = $this->service()->submit($sheet->fresh(), $su);

        $this->refuses(fn () => $this->service()->mark($sheet, $su, $rows[$doc->id]->id, 'ok'), 'cannot review');
        $this->service()->mark($sheet, $admin, $rows[$doc->id]->id, 'ok');
        $this->service()->mark($sheet, $admin, $rows[$iso->id]->id, 'flag', 'Send the certificate');
        // 3 of 4 scored points are fine.
        $this->assertSame(75, $sheet->fresh()->score);

        $this->refuses(fn () => $this->service()->decide($sheet, $admin, 'returned', 'short'), 'at least 10 characters');
        $returned = $this->service()->decide($sheet, $admin, 'returned', 'Please add the ISO certificate');
        $this->assertSame(['returned', 'pending'], [$returned->status, $su->supplier->fresh()->status]);
        $this->assertTrue($su->notifications()->get()->contains(fn ($n) => str_contains(json_encode($n->data), 'was returned')));

        // The supplier changes the answer; the reviewer's mark on it is cleared, the other mark stays.
        $this->service()->save($returned, $su, [$rows[$iso->id]->id => 'yes']);
        $this->assertNull($rows[$iso->id]->fresh()->verdict);
        $this->assertSame('ok', $rows[$doc->id]->fresh()->verdict);
        $again = $this->service()->submit($returned->fresh(), $su);
        $this->service()->mark($again, $admin, $rows[$iso->id]->id, 'ok');
        $approved = $this->service()->decide($again->fresh(), $admin, 'approved');
        $this->assertSame(['approved', 100, 'active'], [$approved->status, $approved->score, $su->supplier->fresh()->status]);
        $this->refuses(fn () => $this->service()->decide($approved, $admin, 'rejected', 'Changed my mind about it'), 'waits for review');

        $other = $this->pendingSupplier();
        $s2 = $this->service()->sheet($other->supplier);
        $r2 = $s2->answers()->get()->keyBy('qualification_question_id');
        $this->service()->save($s2, $other, [$r2[$iso->id]->id => 'no'], [$r2[$doc->id]->id => UploadedFile::fake()->create('c.pdf', 10, 'application/pdf')]);
        $this->service()->decide($this->service()->submit($s2->fresh(), $other), $admin, 'rejected', 'The company is not registered');
        $this->assertSame('blocked', $other->supplier->fresh()->status);
    }

    public function test_a_required_qualification_is_the_only_way_to_approve_a_new_supplier(): void
    {
        $admin = $this->admin();
        $su = $this->pendingSupplier();
        $life = app(SupplierLifecycleService::class);

        // Switched on without a form it does nothing: there is nothing to pass.
        $this->service()->setRequired($admin, true);
        $this->assertFalse($this->service()->required());
        [, $iso] = $this->form($admin);
        QualificationQuestion::where('type', 'file')->delete();
        $this->assertTrue($this->service()->required());
        $this->refuses(fn () => $life->change($su->supplier, 'active', $admin), 'has not passed qualification');

        $sheet = $this->service()->sheet($su->supplier);
        $this->service()->save($sheet, $su, [$sheet->answers()->where('qualification_question_id', $iso->id)->value('id') => 'yes']);
        $this->service()->decide($this->service()->submit($sheet->fresh(), $su), $admin, 'approved');
        $this->assertSame('active', $su->supplier->fresh()->status);

        $this->service()->setRequired($admin, false);
        $free = $this->pendingSupplier();
        $this->assertSame('active', $life->change($free->supplier, 'active', $admin)->status);
    }

    public function test_the_pages_work_for_the_supplier_and_the_reviewer(): void
    {
        Storage::fake('files');
        $admin = $this->admin();
        $su = $this->pendingSupplier();
        Livewire::actingAs($su)->test(Qualification::class)->assertSee('Nothing to fill in');
        Livewire::actingAs($admin)->test(SupplierRegistration::class)->assertSee('No applications yet')->set('tab', 'form')->assertSee('The form is empty')
            ->call('question')->set('form.text', 'Do you hold ISO 9001?')->set('form.type', 'yes_no')->set('form.section', 'Quality')->call('saveQuestion')->assertSet('modal', null)->assertSee('Do you hold ISO 9001?')
            ->call('question')->set('form.text', 'State registration certificate')->set('form.type', 'file')->call('saveQuestion')->assertSet('modal', null);
        $iso = QualificationQuestion::where('type', 'yes_no')->sole();
        $doc = QualificationQuestion::where('type', 'file')->sole();

        $page = Livewire::actingAs($su)->test(Qualification::class)->assertSee('Do you hold ISO 9001?')->assertSee('Send for review');
        $sheet = SupplierQualification::sole();
        $a = $sheet->answers()->where('qualification_question_id', $iso->id)->sole();
        $f = $sheet->answers()->where('qualification_question_id', $doc->id)->sole();
        $page->call('save', true)->assertDispatched('toast');
        $this->assertSame('draft', $sheet->fresh()->status);
        $page->set("v.{$a->id}", 'yes')->set("files.{$f->id}", UploadedFile::fake()->create('cert.pdf', 50, 'application/pdf'))->call('save', true);
        $this->assertSame('submitted', $sheet->fresh()->status);
        Livewire::actingAs($su)->test(Qualification::class)->assertSee('cert.pdf')->assertDontSee('Send for review');

        $review = Livewire::actingAs($admin)->test(SupplierRegistration::class)->assertSee($su->supplier->name)->call('show', $sheet->id)->assertSet('modal', 'sheet')->assertSee('cert.pdf');
        $review->call('mark', $a->id, 'flag')->call('markNote', $a->id, 'Send the certificate too');
        $this->assertSame(['flag', 'Send the certificate too'], [$a->fresh()->verdict, $a->fresh()->reviewer_note]);
        $review->call('decide', 'returned')->assertSet('modal', 'sheet')->set('note', 'Please send the ISO certificate')->call('decide', 'returned')->assertSet('modal', null);
        Livewire::actingAs($su)->test(Qualification::class)->assertSee('Returned for changes')->assertSee('Send the certificate too')->call('save', true);
        Livewire::actingAs($admin)->test(SupplierRegistration::class)->call('show', $sheet->id)->call('decide', 'approved')->assertSet('modal', null)->call('export')->assertFileDownloaded();
        $this->assertSame(['approved', 'active'], [$sheet->fresh()->status, $su->supplier->fresh()->status]);

        $buyer = $this->buyer();
        $this->actingAs($buyer)->get(route('supreg.index'))->assertOk();
        Livewire::actingAs($buyer)->test(SupplierRegistration::class)->set('tab', 'form')->assertDontSee('Add question')->call('question')->assertForbidden();
        $this->actingAs($su)->get(route('supreg.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('qualification.form'))->assertForbidden();
        $this->assertSame(2, QualificationAnswer::count());
        $this->assertInstanceOf(Supplier::class, $su->supplier);
    }
}
