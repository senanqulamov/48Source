<?php

namespace App\Livewire;

use App\Livewire\Concerns\Page;
use App\Livewire\Concerns\WithTable;
use App\Models\Contract;
use App\Models\ContractAmendment;
use App\Models\ContractDocument;
use App\Support\Money;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Every contract file in one list, and the contracts that end soon. */
#[Layout('components.layouts.app')]
#[Title('Contract documents')]
class ContractDocuments extends Component
{
    use Page, WithTable;

    #[Url(except: 'files')]
    public string $tab = 'files';

    public function mount(): void
    {
        $this->need('contracts');
        abort_unless($this->me()->isSourcing(), 403, 'Your role is not allowed to do this.');
        $this->tab = $this->tab === 'renew' ? 'renew' : 'files';
    }

    public function updatedTab(): void
    {
        $this->tab = $this->tab === 'renew' ? 'renew' : 'files';
        $this->q = '';
        $this->status = '';
        $this->f = [];
        $this->sort = '';
        $this->resetPage();
    }

    protected function sortable(): array
    {
        return ['title', 'created_at', 'ends_on', 'version'];
    }

    private function fileQuery()
    {
        $like = "%{$this->q}%";

        return ContractDocument::query()->whereHas('contract', fn ($c) => $c->visibleTo($this->me()))->with('contract.supplier:id,name', 'uploader:id,name')
            ->when($this->status !== 'all', fn ($q) => $q->where('is_current', true))
            ->when($this->q !== '', fn ($q) => $q->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('original_name', 'like', $like)->orWhereHas('contract', fn ($c) => $c->where('number', 'like', $like)->orWhere('title', 'like', $like))))
            ->when($this->facet('kind', array_keys(ContractDocument::KINDS)), fn ($q, $v) => $q->whereIn('kind', $v))
            ->orderBy(in_array($this->sort, ['title', 'created_at', 'version'], true) ? $this->sort : 'created_at', $this->sort === '' ? 'desc' : $this->sortDir())->orderByDesc('id');
    }

    private function renewQuery()
    {
        $like = "%{$this->q}%";

        return Contract::visibleTo($this->me())->where('status', 'active')->whereDate('ends_on', '<=', now()->addDays(90))->with('supplier:id,name', 'owner:id,name')
            ->when($this->q !== '', fn ($q) => $q->where(fn ($w) => $w->where('number', 'like', $like)->orWhere('title', 'like', $like)))
            ->orderBy('ends_on', $this->sort === 'ends_on' ? $this->sortDir() : 'asc')->orderBy('id');
    }

    protected function exportData(): array
    {
        if ($this->tab === 'renew') {
            return ['contracts-ending', ['Contract', 'Title', 'Supplier', 'Ends on', 'Days left', 'Ceiling', 'Released', 'Currency', 'Owner'],
                $this->renewQuery()->get()->map(fn (Contract $c) => [$c->number, $c->title, $c->supplier->name, $c->ends_on->format('Y-m-d'), (int) now()->startOfDay()->diffInDays($c->ends_on, false), Money::input($c->ceiling_cents), Money::input($c->released_cents), $c->currency, $c->owner->name])];
        }

        return ['contract-documents', ['Contract', 'Supplier', 'Document', 'Kind', 'Version', 'Current', 'File', 'Uploaded', 'By'],
            $this->fileQuery()->limit(5000)->get()->map(fn (ContractDocument $d) => [$d->contract->number, $d->contract->supplier->name, $d->title, ContractDocument::KINDS[$d->kind], $d->version, $d->is_current ? 'Yes' : 'No', $d->original_name, $d->created_at->format('Y-m-d'), $d->uploader?->name])];
    }

    public function render()
    {
        $me = $this->me();
        $visible = fn () => Contract::visibleTo($me);
        $active = $visible()->where('status', 'active')->count();
        $signed = $visible()->where('status', 'active')->whereHas('documents', fn ($d) => $d->where('kind', 'signed')->where('is_current', true))->count();
        $ending = $visible()->where('status', 'active')->whereDate('ends_on', '<=', now()->addDays(90))->count();
        $current = ContractDocument::whereHas('contract', fn ($c) => $c->visibleTo($me))->where('is_current', true)->count();
        $all = ContractDocument::whereHas('contract', fn ($c) => $c->visibleTo($me))->count();

        return view('livewire.contract-documents', [
            'rows' => $this->tab === 'renew' ? $this->renewQuery()->paginate($this->perPage()) : $this->fileQuery()->paginate($this->perPage()),
            'tabs' => ['files' => ['Documents', $current], 'renew' => ['Ending within 90 days', $ending]],
            'quick' => ['' => ['Current versions', $current], 'all' => ['Every version', $all]],
            'facets' => ['kind' => ['Kind', ContractDocument::KINDS]],
            'strip' => [
                ['l' => 'Contracts in force', 'v' => $active, 's' => 'active'],
                ['l' => 'Without a signed copy', 'v' => $active - $signed, 's' => 'upload the signed contract', 'c' => $active - $signed ? 'warn' : ''],
                ['l' => 'Ending within 90 days', 'v' => $ending, 's' => 'renew or run a new request', 'c' => $ending ? 'warn' : ''],
                ['l' => 'Amendments this year', 'v' => ContractAmendment::where('status', 'applied')->where('applied_at', '>=', now()->startOfYear())->whereHas('contract', fn ($c) => $c->visibleTo($me))->count(), 's' => 'in force'],
            ],
        ]);
    }
}
