<div>
    <x-ph title="Transportation" desc="Shipments built from inbound orders, assigned to a carrier and tracked to delivery, with on-time performance and freight spend." :crumbs="[['Transportation']]">
        @perm('orders', 'E')<button type="button" class="btn" wire:click="open('new')"><x-icon name="plus" />New carrier</button>@endperm
    </x-ph>
    <x-strip :items="$strip" />
    <x-tabs :on="$tab" :tabs="['shipments' => 'Shipments', 'carriers' => 'Carriers', 'planning' => 'Load planning']" />
    @if ($tab === 'shipments')
        <div class="tabs" role="tablist" style="margin-bottom:var(--s3)">
            @foreach ($quick as $k => [$l, $n])<button type="button" role="tab" aria-selected="{{ $status === $k ? 'true' : 'false' }}" class="tab {{ $status === $k ? 'on' : '' }}" wire:click="$set('status', '{{ $k }}')">{{ $l }}<span class="n">{{ $n }}</span></button>@endforeach
        </div>
        <x-card :flush="true">
            @if ($shipments->isEmpty())<div class="card-b"><x-empty icon="truck" title="No shipments" text="Build a shipment from inbound orders on the Load planning tab." /></div>
            @else<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Shipment</th><th class="hide-md">Carrier</th><th>Mode</th><th class="num">Orders</th><th>Status</th><th>On time</th><th></th></tr></thead><tbody>
                @foreach ($shipments as $sh)
                    <tr class="click" wire:click="openShipment({{ $sh->id }})" tabindex="0">
                        <td class="tmain"><div class="t1 mono">{{ $sh->reference }}</div><div class="t2">{{ $sh->origin }}@if ($sh->destination) &#8594; {{ $sh->destination }}@endif</div></td>
                        <td class="hide-md">{{ $sh->carrier?->name ?? '-' }}</td>
                        <td>{{ \App\Models\Carrier::MODES[$sh->mode] ?? $sh->mode }}</td>
                        <td class="num mono">{{ $sh->orders_count }}</td>
                        <td><x-badge :status="$sh->tone()" :label="\App\Models\Shipment::STATUSES[$sh->status] ?? $sh->status" /></td>
                        <td>@if ($sh->onTime() === true)<span class="badge b-ok">On time</span>@elseif ($sh->onTime() === false)<span class="badge b-bad">Late</span>@else<span class="faint sm">-</span>@endif</td>
                        <td class="num"><x-icon name="right" /></td></tr>
                @endforeach
            </tbody></table></div>@endif
        </x-card>
    @elseif ($tab === 'carriers')
        <x-card :flush="true">
            @if ($carriers->isEmpty())<div class="card-b"><x-empty icon="truck" title="No carriers yet" text="Add a carrier to assign shipments and track performance." /></div>
            @else<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Carrier</th><th>Mode</th><th class="num">Shipments</th><th>On time</th><th class="num">Freight</th></tr></thead><tbody>
                @foreach ($carriers as $row)
                    <tr><td class="tmain"><div class="t1">{{ $row['carrier']->name }}</div>@if ($row['carrier']->code)<div class="t2 mono">{{ $row['carrier']->code }}</div>@endif</td>
                        <td>{{ \App\Models\Carrier::MODES[$row['carrier']->mode] ?? $row['carrier']->mode }}</td>
                        <td class="num mono">{{ $row['shipments'] }}</td>
                        <td>@if ($row['onTimePct'] !== null)<span class="badge b-{{ $row['onTimePct'] >= 90 ? 'ok' : ($row['onTimePct'] >= 75 ? 'warn' : 'bad') }}">{{ $row['onTimePct'] }}%</span>@else<span class="faint sm">-</span>@endif</td>
                        <td class="num mono">{{ $fmt($row['freight']) }}</td></tr>
                @endforeach
            </tbody></table></div>@endif
        </x-card>
    @else
        <x-card title="Inbound orders to ship" sub="Issued but not yet on a shipment" :flush="true">
            @if ($inbound->isEmpty())<div class="card-b faint">Every inbound order is on a shipment.</div>
            @else
                <div class="tbl-wrap"><table class="tbl"><thead><tr><th style="width:40px"></th><th>Order</th><th>Supplier</th><th>Expected</th></tr></thead><tbody>
                    @foreach ($inbound as $po)
                        <tr><td>@perm('orders', 'E')<input type="checkbox" wire:model="picked.{{ $po->id }}">@endperm</td>
                            <td class="tmain"><div class="t1 mono">{{ $po->number }}</div></td><td>{{ $po->supplier?->name }}</td>
                            <td>{{ $po->expected_at?->format('j M Y') ?? '-' }}</td></tr>
                    @endforeach
                </tbody></table></div>
                @perm('orders', 'E')
                <div class="card-b stack" style="gap:8px">
                    <div class="lbl">Create a shipment from the picked orders</div>
                    <div class="grid-2"><select class="input" wire:model="s.carrier_id"><option value="">Carrier (optional)</option>@foreach ($carrierOptions as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select><select class="input" wire:model="s.mode">@foreach (\App\Models\Carrier::MODES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
                    <div class="grid-2"><input class="input" wire:model="s.origin" placeholder="Origin"><input class="input" wire:model="s.destination" placeholder="Destination"></div>
                    <div class="grid-2"><input class="input" type="date" wire:model="s.planned_delivery"><input class="input mono" wire:model="s.freight" placeholder="Freight cost"></div>
                    <button class="btn btn-p" wire:click="createShipment"><x-icon name="truck" :size="15" />Create shipment</button>
                </div>
                @endperm
            @endif
        </x-card>
    @endif

    @if ($modal === 'shipment' && $drawer)
        @php $sh = $drawer['shipment']; @endphp
        <x-drawer :title="$sh->reference">
            <div class="stack">
                <div class="row" style="justify-content:space-between;align-items:center"><x-badge :status="$sh->tone()" :label="\App\Models\Shipment::STATUSES[$sh->status] ?? $sh->status" />@perm('orders', 'E')@if (! in_array($sh->status, ['delivered', 'cancelled']))<button class="btn btn-sm btn-p" wire:click="advance({{ $sh->id }})">{{ $sh->status === 'planned' ? 'Mark in transit' : 'Mark delivered' }}</button>@endif @endperm</div>
                <x-facts :items="[
                    ['Carrier', $sh->carrier?->name ?? '-', '', false],
                    ['Mode', \App\Models\Carrier::MODES[$sh->mode] ?? $sh->mode, '', false],
                    ['Planned delivery', $sh->planned_delivery?->format('j M Y') ?? '-', '', false],
                    ['Freight', $fmt($sh->freight_cents), '', false],
                ]" />
                @perm('orders', 'E')<x-field label="Freight cost" for="sh-fr"><div class="grid-2"><input id="sh-fr" class="input mono" wire:model="freight" placeholder="0.00"><button class="btn btn-p" wire:click="saveFreight">Save</button></div></x-field>@endperm
                <x-card title="Orders on this shipment" :flush="true">
                    @if ($sh->orders->isEmpty())<div class="card-b faint">No orders linked.</div>
                    @else<ul class="list">@foreach ($sh->orders as $po)<li class="click" data-href="{{ route('orders.show', $po->id) }}" tabindex="0"><div class="grow"><div class="t1 mono">{{ $po->number }}</div><div class="t2">{{ $po->supplier?->name }}</div></div><x-icon name="right" /></li>@endforeach</ul>@endif
                </x-card>
            </div>
            <x-slot:foot><button class="btn" wire:click="close">Close</button></x-slot:foot>
        </x-drawer>
    @endif

    @if ($modal === 'new')
        <x-modal title="New carrier">
            <div class="grid-2"><x-field label="Name" for="c-name"><input id="c-name" class="input" wire:model="c.name" placeholder="Caspian Logistics"></x-field><x-field label="Mode" for="c-mode"><select id="c-mode" class="input" wire:model="c.mode">@foreach (\App\Models\Carrier::MODES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></x-field><x-field label="Code" for="c-code" :opt="true"><input id="c-code" class="input mono" wire:model="c.code" placeholder="CLG"></x-field></div>
            <x-slot:foot><button class="btn" wire:click="close">Cancel</button><button class="btn btn-p" wire:click="addCarrier">Add carrier</button></x-slot:foot>
        </x-modal>
    @endif
</div>
