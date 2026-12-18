<?php

namespace App\Livewire\Concerns;

use Livewire\Attributes\Url;
use Livewire\WithPagination;

/** Search, quick filter, facet filters, sorting, column chooser, selection, paging and CSV export for list pages. */
trait WithTable
{
    use WithPagination;

    #[Url(except: '')]
    public string $q = '';

    #[Url(except: '')]
    public string $status = '';

    #[Url(except: '')]
    public string $sort = '';

    #[Url(except: 'desc')]
    public string $dir = 'desc';

    public int $per = 10;

    /** Facet filters: facet key => chosen values. @var array<string, array<int, string>> */
    public array $f = [];

    /** Keys of hidden columns. @var array<int, string> */
    public array $hide = [];

    /** @var array<int, string> */
    public array $selected = [];

    /** Name typed for a new saved view. */
    public string $viewName = '';

    /** What a saved view remembers. */
    private function viewState(): array
    {
        $state = ['q' => $this->q, 'status' => $this->status, 'sort' => $this->sort, 'dir' => $this->dir, 'per' => $this->per, 'f' => $this->f, 'hide' => $this->hide];
        if (property_exists($this, 'tab')) {
            $state['tab'] = $this->tab;
        }

        return $state;
    }

    private function viewsQuery()
    {
        return \App\Models\SavedView::where('user_id', auth()->id())->where('page', static::class);
    }

    /** This person's saved views of this page. */
    public function tableViews()
    {
        return auth()->check() ? $this->viewsQuery()->orderByDesc('is_default')->orderBy('name')->get() : collect();
    }

    /** A default view is applied when the page is opened without filters of its own. */
    public function mountWithTable(): void
    {
        if (! auth()->check() || array_intersect(array_keys(request()->query()), ['q', 'status', 'sort', 'dir', 'tab', 'f'])) {
            return;
        }
        $view = $this->viewsQuery()->where('is_default', true)->first();
        if ($view) {
            $this->useView($view->state);
        }
    }

