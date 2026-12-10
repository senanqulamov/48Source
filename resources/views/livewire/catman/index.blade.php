<div>
    <x-ph title="Category management" desc="Every spend category on the Kraljic grid, with a strategy and a savings pipeline. Open one to set its plan and initiatives." :crumbs="[['Category management']]">
        <a href="{{ route('spendlab.index') }}" class="btn" wire:navigate>Spend analysis</a>
        <select class="input" wire:model.live="year">@foreach ($years as $y)<option value="{{ $y }}">{{ $y }}</option>@endforeach</select>
    </x-ph>
    <x-strip :items="$strip" />
    <x-tabs :on="$tab" :tabs="['matrix' => 'Portfolio matrix', 'pipeline' => ['Savings pipeline', array_sum(array_column($pipeline, 'n'))]]" />
    @if ($tab === 'matrix')
        <div class="grid g-1-1" style="align-items:start">
            <x-card title="Kraljic portfolio matrix" sub="Bubble size is spend">{!! $matrix !!}</x-card>
            <x-card :flush="true">
                <x-slot:act><span class="faint sm">Top categories by spend</span></x-slot:act>
                <div class="tbl-wrap" style="max-height:420px;overflow:auto"><table class="tbl"><thead><tr><th>Category</th><th class="num">Spend</th><th class="num hide-md">Suppliers</th><th>Strategy</th></tr></thead><tbody>
                    @foreach ($rows->take(20) as $r)
                        <tr class="click" wire:click="openCategory({{ $r['category']->id }})" tabindex="0">
                            <td class="tmain"><div class="t1">{{ $r['category']->name }}</div></td>
                            <td class="num mono">{{ $fmt($r['spend']) }}</td>
                            <td class="num mono hide-md">{{ $r['suppliers'] }}</td>
                            <td><span class="badge b-{{ ['strategic' => 'bad', 'leverage' => 'ok', 'bottleneck' => 'warn', 'routine' => 'info'][$r['quadrant']] }}">{{ \App\Services\CategoryStrategy::QUADRANTS[$r['quadrant']][0] }}</span></td>
                        </tr>
                    @endforeach
                </tbody></table></div>
            </x-card>
        </div>
    @else
        <div class="strip" style="margin-bottom:var(--s4)">
            @foreach ($pipeline as $k => $st)
                <div class="strip-i"><span class="strip-l">{{ $st['label'] }}</span><span class="strip-v">{{ $fmt($st['cents']) }}</span><span class="strip-s">{{ $st['n'] }} initiatives&nbsp;</span></div>
            @endforeach
        </div>
        <x-card :flush="true">
            @if ($initiatives->isEmpty())<div class="card-b"><x-empty icon="award" title="No savings initiatives yet" text="Open a category and add an initiative to build the pipeline." /></div>
            @else<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Initiative</th><th class="hide-md">Category</th><th>Lever</th><th class="num">Target</th><th>Stage</th><th></th></tr></thead><tbody>
                @foreach ($initiatives as $i)
                    <tr><td class="tmain"><div class="t1">{{ $i->title }}</div></td>
                        <td class="hide-md">{{ $i->category?->name ?? '-' }}</td>
                        <td>{{ \App\Models\SavingsInitiative::LEVERS[$i->lever] ?? $i->lever }}</td>
                        <td class="num mono">{{ $fmt($i->target_cents) }}</td>
                        <td><span class="badge b-{{ ['identified' => 'info', 'in_progress' => 'warn', 'realized' => 'ok'][$i->stage] }}">{{ \App\Models\SavingsInitiative::STAGES[$i->stage] }}</span></td>
                        <td class="num">@perm('catalog', 'E')@if ($i->stage !== 'realized')<button class="btn btn-sm" wire:click="advanceInitiative({{ $i->id }})">Advance</button>@endif<button class="icon-btn" wire:click="deleteInitiative({{ $i->id }})" aria-label="Remove"><x-icon name="trash" :size="14" /></button>@endperm</td></tr>
                @endforeach
            </tbody></table></div>@endif
        </x-card>
    @endif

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
                <x-card title="Category plan" :flush="true"><div class="card-b stack">
                    <x-field label="Strategy" for="c-strat"><select id="c-strat" class="input" wire:model="f.strategy">@foreach (\App\Services\CategoryStrategy::QUADRANTS as $k => $v)<option value="{{ $k }}">{{ $v[0] }}</option>@endforeach</select></x-field>
                    <div class="grid-2"><x-field label="Savings target" for="c-target" :opt="true"><input id="c-target" class="input mono" wire:model="f.target" placeholder="0.00"></x-field><x-field label="Review on" for="c-review" :opt="true"><input id="c-review" type="date" class="input" wire:model="f.review_on"></x-field></div>
                    <x-field label="Category lead" for="c-lead" :opt="true"><select id="c-lead" class="input" wire:model="f.lead_id"><option value="">Unassigned</option>@foreach ($leads as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</select></x-field>
                    <x-field label="Note" for="c-note" :opt="true"><input id="c-note" class="input" wire:model="f.note" placeholder="Approach for this category"></x-field>
                    <button class="btn btn-p" wire:click="savePlan">Save plan</button>
                </div></x-card>
                @endperm

                <x-card title="Savings initiatives" :flush="true">
                    @if ($drawer['initiatives']->isEmpty())<div class="card-b faint">None yet.</div>
                    @else<ul class="list">@foreach ($drawer['initiatives'] as $i)<li><span class="badge b-{{ ['identified' => 'info', 'in_progress' => 'warn', 'realized' => 'ok'][$i->stage] }}">{{ \App\Models\SavingsInitiative::STAGES[$i->stage] }}</span><div class="grow"><div class="t1">{{ $i->title }}</div><div class="t2">{{ \App\Models\SavingsInitiative::LEVERS[$i->lever] ?? $i->lever }} · {{ $fmt($i->target_cents) }}</div></div>@perm('catalog', 'E')@if ($i->stage !== 'realized')<button class="btn btn-sm" wire:click="advanceInitiative({{ $i->id }})">Advance</button>@endif @endperm</li>@endforeach</ul>@endif
                    @perm('catalog', 'E')<div class="card-b stack" style="gap:8px"><div class="lbl">Add initiative</div><input class="input" wire:model="inf.title" placeholder="e.g. Consolidate to two suppliers"><div class="grid-2"><select class="input" wire:model="inf.lever">@foreach (\App\Models\SavingsInitiative::LEVERS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select><input class="input mono" wire:model="inf.target" placeholder="Target"></div><button class="btn btn-p" wire:click="addInitiative">Add initiative</button></div>@endperm
                </x-card>

                <x-card title="Top suppliers" :flush="true">
                    @if ($drawer['suppliers']->isEmpty())<div class="card-b faint">No suppliers in this category.</div>
                    @else<ul class="list">@foreach ($drawer['suppliers'] as $s)<li class="click" data-href="{{ route('suppliers.show', $s->id) }}" tabindex="0"><div class="grow"><div class="t1">{{ $s->name }}</div></div><x-badge :status="$s->status" /></li>@endforeach</ul>@endif
                </x-card>
            </div>
            <x-slot:foot><button class="btn" wire:click="close">Close</button></x-slot:foot>
        </x-drawer>
    @endif
</div>
