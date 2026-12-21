<?php

namespace App\Livewire;

use App\Livewire\Concerns\Page;
use App\Livewire\Concerns\WithTable;
use App\Models\Company;
use App\Models\Site;
use App\Services\CompanyService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Companies & sites')]
class Companies extends Component
{
    use Page, WithTable;

    #[Url(except: 'companies')]
    public string $tab = 'companies';

    public array $form = [];

    public ?int $editId = null;

    public function mount(): void
    {
        $this->need('system');
        abort_unless($this->me()->isAdmin(), 403, 'Your role is not allowed to do this.');
        $this->tab = $this->tab === 'sites' ? 'sites' : 'companies';
    }

    public function updatedTab(): void
    {
        $this->tab = $this->tab === 'sites' ? 'sites' : 'companies';
        $this->q = '';
        $this->status = '';
        $this->f = [];
        $this->hide = [];
        $this->sort = '';
        $this->resetPage();
    }

    protected function sortable(): array
    {
        return ['code', 'name', 'type'];
    }

    public function company(?int $id = null): void
    {
        $this->need('system', 'E');
        $c = $id ? Company::findOrFail($id) : null;
        $this->editId = $c?->id;
        $this->form = ['code' => $c?->code ?? '', 'name' => $c?->name ?? '', 'tax_number' => $c?->tax_number ?? '', 'address' => $c?->address ?? '', 'city' => $c?->city ?? '', 'currency' => $c?->currency ?? 'USD', 'vat_payer' => $c ? $c->vat_payer : true];
        $this->open('company');
    }

    public function saveCompany(CompanyService $service): void
    {
        if ($this->attempt(fn () => $service->saveCompany($this->me(), $this->form, $this->editId ? Company::findOrFail($this->editId) : null), 'Company saved.')) {
            $this->close();
        }
    }

    public function defaultCompany(CompanyService $service, int $id): void
    {
        $this->attempt(fn () => $service->makeDefault($this->me(), Company::findOrFail($id)), 'New documents start with this company.');
    }

    public function toggleCompany(CompanyService $service, int $id): void
    {
        $this->attempt(function () use ($service, $id) {
            $c = $service->toggleCompany($this->me(), Company::findOrFail($id));
            $this->toast($c->is_active ? "{$c->name} is switched on." : "{$c->name} is switched off. It stays on existing documents.");
        });
    }

    public function removeCompany(CompanyService $service, int $id): void
    {
        $this->attempt(fn () => $service->deleteCompany($this->me(), Company::findOrFail($id)), 'Deleted.');
    }

    /** Buyers ticked in the "Who may use this company" dialog. */
    public array $members = [];

    public function people(int $id): void
    {
        $this->need('system', 'E');
        $c = Company::findOrFail($id);
        $this->editId = $c->id;
        $this->members = $c->users()->pluck('users.id')->map(fn ($i) => (string) $i)->all();
        $this->open('people');
    }

    public function savePeople(CompanyService $service): void
    {
        if ($this->attempt(fn () => $service->setUsers($this->me(), Company::findOrFail((int) $this->editId), $this->members), 'Saved. Buyers assigned to a company can choose only among their companies.')) {
            $this->close();
        }
    }

    public function site(?int $id = null, ?int $companyId = null): void
    {
        $this->need('system', 'E');
        $s = $id ? Site::findOrFail($id) : null;
        $this->editId = $s?->id;
        $this->form = ['company_id' => (string) ($s?->company_id ?? $companyId ?? Company::where('is_active', true)->orderByDesc('is_default')->value('id') ?? ''), 'code' => $s?->code ?? '', 'name' => $s?->name ?? '', 'type' => $s?->type ?? 'office',
            'address' => $s?->address ?? '', 'contact_name' => $s?->contact_name ?? '', 'contact_phone' => $s?->contact_phone ?? '', 'receiving_hours' => $s?->receiving_hours ?? '', 'keeper_id' => (string) $s?->keeper_id];
        $this->open('site');
    }

