<div>
    <x-ph title="Supplier risk" desc="A composite score per supplier from rating, delivery, disputes, compliance and spend concentration." :crumbs="[['Supplier risk']]">
        <button type="button" class="btn" wire:click="export"><x-icon name="download" />Export</button>
        @perm('suppliers', 'E')<button type="button" class="btn btn-p" wire:click="recompute" wire:loading.attr="disabled"><x-icon name="refresh" />Recalculate</button>@endperm
    </x-ph>
    <x-strip :items="$strip" />
    @if ($neverScored)
        <x-empty icon="shield" title="Risk is not scored yet" text="Run the first calculation to score every supplier from the records already on file.">@perm('suppliers', 'E')<button class="btn btn-p" wire:click="recompute"><x-icon name="refresh" />Recalculate now</button>@endperm</x-empty>
    @else
        <div class="tabs" role="tablist" style="margin-bottom:var(--s3)">
            @foreach ($quick as $k => [$l, $n])<button type="button" role="tab" aria-selected="{{ $band === $k ? 'true' : 'false' }}" class="tab {{ $band === $k ? 'on' : '' }}" wire:click="$set('band', '{{ $k }}')">{{ $l }}<span class="n">{{ $n }}</span></button>@endforeach
        </div>
        <div class="grid g-2-1" style="align-items:start">
            <x-card :flush="true">
                @if ($scores->isEmpty())<x-empty icon="check" title="Nothing in this band" text="No suppliers match this risk band." />
                @else<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Supplier</th><th class="num">Score</th><th>Band</th><th class="hide-md">Drivers</th></tr></thead><tbody>
                    @foreach ($scores as $s)
                        <tr class="click" data-href="{{ route('suppliers.show', $s->supplier_id) }}" tabindex="0">
                            <td class="tmain"><div class="t1">{{ $s->supplier?->name }}</div><div class="t2 mono">{{ $s->computed_at?->diffForHumans() }}</div></td>
                            <td class="num"><b class="mono">{{ $s->total }}</b><span class="faint">/100</span></td>
                            <td><x-badge :status="$s->tone()" :label="\App\Models\SupplierRiskScore::BANDS[$s->band] ?? $s->band" /></td>
                            <td class="hide-md"><div class="row" style="gap:10px;flex-wrap:wrap">
                                @foreach (['financial' => 'Fin', 'delivery' => 'Del', 'quality' => 'Qual', 'compliance' => 'Comp', 'concentration' => 'Conc'] as $dim => $short)
                                    <span title="{{ ucfirst($dim) }}" style="display:inline-flex;align-items:center;gap:4px"><span class="faint sm">{{ $short }}</span><span class="prog {{ $s->$dim >= 60 ? 'bad' : ($s->$dim >= 35 ? 'warn' : 'ok') }}" style="width:42px"><i style="width:{{ $s->$dim }}%"></i></span></span>
                                @endforeach
                            </div></td>
                        </tr>
                    @endforeach
                </tbody></table></div>@endif
            </x-card>
            <x-card title="Open alerts" sub="Refreshed on each calculation" :flush="true">
                @if ($alerts->isEmpty())<div class="card-b faint">No open risk alerts.</div>
                @else<ul class="list">@foreach ($alerts as $a)
                    <li><x-badge :status="$a->severity" :label="$a->severity === 'bad' ? 'High' : 'Watch'" /><div class="grow"><div class="t1">{{ $a->supplier?->name }}</div><div class="t2">{{ $a->detail }}</div></div>@perm('suppliers', 'E')<button class="btn btn-sm" wire:click="ack({{ $a->id }})">Acknowledge</button>@endperm</li>
                @endforeach</ul>@endif
            </x-card>
        </div>
    @endif
</div>
