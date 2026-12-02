<?php

namespace App\Livewire\Market;

use App\Livewire\Concerns\Page;
use App\Livewire\Concerns\WithTable;
use App\Models\Offer;
use App\Models\StockCount;
use App\Models\StockLevel;
use App\Models\StockMove;
use App\Models\Store;
use App\Models\Warehouse;
use App\Services\StockService;
use App\Support\Money;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Stock control: a seller sees the own store, an administrator every store. */
#[Layout('components.layouts.app')]
#[Title('Stock control')]
class Stock extends Component
{
    use Page, WithTable;

    public const TABS = ['levels', 'moves', 'reorder', 'counts', 'whs', 'analysis'];

    public const FORMS = ['receipt' => 'Receive stock', 'adjust' => 'Adjust stock', 'transfer' => 'Transfer between warehouses', 'write_off' => 'Write off stock'];

    #[Url(except: 'levels')]
    public string $tab = 'levels';

    /** The movement dialog. */
    public array $m = [];

    /** Reorder settings and the warehouse dialog. */
    public array $form = [];

    public ?int $levelId = null;

    public ?int $warehouseId = null;

    public ?int $countId = null;

    /** Counted quantities typed into the open count: line id => text. */
    public array $counted = [];

    public function mount(): void
    {
        $me = $this->me();
        abort_unless($me->isAdmin() ? $me->allowed('marketplace') : ($me->role === 'seller' && $me->store_id && $me->allowed('catalog')), 403, 'Your role is not allowed to do this.');
        $this->tab = in_array($this->tab, self::TABS, true) ? $this->tab : 'levels';
    }

    public function updatedTab(): void
    {
        $this->tab = in_array($this->tab, self::TABS, true) ? $this->tab : 'levels';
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
        return ['name', 'on_hand_milli', 'reserved_milli', 'free', 'reorder_milli', 'created_at', 'quantity_milli', 'number'];
    }

    /** The store this user is limited to; null for an administrator. */
    private function storeId(): ?int
    {
        return $this->me()->isAdmin() ? null : (int) $this->me()->store_id;
    }

    private function scoped($query, string $column = 'store_id')
    {
        return $query->when($this->storeId(), fn ($q, $id) => $q->where($column, $id));
    }

    private function warehouses()
    {
        return $this->scoped(Warehouse::query())->with('store:id,name')->orderBy('store_id')->orderByDesc('is_default')->orderBy('name')->get();
    }

    private function findLevel(int $id): StockLevel
    {
        return $this->scoped(StockLevel::query())->with('offer.product', 'warehouse', 'store:id,name')->findOrFail($id);
    }

    private function findWarehouse(int|string|null $id): Warehouse
    {
        return $this->scoped(Warehouse::query())->findOrFail((int) $id);
    }

    private function findOffer(int|string|null $id): Offer
    {
        return $this->scoped(Offer::query())->with('product')->findOrFail((int) $id);
    }

    private function canEdit(?int $storeId = null): bool
    {
        $storeId ??= $this->storeId();

        return $storeId ? app(StockService::class)->canManage($this->me(), $storeId) : $this->me()->allowed('marketplace', 'E');
    }

    /* ---------- movements ---------- */

    public function move(string $type, ?int $levelId = null): void
    {
        abort_unless(isset(self::FORMS[$type]) && $this->canEdit(), 403);
        $level = $levelId ? $this->findLevel($levelId) : null;
        $this->m = ['type' => $type, 'offer_id' => (string) ($level?->offer_id ?? ''), 'warehouse_id' => (string) ($level?->warehouse_id ?? ''), 'to_id' => '', 'qty' => '', 'cost' => '', 'ref' => '', 'reason' => ''];
        $this->open('move');
    }

