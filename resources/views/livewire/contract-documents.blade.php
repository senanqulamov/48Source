@php use App\Support\Money; use App\Models\ContractDocument; @endphp
<div>
    <x-ph title="Contract documents" desc="The files of every contract in one list, with their versions, and the contracts that end soon. Files are uploaded and amendments are made on the contract itself. Clauses and templates give draft contracts their text." :crumbs="[['Contracts', route('contracts.index')], ['Contract documents']]" />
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
    @elseif ($tab === 'clauses')
        @if ($canEdit)<div class="row" style="justify-content:flex-end;margin-bottom:12px"><button type="button" class="btn btn-p" wire:click="clause"><x-icon name="plus" />New clause</button></div>@endif
        @if ($clauses->isEmpty())<x-card><x-empty icon="file" title="No clauses yet" text="A clause is one agreed paragraph of a contract: payment, delivery, warranty, penalties. Templates are built from clauses.">@if ($canEdit)<button type="button" class="btn" wire:click="usual">Add the usual clauses</button>@endif</x-empty></x-card>
        @else
            <x-card :flush="true"><div class="tbl-wrap"><table class="tbl" style="min-width:0"><thead><tr><th>Clause</th><th class="hide-sm">Category</th><th>Status</th><th style="width:210px"></th></tr></thead><tbody>
                @foreach ($clauses as $cl)
                    <tr wire:key="cl-{{ $cl->id }}" @class(['off' => ! $cl->is_active])><td class="tmain"><div class="t1">{{ $cl->title }}</div><div class="cl-body">{{ $cl->body }}</div></td><td class="hide-sm"><span class="tag">{{ $cl->category }}</span></td>
                        <td><x-badge :status="$cl->is_active ? 'ok' : 'mute'" :label="$cl->is_active ? 'In use' : 'Switched off'" /></td>
                        <td class="num" style="white-space:nowrap">@if ($canEdit)<span style="display:inline-flex;gap:6px;align-items:center"><button type="button" class="btn btn-sm" wire:click="clause({{ $cl->id }})">Edit</button><button type="button" class="btn btn-sm" wire:click="toggleClause({{ $cl->id }})">{{ $cl->is_active ? 'Switch off' : 'Switch on' }}</button><button type="button" class="icon-btn" wire:click="deleteClause({{ $cl->id }})" wire:confirm="Delete this clause?" aria-label="Delete clause" title="Delete"><x-icon name="trash" :size="15" /></button></span>@endif</td></tr>
                @endforeach
            </tbody></table></div></x-card>
        @endif
    @elseif ($tab === 'templates')
        @if ($canEdit)<div class="row" style="justify-content:flex-end;margin-bottom:12px"><button type="button" class="btn btn-p" wire:click="tpl"><x-icon name="plus" />New template</button></div>@endif
        @if ($templates->isEmpty())<x-card><x-empty icon="file" title="No templates yet" text="A template is a set of clauses in order. On a draft contract, Use a template puts its text into the terms." /></x-card>
        @else
            <div class="stack" style="gap:12px">
                @foreach ($templates as $t)
                    <x-card wire:key="tp-{{ $t->id }}" :title="$t->name" :sub="$t->description">
                        <x-slot:act>@if ($canEdit)<button type="button" class="btn btn-sm" wire:click="tpl({{ $t->id }})">Edit</button><button type="button" class="icon-btn" wire:click="deleteTpl({{ $t->id }})" wire:confirm="Delete this template? Contracts that used it keep their text." aria-label="Delete template" title="Delete"><x-icon name="trash" :size="15" /></button>@endif</x-slot:act>
                        <ol class="tp-list">@foreach ((array) $t->clause_ids as $cid)@if ($cl = $clauses->firstWhere('id', $cid))<li @class(['muted' => ! $cl->is_active])>{{ $cl->title }}@if (! $cl->is_active) <span class="tag">Switched off</span>@endif</li>@endif @endforeach</ol>
                    </x-card>
                @endforeach
            </div>
        @endif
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
    @if ($modal === 'clause')
        <x-modal :title="$editId ? 'Edit clause' : 'New clause'" :wide="true">
            <form class="stack" wire:submit="saveClause" id="clForm" novalidate>
                <div class="fin-two"><x-field label="Title" for="clTitle"><input id="clTitle" class="input" wire:model="d.title" maxlength="160" autofocus></x-field>
                    <x-field label="Category" for="clCat"><input id="clCat" class="input" wire:model="d.category" maxlength="60" list="clCats"><datalist id="clCats">@foreach (['General', 'Payment', 'Delivery', 'Quality and warranty', 'Liability', 'Termination', 'Confidentiality', 'Disputes'] as $cat)<option value="{{ $cat }}"></option>@endforeach</datalist></x-field></div>
                <x-field label="Text" for="clBody" help="Words in double braces are filled in from the contract."><textarea id="clBody" class="textarea" rows="8" wire:model="d.body"></textarea></x-field>
                <div class="row wrap" style="gap:6px">@foreach ($placeholders as $ph => $what)<span class="tag" title="{{ $what }}"><span class="mono">{{ $ph }}</span></span>@endforeach</div>
            </form>
            <x-slot:foot><button type="button" class="btn" x-on:click="bye()">Cancel</button><button type="submit" form="clForm" class="btn btn-p">Save clause</button></x-slot:foot>
        </x-modal>
    @elseif ($modal === 'tpl')
        <x-modal :title="$editId ? 'Edit template' : 'New template'" :wide="true">
            <form class="stack" wire:submit="saveTpl" id="tpForm" novalidate>
                <div class="fin-two"><x-field label="Name" for="tpName"><input id="tpName" class="input" wire:model="d.name" maxlength="160" autofocus></x-field>
                    <x-field label="Description" for="tpDesc" :opt="true"><input id="tpDesc" class="input" wire:model="d.description" maxlength="300"></x-field></div>
                <div class="fin-two">
                    <div class="field"><label>Clause library</label><div class="cl-pick">
                        @forelse ($clauses->where('is_active', true) as $cl)<label class="row fin-check" wire:key="pk-{{ $cl->id }}"><input type="checkbox" class="chk" @checked(in_array($cl->id, $picked, true)) wire:click="pickClause({{ $cl->id }})"><span>{{ $cl->title }} <span class="muted sm">{{ $cl->category }}</span></span></label>
                        @empty<p class="muted">Add clauses on the Clause library tab first.</p>@endforelse
                    </div></div>
                    <div class="field"><label>In this template, in order</label>
                        @if (! $picked)<p class="muted">Tick clauses on the left.</p>@endif
                        <ol class="tp-list">@foreach ($picked as $i => $cid)@if ($cl = $clauses->firstWhere('id', $cid))<li wire:key="or-{{ $cid }}"><span style="flex:1">{{ $cl->title }}</span><button type="button" class="icon-btn" wire:click="moveClause({{ $cid }}, -1)" aria-label="Move up" title="Move up" @disabled($i === 0)><x-icon name="up" :size="14" /></button><button type="button" class="icon-btn" wire:click="moveClause({{ $cid }}, 1)" aria-label="Move down" title="Move down" @disabled($i === count($picked) - 1)><x-icon name="down" :size="14" /></button></li>@endif @endforeach</ol>
                    </div>
                </div>
            </form>
            <x-slot:foot><button type="button" class="btn" x-on:click="bye()">Cancel</button><button type="submit" form="tpForm" class="btn btn-p">Save template</button></x-slot:foot>
        </x-modal>
    @endif
</div>
