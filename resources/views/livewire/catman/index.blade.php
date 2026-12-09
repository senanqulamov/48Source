<div>
    <x-ph title="Category management" desc="Every spend category on the Kraljic grid, with a strategy and a savings target. Open one to set its plan." :crumbs="[['Category management']]">
        <select class="input" wire:model.live="year">@foreach ($years as $y)<option value="{{ $y }}">{{ $y }}</option>@endforeach</select>
    </x-ph>
    <x-strip :items="$strip" />
    <x-card :flush="true">
        @if ($rows->isEmpty())<div class="card-b"><x-empty icon="flag" title="No categories yet" text="Categories appear here with their spend and supplier count." /></div>
        @else<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Category</th><th class="num">Spend</th><th class="num hide-md">Suppliers</th><th>Strategy</th><th>Plan</th><th></th></tr></thead><tbody>
            @foreach ($rows as $r)
                <tr class="click" wire:click="openCategory({{ $r['category']->id }})" tabindex="0">
                    <td class="tmain"><div class="t1">{{ $r['category']->name }}</div></td>
                    <td class="num mono">{{ $fmt($r['spend']) }}</td>
                    <td class="num mono hide-md">{{ $r['suppliers'] }}</td>
                    <td><span class="badge b-{{ ['strategic' => 'bad', 'leverage' => 'ok', 'bottleneck' => 'warn', 'routine' => 'info'][$r['quadrant']] }}">{{ \App\Services\CategoryStrategy::QUADRANTS[$r['quadrant']][0] }}</span></td>
                    <td>@if ($r['plan'])<span class="faint sm">set</span>@else<span class="faint sm">-</span>@endif</td>
                    <td class="num"><x-icon name="right" /></td>
                </tr>
            @endforeach
        </tbody></table></div>@endif
    </x-card>

    @if ($modal === 'category' && $drawer)
        @php $row = $drawer['row']; $q = $row['quadrant']; @endphp
        <x-drawer :title="$row['category']->name">
            <div class="stack">
                <div class="note {{ ['strategic' => 'warn', 'leverage' => 'ok', 'bottleneck' => 'warn', 'routine' => ''][$q] }}">
                    <div class="t1">{{ \App\Services\CategoryStrategy::QUADRANTS[$q][0] }}</div>
                    <div class="t2">{{ \App\Services\CategoryStrategy::QUADRANTS[$q][1] }}</div>
                </div>
                <x-facts :items="[['Spend this year', $fmt($row['spend']), '', false], ['Suppliers', $row['suppliers'], '', true], ['Suggested', \App\Services\CategoryStrategy::QUADRANTS[$row['auto']][0], '', false]]" />

                @perm('catalog', 'E')
                <x-card title="Category plan" :flush="true">
                    <div class="card-b stack">
                        <x-field label="Strategy" for="c-strat"><select id="c-strat" class="input" wire:model="f.strategy">@foreach (\App\Services\CategoryStrategy::QUADRANTS as $k => $v)<option value="{{ $k }}">{{ $v[0] }}</option>@endforeach</select></x-field>
                        <div class="grid-2">
                            <x-field label="Savings target" for="c-target" :opt="true"><input id="c-target" class="input mono" wire:model="f.target" placeholder="0.00"></x-field>
                            <x-field label="Review on" for="c-review" :opt="true"><input id="c-review" type="date" class="input" wire:model="f.review_on"></x-field>
                        </div>
                        <x-field label="Category lead" for="c-lead" :opt="true"><select id="c-lead" class="input" wire:model="f.lead_id"><option value="">Unassigned</option>@foreach ($leads as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</select></x-field>
                        <x-field label="Note" for="c-note" :opt="true"><input id="c-note" class="input" wire:model="f.note" placeholder="Approach for this category"></x-field>
                        <button class="btn btn-p" wire:click="savePlan">Save plan</button>
                    </div>
                </x-card>
                @endperm

                <x-card title="Top suppliers" :flush="true">
                    @if ($drawer['suppliers']->isEmpty())<div class="card-b faint">No suppliers in this category.</div>
                    @else<ul class="list">@foreach ($drawer['suppliers'] as $s)<li class="click" data-href="{{ route('suppliers.show', $s->id) }}" tabindex="0"><div class="grow"><div class="t1">{{ $s->name }}</div></div><x-badge :status="$s->status" /></li>@endforeach</ul>@endif
                </x-card>
            </div>
            <x-slot:foot><button class="btn" wire:click="close">Close</button></x-slot:foot>
        </x-drawer>
    @endif
</div>
