<?php

namespace App\Livewire;

use App\Livewire\Concerns\Page;
use App\Livewire\Concerns\WithTable;
use App\Models\Category;
use App\Models\CostCenter;
use App\Models\LedgerAccount;
use App\Models\Project;
use App\Models\TaxCode;
use App\Models\User;
use App\Services\FinanceService;
use App\Support\Money;
use App\Support\Setting;
use App\Support\Tax;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Tax & accounts')]
class Finance extends Component
{
    use Page, WithTable;

    public const TABS = ['tax' => 'Tax codes', 'cc' => 'Cost centres', 'proj' => 'Projects', 'gl' => 'Ledger accounts', 'cat' => 'Categories'];

    #[Url(except: 'tax')]
    public string $tab = 'tax';

    /** The add / edit dialog. */
    public array $form = [];

    public ?int $editId = null;

    public string $defaultTax = '';

    public bool $requireCc = false;

    public function mount(FinanceService $finance): void
    {
        $this->need('system');
        $this->tab = isset(self::TABS[$this->tab]) ? $this->tab : 'tax';
        $this->defaultTax = (string) Setting::get(FinanceService::DEFAULT_TAX, '');
        $this->requireCc = $finance->requiresCostCenter();
    }

    /** Each tab is its own list: nothing typed or filtered on one tab carries over to the next. */
    public function updatedTab(): void
    {
        $this->tab = isset(self::TABS[$this->tab]) ? $this->tab : 'tax';
        $this->q = '';
        $this->status = '';
        $this->f = [];
        $this->hide = [];
        $this->sort = '';
        $this->dir = 'desc';
        $this->selected = [];
        $this->resetPage();
    }

    protected function sortable(): array
    {
        return ['code', 'name', 'rate_bp', 'budget_cents', 'ends_on', 'type'];
    }

    private function blank(): array
    {
        return ['code' => '', 'name' => '', 'rate' => '', 'kind' => 'standard', 'owner_id' => '', 'budget' => '', 'manager_id' => '', 'ends_on' => '', 'type' => 'expense'];
    }

    public function add(): void
    {
        $this->need('system', 'E');
        abort_unless(isset(FinanceService::LISTS[$this->tab]), 404);
        $this->editId = null;
        $this->form = $this->blank();
        $this->open('form');
    }

    public function edit(int $id): void
    {
        $this->need('system', 'E');
        [$class] = FinanceService::LISTS[$this->tab] ?? abort(404);
        $row = $class::findOrFail($id);
        $this->editId = $row->id;
        $this->form = array_merge($this->blank(), ['code' => $row->code, 'name' => $row->name], match ($this->tab) {
            'tax' => ['rate' => rtrim(Tax::percent($row->rate_bp), '%'), 'kind' => $row->kind],
            'cc' => ['owner_id' => (string) $row->owner_id, 'budget' => $row->budget_cents === null ? '' : Money::input($row->budget_cents)],
            'proj' => ['manager_id' => (string) $row->manager_id, 'ends_on' => $row->ends_on?->format('Y-m-d') ?? ''],
            default => ['type' => $row->type],
        });
        $this->open('form');
    }

    public function save(FinanceService $finance): void
    {
        $this->need('system', 'E');
        if ($this->attempt(fn () => $finance->save($this->me(), $this->tab, $this->form, $this->editId), 'Saved.')) {
            $this->close();
        }
    }

    public function toggle(FinanceService $finance, int $id): void
    {
        $this->need('system', 'E');
        $this->attempt(function () use ($finance, $id) {
            $row = $finance->toggle($this->me(), $this->tab, $id);
            $this->toast($row->is_active ? "{$row->code} is switched on." : "{$row->code} is switched off. It stays on existing documents.");
        });
    }

    public function remove(FinanceService $finance, int $id): void
    {
        $this->need('system', 'E');
        $this->attempt(fn () => $finance->delete($this->me(), $this->tab, $id), 'Deleted.');
    }

    public function saveRules(FinanceService $finance): void
    {
        $this->need('system', 'E');
        $this->attempt(fn () => $finance->saveRules($this->me(), $this->defaultTax, $this->requireCc), 'Rules saved. They apply to new orders.');
        $this->defaultTax = (string) Setting::get(FinanceService::DEFAULT_TAX, '');
        $this->requireCc = $finance->requiresCostCenter();
    }

    public function setAccount(FinanceService $finance, int $categoryId, string $accountId): void
    {
        $this->need('system', 'E');
        $this->attempt(fn () => $finance->categoryAccount($this->me(), $categoryId, $accountId), 'Saved.');
    }

