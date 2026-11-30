<?php

namespace App\Livewire\Contracts;

use App\Livewire\Concerns\Page;
use App\Models\ActivityLog;
use App\Models\Contract;
use App\Models\ContractRelease;
use App\Services\ContractService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Contract')]
class Show extends Component
{
    use \App\Livewire\Concerns\WithApproval, \Livewire\WithFileUploads, Page;

    protected function approvalDoc(): \Illuminate\Database\Eloquent\Model
    {
        return $this->contract();
    }

    public string $number;

    #[\Livewire\Attributes\Url(except: 'prices')]
    public string $tab = 'prices';

    public array $qty = [];

    public string $neededBy = '';

    public string $note = '';

    public string $reason = '';

    public function mount(string $number): void
    {
        $this->number = $number;
        $this->contract();
    }

    protected function contract(): Contract
    {
        return Contract::visibleTo($this->me())->where('number', $this->number)->firstOrFail();
    }

    public function activate(ContractService $service): void
    {
        $this->need('contracts', 'E');
        abort_unless($this->me()->isSourcing(), 403);
        $this->attempt(fn () => $service->activate($this->contract()), 'Contract is active. The supplier was told.');
    }

    public function terminate(ContractService $service): void
    {
        $this->need('contracts', 'E');
        abort_unless($this->me()->isSourcing(), 403);
        if ($this->attempt(fn () => $service->terminate($this->contract(), $this->reason), 'Contract terminated.')) {
            $this->reset('reason');
            $this->modal = null;
        }
    }

    public function release(ContractService $service): void
    {
        $this->need('contracts', 'C');
        abort_unless($this->me()->isSourcing(), 403);
        $ro = null;
        if ($this->attempt(function () use ($service, &$ro) {
            $ro = $service->release($this->contract()->load('items'), $this->me(), $this->qty, $this->neededBy, $this->note);
        })) {
            $this->toast("Release order {$ro->number} sent to the supplier.");
            $this->reset('qty', 'neededBy', 'note');
            $this->modal = null;
            $this->tab = 'releases';
        }
    }

    public function move(ContractService $service, int $id, string $to): void
    {
        $this->need('contracts', 'E');
        $ro = ContractRelease::where('contract_id', $this->contract()->id)->findOrFail($id);
        $this->attempt(fn () => $service->moveRelease($ro, $this->me(), $to), "{$ro->number} updated.");
    }

    /** Document upload and amendment dialogs. */
    public array $d = [];

    public $file = null;

    public ?int $replaceId = null;

    public ?int $amendmentId = null;

    public function document(?int $replaces = null): void
    {
        $this->need('contracts', 'E');
        $old = $replaces ? $this->contract()->documents()->findOrFail($replaces) : null;
        $this->replaceId = $old?->id;
        $this->d = ['title' => $old?->title ?? '', 'kind' => $old?->kind ?? 'draft', 'note' => ''];
        $this->file = null;
        $this->open('document');
    }

    public function saveDocument(\App\Services\ContractDocumentService $docs): void
    {
        $this->need('contracts', 'E');
        $this->validate(['file' => 'required|file|mimes:'.\App\Services\ContractDocumentService::TYPES.'|max:'.config('procurement.document_max_kb')], ['file.required' => 'Choose the file to upload.', 'file.mimes' => 'Upload a PDF, Word, JPG or PNG file.', 'file.max' => 'The file is too large.']);
        $c = $this->contract();
        if ($this->attempt(fn () => $docs->upload($c, $this->me(), $this->file, $this->d, $this->replaceId ? $c->documents()->findOrFail($this->replaceId) : null), $this->replaceId ? 'New version uploaded.' : 'Document uploaded.')) {
            $this->file = null;
            $this->close();
        }
    }

    public function removeDocument(\App\Services\ContractDocumentService $docs, int $id): void
    {
        $this->need('contracts', 'E');
        $this->attempt(fn () => $docs->remove($this->contract()->documents()->findOrFail($id), $this->me()), 'Removed.');
    }

    public function amendment(?int $id = null): void
    {
        $this->need('contracts', 'E');
        $c = $this->contract();
        $a = $id ? $c->amendments()->where('status', 'draft')->findOrFail($id) : null;
        $this->amendmentId = $a?->id;
        $ch = $a?->changes ?? [];
        $this->d = ['reason' => $a?->reason ?? '', 'ends_on' => $ch['ends_on'] ?? $c->ends_on->format('Y-m-d'), 'ceiling' => array_key_exists('ceiling_cents', $ch) ? \App\Support\Money::input($ch['ceiling_cents']) : \App\Support\Money::input($c->ceiling_cents),
            'no_ceiling' => array_key_exists('ceiling_cents', $ch) && $ch['ceiling_cents'] === null, 'payment_terms' => $ch['payment_terms'] ?? (string) $c->payment_terms,
            'prices' => collect($ch['prices'] ?? [])->map(fn ($p) => \App\Support\Money::input((int) $p))->all()];
        $this->open('amendment');
    }

    public function saveAmendment(\App\Services\ContractDocumentService $docs, bool $apply = false): void
    {
        $this->need('contracts', 'E');
        $c = $this->contract();
        $ok = $this->attempt(function () use ($docs, $c, $apply) {
            $a = $docs->draftAmendment($c, $this->me(), $this->d, $this->amendmentId ? $c->amendments()->findOrFail($this->amendmentId) : null);
            if ($apply) {
                $docs->applyAmendment($a, $this->me());
            }
        }, $apply ? 'The amendment is in force. The supplier is told.' : 'Amendment saved as a draft.');
        if ($ok) {
            $this->tab = 'amendments';
            $this->close();
        }
    }

    public function applyAmendment(\App\Services\ContractDocumentService $docs, int $id): void
    {
        $this->need('contracts', 'E');
        $this->attempt(fn () => $docs->applyAmendment($this->contract()->amendments()->findOrFail($id), $this->me()), 'The amendment is in force. The supplier is told.');
    }

    public function cancelAmendment(\App\Services\ContractDocumentService $docs, int $id): void
    {
        $this->need('contracts', 'E');
        $this->attempt(fn () => $docs->cancelAmendment($this->contract()->amendments()->findOrFail($id), $this->me()), 'Amendment cancelled.');
    }

    public function render()
    {
        $c = $this->contract()->load('items', 'supplier', 'owner', 'releases.items', 'releases.creator');
        $sourcingUser = $this->me()->isSourcing();
        $documents = $c->documents()->with('uploader:id,name')->when(! $sourcingUser, fn ($q) => $q->whereIn('kind', \App\Models\ContractDocument::SHARED))->orderByDesc('is_current')->orderByDesc('version')->get();
        $amendments = $c->amendments()->with('creator:id,name')->when(! $sourcingUser, fn ($q) => $q->where('status', 'applied'))->orderByDesc('sequence')->get();
        $describe = app(\App\Services\ContractDocumentService::class);

        return view('livewire.contracts.show', ['c' => $c, 'sourcing' => $this->me()->isSourcing(),
            'documents' => $documents->groupBy('group_id'), 'docCount' => $documents->where('is_current', true)->count(), 'amendments' => $amendments,
            'amended' => $amendments->mapWithKeys(fn ($a) => [$a->id => $describe->describe($a, $c)])->all(),
            'logs' => $this->tab === 'history' ? ActivityLog::where('subject_type', 'contract')->where('subject_id', $c->id)->latest('created_at')->get() : collect()])->title($c->number);
    }
}
