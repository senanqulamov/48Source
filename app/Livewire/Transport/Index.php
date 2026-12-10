<?php

namespace App\Livewire\Transport;

use App\Livewire\Concerns\Page;
use App\Models\Carrier;
use App\Models\Shipment;
use App\Services\TransportService;
use App\Support\Money;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Transportation')]
class Index extends Component
{
    use Page;

    public string $tab = 'shipments';

    #[Url(except: '')]
    public string $status = '';

    public ?int $sel = null;

    public array $picked = [];

    public array $s = ['carrier_id' => '', 'mode' => 'road', 'origin' => '', 'destination' => '', 'planned_delivery' => '', 'freight' => ''];

    public array $c = ['name' => '', 'mode' => 'road', 'code' => ''];

    public string $freight = '';

    public function mount(): void
    {
        $this->need('orders');
        abort_unless($this->me()->isSourcing(), 403);
    }

    public function openShipment(int $id): void
    {
        $this->sel = $id;
        $sh = Shipment::find($id);
        $this->freight = $sh?->freight_cents ? Money::input($sh->freight_cents) : '';
        $this->modal = 'shipment';
    }

    public function createShipment(TransportService $svc): void
    {
        $this->need('orders', 'E');
        if ($this->attempt(function () use ($svc) {
            $orders = array_keys(array_filter($this->picked));
            if (! $orders) {
                throw new \App\Exceptions\BusinessRule('Pick at least one order for the shipment.');
            }
            try {
                $freight = trim((string) $this->s['freight']) === '' ? 0 : Money::parse($this->s['freight']);
            } catch (\InvalidArgumentException) {
                throw new \App\Exceptions\BusinessRule('The freight cost is not a valid amount.');
            }
            $svc->create([
                'carrier_id' => $this->s['carrier_id'] ?: null, 'mode' => $this->s['mode'],
                'origin' => trim($this->s['origin']) ?: null, 'destination' => trim($this->s['destination']) ?: null,
                'planned_delivery' => $this->s['planned_delivery'] ?: null, 'freight_cents' => $freight,
            ], $orders);
        }, 'Shipment created.')) {
            $this->picked = [];
            $this->s = ['carrier_id' => '', 'mode' => 'road', 'origin' => '', 'destination' => '', 'planned_delivery' => '', 'freight' => ''];
            $this->modal = null;
        }
    }

    public function advance(int $id, TransportService $svc): void
    {
        $this->need('orders', 'E');
        if ($sh = Shipment::find($id)) {
            $svc->advance($sh);
            $this->toast('Shipment updated.');
        }
    }

    public function saveFreight(): void
    {
        $this->need('orders', 'E');
        if ($this->sel && $this->attempt(function () {
            try {
                $cents = trim($this->freight) === '' ? 0 : Money::parse($this->freight);
            } catch (\InvalidArgumentException) {
                throw new \App\Exceptions\BusinessRule('The freight cost is not a valid amount.');
            }
            Shipment::where('id', $this->sel)->update(['freight_cents' => $cents]);
        }, 'Freight cost saved.')) {
        }
    }

    public function addCarrier(): void
    {
        $this->need('orders', 'E');
        if ($this->attempt(function () {
            if (trim($this->c['name']) === '') {
                throw new \App\Exceptions\BusinessRule('A carrier needs a name.');
            }
            Carrier::create(['name' => trim($this->c['name']), 'code' => trim($this->c['code']) ?: null, 'mode' => $this->c['mode'], 'is_active' => true]);
        }, 'Carrier added.')) {
            $this->c = ['name' => '', 'mode' => 'road', 'code' => ''];
            $this->modal = null;
        }
    }

    public function render(TransportService $svc)
    {
        $m = $svc->metrics();
        $fmt = fn ($c) => Money::format((int) $c, 'USD', false);
        $strip = [
            ['l' => 'Planned', 'v' => $m['planned'], 's' => 'awaiting despatch', 'c' => $m['planned'] ? 'warn' : ''],
            ['l' => 'In transit', 'v' => $m['inTransit'], 's' => 'on the way'],
            ['l' => 'Delivered', 'v' => $m['delivered'], 's' => 'this year'],
            ['l' => 'On time', 'v' => $m['onTimePct'] !== null ? $m['onTimePct'].'%' : '-', 's' => 'of delivered shipments', 'c' => $m['onTimePct'] !== null && $m['onTimePct'] < 80 ? 'warn' : ''],
            ['l' => 'Freight spend', 'v' => $fmt($m['freight']), 's' => 'in transit and delivered'],
        ];

        $drawer = null;
        if ($this->modal === 'shipment' && $this->sel && $sh = Shipment::with('carrier', 'orders.supplier:id,name')->find($this->sel)) {
            $drawer = ['shipment' => $sh];
        }

        return view('livewire.transport.index', [
            'strip' => $strip, 'fmt' => $fmt, 'drawer' => $drawer,
            'shipments' => $this->tab === 'shipments' ? $svc->shipments($this->status ?: null) : collect(),
            'carriers' => $this->tab === 'carriers' ? $svc->carrierScores() : collect(),
            'inbound' => $this->tab === 'planning' ? $svc->unassignedInbound() : collect(),
            'carrierOptions' => ($this->modal === 'new' || $this->tab === 'planning') ? Carrier::where('is_active', true)->orderBy('name')->get(['id', 'name']) : collect(),
            'quick' => ['' => ['All', Shipment::count()], 'planned' => ['Planned', $m['planned']], 'in_transit' => ['In transit', $m['inTransit']], 'delivered' => ['Delivered', $m['delivered']]],
        ]);
    }
}
