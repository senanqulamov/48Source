<div>
    <x-ph title="Supplier risk" desc="A composite score per supplier from rating, delivery, disputes, compliance and spend concentration. Open a supplier to act on it." :crumbs="[['Supplier risk']]">
        <a href="{{ route('sup360.index') }}" class="btn" wire:navigate>Supplier 360</a>
        <button type="button" class="btn" wire:click="export"><x-icon name="download" />Export</button>
        @perm('suppliers', 'E')<button type="button" class="btn btn-p" wire:click="recompute" wire:loading.attr="disabled"><x-icon name="refresh" />Recalculate</button>@endperm
    </x-ph>
    <x-strip :items="$strip" />
    @if ($neverScored)
        <x-empty icon="shield" title="Risk is not scored yet" text="Run the first calculation to score every supplier from the records already on file.">@perm('suppliers', 'E')<button class="btn btn-p" wire:click="recompute"><x-icon name="refresh" />Recalculate now</button>@endperm</x-empty>
    @else
        <x-tabs :on="$tab" :tabs="['register' => ['Risk register', $scores->count()], 'mitigation' => ['Mitigation', $tasks->count()], 'alerts' => ['Alerts', $alerts->count()]]" />
        @if ($tab === 'register')
            <div class="tabs" role="tablist" style="margin-bottom:var(--s3)">
                @foreach ($quick as $k => [$l, $n])<button type="button" role="tab" aria-selected="{{ $band === $k ? 'true' : 'false' }}" class="tab {{ $band === $k ? 'on' : '' }}" wire:click="$set('band', '{{ $k }}')">{{ $l }}<span class="n">{{ $n }}</span></button>@endforeach
            </div>
            <x-card :flush="true">
                @if ($scores->isEmpty())<div class="card-b"><x-empty icon="check" title="Nothing in this band" text="No suppliers match this risk band." /></div>
                @else<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Supplier</th><th class="num">Score</th><th>Band</th><th class="hide-md" style="width:30%">Risk level</th><th></th></tr></thead><tbody>
                    @foreach ($scores as $s)
                        <tr class="click" wire:click="openSupplier({{ $s->supplier_id }})" tabindex="0">
                            <td class="tmain"><div class="t1">{{ $s->supplier?->name }}</div><div class="t2 mono">updated {{ $s->computed_at?->diffForHumans() }}</div></td>
                            <td class="num"><b class="mono">{{ $s->total }}</b><span class="faint">/100</span></td>
                            <td><x-badge :status="$s->tone()" :label="\App\Models\SupplierRiskScore::BANDS[$s->band] ?? $s->band" /></td>
                            <td class="hide-md"><div class="prog {{ $s->tone() === 'ok' ? 'ok' : $s->tone() }}" style="width:100%"><i style="width:{{ $s->total }}%"></i></div></td>
                            <td class="num"><x-icon name="right" /></td>
                        </tr>
                    @endforeach
                </tbody></table></div>@endif
            </x-card>
        @elseif ($tab === 'mitigation')
            <x-card :flush="true">
                @if ($tasks->isEmpty())<div class="card-b"><x-empty icon="check" title="No open tasks" text="Open a supplier and add a mitigation task, or request documents." /></div>
                @else<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Task</th><th>Supplier</th><th>Due</th><th></th></tr></thead><tbody>
                    @foreach ($tasks as $a)
                        <tr><td class="tmain"><div class="t1">{{ $a->title }}</div>@if ($a->detail)<div class="t2">{{ $a->detail }}</div>@endif</td>
                            <td>{{ $a->supplier?->name }}</td>
                            <td style="white-space:nowrap">{{ $a->due_on?->format('j M Y') }}<div class="t2" @if ($a->due_on?->isPast()) style="color:var(--bad)" @endif>{{ $a->due_on?->diffForHumans(['parts' => 1]) }}</div></td>
                            <td class="num">@perm('suppliers', 'E')<button class="btn btn-sm" wire:click="completeTask({{ $a->id }})">Mark done</button>@endperm</td></tr>
                    @endforeach
                </tbody></table></div>@endif
            </x-card>
        @else
            <x-card :flush="true">
                @if ($alerts->isEmpty())<div class="card-b faint">No open risk alerts.</div>
                @else<ul class="list">@foreach ($alerts as $a)
                    <li class="click" wire:click="openSupplier({{ $a->supplier_id }})" tabindex="0"><x-badge :status="$a->severity" :label="$a->severity === 'bad' ? 'High' : 'Watch'" /><div class="grow"><div class="t1">{{ $a->supplier?->name }}</div><div class="t2">{{ $a->detail }}</div></div>@perm('suppliers', 'E')<button class="btn btn-sm" wire:click.stop="ack({{ $a->id }})">Acknowledge</button>@endperm</li>
                @endforeach</ul>@endif
            </x-card>
        @endif
    @endif

    @if ($modal === 'supplier' && $drawer)
        <x-drawer :title="$drawer['supplier']->name">
            <div class="stack">
                @if ($drawer['score'])
                    <div class="row" style="justify-content:space-between;align-items:center"><div><div class="ph-t" style="font-size:28px">{{ $drawer['score']->total }}<span class="faint" style="font-size:16px">/100</span></div></div><x-badge :status="$drawer['score']->tone()" :label="\App\Models\SupplierRiskScore::BANDS[$drawer['score']->band] ?? $drawer['score']->band" /></div>
                    <div class="stack" style="gap:8px">
                        @foreach ($drawer['drivers'] as $d)
                            <div class="hb"><span class="sm" style="width:110px">{{ $d['label'] }}</span><div class="prog {{ $d['tone'] }}" style="flex:1"><i style="width:{{ $d['value'] }}%"></i></div><span class="mono sm num" style="width:42px">{{ $d['value'] }}</span></div>
                        @endforeach
                    </div>
                    <x-facts :items="[
                        ['Late deliveries', ($drawer['facts']['late'] ?? 0) . ' of ' . ($drawer['facts']['deliveries'] ?? 0), '', true],
                        ['Disputed invoices', ($drawer['facts']['disputed'] ?? 0) . ' of ' . ($drawer['facts']['invoices'] ?? 0), '', true],
                        ['Expired documents', $drawer['facts']['expired_docs'] ?? 0, '', true],
                        ['Share of spend', round(($drawer['facts']['share_bp'] ?? 0) / 100) . '%', '', true],
                    ]" />
                @else
                    <p class="faint">Not scored yet. Run Recalculate.</p>
                @endif

                @perm('suppliers', 'E')
                <div class="row" style="gap:8px;flex-wrap:wrap">
                    <button class="btn btn-sm" wire:click="requestDocuments"><x-icon name="file" :size="14" />Request documents</button>
                    <a class="btn btn-sm" href="{{ route('suppliers.show', $drawer['supplier']->id) }}" wire:navigate><x-icon name="building" :size="14" />Supplier 360</a>
                </div>
                @endperm

                <x-card title="Open mitigation tasks" :flush="true">
                    @if ($drawer['tasks']->isEmpty())<div class="card-b faint">None open.</div>
                    @else<ul class="list">@foreach ($drawer['tasks'] as $a)<li><div class="grow"><div class="t1">{{ $a->title }}</div><div class="t2">due {{ $a->due_on?->format('j M Y') }}</div></div>@perm('suppliers', 'E')<button class="btn btn-sm" wire:click="completeTask({{ $a->id }})">Done</button>@endperm</li>@endforeach</ul>@endif
                </x-card>

                @perm('suppliers', 'E')
                <div class="stack" style="gap:8px">
                    <div class="lbl">Add a mitigation task</div>
                    <input class="input" wire:model="t.title" placeholder="e.g. Second-source this supplier">
                    <div class="grid-2"><input class="input" type="date" wire:model="t.due_on"><button class="btn btn-p" wire:click="addTask">Add task</button></div>
                </div>
                @endperm
            </div>
            <x-slot:foot><button class="btn" wire:click="close">Close</button></x-slot:foot>
        </x-drawer>
    @endif
</div>
