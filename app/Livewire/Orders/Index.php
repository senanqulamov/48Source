<?php

namespace App\Livewire\Orders;

use App\Livewire\Concerns\Page;
use App\Livewire\Concerns\WithTable;
use App\Models\PurchaseOrder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Purchase orders')]
class Index extends Component
{
    use Page, WithTable;

    protected function sortable(): array
    {
        return ['number', 'status', 'total_cents', 'expected_at', 'created_at'];
    }

    protected function exportData(): array
    {
        $rows = $this->picked(PurchaseOrder::visibleTo($this->me()), 'number')->with('supplier', 'rfq', 'contract:id,number,title', 'release:id,number', 'buyer')->when($this->status !== '' && ! $this->onlySelected, fn ($q) => $q->where('status', $this->status))->orderByDesc('id')->get()
            ->map(fn (PurchaseOrder $p) => [$p->number, $p->supplier->name, $p->sourceNumber(), $p->buyer->name, \App\Support\Money::input($p->total_cents), $p->currency, $p->statusLabel(), $p->created_at->format('Y-m-d'), $p->expected_at?->format('Y-m-d')]);

        return ['purchase-orders', ['Order', 'Supplier', 'RFQ', 'Buyer', 'Amount', 'Currency', 'Status', 'Issued', 'Delivery due'], $rows];
    }

    /** Goods received at a site and not handed over to the people who asked yet, or handed over and not confirmed. */
    private function atSite(\App\Models\User $u)
    {
        $svc = app(\App\Services\HandoverService::class);
        $all = $svc->waiting($u);
        $sites = \App\Models\Site::whereIn('id', $all->map(fn ($r) => $r['po']->site_id)->filter()->unique())->orderBy('name')->pluck('name', 'id')->all();
        $picked = $this->facet('site', array_keys($sites));
        $rows = $svc->waiting($u, null, $this->q)->when($picked, fn ($c) => $c->filter(fn ($r) => in_array((string) $r['po']->site_id, array_map('strval', $picked), true)))->values();
        $per = $this->perPage();
        $page = max(1, (int) $this->getPage());
        $paged = new \Illuminate\Pagination\LengthAwarePaginator($rows->forPage($page, $per)->values(), $rows->count(), $per, $page, ['path' => request()->url()]);
        $base = fn () => PurchaseOrder::visibleTo($u);

        return view('livewire.orders.index', ['site' => true, 'sites' => $sites, 'waiting' => $all->count(), 'rows' => $paged, 'counts' => $base()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
            'supplierSide' => false, 'sups' => [], 'pageTotal' => 0, 'mayGive' => $rows->forPage($page, $per)->mapWithKeys(fn ($r) => [$r['po']->id => $r['at'] > 0 && $svc->mayGive($r['po'], $u)])->all()]);
    }

    public function render()
    {
        $u = $this->me();
        $base = fn () => PurchaseOrder::visibleTo($u);
        if ($this->status === 'site' && $u->isSourcing()) {
            return $this->atSite($u);
        }
        $sups = $this->facet('sup', \App\Models\Supplier::pluck('id')->all());
        $rows = $base()->with('supplier', 'rfq', 'contract:id,number,title', 'release:id,number', 'buyer')->when($sups && $u->role !== 'supplier', fn ($q) => $q->whereIn('supplier_id', $sups))
            ->when($this->q !== '', fn ($q) => $q->where(fn ($w) => $w->where('number', 'like', "%{$this->q}%")->orWhereHas('supplier', fn ($s) => $s->where('name', 'like', "%{$this->q}%"))->orWhereHas('rfq', fn ($r) => $r->where('title', 'like', "%{$this->q}%")->orWhere('number', 'like', "%{$this->q}%"))))
            ->when($this->status !== '' && $this->status !== 'site', fn ($q) => $q->where('status', $this->status))
            ->orderBy($this->sortCol('created_at'), $this->sortDir())->orderByDesc('id')
            ->paginate($this->perPage());

        return view('livewire.orders.index', ['site' => false, 'sites' => [], 'waiting' => $u->isSourcing() ? app(\App\Services\HandoverService::class)->waiting($u)->count() : 0, 'rows' => $rows, 'counts' => $base()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'), 'supplierSide' => $u->role === 'supplier',
            'sups' => $u->role === 'supplier' ? [] : \App\Models\Supplier::whereIn('id', $base()->select('supplier_id'))->orderBy('name')->pluck('name', 'id')->all(), 'pageTotal' => $rows->sum('total_cents')]);
    }
}
