<?php

namespace App\Livewire\Ewm;

use App\Livewire\Concerns\Page;
use App\Models\StorageBin;
use App\Models\WarehouseTask;
use App\Services\WarehouseOps;
use App\Support\Money;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Warehouse management')]
class Index extends Component
{
    use Page;

    public string $tab = 'tasks';

    #[Url(except: '')]
    public string $kind = '';

    public array $bin = ['warehouse_id' => '', 'code' => '', 'bin_type' => 'picking', 'capacity' => ''];

    public array $task = ['warehouse_id' => '', 'kind' => 'move', 'reference' => '', 'qty' => '', 'bin_to_id' => ''];

    public function mount(): void
    {
        $this->need('marketplace');
        abort_unless($this->me()->isSourcing(), 403);
    }

    public function generatePutaway(WarehouseOps $ops): void
    {
        $this->need('marketplace', 'E');
        $this->attempt(function () use ($ops) {
            $n = $ops->generatePutaway($this->me());
            if (! $n) {
                throw new \App\Exceptions\BusinessRule('No recent receipts need a put-away task.');
            }
            session()->flash('toast', "{$n} put-away tasks created.");
        }, 'Put-away tasks created.');
    }

    public function assign(int $id): void
    {
        $this->need('marketplace', 'E');
        WarehouseTask::where('id', $id)->update(['assignee_id' => $this->me()->id]);
        $this->toast('Task assigned to you.');
    }

    public function complete(int $id): void
    {
        $this->need('marketplace', 'E');
        WarehouseTask::where('id', $id)->update(['status' => 'done', 'done_at' => now()]);
        $this->toast('Task completed.');
    }

    public function addBin(): void
    {
        $this->need('marketplace', 'E');
        if ($this->attempt(function () {
            if (! $this->bin['warehouse_id'] || trim($this->bin['code']) === '') {
                throw new \App\Exceptions\BusinessRule('A bin needs a warehouse and a code.');
            }
            if (StorageBin::where('warehouse_id', $this->bin['warehouse_id'])->where('code', trim($this->bin['code']))->exists()) {
                throw new \App\Exceptions\BusinessRule('That bin code already exists in this warehouse.');
            }
            StorageBin::create([
                'warehouse_id' => $this->bin['warehouse_id'], 'code' => trim($this->bin['code']),
                'bin_type' => array_key_exists($this->bin['bin_type'], StorageBin::TYPES) ? $this->bin['bin_type'] : 'picking',
                'capacity_milli' => trim((string) $this->bin['capacity']) === '' ? 0 : (int) (Money::parseQty($this->bin['capacity']) ?? 0),
            ]);
        }, 'Bin created.')) {
            $this->bin = ['warehouse_id' => '', 'code' => '', 'bin_type' => 'picking', 'capacity' => ''];
            $this->modal = null;
        }
    }

    public function addTask(): void
    {
        $this->need('marketplace', 'E');
        if ($this->attempt(function () {
            if (! $this->task['warehouse_id'] || ! array_key_exists($this->task['kind'], WarehouseTask::KINDS)) {
                throw new \App\Exceptions\BusinessRule('A task needs a warehouse and a type.');
            }
            WarehouseTask::create([
                'warehouse_id' => $this->task['warehouse_id'], 'kind' => $this->task['kind'],
                'reference' => trim((string) $this->task['reference']) ?: null,
                'qty_milli' => trim((string) $this->task['qty']) === '' ? 0 : (int) (Money::parseQty($this->task['qty']) ?? 0),
                'bin_to_id' => $this->task['bin_to_id'] ?: null, 'status' => 'open',
            ]);
        }, 'Task created.')) {
            $this->task = ['warehouse_id' => '', 'kind' => 'move', 'reference' => '', 'qty' => '', 'bin_to_id' => ''];
            $this->modal = null;
        }
    }

    public function render(WarehouseOps $ops)
    {
        $m = $ops->metrics();
        $strip = [
            ['l' => 'Storage bins', 'v' => $m['bins'], 's' => 'across warehouses'],
            ['l' => 'Open tasks', 'v' => $m['open'], 's' => 'put away, pick, move', 'c' => $m['open'] ? 'warn' : ''],
            ['l' => 'Put-away due', 'v' => $m['putaway'], 's' => 'stock to shelve', 'c' => $m['putaway'] ? 'warn' : ''],
            ['l' => 'Picks due', 'v' => $m['pick'], 's' => 'for despatch'],
            ['l' => 'Bin utilisation', 'v' => $m['utilisation'].'%', 's' => 'average fill'],
        ];

        return view('livewire.ewm.index', [
            'strip' => $strip,
            'tasks' => $this->tab === 'tasks' ? $ops->tasks($this->kind ?: null) : collect(),
            'bins' => $this->tab === 'bins' ? $ops->bins() : collect(),
            'warehouses' => $this->modal ? $ops->activeWarehouses() : collect(),
            'binOptions' => $this->modal === 'task' ? StorageBin::with('warehouse:id,name')->orderBy('code')->get() : collect(),
            'quick' => ['' => ['All', $m['open']], 'putaway' => ['Put away', $m['putaway']], 'pick' => ['Pick', $m['pick']], 'move' => ['Move', WarehouseTask::where('status', 'open')->where('kind', 'move')->count()]],
        ]);
    }
}