    public function postMove(StockService $stock): void
    {
        $type = $this->m['type'] ?? '';
        abort_unless(isset(self::FORMS[$type]), 404);
        if (($this->m['offer_id'] ?? '') === '' || ($this->m['warehouse_id'] ?? '') === '') {
            $this->toast('Choose the product and the warehouse.', 'alert');

            return;
        }
        $offer = $this->findOffer($this->m['offer_id']);
        $wh = $this->findWarehouse($this->m['warehouse_id']);
        $ok = $this->attempt(fn () => match ($type) {
            'receipt' => $stock->receive($this->me(), $offer, $wh, $this->m['qty'], $this->m['cost'], $this->m['ref'], $this->m['reason']),
            'adjust' => $stock->adjust($this->me(), $offer, $wh, $this->m['qty'], $this->m['reason']),
            'write_off' => $stock->writeOff($this->me(), $offer, $wh, $this->m['qty'], $this->m['reason']),
            'transfer' => $stock->transfer($this->me(), $offer, $wh, ($this->m['to_id'] ?? '') === '' ? throw new \App\Exceptions\BusinessRule('Choose the warehouse the stock goes to.') : $this->findWarehouse($this->m['to_id']), $this->m['qty'], $this->m['reason']),
        }, ['receipt' => 'Stock received.', 'adjust' => 'Adjustment posted.', 'write_off' => 'Write-off posted.', 'transfer' => 'Transfer posted.'][$type]);
        if ($ok) {
            $this->close();
        }
    }

    /* ---------- one stock line ---------- */

    public function show(int $levelId): void
    {
        $this->levelId = $this->findLevel($levelId)->id;
        $this->open('card');
    }

    public function levels(int $levelId): void
    {
        $level = $this->findLevel($levelId);
        abort_unless($this->canEdit($level->store_id), 403);
        $this->levelId = $level->id;
        $this->form = ['reorder' => Money::qtyInput($level->reorder_milli), 'target' => Money::qtyInput($level->target_milli)];
        $this->open('levels');
    }

    public function saveLevels(StockService $stock): void
    {
        $level = $this->findLevel((int) $this->levelId);
        if ($this->attempt(fn () => $stock->setLevels($this->me(), $level, $this->form['reorder'] ?? '', $this->form['target'] ?? ''), 'Reorder levels saved.')) {
            $this->close();
        }
    }

    /* ---------- warehouses ---------- */

    public function warehouse(?int $id = null): void
    {
        abort_unless($this->canEdit(), 403);
        $wh = $id ? $this->findWarehouse($id) : null;
        $this->warehouseId = $wh?->id;
        $this->form = ['store_id' => (string) ($wh?->store_id ?? $this->storeId() ?? ''), 'code' => $wh?->code ?? '', 'name' => $wh?->name ?? '', 'address' => $wh?->address ?? '', 'keeper' => $wh?->keeper ?? ''];
        $this->open('wh');
    }

    public function saveWarehouse(StockService $stock): void
    {
        $wh = $this->warehouseId ? $this->findWarehouse($this->warehouseId) : null;
        $storeId = $wh?->store_id ?? $this->storeId() ?? (int) ($this->form['store_id'] ?? 0);
        if (! $storeId || ! Store::whereKey($storeId)->exists()) {
            $this->toast('Choose the seller the warehouse belongs to.', 'alert');

            return;
        }
        if ($this->attempt(fn () => $stock->saveWarehouse($this->me(), $storeId, $this->form, $wh), 'Warehouse saved.')) {
            $this->close();
        }
    }

    public function makeDefault(StockService $stock, int $id): void
    {
        $this->attempt(fn () => $stock->makeDefault($this->me(), $this->findWarehouse($id)), 'This is now the main warehouse.');
    }

    public function toggleWarehouse(StockService $stock, int $id): void
    {
        $this->attempt(function () use ($stock, $id) {
            $wh = $stock->closeWarehouse($this->me(), $this->findWarehouse($id));
            $this->toast($wh->status === 'closed' ? "{$wh->name} is closed." : "{$wh->name} is open again.");
        });
    }

    public function showWarehouse(int $id): void
    {
        $wh = $this->findWarehouse($id);
        $this->tab = 'levels';
        $this->updatedTab();
        $this->f = ['wh' => [(string) $wh->id]];
    }

