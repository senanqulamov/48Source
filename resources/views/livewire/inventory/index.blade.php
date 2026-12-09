<div>
    <x-ph title="Inventory management" desc="Stock across every warehouse: what it is worth, what to reorder and what moved." :crumbs="[['Inventory management']]" />
    <x-strip :items="$strip" />
    <x-tabs :on="$tab" :tabs="['worklist' => 'Reorder worklist', 'warehouses' => 'By warehouse', 'movements' => 'Movements']" />
    @if ($tab === 'worklist')
        <x-card :flush="true">
            @if ($worklist->isEmpty())<div class="card-b"><x-empty icon="check" title="Nothing to reorder" text="Items at or below their reorder point will appear here." /></div>
            @else<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Item</th><th class="hide-md">Warehouse</th><th class="num">Available</th><th class="num">Reorder at</th><th class="num">Short by</th><th></th></tr></thead><tbody>
                @foreach ($worklist as $w)
                    <tr class="click" wire:click="openLevel({{ $w['level']->id }})" tabindex="0">
                        <td class="tmain"><div class="t1">{{ $w['name'] }}</div></td>
                        <td class="hide-md">{{ $w['warehouse'] }}</td>
                        <td class="num mono">{{ \App\Support\Money::qty($w['available']) }}</td>
                        <td class="num mono">{{ \App\Support\Money::qty($w['reorder']) }}</td>
                        <td class="num mono" style="color:var(--bad)">{{ \App\Support\Money::qty($w['shortfall']) }}</td>
                        <td class="num">@perm('marketplace', 'E')<span class="btn btn-sm">Adjust</span>@endperm</td>
                    </tr>
                @endforeach
            </tbody></table></div>@endif
        </x-card>
    @elseif ($tab === 'warehouses')
        <x-card :flush="true">
            @if ($warehouses->isEmpty())<div class="card-b faint">No stock recorded yet.</div>
            @else<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Warehouse</th><th class="num">SKUs</th><th class="num">Value</th><th></th></tr></thead><tbody>
                @foreach ($warehouses as $w)<tr><td class="tmain"><div class="t1">{{ $w['warehouse'] }}</div></td><td class="num mono">{{ $w['skus'] }}</td><td class="num mono">{{ $fmt($w['value']) }}</td><td></td></tr>@endforeach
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
