<?php

namespace App\Livewire\Market;

use App\Livewire\Concerns\Page;
use App\Models\Market;
use App\Models\MarketOrder;
use App\Models\Offer;
use App\Models\Store;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Markets as cards: what is sold in each, how many stores, open orders and workers. */
#[Layout('components.layouts.app')]
#[Title('Markets')]
class Places extends Component
{
    use Page;

    /** Market opened in the detail drawer. */
    public ?int $viewId = null;

    /** Store opened in the detail drawer, inside a market. */
    public ?int $storeId = null;

    public function mount(): void
    {
        abort_unless($this->me()->allowed('marketplace') || $this->me()->allowed('catalog'), 403);
    }

    /** Open a market in place, without leaving the markets page. */
    public function openMarket(int $id): void
    {
        $this->viewId = $id;
        $this->storeId = null;
        $this->open('market');
    }

    /** Drill from a market into one of its stores, staying in the drawer. */
    public function openStore(int $id): void
    {
        $this->storeId = $id;
        $this->open('store');
    }

    /** Step back from a store to its market. */
    public function backToMarket(): void
    {
        $this->storeId = null;
        $this->open('market');
    }

    /** Figures for the market in the detail drawer: stores, catalogue, orders and workers. */
    private function marketDetail(User $u): ?array
    {
        $market = Market::query()->when(! $u->allowed('catalog', 'A'), fn ($q) => $q->where('status', 'active'))->whereKey($this->viewId)->first();
        if (! $market) {
            return null;
        }

        $stores = Store::where('market_id', $market->id)->where('status', 'active')
            ->withCount(['offers as live_offers' => fn ($o) => $o->where('status', 'active')->where('stock_milli', '>', 0)])
            ->withCount(['users as workers' => fn ($q) => $q->where('role', 'market_worker')->where('status', 'active')])
            ->orderByDesc('live_offers')->orderBy('name')->get();

        $storeIds = $stores->pluck('id');
        $offers = Offer::where('status', 'active')->whereIn('store_id', $storeIds)
            ->with('product:id,sku,name,category_id', 'product.category:id,name')
            ->get(['id', 'store_id', 'product_id', 'price_cents', 'stock_milli', 'lead_days']);

        // What this market sells, grouped by category, biggest first.
        $byCat = $offers->groupBy(fn ($o) => $o->product->category?->name ?: 'General')
            ->map(fn ($g) => ['products' => $g->unique('product_id')->count(), 'offers' => $g->count()])
            ->sortByDesc('products')->take(8);

        $value = (int) $offers->sum(fn ($o) => intdiv($o->price_cents * (int) $o->stock_milli, 1000));
        $open = MarketOrder::visibleTo($u)->whereIn('store_id', $storeIds)->whereIn('status', ['placed', 'confirmed', 'ready'])->count();

        return [
            'market' => $market,
            'stores' => $stores,
            'facts' => [
                'stores' => $stores->count(),
                'products' => $offers->unique('product_id')->count(),
                'offers' => $offers->count(),
                'value' => $value,
                'open' => $open,
                'workers' => (int) $stores->sum('workers'),
                'lead' => $offers->min('lead_days'),
            ],
            'byCat' => $byCat,
        ];
    }

    /** One store's card: contact, catalogue and the offers it lists. */
    private function storeDetail(User $u): ?array
    {
        $store = Store::with('market:id,name,city')
            ->where('status', 'active')->whereKey($this->storeId)->first();
        if (! $store) {
            return null;
        }

        $offers = Offer::where('store_id', $store->id)->where('status', 'active')
            ->with('product:id,sku,name,unit,category_id', 'product.category:id,name')
            ->orderByDesc('stock_milli')->orderBy('price_cents')->get();
        $workers = User::where('store_id', $store->id)->where('role', 'market_worker')->where('status', 'active')->orderBy('name')->get(['id', 'name']);

        return [
            'store' => $store,
            'offers' => $offers,
            'workers' => $workers,
            'facts' => [
                'offers' => $offers->count(),
                'inStock' => $offers->where('stock_milli', '>', 0)->count(),
                'value' => (int) $offers->sum(fn ($o) => intdiv($o->price_cents * (int) $o->stock_milli, 1000)),
                'lead' => $offers->min('lead_days'),
            ],
        ];
    }

    public function render()
    {
        $u = $this->me();
        $manage = $u->allowed('catalog', 'A');
        $markets = Market::query()->when(! $manage, fn ($q) => $q->where('status', 'active'))->orderBy('name')->get();
        $stores = Store::whereIn('market_id', $markets->pluck('id'))->where('status', 'active')->get(['id', 'market_id', 'name']);
        $byMarket = $stores->groupBy('market_id');
        $storeMarket = $stores->pluck('market_id', 'id');
        $count = fn ($rows) => $rows->groupBy(fn ($r) => $storeMarket[$r->store_id] ?? 0)->map->count();

        $offers = Offer::where('status', 'active')->whereIn('store_id', $stores->pluck('id'))->with('product:id,sku,name,category_id', 'product.category:id,name')->get(['id', 'store_id', 'product_id', 'price_cents', 'currency']);
        $products = $offers->groupBy(fn ($o) => $storeMarket[$o->store_id] ?? 0)->map(fn ($g) => $g->unique('product_id'));
        $open = $count(MarketOrder::visibleTo($u)->whereIn('store_id', $stores->pluck('id'))->whereIn('status', ['placed', 'confirmed', 'ready'])->get(['id', 'store_id']));
        $workers = $count(User::whereIn('store_id', $stores->pluck('id'))->where('role', 'market_worker')->where('status', 'active')->get(['id', 'store_id']));

        return view('livewire.market.places', [
            'markets' => $markets, 'byMarket' => $byMarket, 'products' => $products, 'open' => $open, 'workers' => $workers, 'manage' => $manage, 'mine' => $u->store_id ? ($storeMarket[$u->store_id] ?? null) : null,
            'detail' => $this->modal === 'market' && $this->viewId ? $this->marketDetail($u) : null,
            'storeDetail' => $this->modal === 'store' && $this->storeId ? $this->storeDetail($u) : null,
            'canShop' => $u->allowed('marketplace'),
            'strip' => [
                ['l' => 'Markets', 'v' => $markets->count(), 's' => $markets->where('status', 'active')->count().' active'],
                ['l' => 'Products listed', 'v' => $products->sum(fn ($g) => $g->count()), 's' => 'across all markets'],
                ['l' => 'Open orders', 'v' => (int) $open->sum(), 's' => 'being prepared or shipped', 'href' => $u->allowed('marketplace') ? route('market.orders.index') : null],
                ['l' => 'Market workers', 'v' => (int) $workers->sum(), 's' => 'assigned to stores'],
            ],
        ]);
    }
}
