<?php

namespace App\Livewire;

use App\Livewire\Concerns\Page;
use App\Livewire\Concerns\WithTable;
use App\Models\Contract;
use App\Models\ContractAmendment;
use App\Models\ContractClause;
use App\Models\ContractDocument;
use App\Models\ContractTemplate;
use App\Services\ContractTextService;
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
        $this->tab = in_array($this->tab, ['renew', 'clauses', 'templates'], true) ? $this->tab : 'files';
    }

    public function updatedTab(): void
    {
        $this->tab = in_array($this->tab, ['renew', 'clauses', 'templates'], true) ? $this->tab : 'files';
        $this->q = '';
        $this->status = '';
        $this->f = [];
        $this->sort = '';
        $this->resetPage();
    }

    /** Clause and template dialogs. */
    public array $d = [];

    public ?int $editId = null;

    /** Clause ids of the template being edited, in order. */
    public array $picked = [];

    public function usual(ContractTextService $texts): void
    {
        $this->attempt(fn () => $texts->addUsual($this->me()), 'The usual clauses and the Supply agreement template are added. Read and adjust them with your lawyer.');
    }

    public function clause(?int $id = null): void
    {
        $this->need('contracts', 'E');
        $c = $id ? ContractClause::findOrFail($id) : null;
        $this->editId = $c?->id;
        $this->d = ['title' => $c?->title ?? '', 'category' => $c?->category ?? 'General', 'body' => $c?->body ?? ''];
        $this->open('clause');
    }

    public function saveClause(ContractTextService $texts): void
    {
        if ($this->attempt(fn () => $texts->saveClause($this->me(), $this->d, $this->editId ? ContractClause::findOrFail($this->editId) : null), 'Clause saved.')) {
            $this->close();
        }
    }

    public function toggleClause(ContractTextService $texts, int $id): void
    {
        $this->attempt(fn () => $texts->toggleClause($this->me(), ContractClause::findOrFail($id)), 'Saved.');
    }

    public function deleteClause(ContractTextService $texts, int $id): void
    {
        $this->attempt(fn () => $texts->deleteClause($this->me(), ContractClause::findOrFail($id)), 'Clause deleted.');
    }

    public function tpl(?int $id = null): void
    {
        $this->need('contracts', 'E');
        $t = $id ? ContractTemplate::findOrFail($id) : null;
        $this->editId = $t?->id;
        $this->d = ['name' => $t?->name ?? '', 'description' => $t?->description ?? ''];
        $this->picked = array_map('intval', (array) ($t?->clause_ids ?? []));
        $this->open('tpl');
    }

    public function pickClause(int $id): void
    {
        $this->picked = in_array($id, $this->picked, true) ? array_values(array_diff($this->picked, [$id])) : [...$this->picked, $id];
    }

    public function moveClause(int $id, int $by): void
    {
        $i = array_search($id, $this->picked, true);
        $j = $i === false ? -1 : $i + $by;
        if ($i !== false && $j >= 0 && $j < count($this->picked)) {
            [$this->picked[$i], $this->picked[$j]] = [$this->picked[$j], $this->picked[$i]];
        }
    }

    public function saveTpl(ContractTextService $texts): void
    {
        if ($this->attempt(fn () => $texts->saveTemplate($this->me(), [...$this->d, 'clause_ids' => $this->picked], $this->editId ? ContractTemplate::findOrFail($this->editId) : null), 'Template saved.')) {
            $this->close();
        }
    }

    public function deleteTpl(ContractTextService $texts, int $id): void
    {
        $this->attempt(fn () => $texts->deleteTemplate($this->me(), ContractTemplate::findOrFail($id)), 'Template deleted.');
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
            'tabs' => ['files' => ['Documents', $current], 'renew' => ['Ending within 90 days', $ending], 'clauses' => ['Clause library', ContractClause::count()], 'templates' => ['Templates', ContractTemplate::count()]],
            'clauses' => in_array($this->tab, ['clauses', 'templates'], true) ? ContractClause::orderBy('category')->orderBy('title')->get() : collect(),
            'templates' => $this->tab === 'templates' ? ContractTemplate::orderBy('name')->get() : collect(),
            'placeholders' => ContractTextService::PLACEHOLDERS,
            'canEdit' => $me->allowed('contracts', 'E'),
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
