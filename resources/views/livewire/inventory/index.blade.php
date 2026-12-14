<div>
    <x-ph title="Inventory management" desc="Stock across every warehouse: value, ABC class, turnover, what to reorder and what is not moving." :crumbs="[['Inventory management']]">
        <a href="{{ route('ewm.index') }}" class="btn" wire:navigate>Warehouse management</a>
    </x-ph>
    <x-strip :items="$strip" />
    <x-card title="ABC analysis" sub="A items hold most of the value - watch those first">
        <div class="abc">
            @foreach (['A' => 'ok', 'B' => 'warn', 'C' => 'info'] as $cls => $tone)
                @php $pct = round($abc[$cls]['v'] * 100 / $abcTotal); @endphp
                <div class="abc-row">
                    <div class="abc-lbl"><b>{{ $cls }} items</b> <span class="faint">{{ $abc[$cls]['n'] }}</span></div>
                    <div class="prog {{ $tone }}"><i style="width:{{ max(1, $pct) }}%"></i></div>
                    <div class="abc-val"><b class="mono">{{ $fmt($abc[$cls]['v']) }}</b> <span class="faint mono">{{ $pct }}%</span></div>
                </div>
            @endforeach
        </div>
    </x-card>
    <x-tabs :on="$tab" :tabs="['worklist' => 'Reorder worklist', 'slow' => 'Slow-moving', 'warehouses' => 'By warehouse', 'movements' => 'Movements']" />
    @if ($tab === 'worklist')
        <x-card :flush="true">
            @if ($worklist->isEmpty())<div class="card-b"><x-empty icon="check" title="Nothing to reorder" text="Items at or below their reorder point will appear here." /></div>
            @else<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Item</th><th class="hide-md">Warehouse</th><th class="num">Available</th><th class="num">Reorder at</th><th class="num">Short by</th><th class="num">Suggest order</th><th></th></tr></thead><tbody>
                @foreach ($worklist as $w)
                    <tr class="click" wire:click="openLevel({{ $w['level']->id }})" tabindex="0">
                        <td class="tmain"><div class="t1">{{ $w['name'] }}</div></td>
                        <td class="hide-md">{{ $w['warehouse'] }}</td>
                        <td class="num mono">{{ \App\Support\Money::qty($w['available']) }}</td>
                        <td class="num mono">{{ \App\Support\Money::qty($w['reorder']) }}</td>
                        <td class="num mono" style="color:var(--bad)">{{ \App\Support\Money::qty($w['shortfall']) }}</td>
                        <td class="num mono"><b>{{ \App\Support\Money::qty($w['suggest']) }}</b></td>
                        <td class="num">@perm('marketplace', 'E')<span class="btn btn-sm">Adjust</span>@endperm</td>
                    </tr>
                @endforeach
            </tbody></table></div>@endif
        </x-card>
    @elseif ($tab === 'slow')
        <x-card :flush="true">
            @if ($slow->isEmpty())<div class="card-b"><x-empty icon="check" title="Nothing slow-moving" text="Items with stock but no sale in 180 days will appear here." /></div>
            @else<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Item</th><th class="hide-md">Warehouse</th><th class="num">On hand</th><th class="num">Tied-up value</th><th></th></tr></thead><tbody>
                @foreach ($slow as $s)
                    <tr class="click" wire:click="openLevel({{ $s['level']->id }})" tabindex="0"><td class="tmain"><div class="t1">{{ $s['name'] }}</div></td><td class="hide-md">{{ $s['warehouse'] }}</td><td class="num mono">{{ \App\Support\Money::qty($s['onHand']) }}</td><td class="num mono">{{ $fmt($s['value']) }}</td><td class="num">@perm('marketplace', 'E')<span class="btn btn-sm">Adjust</span>@endperm</td></tr>
                @endforeach
            </tbody></table></div>@endif
        </x-card>
    @elseif ($tab === 'warehouses')
        <x-card title="Stock by warehouse" :sub="$fmt($excess) . ' is held above target level across all warehouses'" :flush="true">
            <x-slot:act><a href="{{ route('ewm.index') }}" class="btn btn-sm" wire:navigate>Warehouse management<x-icon name="right" :size="14" /></a></x-slot:act>
            @if ($warehouses->isEmpty())<div class="card-b faint">No stock recorded yet.</div>
            @else<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Warehouse</th><th class="num">Lines</th><th class="hide-md" style="width:30%">Share of value</th><th class="num">Value</th></tr></thead><tbody>
                @foreach ($warehouses as $w)@php $pct = $invValue > 0 ? round($w['value'] * 100 / $invValue) : 0; @endphp
                    <tr><td class="tmain"><div class="t1">{{ $w['warehouse'] }}</div></td><td class="num mono">{{ $w['skus'] }}</td>
                        <td class="hide-md"><div class="row"><div class="prog ok" style="flex:1"><i style="width:{{ max(1, $pct) }}%"></i></div><span class="mono sm" style="width:40px">{{ $pct }}%</span></div></td>
                        <td class="num mono b">{{ $fmt($w['value']) }}</td></tr>
                @endforeach
            </tbody></table></div>@endif
        </x-card>
    @else
        <x-card title="Recent movements" :flush="true">
            @if ($moves->isEmpty())<div class="card-b faint">No stock movements yet.</div>
            @else<ul class="list">@foreach ($moves as $m)
                <li><span class="sla-icon {{ (int) $m->quantity_milli >= 0 ? 'ok' : 'info' }}"><x-icon :name="(int) $m->quantity_milli >= 0 ? 'down' : 'up'" :size="15" /></span><div class="grow"><div class="t1">{{ ucfirst($m->type) }} · {{ $m->offer?->product?->name ?? 'Item' }}</div><div class="t2 mono">{{ $m->warehouse?->name }} · {{ $m->reference ?: $m->reason }}</div></div><span class="mono sm">{{ (int) $m->quantity_milli >= 0 ? '+' : '' }}{{ \App\Support\Money::qty((int) $m->quantity_milli) }}</span></li>
            @endforeach</ul>@endif
        </x-card>
    @endif

    @if ($modal === 'adjust' && $drawer)
        <x-modal title="Adjust stock">
            <p class="muted">{{ $drawer['name'] }} · on hand {{ \App\Support\Money::qty($drawer['onHand']) }}</p>
            <div class="stack">
                <x-field label="Change" for="a-ch" help="Use a minus for a reduction, e.g. -5 or 20."><input id="a-ch" class="input mono" wire:model="adj.change" placeholder="e.g. 50 or -5"></x-field>
                <x-field label="Reason" for="a-rs"><input id="a-rs" class="input" wire:model="adj.reason" placeholder="e.g. Cycle count correction"></x-field>
            </div>
            <x-slot:foot><button class="btn" wire:click="close">Cancel</button>@perm('marketplace', 'E')<button class="btn btn-p" wire:click="adjustStock">Adjust stock</button>@endperm</x-slot:foot>
        </x-modal>
    @endif
</div>
