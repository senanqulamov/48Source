@php use App\Support\Money; use App\Models\ContractDocument; @endphp
<div>
    <x-ph title="Contract documents" desc="The files of every contract in one list, with their versions, and the contracts that end soon. Files are uploaded and amendments are made on the contract itself." :crumbs="[['Contracts', route('contracts.index')], ['Contract documents']]" />
    <x-strip :items="$strip" />
    <x-tabs :on="$tab" :tabs="$tabs" />
    @if ($tab === 'files')
        <x-dt :lw="$this" :rows="$rows" id="cdocs" search="Search document or contract" label="Search contract documents" noun="documents" :all="$tabs['files'][1]" :quick="$quick" quickLabel="Versions" :facets="$facets" :export="true" :cols="['supplier' => 'Supplier', 'by' => 'Uploaded by', 'size' => 'Size']">
            <x-slot:empty><x-empty icon="paperclip" title="No contract documents yet" text="Open a contract and upload its draft, signed copy or annex on the Documents tab."><a class="btn btn-p" href="{{ route('contracts.index') }}" wire:navigate>Open contracts</a></x-empty></x-slot:empty>
            <x-slot:head><x-th col="title">Document</x-th><th data-c="contract">Contract</th><th class="hide-md" data-c="supplier">Supplier</th><th data-c="kind">Kind</th><x-th col="version" :num="true">Version</x-th><x-th col="created_at" :sort="$sort ?: 'created_at'" cls="hide-sm">Uploaded</x-th><th class="hide-md" data-c="by">Uploaded by</th><th class="hide-md num" data-c="size">Size</th><th style="width:60px"></th></x-slot:head>
            @foreach ($rows as $d)
                <tr wire:key="cdl-{{ $d->id }}" data-plain @class(['off' => ! $d->is_current])>
                    <td class="tmain" data-c="title"><div class="t1">{{ $d->title }}</div><div class="t2">{{ $d->original_name }}</div></td>
                    <td data-c="contract"><a class="mono b" href="{{ route('contracts.show', ['number' => $d->contract->number, 'tab' => 'documents']) }}" wire:navigate>{{ $d->contract->number }}</a><div class="t2">{{ $d->contract->title }}</div></td>
                    <td class="hide-md" data-c="supplier">{{ $d->contract->supplier->name }}</td><td data-c="kind"><span class="tag">{{ ContractDocument::KINDS[$d->kind] }}</span></td>
                    <td class="num mono" data-c="version">{{ $d->version }}</td><td class="hide-sm" data-c="created_at">{{ $d->created_at->format('j M Y') }}</td><td class="hide-md" data-c="by">{{ $d->uploader?->name ?? '-' }}</td><td class="num mono hide-md" data-c="size">{{ $d->sizeLabel() }}</td>
                    <td class="num"><a class="icon-btn" href="{{ route('contracts.document', ['number' => $d->contract->number, 'document' => $d->id]) }}" target="_blank" rel="noopener" aria-label="Download {{ $d->title }}" title="Download"><x-icon name="download" :size="15" /></a></td>
                </tr>
            @endforeach
        </x-dt>
    @else
        <x-dt :lw="$this" :rows="$rows" id="cdrenew" search="Search contract" label="Search contracts" noun="contracts" :all="$tabs['renew'][1]" :export="true" :cols="['supplier' => 'Supplier', 'used' => 'Used', 'owner' => 'Owner']">
            <x-slot:empty><x-empty icon="check" title="No contract ends soon" text="Contracts in force that end within 90 days are listed here." /></x-slot:empty>
            <x-slot:head><th data-c="contract">Contract</th><th class="hide-md" data-c="supplier">Supplier</th><x-th col="ends_on" :sort="$sort ?: 'ends_on'" :dir="$sort ? $dir : 'asc'">Ends</x-th><th class="hide-sm" data-c="used" style="min-width:170px">Used</th><th class="hide-md" data-c="owner">Owner</th><th style="width:130px"></th></x-slot:head>
            @foreach ($rows as $c)
                @php $left = (int) now()->startOfDay()->diffInDays($c->ends_on, false); $pct = $c->ceiling_cents ? (int) min(100, intdiv($c->released_cents * 100, $c->ceiling_cents)) : null; @endphp
                <tr wire:key="cr-{{ $c->id }}" data-plain>
                    <td class="tmain" data-c="contract"><div class="t1">{{ $c->title }}</div><div class="t2 mono">{{ $c->number }}@if ($c->version > 1) <span>· version {{ $c->version }}</span>@endif</div></td>
                    <td class="hide-md" data-c="supplier">{{ $c->supplier->name }}</td>
                    <td data-c="ends_on"><div>{{ $c->ends_on->format('j M Y') }}</div><div class="t2" style="color:var(--{{ $left <= 30 ? 'bad' : 'warn' }})">{{ $left <= 0 ? 'ends today' : $left . ' days left' }}</div></td>
                    <td class="hide-sm" data-c="used">@if ($pct !== null)<div class="row"><span class="mono sm" style="width:40px">{{ $pct }}%</span><div class="prog {{ $pct >= 90 ? 'warn' : 'ok' }}" style="flex:1"><i style="width:{{ $pct }}%"></i></div></div>@else<span class="mono">{{ Money::format($c->released_cents, $c->currency) }}</span>@endif</td>
                    <td class="hide-md" data-c="owner">{{ $c->owner->name }}</td>
                    <td class="num"><a class="btn btn-sm" href="{{ route('contracts.show', ['number' => $c->number, 'tab' => 'amendments']) }}" wire:navigate>Extend</a></td>
                </tr>
            @endforeach
        </x-dt>
    @endif
</div>