    /* ---------- stock counts ---------- */

    public function startCount(StockService $stock, ?int $warehouseId = null): void
    {
        $whs = $this->warehouses()->where('status', 'active');
        $wh = $warehouseId ? $this->findWarehouse($warehouseId) : ($whs->count() === 1 ? $whs->first() : null);
        if (! $wh) {
            $this->tab = 'whs';
            $this->updatedTab();
            $this->toast('Choose the warehouse to count and press "Start a count".', 'info');

            return;
        }
        $this->attempt(function () use ($stock, $wh) {
            $count = $stock->startCount($this->me(), $wh);
            $this->tab = 'counts';
            $this->updatedTab();
            $this->openCount($count->id);
        });
    }

    public function openCount(int $id): void
    {
        $count = $this->scoped(StockCount::query())->with('lines')->findOrFail($id);
        $this->countId = $count->id;
        $this->counted = $count->lines->mapWithKeys(fn ($l) => [$l->id => $l->counted_milli === null ? '' : Money::qtyInput($l->counted_milli)])->all();
        $this->open('count');
    }

    public function saveCount(StockService $stock, bool $post = false): void
    {
        $count = $this->scoped(StockCount::query())->with('lines')->findOrFail((int) $this->countId);
        $ok = $this->attempt(function () use ($stock, $count, $post) {
            $stock->saveCount($this->me(), $count, $this->counted);
            if ($post) {
                $stock->postCount($this->me(), $count->fresh());
            }
        }, $post ? "{$count->number} is posted." : 'Count saved. You can continue later.');
        if ($ok) {
            $this->close();
        }
    }

    public function cancelCount(StockService $stock): void
    {
        $count = $this->scoped(StockCount::query())->findOrFail((int) $this->countId);
        if ($this->attempt(fn () => $stock->cancelCount($this->me(), $count), "{$count->number} is cancelled. Stock is unchanged.")) {
            $this->close();
        }
    }

    /* ---------- lists ---------- */

    private const STATE_SQL = [
        'out' => 'stock_levels.on_hand_milli - stock_levels.reserved_milli <= 0',
        'low' => 'stock_levels.on_hand_milli - stock_levels.reserved_milli > 0 AND stock_levels.reorder_milli IS NOT NULL AND stock_levels.on_hand_milli - stock_levels.reserved_milli < stock_levels.reorder_milli',
        'ok' => 'stock_levels.on_hand_milli - stock_levels.reserved_milli > 0 AND (stock_levels.reorder_milli IS NULL OR stock_levels.on_hand_milli - stock_levels.reserved_milli >= stock_levels.reorder_milli) AND (stock_levels.target_milli IS NULL OR stock_levels.on_hand_milli <= stock_levels.target_milli)',
        'over' => 'stock_levels.on_hand_milli - stock_levels.reserved_milli > 0 AND (stock_levels.reorder_milli IS NULL OR stock_levels.on_hand_milli - stock_levels.reserved_milli >= stock_levels.reorder_milli) AND stock_levels.target_milli IS NOT NULL AND stock_levels.on_hand_milli > stock_levels.target_milli',
    ];

    private const NEEDS_SQL = 'stock_levels.reorder_milli IS NOT NULL AND stock_levels.on_hand_milli - stock_levels.reserved_milli < stock_levels.reorder_milli';

    private function levelBase(bool $reorder)
    {
        return $this->scoped(StockLevel::query(), 'stock_levels.store_id')
            ->join('offers', 'offers.id', '=', 'stock_levels.offer_id')->join('products', 'products.id', '=', 'offers.product_id')
            ->when($reorder, fn ($q) => $q->whereRaw(self::NEEDS_SQL));
    }

