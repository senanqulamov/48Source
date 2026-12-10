<div>
    <x-ph title="Warehouse management" desc="Storage bins and the tasks that move stock through them: put away on receipt, pick for despatch, move and count." :crumbs="[['Warehouse management']]">
        <a href="{{ route('inventory.index') }}" class="btn" wire:navigate>Inventory</a>
        @perm('marketplace', 'E')<button type="button" class="btn" wire:click="generatePutaway"><x-icon name="refresh" />Generate put-away</button><button type="button" class="btn" wire:click="open('bin')"><x-icon name="plus" />New bin</button><button type="button" class="btn btn-p" wire:click="open('task')"><x-icon name="plus" />New task</button>@endperm
    </x-ph>
    <x-strip :items="$strip" />
    <x-tabs :on="$tab" :tabs="['tasks' => 'Warehouse tasks', 'bins' => 'Storage bins']" />
    @if ($tab === 'tasks')
        <div class="tabs" role="tablist" style="margin-bottom:var(--s3)">
            @foreach ($quick as $k => [$l, $n])<button type="button" role="tab" aria-selected="{{ $kind === $k ? 'true' : 'false' }}" class="tab {{ $kind === $k ? 'on' : '' }}" wire:click="$set('kind', '{{ $k }}')">{{ $l }}<span class="n">{{ $n }}</span></button>@endforeach
        </div>
        <x-card :flush="true">
            @if ($tasks->isEmpty())<div class="card-b"><x-empty icon="check" title="No open tasks" text="Generate put-away from recent receipts, or add a task." /></div>
            @else<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Task</th><th>Item</th><th class="hide-md">Warehouse</th><th class="num">Qty</th><th>Assignee</th><th></th></tr></thead><tbody>
                @foreach ($tasks as $t)
                    <tr><td><span class="badge b-{{ ['putaway' => 'info', 'pick' => 'warn', 'move' => 'info', 'count' => 'ok'][$t->kind] ?? 'info' }}">{{ \App\Models\WarehouseTask::KINDS[$t->kind] ?? $t->kind }}</span>@if ($t->reference)<div class="t2 mono">{{ $t->reference }}</div>@endif</td>
                        <td class="tmain"><div class="t1">{{ $t->offer?->product?->name ?? '-' }}</div>@if ($t->binTo)<div class="t2 mono">to {{ $t->binTo->code }}</div>@endif</td>
                        <td class="hide-md">{{ $t->warehouse?->name }}</td>
                        <td class="num mono">{{ $t->qty_milli ? \App\Support\Money::qty((int) $t->qty_milli) : '-' }}</td>
                        <td>{{ $t->assignee?->name ?? '-' }}</td>
                        <td class="num">@perm('marketplace', 'E')@if (! $t->assignee_id)<button class="btn btn-sm" wire:click="assign({{ $t->id }})">Assign me</button>@endif<button class="btn btn-sm btn-p" wire:click="complete({{ $t->id }})">Done</button>@endperm</td></tr>
                @endforeach
            </tbody></table></div>@endif
        </x-card>
    @else
        <x-card :flush="true">
            @if ($bins->isEmpty())<div class="card-b"><x-empty icon="box" title="No storage bins yet" text="Add bins to organise each warehouse into receiving, picking, bulk and shipping." /></div>
            @else<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Bin</th><th class="hide-md">Warehouse</th><th>Type</th><th style="width:28%">Utilisation</th></tr></thead><tbody>
                @foreach ($bins as $b)
                    <tr><td class="tmain"><div class="t1 mono">{{ $b->code }}</div></td><td class="hide-md">{{ $b->warehouse?->name }}</td>
                        <td>{{ \App\Models\StorageBin::TYPES[$b->bin_type] ?? $b->bin_type }}</td>
                        <td>@if ($b->capacity_milli > 0)<div class="row"><div class="prog {{ $b->utilization() >= 90 ? 'bad' : ($b->utilization() >= 70 ? 'warn' : 'ok') }}" style="flex:1"><i style="width:{{ $b->utilization() }}%"></i></div><span class="mono sm" style="width:40px">{{ $b->utilization() }}%</span></div>@else<span class="faint sm">no capacity set</span>@endif</td></tr>
                @endforeach
            </tbody></table></div>@endif
        </x-card>
    @endif

    @if ($modal === 'bin')
        <x-modal title="New storage bin">
            <div class="grid-2">
                <x-field label="Warehouse" for="b-wh"><select id="b-wh" class="input" wire:model="bin.warehouse_id"><option value="">Choose</option>@foreach ($warehouses as $w)<option value="{{ $w->id }}">{{ $w->name }}</option>@endforeach</select></x-field>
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
                <x-field label="Warehouse" for="t-wh"><select id="t-wh" class="input" wire:model="task.warehouse_id"><option value="">Choose</option>@foreach ($warehouses as $w)<option value="{{ $w->id }}">{{ $w->name }}</option>@endforeach</select></x-field>
                <x-field label="Type" for="t-kind"><select id="t-kind" class="input" wire:model="task.kind">@foreach (\App\Models\WarehouseTask::KINDS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></x-field>
                <x-field label="To bin" for="t-bin" :opt="true"><select id="t-bin" class="input" wire:model="task.bin_to_id"><option value="">None</option>@foreach ($binOptions as $b)<option value="{{ $b->id }}">{{ $b->warehouse?->name }} · {{ $b->code }}</option>@endforeach</select></x-field>
                <x-field label="Quantity" for="t-qty" :opt="true"><input id="t-qty" class="input mono" wire:model="task.qty" placeholder="units"></x-field>
                <x-field label="Reference" for="t-ref" :opt="true" :full="true"><input id="t-ref" class="input" wire:model="task.reference" placeholder="e.g. order number"></x-field>
            </div>
            <x-slot:foot><button class="btn" wire:click="close">Cancel</button><button class="btn btn-p" wire:click="addTask">Add task</button></x-slot:foot>
        </x-modal>
    @endif
</div>