    public function saveSite(CompanyService $service): void
    {
        if ($this->attempt(fn () => $service->saveSite($this->me(), $this->form, $this->editId ? Site::findOrFail($this->editId) : null), 'Site saved.')) {
            $this->close();
        }
    }

    public function toggleSite(CompanyService $service, int $id): void
    {
        $this->attempt(function () use ($service, $id) {
            $s = $service->toggleSite($this->me(), Site::findOrFail($id));
            $this->toast($s->is_active ? "{$s->name} is switched on." : "{$s->name} is switched off. It stays on existing documents.");
        });
    }

    public function removeSite(CompanyService $service, int $id): void
    {
        $this->attempt(fn () => $service->deleteSite($this->me(), Site::findOrFail($id)), 'Deleted.');
    }

    private function siteQuery()
    {
        $like = "%{$this->q}%";

        return Site::query()->with('company:id,name,code')
            ->when($this->q !== '', fn ($q) => $q->where(fn ($w) => $w->where('code', 'like', $like)->orWhere('name', 'like', $like)->orWhere('address', 'like', $like)->orWhere('contact_name', 'like', $like)))
            ->when($this->status === 'on', fn ($q) => $q->where('is_active', true))->when($this->status === 'off', fn ($q) => $q->where('is_active', false))
            ->when($this->facet('type', array_keys(Site::TYPES)), fn ($q, $v) => $q->whereIn('type', $v))
            ->when($this->facet('company', Company::pluck('id')->map(fn ($i) => (string) $i)->all()), fn ($q, $v) => $q->whereIn('company_id', $v))
            ->orderBy($this->sortCol('code'), $this->sort === '' ? 'asc' : $this->sortDir())->orderBy('id');
    }

    protected function exportData(): array
    {
        return ['delivery-sites', ['Code', 'Site', 'Company', 'Type', 'Address', 'Contact', 'Phone', 'Receiving hours', 'Active'],
            $this->siteQuery()->get()->map(fn (Site $s) => [$s->code, $s->name, $s->company->name, Site::TYPES[$s->type], $s->address, $s->contact_name, $s->contact_phone, $s->receiving_hours, $s->is_active ? 'Yes' : 'No'])];
    }

    public function render(CompanyService $service)
    {
        $companies = Company::withCount('sites', 'users')->orderByDesc('is_default')->orderBy('name')->get();
        $rows = $this->tab === 'sites' ? $this->siteQuery()->paginate($this->perPage()) : null;

        return view('livewire.companies', [
            'companies' => $companies, 'rows' => $rows,
            'used' => $this->tab === 'sites' ? $service->usage('site_id', $rows->pluck('id')->all()) : $service->usage('company_id', $companies->pluck('id')->all()),
            'tabs' => ['companies' => ['Companies', $companies->count()], 'sites' => ['Delivery sites', Site::count()]],
            'quick' => ['' => ['All', Site::count()], 'on' => ['Active', Site::where('is_active', true)->count()], 'off' => ['Switched off', Site::where('is_active', false)->count()]],
            'facets' => ['type' => ['Type', Site::TYPES], 'company' => ['Company', $companies->mapWithKeys(fn ($c) => [(string) $c->id => $c->name])->all()]],
            'canEdit' => $this->me()->allowed('system', 'E'),
            'buyers' => $this->modal === 'people' ? \App\Models\User::where('role', 'buyer')->where('status', 'active')->orderBy('name')->get(['id', 'name', 'email']) : collect(),
            'strip' => [
                ['l' => 'Companies', 'v' => $companies->where('is_active', true)->count(), 's' => 'legal entities that buy'],
                ['l' => 'Delivery sites', 'v' => Site::where('is_active', true)->count(), 's' => 'active'],
                ['l' => 'Default company', 'v' => $companies->firstWhere('is_default', true)?->code ?? 'None', 's' => 'new documents start with it'],
                ['l' => 'Documents with a site', 'v' => array_sum($service->usage('site_id', Site::pluck('id')->all())), 's' => 'requisitions, requests and orders'],
            ],
        ]);
    }
}
