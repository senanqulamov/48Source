<div>
    @php use App\Support\Money; use App\Services\WarehouseOps; @endphp
    <x-ph title="Warehouse management" desc="Warehouses, the storage bins inside them, and the tasks that move stock through them: put away on receipt, pick for despatch, move and count." :crumbs="[['Warehouse management']]">
        <a href="{{ route('inventory.index') }}" class="btn" wire:navigate>Inventory</a>
        @perm('marketplace', 'E')<button type="button" class="btn" wire:click="generatePutaway"><x-icon name="refresh" />Generate put-away</button><button type="button" class="btn" wire:click="open('bin')"><x-icon name="plus" />New bin</button><button type="button" class="btn btn-p" wire:click="open('task')"><x-icon name="plus" />New task</button>@endperm
    </x-ph>
    <x-strip :items="$strip" />
    <x-tabs :on="$tab" :tabs="['overview' => 'Warehouses', 'tasks' => 'Warehouse tasks', 'bins' => 'Storage bins']" />

    @if ($tab === 'overview')
        <x-card :flush="true">
            @if ($overview->isEmpty())<div class="card-b"><x-empty icon="box" title="No warehouses yet" text="Warehouses come from the stores and sites you operate." /></div>
            @else<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Warehouse</th><th class="num">Bins</th><th class="hide-md" style="width:22%">Utilisation</th><th class="num">Open tasks</th><th class="num hide-sm">Stock lines</th><th class="num">Stock value</th><th></th></tr></thead><tbody>
                @foreach ($overview as $w)
                    <tr class="click" wire:click="openWh({{ $w['id'] }})" tabindex="0">
                        <td class="tmain"><div class="t1">{{ $w['label'] }}</div>@if ($w['keeper'])<div class="t2 faint">Keeper: {{ $w['keeper'] }}</div>@endif</td>
                        <td class="num mono">{{ $w['occupied'] }}<span class="faint">/{{ $w['bins'] }}</span></td>
                        <td class="hide-md">@if ($w['bins'])<div class="row"><div class="prog {{ $w['utilisation'] >= 90 ? 'bad' : ($w['utilisation'] >= 70 ? 'warn' : 'ok') }}" style="flex:1"><i style="width:{{ $w['utilisation'] }}%"></i></div><span class="mono sm" style="width:40px">{{ $w['utilisation'] }}%</span></div>@else<span class="faint sm">no bins</span>@endif</td>
                        <td class="num mono">@if ($w['open'])<span class="badge b-warn">{{ $w['open'] }}</span>@else<span class="faint">0</span>@endif</td>
                        <td class="num mono hide-sm">{{ $w['lines'] }}</td>
                        <td class="num mono b">{{ Money::format($w['value'], 'USD', false) }}</td>
                        <td class="num"><x-icon name="right" /></td></tr>
                @endforeach
            </tbody></table></div>@endif
        </x-card>

    @elseif ($tab === 'tasks')
        <div class="toolbar" style="flex-wrap:wrap">
            <div class="tabs" role="tablist">
                @foreach ($quick as $k => [$l, $n])<button type="button" role="tab" aria-selected="{{ $kind === $k ? 'true' : 'false' }}" class="tab {{ $kind === $k ? 'on' : '' }}" wire:click="$set('kind', '{{ $k }}')">{{ $l }}<span class="n">{{ $n }}</span></button>@endforeach
            </div>
            <div class="seg" style="margin-left:auto">
                @foreach (['open' => 'Open', 'done' => 'Done', 'all' => 'All'] as $s => $l)<button type="button" class="{{ $status === $s ? 'on' : '' }}" wire:click="$set('status', '{{ $s }}')">{{ $l }}</button>@endforeach
            </div>
        </div>
        <x-card :flush="true">
            @if ($tasks->isEmpty())<div class="card-b"><x-empty icon="check" title="No tasks here" text="Generate put-away from recent receipts, or add a task." /></div>
            @else<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Task</th><th>Item</th><th class="hide-md">Warehouse</th><th class="num">Qty</th><th>Assignee</th><th></th></tr></thead><tbody>
                @foreach ($tasks as $t)
                    <tr @if ($t->status !== 'open') class="muted" @endif><td><span class="badge b-{{ ['putaway' => 'info', 'pick' => 'warn', 'move' => 'info', 'count' => 'ok'][$t->kind] ?? 'info' }}">{{ \App\Models\WarehouseTask::KINDS[$t->kind] ?? $t->kind }}</span>@if ($t->status !== 'open') <span class="badge b-ok">Done</span>@endif @if ($t->reference)<div class="t2 mono">{{ $t->reference }}</div>@endif</td>
                        <td class="tmain"><div class="t1">{{ $t->offer?->product?->name ?? '-' }}</div>@if ($t->binTo)<div class="t2 mono">to {{ $t->binTo->code }}</div>@endif</td>
                        <td class="hide-md">{{ $t->warehouse ? WarehouseOps::label($t->warehouse) : '-' }}</td>
                        <td class="num mono">{{ $t->qty_milli ? Money::qty((int) $t->qty_milli) : '-' }}</td>
                        <td>{{ $t->assignee?->name ?? '-' }}</td>
                        <td class="num">@perm('marketplace', 'E')@if ($t->status === 'open')@if (! $t->assignee_id)<button class="btn btn-sm" wire:click="assign({{ $t->id }})">Assign me</button>@endif<button class="btn btn-sm btn-p" wire:click="complete({{ $t->id }})">Done</button>@endif @endperm</td></tr>
                @endforeach
            </tbody></table></div>@endif
        </x-card>

    @else
        <x-card :flush="true">
            @if ($bins->isEmpty())<div class="card-b"><x-empty icon="box" title="No storage bins yet" text="Add bins to organise each warehouse into receiving, picking, bulk and shipping." /></div>
            @else<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Bin</th><th class="hide-md">Warehouse</th><th>Type</th><th style="width:26%">Utilisation</th><th></th></tr></thead><tbody>
                @foreach ($bins as $b)
                    <tr><td class="tmain"><div class="t1 mono">{{ $b->code }}</div></td><td class="hide-md">{{ $b->warehouse ? WarehouseOps::label($b->warehouse) : '-' }}</td>
                        <td>{{ \App\Models\StorageBin::TYPES[$b->bin_type] ?? $b->bin_type }}</td>
                        <td>@if ($b->capacity_milli > 0)<div class="row"><div class="prog {{ $b->utilization() >= 90 ? 'bad' : ($b->utilization() >= 70 ? 'warn' : 'ok') }}" style="flex:1"><i style="width:{{ $b->utilization() }}%"></i></div><span class="mono sm" style="width:40px">{{ $b->utilization() }}%</span></div>@else<span class="faint sm">no capacity set</span>@endif</td>
                        <td class="num">@perm('marketplace', 'E')<button class="icon-btn" wire:click="removeBin({{ $b->id }})" wire:confirm="{{ __('Remove this storage bin?') }}" aria-label="Remove bin"><x-icon name="trash" :size="14" /></button>@endperm</td></tr>
                @endforeach
            </tbody></table></div>@endif
        </x-card>
    @endif

    @if ($modal === 'wh' && $wh)
        <x-drawer :title="$wh['label']">
            <div class="stack">
                <x-facts :items="[
                    ['Storage bins', (string) $wh['bins']->count(), '', true],
                    ['Open tasks', (string) $wh['tasks']->count(), '', true],
                    ['Stock lines', (string) $wh['stock']->count(), '', true],
                    ['Stock value', Money::format($wh['value'], 'USD', false), '', false],
                ]" />
                <x-card title="Bins by type" :flush="true">
                    @if ($wh['bins']->isEmpty())<div class="card-b faint">No bins in this warehouse yet.</div>
                    @else<ul class="list">@foreach (\App\Models\StorageBin::TYPES as $k => $l)@if (($wh['binsByType'][$k] ?? 0) > 0)<li><div class="grow"><div class="t1">{{ $l }}</div></div><b class="mono">{{ $wh['binsByType'][$k] }}</b></li>@endif @endforeach</ul>@endif
                </x-card>
                <x-card title="Open tasks" :flush="true">
                    @if ($wh['tasks']->isEmpty())<div class="card-b faint">Nothing open in this warehouse.</div>
                    @else<ul class="list">@foreach ($wh['tasks'] as $t)<li><span class="badge b-{{ ['putaway' => 'info', 'pick' => 'warn', 'move' => 'info', 'count' => 'ok'][$t->kind] ?? 'info' }}">{{ \App\Models\WarehouseTask::KINDS[$t->kind] ?? $t->kind }}</span><div class="grow"><div class="t1">{{ $t->offer?->product?->name ?? 'Task' }}</div>@if ($t->binTo)<div class="t2 mono">to {{ $t->binTo->code }}</div>@endif</div><span class="faint sm">{{ $t->assignee?->name ?? 'unassigned' }}</span></li>@endforeach</ul>@endif
                </x-card>
                <x-card title="Stock on hand" sub="Top lines by value" :flush="true">
                    @if ($wh['stock']->isEmpty())<div class="card-b faint">No stock recorded here.</div>
                    @else<ul class="list">@foreach ($wh['stock'] as $s)<li><div class="grow"><div class="t1">{{ $s['name'] }}</div><div class="t2 mono">{{ Money::qty($s['on_hand']) }} on hand</div></div><b class="mono">{{ Money::format($s['value'], 'USD', false) }}</b></li>@endforeach</ul>@endif
                </x-card>
            </div>
            <x-slot:foot><button class="btn" wire:click="close">Close</button></x-slot:foot>
        </x-drawer>
    @endif

    @if ($modal === 'bin')
        <x-modal title="New storage bin">
            <div class="grid-2">
                <x-field label="Warehouse" for="b-wh"><select id="b-wh" class="input" wire:model="bin.warehouse_id"><option value="">Choose</option>@foreach ($warehouses as $w)<option value="{{ $w->id }}">{{ WarehouseOps::label($w) }}</option>@endforeach</select></x-field>
                <x-field label="Bin code" for="b-code"><input id="b-code" class="input mono" wire:model="bin.code" placeholder="A-01-02"></x-field>
                <x-field label="Type" for="b-type"><select id="b-type" class="input" wire:model="bin.bin_type">@foreach (\App\Models\StorageBin::TYPES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></x-field>
                <x-field label="Capacity" for="b-cap" :opt="true"><input id="b-cap" class="input mono" wire:model="bin.capacity" placeholder="units"></x-field>
            </div>
            <x-slot:foot><button class="btn" wire:click="close">Cancel</button><button class="btn btn-p" wire:click="addBin">Add bin</button></x-slot:foot>
        </x-modal>
    @endif

    @if ($modal === 'task')
        <x-modal title="New warehouse task">
            <div class="grid-2">
                <x-field label="Warehouse" for="t-wh"><select id="t-wh" class="input" wire:model="task.warehouse_id"><option value="">Choose</option>@foreach ($warehouses as $w)<option value="{{ $w->id }}">{{ WarehouseOps::label($w) }}</option>@endforeach</select></x-field>
                <x-field label="Type" for="t-kind"><select id="t-kind" class="input" wire:model="task.kind">@foreach (\App\Models\WarehouseTask::KINDS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></x-field>
                <x-field label="To bin" for="t-bin" :opt="true"><select id="t-bin" class="input" wire:model="task.bin_to_id"><option value="">None</option>@foreach ($binOptions as $b)<option value="{{ $b->id }}">{{ ($b->warehouse ? WarehouseOps::label($b->warehouse) : '-') }} · {{ $b->code }}</option>@endforeach</select></x-field>
                <x-field label="Quantity" for="t-qty" :opt="true"><input id="t-qty" class="input mono" wire:model="task.qty" placeholder="units"></x-field>
                <x-field label="Reference" for="t-ref" :opt="true" :full="true"><input id="t-ref" class="input" wire:model="task.reference" placeholder="e.g. order number"></x-field>
            </div>
            <x-slot:foot><button class="btn" wire:click="close">Cancel</button><button class="btn btn-p" wire:click="addTask">Add task</button></x-slot:foot>
        </x-modal>
    @endif
</div>
