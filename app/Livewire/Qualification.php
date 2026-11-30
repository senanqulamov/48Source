<?php

namespace App\Livewire;

use App\Livewire\Concerns\Page;
use App\Models\SupplierQualification;
use App\Services\QualificationService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

/** The qualification form a supplier fills in for the buyer. */
#[Layout('components.layouts.app')]
#[Title('Qualification')]
class Qualification extends Component
{
    use Page, WithFileUploads;

    /** answer id => typed value */
    public array $v = [];

    /** answer id => uploaded file */
    public array $files = [];

    public function mount(QualificationService $service): void
    {
        abort_unless($this->me()->role === 'supplier' && $this->me()->supplier_id, 403, 'Your role is not allowed to do this.');
        $this->v = $service->answers($service->sheet($this->me()->supplier))->where('type', '!=', 'file')->mapWithKeys(fn ($a) => [$a->id => (string) $a->value])->all();
    }

    private function sheet(): SupplierQualification
    {
        return app(QualificationService::class)->sheet($this->me()->supplier);
    }

    public function save(QualificationService $service, bool $send = false): void
    {
        $this->validate(['files.*' => 'nullable|file|mimes:'.config('procurement.document_mimes').'|max:'.config('procurement.document_max_kb')], ['files.*.mimes' => 'Upload a PDF, JPG or PNG file.', 'files.*.max' => 'The file is too large.']);
        $ok = $this->attempt(function () use ($service, $send) {
            $q = $service->save($this->sheet(), $this->me(), $this->v, $this->files);
            if ($send) {
                $service->submit($q, $this->me());
            }
        }, $send ? 'Sent for review. You are told as soon as it is decided.' : 'Saved. You can continue later.');
        if ($ok) {
            $this->files = [];
        }
    }

    public function render(QualificationService $service)
    {
        $q = $this->sheet();
        $answers = $service->answers($q);

        return view('livewire.qualification', ['q' => $q, 'sections' => $answers->groupBy('section'), 'editable' => $q->editable(), 'supplier' => $this->me()->supplier,
            'done' => $answers->filter->filled()->count(), 'total' => $answers->count()]);
    }
}