    private function levelQuery(bool $reorder)
    {
        $like = "%{$this->q}%";
        $whIds = $this->warehouses()->pluck('id')->map(fn ($i) => (string) $i)->all();

        return $this->levelBase($reorder)->select('stock_levels.*')->with('offer.product', 'warehouse', 'store:id,name')
            ->when($this->q !== '', fn ($q) => $q->where(fn ($w) => $w->where('products.name', 'like', $like)->orWhere('products.sku', 'like', $like)))
            ->when(! $reorder && isset(self::STATE_SQL[$this->status]), fn ($q) => $q->whereRaw(self::STATE_SQL[$this->status]))
            ->when($this->facet('wh', $whIds), fn ($q, $v) => $q->whereIn('stock_levels.warehouse_id', $v))
            ->when(! $this->storeId() && $this->facet('store', Store::pluck('id')->map(fn ($i) => (string) $i)->all()), fn ($q, $v) => $q->whereIn('stock_levels.store_id', $v))
            ->when($this->sort === 'name', fn ($q) => $q->orderBy('products.name', $this->sortDir()))
            ->when($this->sort === 'free', fn ($q) => $q->orderByRaw('stock_levels.on_hand_milli - stock_levels.reserved_milli '.$this->sortDir()))
            ->when(in_array($this->sort, ['on_hand_milli', 'reserved_milli', 'reorder_milli'], true), fn ($q) => $q->orderBy('stock_levels.'.$this->sort, $this->sortDir()))
            ->when(! in_array($this->sort, ['name', 'free', 'on_hand_milli', 'reserved_milli', 'reorder_milli'], true), fn ($q) => $q->orderByRaw('stock_levels.on_hand_milli - stock_levels.reserved_milli asc'))
            ->orderBy('stock_levels.id');
    }

    private const MOVE_GROUPS = ['in' => ['opening', 'receipt', 'transfer_in'], 'out' => ['sale', 'write_off', 'transfer_out'], 'fix' => ['adjust', 'count'], 'hold' => ['reserve', 'release']];

    private function moveQuery()
    {
        $like = "%{$this->q}%";
        $whIds = $this->warehouses()->pluck('id')->map(fn ($i) => (string) $i)->all();

        return $this->scoped(StockMove::query(), 'stock_moves.store_id')->with('offer.product', 'warehouse:id,name,code', 'user:id,name', 'store:id,name')
            ->when($this->q !== '', fn ($q) => $q->where(fn ($w) => $w->where('reference', 'like', $like)->orWhere('reason', 'like', $like)
                ->orWhereHas('offer.product', fn ($p) => $p->where('name', 'like', $like)->orWhere('sku', 'like', $like))))
            ->when(isset(self::MOVE_GROUPS[$this->status]), fn ($q) => $q->whereIn('type', self::MOVE_GROUPS[$this->status]))
            ->when($this->facet('type', array_keys(StockMove::TYPES)), fn ($q, $v) => $q->whereIn('type', $v))
            ->when($this->facet('wh', $whIds), fn ($q, $v) => $q->whereIn('warehouse_id', $v))
            ->orderBy($this->sort === 'quantity_milli' ? 'quantity_milli' : 'created_at', $this->sort === '' ? 'desc' : $this->sortDir())->orderByDesc('id');
    }

    private function countQuery()
    {
        $like = "%{$this->q}%";

        return $this->scoped(StockCount::query())->with('warehouse:id,name,code', 'starter:id,name', 'store:id,name', 'lines')
            ->when($this->q !== '', fn ($q) => $q->where(fn ($w) => $w->where('number', 'like', $like)->orWhereHas('warehouse', fn ($x) => $x->where('name', 'like', $like))))
            ->when(isset(StockCount::STATUSES[$this->status]), fn ($q) => $q->where('status', $this->status))
            ->orderBy($this->sort === 'number' ? 'number' : 'created_at', $this->sort === '' ? 'desc' : $this->sortDir())->orderByDesc('id');
    }

