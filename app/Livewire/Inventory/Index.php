<?php

namespace App\Livewire\Inventory;

use App\Livewire\Concerns\Page;
use App\Models\Offer;
use App\Models\StockLevel;
use App\Models\Warehouse;
use App\Services\InventoryService;
use App\Services\StockService;
use App\Support\Money;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Inventory management')]
class Index extends Component
{
    use Page;

    public string $tab = 'worklist';

    public ?int $sel = null;

    public array $adj = ['change' => '', 'reason' => ''];

    public function mount(): void
    {
        $this->need('marketplace');
        abort_unless($this->me()->isSourcing(), 403);
    }

    public function openLevel(int $id): void
    {
        $this->sel = $id;
        $this->adj = ['change' => '', 'reason' => ''];
        $this->modal = 'adjust';
    }

    public function adjustStock(StockService $stock): void
    {
        $this->need('marketplace', 'E');
        $level = StockLevel::with('offer', 'warehouse')->find($this->sel);
        if ($level && $this->attempt(function () use ($stock, $level) {
            $stock->adjust($this->me(), $level->offer, $level->warehouse, $this->adj['change'], $this->adj['reason'] ?: 'Inventory review');
        }, 'Stock adjusted.')) {
            $this->modal = null;
        }
    }

    public function startCount(int $warehouseId, StockService $stock): void
    {
        $this->need('marketplace', 'E');
        $w = Warehouse::find($warehouseId);
        if ($w) {
            $this->attempt(function () use ($stock, $w) {
                $count = $stock->startCount($this->me(), $w);
                session()->flash('toast', 'Stock count started for '.$w->name.'.');
            }, 'Stock count started.');
        }
    }

    public function render(InventoryService $inv)
    {
        $o = $inv->overview();
        $fmt = fn ($c) => Money::format((int) $c, 'USD', false);
        $strip = [
            ['l' => 'Inventory value', 'v' => $fmt($o['value']), 's' => 'at average cost'],
            ['l' => 'SKUs in stock', 'v' => $o['skus'], 's' => 'with quantity on hand'],
            ['l' => 'Below reorder', 'v' => $o['below'], 's' => 'need replenishment', 'c' => $o['below'] ? 'warn' : ''],
            ['l' => 'Warehouses', 'v' => $o['warehouses'], 's' => 'active'],
        ];

        $drawer = null;
        if ($this->modal === 'adjust' && $this->sel && $level = StockLevel::with('offer.product:id,name', 'warehouse:id,name')->find($this->sel)) {
            $drawer = ['level' => $level, 'name' => $level->offer?->product?->name ?? 'Item', 'onHand' => (int) $level->on_hand_milli];
        }

        return view('livewire.inventory.index', [
            'strip' => $strip, 'fmt' => $fmt, 'drawer' => $drawer,
            'worklist' => $this->tab === 'worklist' ? $inv->reorderWorklist() : collect(),
            'warehouses' => $this->tab === 'warehouses' ? $inv->byWarehouse() : collect(),
            'moves' => $this->tab === 'movements' ? $inv->movements() : collect(),
            'canManage' => $this->me()->allowed('marketplace', 'E'),
        ]);
    }
}