    /** The current tab's rows, searched, filtered and sorted. */
    private function query()
    {
        $like = "%{$this->q}%";
        $base = match ($this->tab) {
            'tax' => TaxCode::query()->when($this->facet('kind', array_keys(TaxCode::KINDS)), fn ($q, $v) => $q->whereIn('kind', $v)),
            'cc' => CostCenter::query()->with('owner:id,name'),
            'proj' => Project::query()->with('manager:id,name'),
            'gl' => LedgerAccount::query()->when($this->facet('type', array_keys(LedgerAccount::TYPES)), fn ($q, $v) => $q->whereIn('type', $v)),
            default => Category::query()->with('parent:id,name', 'ledgerAccount:id,code,name')
                ->when($this->status === 'none', fn ($q) => $q->whereNull('ledger_account_id'))->when($this->status === 'set', fn ($q) => $q->whereNotNull('ledger_account_id')),
        };
        if ($this->tab === 'cat') {
            return $base->when($this->q !== '', fn ($q) => $q->where('name', 'like', $like))->orderBy($this->sort === 'name' ? 'name' : 'name', $this->sort === 'name' ? $this->sortDir() : 'asc');
        }

        return $base->when($this->q !== '', fn ($q) => $q->where(fn ($w) => $w->where('code', 'like', $like)->orWhere('name', 'like', $like)))
            ->when($this->status === 'on', fn ($q) => $q->where('is_active', true))->when($this->status === 'off', fn ($q) => $q->where('is_active', false))
            ->orderBy($this->sortCol('code'), $this->sort === '' ? 'asc' : $this->sortDir())->orderBy('id');
    }

    protected function exportData(): array
    {
        $rows = $this->query()->get();

        return match ($this->tab) {
            'tax' => ['tax-codes', ['Code', 'Name', 'Rate %', 'Applied', 'Active'], $rows->map(fn ($r) => [$r->code, $r->name, rtrim(Tax::percent($r->rate_bp), '%'), TaxCode::KINDS[$r->kind], $r->is_active ? 'Yes' : 'No'])],
            'cc' => ['cost-centres', ['Code', 'Name', 'Budget owner', 'Budget', 'Active'], $rows->map(fn ($r) => [$r->code, $r->name, $r->owner?->name, $r->budget_cents === null ? '' : Money::input($r->budget_cents), $r->is_active ? 'Yes' : 'No'])],
            'proj' => ['projects', ['Code', 'Name', 'Manager', 'Ends', 'Active'], $rows->map(fn ($r) => [$r->code, $r->name, $r->manager?->name, $r->ends_on?->format('Y-m-d'), $r->is_active ? 'Yes' : 'No'])],
            'gl' => ['ledger-accounts', ['Code', 'Name', 'Type', 'Active'], $rows->map(fn ($r) => [$r->code, $r->name, LedgerAccount::TYPES[$r->type], $r->is_active ? 'Yes' : 'No'])],
            default => ['category-accounts', ['Category', 'Group', 'Ledger account'], $rows->map(fn ($r) => [$r->name, $r->parent?->name, $r->ledgerAccount?->code])],
        };
    }

    public function render(FinanceService $finance)
    {
        $rows = $this->query()->paginate($this->perPage());
        $ids = $rows->pluck('id')->all();
        [$class] = FinanceService::LISTS[$this->tab] ?? [Category::class];
        $counts = $this->tab === 'cat'
            ? ['' => Category::count(), 'set' => Category::whereNotNull('ledger_account_id')->count(), 'none' => Category::whereNull('ledger_account_id')->count()]
            : ['' => $class::count(), 'on' => $class::where('is_active', true)->count(), 'off' => $class::where('is_active', false)->count()];
        $costCenters = CostCenter::where('is_active', true)->count();

        return view('livewire.finance', [
            'rows' => $rows, 'counts' => $counts, 'all' => $counts[''],
            'usage' => $this->tab === 'cat' ? [] : $finance->usage($this->tab, $ids),
            'committed' => $this->tab === 'cc' ? $finance->committedByCostCenter() : [],
            'people' => $this->modal === 'form' && in_array($this->tab, ['cc', 'proj'], true) ? app(\App\Services\PeoplePicker::class)->labels(app(\App\Services\PeoplePicker::class)->ofCompany()) : collect(),
            'accounts' => $this->tab === 'cat' ? LedgerAccount::where('is_active', true)->orderBy('code')->get(['id', 'code', 'name']) : collect(),
            'taxCodes' => TaxCode::where('is_active', true)->orderBy('code')->get(['id', 'code', 'name', 'rate_bp']),
            'tabs' => ['tax' => ['Tax codes', TaxCode::count()], 'cc' => ['Cost centres', CostCenter::count()], 'proj' => ['Projects', Project::count()], 'gl' => ['Ledger accounts', LedgerAccount::count()], 'cat' => ['Categories', Category::count()]],
            'strip' => [
                ['l' => 'Default tax code', 'v' => $this->defaultTax !== '' ? $this->defaultTax : 'None', 's' => $this->defaultTax !== '' ? 'applied to new order lines' : 'new orders carry no tax'],
                ['l' => 'Cost centres', 'v' => $costCenters, 's' => $this->requireCc ? 'required on every line' : 'optional on lines'],
                ['l' => 'Requisition lines without a cost centre', 'v' => $finance->requisitionLinesWithoutCostCenter(), 's' => 'on drafts and requests in approval', 'c' => $this->requireCc ? 'warn' : ''],
                ['l' => 'Categories without an account', 'v' => Category::whereNull('ledger_account_id')->count(), 's' => 'no account is proposed'],
            ],
            'canEdit' => $this->me()->allowed('system', 'E'),
        ]);
    }
}