    protected function exportData(): array
    {
        $admin = ! $this->storeId();
        if ($this->tab === 'moves') {
            return ['stock-movements', ['Date', 'Type', 'SKU', 'Product', 'Seller', 'Warehouse', 'Quantity', 'Reserved', 'Stock after', 'Unit cost', 'Document', 'Note', 'Posted by'],
                $this->moveQuery()->limit(5000)->get()->map(fn (StockMove $m) => [$m->created_at->format('Y-m-d H:i'), $m->label(), $m->offer->product->sku, $m->offer->product->name, $m->store->name, $m->warehouse->name,
                    Money::qtyInput($m->quantity_milli), Money::qtyInput($m->reserved_milli), Money::qtyInput($m->balance_milli), $m->unit_cost_cents === null ? '' : Money::input($m->unit_cost_cents), $m->reference, $m->reason, $m->user?->name ?? 'System'])];
        }
        if ($this->tab === 'counts') {
            return ['stock-counts', ['Count', 'Seller', 'Warehouse', 'Started', 'Products', 'Differences', 'Status'],
                $this->countQuery()->get()->map(fn (StockCount $c) => [$c->number, $c->store->name, $c->warehouse->name, $c->created_at->format('Y-m-d'), $c->lines->count(), $c->lines->filter(fn ($l) => $l->difference())->count(), StockCount::STATUSES[$c->status]])];
        }

        return [$this->tab === 'reorder' ? 'reorder-list' : 'stock-levels', ['SKU', 'Product', 'Unit', 'Seller', 'Warehouse', 'On hand', 'Reserved', 'Available', 'Reorder at', 'Fill up to', 'Suggested order', 'Average cost', 'Stock value', 'Status'],
            $this->levelQuery($this->tab === 'reorder')->get()->map(fn (StockLevel $l) => [$l->offer->product->sku, $l->offer->product->name, $l->offer->product->unit, $l->store->name, $l->warehouse->name,
                Money::qtyInput($l->on_hand_milli), Money::qtyInput($l->reserved_milli), Money::qtyInput($l->available()), Money::qtyInput($l->reorder_milli), Money::qtyInput($l->target_milli), Money::qtyInput($l->suggested()),
                $l->offer->avg_cost_cents === null ? '' : Money::input($l->offer->avg_cost_cents), Money::input(Money::lineTotal((int) $l->offer->avg_cost_cents, max(0, $l->on_hand_milli))), StockLevel::STATES[$l->state()]])];
    }

