<?php

namespace App\Livewire;

use App\Livewire\Concerns\Page;
use App\Livewire\Concerns\WithTable;
use App\Models\QualificationQuestion;
use App\Models\Supplier;
use App\Models\SupplierQualification;
use App\Services\QualificationService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Supplier applications waiting for review, and the qualification form itself. */
#[Layout('components.layouts.app')]
#[Title('Supplier registration')]
class SupplierRegistration extends Component
{
    use Page, WithTable;

    #[Url(except: 'apps')]
    public string $tab = 'apps';

    public ?int $sheetId = null;

    public string $note = '';

    public array $form = [];

    public ?int $questionId = null;

    public function mount(): void
    {
        $this->need('suppliers');
        abort_unless($this->me()->isSourcing(), 403, 'Your role is not allowed to do this.');
        $this->tab = $this->tab === 'form' ? 'form' : 'apps';
    }

    public function updatedTab(): void
    {
        $this->tab = $this->tab === 'form' ? 'form' : 'apps';
        $this->q = '';
        $this->status = '';
        $this->resetPage();
    }

    protected function sortable(): array
    {
        return ['submitted_at', 'score'];
    }

    private function query()
    {
        $like = "%{$this->q}%";

        return SupplierQualification::query()->where('status', '!=', 'draft')->with('supplier:id,name,city,status,email', 'reviewer:id,name')
            ->when($this->q !== '', fn ($q) => $q->whereHas('supplier', fn ($s) => $s->where('name', 'like', $like)->orWhere('email', 'like', $like)->orWhere('city', 'like', $like)))
            ->when(isset(SupplierQualification::STATUSES[$this->status]), fn ($q) => $q->where('status', $this->status))
            ->orderBy($this->sortCol('submitted_at'), $this->sort === '' ? 'desc' : $this->sortDir())->orderByDesc('id');
    }

    protected function exportData(): array
    {
        return ['supplier-applications', ['Supplier', 'City', 'Email', 'Sent', 'Score %', 'Status', 'Reviewed by', 'Reviewed on', 'Note'],
            $this->query()->get()->map(fn (SupplierQualification $q) => [$q->supplier->name, $q->supplier->city, $q->supplier->email, $q->submitted_at?->format('Y-m-d'), $q->score, $q->statusLabel(), $q->reviewer?->name, $q->reviewed_at?->format('Y-m-d'), $q->review_note])];
    }

    public function show(int $id): void
    {
        $this->sheetId = SupplierQualification::where('status', '!=', 'draft')->findOrFail($id)->id;
        $this->note = '';
        $this->open('sheet');
    }

    private function sheet(): SupplierQualification
    {
        return SupplierQualification::where('status', '!=', 'draft')->findOrFail((int) $this->sheetId);
    }

    public function mark(QualificationService $service, int $answerId, string $verdict): void
    {
        $this->attempt(fn () => $service->mark($this->sheet(), $this->me(), $answerId, $verdict === 'none' ? null : $verdict));
    }

    public function markNote(QualificationService $service, int $answerId, string $note): void
    {
        $this->attempt(function () use ($service, $answerId, $note) {
            $a = $this->sheet()->answers()->findOrFail($answerId);
            $service->mark($this->sheet(), $this->me(), $answerId, $a->verdict, $note);
        });
    }

    public function decide(QualificationService $service, string $to): void
    {
        $done = ['approved' => 'Approved. The supplier is qualified and told.', 'returned' => 'Returned. The supplier is told what to change.', 'rejected' => 'Rejected. The supplier is told.'][$to] ?? null;
        if ($this->attempt(fn () => $service->decide($this->sheet(), $this->me(), $to, $this->note), $done)) {
            $this->close();
        }
    }

    /* ---------- the form ---------- */