    private function useView(array $state): void
    {
        $this->q = (string) ($state['q'] ?? '');
        $this->status = (string) ($state['status'] ?? '');
        $this->sort = (string) ($state['sort'] ?? '');
        $this->dir = ($state['dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';
        $this->per = in_array((int) ($state['per'] ?? 10), [10, 25, 50, 100], true) ? (int) $state['per'] : 10;
        $this->f = is_array($state['f'] ?? null) ? $state['f'] : [];
        $this->hide = array_values(array_filter((array) ($state['hide'] ?? []), 'is_string'));
        if (property_exists($this, 'tab') && isset($state['tab']) && is_string($state['tab'])) {
            $this->tab = $state['tab'];
            if (method_exists($this, 'updatedTab')) {
                $this->updatedTab();
            }
        }
        $this->selected = [];
        $this->resetPage();
    }

    public function saveView(): void
    {
        $name = trim($this->viewName);
        if (mb_strlen($name) < 2 || mb_strlen($name) > 60) {
            $this->dispatch('toast', text: \App\Support\Translator::text('Name the view in 2 to 60 characters.'), kind: 'alert');

            return;
        }
        if (! $this->viewsQuery()->where('name', $name)->exists() && $this->viewsQuery()->count() >= 20) {
            $this->dispatch('toast', text: \App\Support\Translator::text('You can keep 20 views per page. Delete one first.'), kind: 'alert');

            return;
        }
        \App\Models\SavedView::updateOrCreate(['user_id' => auth()->id(), 'page' => static::class, 'name' => $name], ['state' => $this->viewState()]);
        $this->viewName = '';
        $this->dispatch('toast', text: \App\Support\Translator::text('View saved.'), kind: 'check');
    }

    public function applyView(int $id): void
    {
        $view = $this->viewsQuery()->find($id);
        if ($view) {
            $this->useView($view->state);
        }
    }

    /** Make a view the one this page opens with, or stop opening with it. */
    public function defaultView(int $id): void
    {
        $view = $this->viewsQuery()->find($id);
        if (! $view) {
            return;
        }
        $make = ! $view->is_default;
        $this->viewsQuery()->update(['is_default' => false]);
        $view->update(['is_default' => $make]);
        $this->dispatch('toast', text: \App\Support\Translator::text($make ? 'This view opens first from now on.' : 'No view opens first any more.'), kind: 'check');
    }

    public function deleteView(int $id): void
    {
        if ($this->viewsQuery()->whereKey($id)->delete()) {
            $this->dispatch('toast', text: \App\Support\Translator::text('View deleted.'), kind: 'check');
        }
    }

    public function sortBy(string $col): void
    {
        if (! in_array($col, $this->sortable(), true)) {
            return;
        }
        $this->dir = $this->sort === $col && $this->dir === 'asc' ? 'desc' : 'asc';
        $this->sort = $col;
        $this->resetPage();
    }

    public function updated($name): void
    {
        if (in_array($name, ['q', 'status', 'per'], true) || str_starts_with((string) $name, 'f.')) {
            $this->resetPage();
            $this->selected = [];
        }
    }

    public function setStatus(string $status): void
    {
        $this->status = $status;
        $this->resetPage();
        $this->selected = [];
    }

    public function toggleFacet(string $key, string $value): void
    {
        $now = array_map('strval', array_values(array_filter((array) ($this->f[$key] ?? []), 'is_scalar')));
        $this->f[$key] = in_array($value, $now, true) ? array_values(array_diff($now, [$value])) : [...$now, $value];
        $this->resetPage();
        $this->selected = [];
    }

    public function clearFacet(string $key): void
    {
        unset($this->f[$key]);
        $this->resetPage();
    }

    public function dropFacet(string $key, string $value): void
    {
        $this->f[$key] = array_values(array_diff($this->f[$key] ?? [], [$value]));
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->q = '';
        $this->status = '';
        $this->f = [];
        $this->selected = [];
        $this->resetPage();
    }

    public function toggleCol(string $key): void
    {
        $this->hide = in_array($key, $this->hide, true) ? array_values(array_diff($this->hide, [$key])) : [...$this->hide, $key];
    }

    /** Select or clear every row of the page that is on screen. */
    public function togglePage(array $keys): void
    {
        $keys = array_map('strval', $keys);
        $this->selected = count(array_intersect($keys, $this->selected)) === count($keys)
            ? array_values(array_diff($this->selected, $keys))
            : array_values(array_unique([...$this->selected, ...$keys]));
    }

    /** Chosen values of one facet, limited to the values that facet allows. */
    protected function facet(string $key, array $allowed): array
    {
        return array_values(array_intersect(array_map('strval', array_filter((array) ($this->f[$key] ?? []), 'is_scalar')), array_map('strval', $allowed)));
    }

    protected function sortCol(string $default): string
    {
        return in_array($this->sort, $this->sortable(), true) ? $this->sort : $default;
    }

    protected function sortDir(): string
    {
        return $this->dir === 'asc' ? 'asc' : 'desc';
    }

    protected function perPage(): int
    {
        return in_array($this->per, [10, 25, 50], true) ? $this->per : 10;
    }

    /** Download what the current filters show, as Excel or CSV. */
    /** True while "Export" in the bulk bar is running: exportData() then keeps only the selected rows. */
    protected bool $onlySelected = false;

    /** Bulk bar: export only the rows that are ticked. */
    public function exportSelected(string $format = 'xlsx')
    {
        if (! $this->selected) {
            return null;
        }
        $this->onlySelected = true;

        return $this->export($format);
    }

    /** Limits an export query to the ticked rows when the export was started from the bulk bar. */
    protected function picked($query, string $column)
    {
        return $query->when($this->onlySelected, fn ($q) => $q->whereIn($column, $this->selected));
    }

    public function clearSelection(): void
    {
        $this->selected = [];
    }

    public function export(string $format = 'xlsx')
    {
        if (! $this->mayExport()) {
            $this->dispatch('toast', text: \App\Support\Translator::text('Your role may not export from this page.'), kind: 'alert');

            return null;
        }
        [$name, $head, $rows] = $this->exportData();

        return \App\Support\Sheet::download($name, $head, $rows, $format === 'csv' ? 'csv' : 'xlsx');
    }

    /**
     * The permission area of this page, read from the route that opens it (perm:{area},V). Null when the page is
     * open to everyone who is signed in.
     */
    protected function exportArea(): ?string
    {
        static $areas = [];
        if (! array_key_exists(static::class, $areas)) {
            $areas[static::class] = null;
            foreach (app('router')->getRoutes() as $route) {
                if (($route->getAction('controller') ?? null) === static::class) {
                    foreach ((array) $route->getAction('middleware') as $m) {
                        if (is_string($m) && preg_match('~^perm:(\w+)~', $m, $hit)) {
                            $areas[static::class] = $hit[1];
                        }
                    }
                    break;
                }
            }
        }

        return $areas[static::class];
    }

    /** Whether this person may take the rows of this page out as a file. */
    public function mayExport(): bool
    {
        $area = $this->exportArea();

        return $area === null || (bool) auth()->user()?->allowed($area, 'X');
    }

    /** @return array{0:string,1:array<int,string>,2:iterable<int,array<int,mixed>>} file name, headings, rows */
    protected function exportData(): array
    {
        return ['export', [], []];
    }

    /** @return array<int, string> */
    abstract protected function sortable(): array;
}
