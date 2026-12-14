<?php

namespace App\Livewire\Inventory;

use App\Livewire\Concerns\Page;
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
            $this->attempt(fn () => $stock->startCount($this->me(), $w), 'Stock count started.');
        }
    }

    public function render(InventoryService $inv)
    {
        $o = $inv->overview();
        $fmt = fn ($c) => Money::format((int) $c, 'USD', false);
        $deadPct = $o['value'] > 0 ? (int) round($o['dead'] * 100 / $o['value']) : 0;
        $strip = [
            ['l' => 'Inventory value', 'v' => $fmt($o['value']), 's' => $o['skus'].' lines on hand, at average cost'],
            ['l' => 'Stock turnover', 'v' => $o['turnover'].'x', 's' => $o['turnover'] > 0 ? $o['daysCover'].' days of cover' : 'no sales in the window', 'c' => $o['turnover'] > 0 && $o['turnover'] < 2 ? 'warn' : ''],
            ['l' => 'Below reorder', 'v' => $o['below'], 's' => $o['below'] ? 'lines need replenishment' : 'all above reorder point', 'c' => $o['below'] ? 'warn' : ''],
            ['l' => 'Dead stock', 'v' => $deadPct.'%', 's' => $fmt($o['dead']).' with no sale in 180 days', 'c' => $deadPct >= 50 ? 'bad' : ($deadPct > 0 ? 'warn' : '')],
        ];
        $abc = $inv->abc();
        $abcTotal = max(1, array_sum(array_column($abc, 'v')));

        return view('livewire.inventory.index', [
            'strip' => $strip, 'fmt' => $fmt, 'abc' => $abc, 'abcTotal' => $abcTotal, 'excess' => $o['excess'], 'invValue' => (int) $o['value'],
            'worklist' => $this->tab === 'worklist' ? $inv->reorderWorklist() : collect(),
            'warehouses' => $this->tab === 'warehouses' ? $inv->byWarehouse() : collect(),
            'slow' => $this->tab === 'slow' ? $inv->slowMoving() : collect(),
            'moves' => $this->tab === 'movements' ? $inv->movements() : collect(),
            'drawer' => $this->modal === 'adjust' && $this->sel && ($level = StockLevel::with('offer.product:id,name', 'warehouse:id,name')->find($this->sel)) ? ['level' => $level, 'name' => $level->offer?->product?->name ?? 'Item', 'onHand' => (int) $level->on_hand_milli] : null,
            'canManage' => $this->me()->allowed('marketplace', 'E'),
        ]);
    }
}