    public function render(StockService $stock)
    {
        // Stock written straight into the database gets its warehouse row before the page counts anything.
        $stock->adoptMissing($this->storeId());
        $admin = ! $this->storeId();
        $whs = $this->warehouses();
        $sum = $stock->summary($this->storeId());
        $needs = $this->levelBase(true)->count();
        $tabs = ['levels' => ['Stock levels', $sum['lines']], 'moves' => ['Movements', $this->scoped(StockMove::query())->count()], 'reorder' => ['Reorder list', $needs],
            'counts' => ['Stock counts', $this->scoped(StockCount::query())->count()], 'whs' => ['Warehouses', $whs->count()], 'analysis' => 'Analysis'];

        $rows = match ($this->tab) {
            'moves' => $this->moveQuery()->paginate($this->perPage()),
            'counts' => $this->countQuery()->paginate($this->perPage()),
            'whs', 'analysis' => null,
            default => $this->levelQuery($this->tab === 'reorder')->paginate($this->perPage()),
        };
        $quick = match ($this->tab) {
            'levels' => ['' => ['All', $sum['lines']]] + collect(self::STATE_SQL)->map(fn ($sql, $k) => [StockLevel::STATES[$k], $this->levelBase(false)->whereRaw($sql)->count()])->all(),
            'moves' => ['' => ['All', $tabs['moves'][1]], 'in' => ['In', $this->scoped(StockMove::query())->whereIn('type', self::MOVE_GROUPS['in'])->count()], 'out' => ['Out', $this->scoped(StockMove::query())->whereIn('type', self::MOVE_GROUPS['out'])->count()],
                'fix' => ['Corrections', $this->scoped(StockMove::query())->whereIn('type', self::MOVE_GROUPS['fix'])->count()], 'hold' => ['Reservations', $this->scoped(StockMove::query())->whereIn('type', self::MOVE_GROUPS['hold'])->count()]],
            'counts' => ['' => ['All', $tabs['counts'][1]]] + collect(StockCount::STATUSES)->map(fn ($l, $k) => [$l, $this->scoped(StockCount::query())->where('status', $k)->count()])->all(),
            default => null,
        };
        $whFacet = $whs->mapWithKeys(fn (Warehouse $w) => [(string) $w->id => $admin ? "{$w->name} · {$w->store->name}" : $w->name])->all();
        $facets = match ($this->tab) {
            'levels', 'reorder' => ['wh' => ['Warehouse', $whFacet]] + ($admin ? ['store' => ['Seller', Store::whereIn('id', $whs->pluck('store_id')->unique())->orderBy('name')->pluck('name', 'id')->mapWithKeys(fn ($n, $id) => [(string) $id => $n])->all()]] : []),
            'moves' => ['type' => ['Type', StockMove::TYPES], 'wh' => ['Warehouse', $whFacet]],
            default => [],
        };

        $level = in_array($this->modal, ['card', 'levels'], true) && $this->levelId ? $this->findLevel($this->levelId) : null;
        $count = $this->modal === 'count' && $this->countId ? $this->scoped(StockCount::query())->with('lines.offer.product', 'warehouse', 'starter:id,name')->find($this->countId) : null;

        return view('livewire.market.stock', [
            'an' => $this->tab === 'analysis' ? $stock->analysis($this->storeId()) : null,
            'admin' => $admin, 'canEdit' => $this->canEdit(), 'tabs' => $tabs, 'rows' => $rows, 'quick' => $quick, 'facets' => $facets, 'whs' => $whs,
            'strip' => [
                ['l' => 'Stock value', 'v' => Money::format($sum['value'], 'USD', false), 's' => 'at average cost'],
                ['l' => 'Reserved for orders', 'v' => Money::format($sum['reserved'], 'USD', false), 's' => 'not yet delivered', 'c' => 'info'],
                ['l' => 'Low stock', 'v' => $sum['low'], 's' => 'below reorder level', 'c' => $sum['low'] ? 'warn' : ''],
                ['l' => 'Out of stock', 'v' => $sum['out'], 's' => 'hidden from buyers', 'c' => $sum['out'] ? 'bad' : ''],
            ],
            'whStats' => $this->tab === 'whs' ? StockLevel::whereIn('stock_levels.warehouse_id', $whs->pluck('id'))->join('offers', 'offers.id', '=', 'stock_levels.offer_id')
                ->get(['stock_levels.warehouse_id', 'stock_levels.on_hand_milli', 'stock_levels.reserved_milli', 'stock_levels.reorder_milli', 'stock_levels.target_milli', 'offers.avg_cost_cents'])->groupBy('warehouse_id')
                ->map(fn ($g) => ['n' => $g->count(), 'value' => (int) $g->sum(fn ($l) => Money::lineTotal((int) $l->avg_cost_cents, max(0, $l->on_hand_milli))), 'needs' => $g->filter(fn ($l) => $l->reorder_milli !== null && $l->available() < $l->reorder_milli)->count()])->all() : [],
            'level' => $level,
            'siblings' => $level && $this->modal === 'card' ? StockLevel::where('offer_id', $level->offer_id)->with('warehouse:id,name')->get() : collect(),
            'lastMoves' => $level && $this->modal === 'card' ? StockMove::where('offer_id', $level->offer_id)->with('warehouse:id,name')->latest('id')->limit(8)->get() : collect(),
            'count' => $count,
            'offers' => $this->modal === 'move' ? $this->scoped(Offer::query())->with('product:id,name,sku,unit', 'store:id,name')->get()->sortBy('product.name')->values() : collect(),
            'stores' => $this->modal === 'wh' && $admin && ! $this->warehouseId ? Store::orderBy('name')->pluck('name', 'id') : collect(),
        ]);
    }
}
