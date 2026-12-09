<?php

namespace App\Livewire\Network;

use App\Livewire\Concerns\Page;
use App\Models\Supplier;
use App\Services\NetworkService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Business network')]
class Index extends Component
{
    use Page;

    public string $tab = 'partners';

    #[Url(except: '')]
    public string $status = '';

    public function mount(): void
    {
        $this->need('network');
        abort_unless($this->me()->isSourcing(), 403);
    }

    public function connect(int $supplier, string $status, NetworkService $net): void
    {
        $this->need('network', 'E');
        if ($s = Supplier::find($supplier)) {
            $net->set($s, $status, $this->me());
            $this->toast('Connection updated.');
        }
    }

    public function render(NetworkService $net)
    {
        $directory = $net->directory();
        if ($this->status) {
            $directory = $directory->where('status', $this->status)->values();
        }
        $stats = $net->stats();
        $strip = [
            ['l' => 'Connected', 'v' => $stats['connected'], 's' => 'active trading partners'],
            ['l' => 'Invited', 'v' => $stats['invited'], 's' => 'awaiting the supplier', 'c' => $stats['invited'] ? 'warn' : ''],
            ['l' => 'Off network', 'v' => $stats['offNetwork'], 's' => 'suppliers not yet connected'],
            ['l' => 'Documents, 30 days', 'v' => $stats['docs30'], 's' => 'orders and invoices exchanged'],
        ];

        return view('livewire.network.index', [
            'strip' => $strip, 'directory' => $directory, 'feed' => $net->feed(null, 40), 'stats' => $stats,
            'quick' => ['' => ['All', $stats['total']], 'connected' => ['Connected', $stats['connected']], 'invited' => ['Invited', $stats['invited']], 'none' => ['Off network', $stats['offNetwork']], 'suspended' => ['Suspended', $stats['suspended']]],
        ]);
    }
}