    public function question(?int $id = null): void
    {
        $this->need('suppliers', 'A');
        $q = $id ? QualificationQuestion::findOrFail($id) : null;
        $this->questionId = $q?->id;
        $this->form = ['section' => $q?->section ?? (QualificationQuestion::orderByDesc('position')->value('section') ?? 'General'), 'text' => $q?->text ?? '', 'help' => $q?->help ?? '', 'type' => $q?->type ?? 'text',
            'options' => implode("\n", (array) ($q?->options ?? [])), 'is_required' => $q ? $q->is_required : true, 'weight' => (string) ($q?->weight ?? 1)];
        $this->open('question');
    }

    public function saveQuestion(QualificationService $service): void
    {
        if ($this->attempt(fn () => $service->saveQuestion($this->me(), $this->form, $this->questionId ? QualificationQuestion::findOrFail($this->questionId) : null), 'Question saved.')) {
            $this->close();
        }
    }

    public function toggleQuestion(QualificationService $service, int $id): void
    {
        $this->attempt(fn () => $service->toggleQuestion($this->me(), QualificationQuestion::findOrFail($id)), 'Question updated.');
    }

    public function removeQuestion(QualificationService $service, int $id): void
    {
        $this->attempt(fn () => $service->deleteQuestion($this->me(), QualificationQuestion::findOrFail($id)), 'Question deleted. Answers already given are kept.');
    }

    public function moveQuestion(QualificationService $service, int $id, int $by): void
    {
        $this->attempt(fn () => $service->moveQuestion($this->me(), QualificationQuestion::findOrFail($id), $by));
    }

    public function usualQuestions(QualificationService $service): void
    {
        $this->attempt(fn () => $service->addUsualQuestions($this->me()), 'The usual questions are added. Change them to fit your company.');
    }

    public function setRequired(QualificationService $service, bool $on): void
    {
        $this->attempt(fn () => $service->setRequired($this->me(), $on), $on ? 'A new supplier now has to pass qualification before it is approved.' : 'Qualification is optional again.');
    }

    public function render(QualificationService $service)
    {
        $sheet = $this->modal === 'sheet' && $this->sheetId ? SupplierQualification::with('supplier', 'reviewer:id,name')->find($this->sheetId) : null;
        $waiting = SupplierQualification::where('status', 'submitted')->count();
        $all = SupplierQualification::where('status', '!=', 'draft')->count();

        return view('livewire.supplier-registration', [
            'rows' => $this->tab === 'apps' ? $this->query()->paginate($this->perPage()) : null,
            'questions' => $this->tab === 'form' ? QualificationQuestion::orderBy('position')->orderBy('id')->get() : collect(),
            'sheet' => $sheet, 'answers' => $sheet ? $service->answers($sheet)->groupBy('section') : collect(),
            'canReview' => $this->me()->allowed('suppliers', 'A'), 'required' => $service->required(), 'requiredSetting' => \App\Support\Setting::get(QualificationService::REQUIRED) === '1',
            'tabs' => ['apps' => ['Applications', $all], 'form' => ['Qualification form', QualificationQuestion::where('is_active', true)->count()]],
            'quick' => ['' => ['All', $all]] + collect(['submitted' => 'Waiting for review', 'returned' => 'Returned', 'approved' => 'Qualified', 'rejected' => 'Rejected'])->map(fn ($l, $k) => [$l, SupplierQualification::where('status', $k)->count()])->all(),
            'strip' => [
                ['l' => 'Waiting for review', 'v' => $waiting, 's' => $waiting ? 'open them to decide' : 'nothing to review', 'c' => $waiting ? 'warn' : ''],
                ['l' => 'Qualified suppliers', 'v' => SupplierQualification::where('status', 'approved')->count(), 's' => 'passed the form'],
                ['l' => 'Registered, form not sent', 'v' => Supplier::where('status', 'pending')->whereNotIn('id', SupplierQualification::where('status', '!=', 'draft')->select('supplier_id'))->count(), 's' => 'pending suppliers'],
                ['l' => 'Qualification', 'v' => $service->required() ? 'Required' : 'Optional', 's' => $service->required() ? 'before a supplier is approved' : 'a supplier can be approved without it'],
            ],
        ]);
    }
}
