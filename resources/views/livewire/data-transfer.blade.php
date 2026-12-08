@php
    $names = ['Import or export', 'Which list', $mode === 'export' ? 'Columns and format' : 'Template and file', 'Progress', 'Result'];
@endphp
<div class="dx">
    <x-ph title="Import / export" desc="Bring lists in from Excel or CSV, or take them out. Five short steps, and nothing is saved until you start the import." :crumbs="[['Import / export']]">
        @if ($step > 1)<button type="button" class="btn" wire:click="restart"><x-icon name="refresh" />Start again</button>@endif
    </x-ph>

    <ol class="steps dx-steps" style="list-style:none;padding:0">
        @foreach ($names as $i => $n)
            <li @class(['step', 'on' => $step === $i + 1, 'done' => $step > $i + 1])><span class="sn">@if ($step > $i + 1)<x-icon name="check" :size="12" />@else{{ $i + 1 }}@endif</span><b>{{ $n }}</b></li>
        @endforeach
    </ol>

    @if ($step === 1)
        <div class="dx-two" wire:key="s1">
            <button type="button" class="dx-big" wire:click="choose('import')"><span class="dx-ic"><x-icon name="upload" :size="26" /></span><b>Import</b><span>Bring suppliers, categories, products or budgets in from a file. You get a template for each.</span></button>
            <button type="button" class="dx-big" wire:click="choose('export')"><span class="dx-ic"><x-icon name="download" :size="26" /></span><b>Export</b><span>Take any list out as Excel or CSV: suppliers, requests, orders, invoices, contracts and more.</span></button>
        </div>
        @if ($history->isNotEmpty())
            <x-card title="Latest imports and exports" :flush="true" style="margin-top:16px">
                <div class="tbl-wrap"><table class="tbl compact"><thead><tr><th>When</th><th>What</th><th>By</th></tr></thead><tbody>
                    @foreach ($history as $h)<tr wire:key="h-{{ $h->id }}"><td class="muted" style="white-space:nowrap">{{ $h->created_at->format('j M Y, H:i') }}</td><td><asis-48>{{ $h->action }}</asis-48></td><td><asis-48>{{ $h->actor_name }}</asis-48></td></tr>@endforeach
                </tbody></table></div>
            </x-card>
        @endif
    @elseif ($step === 2)
        <div wire:key="s2">
            <h2 class="dx-h">{{ $mode === 'import' ? 'What do you want to import?' : 'What do you want to export?' }}</h2>
            @if (! $sets)<x-empty icon="lock" title="Nothing you can use here" text="Your role cannot do this for any list. Ask an administrator." />@endif
            <div class="dx-grid">
                @foreach ($sets as $k => $s)
                    <button type="button" class="dx-set" wire:key="set-{{ $k }}" wire:click="pick('{{ $k }}')"><span class="dx-ic sm"><x-icon :name="$s[2]" :size="18" /></span><span><b>{{ $s[0] }}</b><span>{{ $s[1] }}</span></span><x-icon name="right" :size="16" /></button>
                @endforeach
            </div>
            @if ($mode === 'import')<x-note>Requests, orders, invoices, contracts and requisitions are created inside 48Source, where their approvals and rules apply. They can be exported, not imported.</x-note>@endif
            <div class="row" style="margin-top:16px"><button type="button" class="btn" wire:click="back"><x-icon name="left" />Back</button></div>
        </div>
    @elseif ($step === 3 && $mode === 'import')
        <div wire:key="s3i" class="stack">
            <x-card title="The file looks like this" :sub="$info[0]" :flush="true">
                <div class="dx-sheet"><table><thead><tr><th class="dx-rn"></th>@foreach ($columns as $i => $c)<th>{{ chr(65 + $i) }}</th>@endforeach</tr></thead><tbody>
                    <tr><td class="dx-rn">1</td>@foreach ($columns as $c)<td class="dx-hd"><asis-48>{{ $c[0] }}</asis-48>@if ($c[1])<span class="dx-req" title="Required">*</span>@endif</td>@endforeach</tr>
                    <tr><td class="dx-rn">2</td>@foreach ($columns as $c)<td><asis-48>{{ $c[3] }}</asis-48></td>@endforeach</tr>
                    <tr><td class="dx-rn">3</td>@foreach ($columns as $c)<td class="faint">...</td>@endforeach</tr>
                </tbody></table></div>
                <dl class="dx-cols">@foreach ($columns as $c)<div><dt><asis-48>{{ $c[0] }}</asis-48> @if ($c[1])<x-badge status="warn" label="Required" />@else<x-badge status="mute" label="Optional" />@endif</dt><dd>{{ $c[2] }}</dd></div>@endforeach</dl>
                <div class="dx-foot"><span class="muted sm">The first row holds the column names exactly as shown. One row per record under it.</span><span class="sp"></span><button type="button" class="btn" wire:click="template('csv')"><x-icon name="download" />CSV template</button><button type="button" class="btn btn-p" wire:click="template('xlsx')"><x-icon name="download" />Excel template</button></div>
            </x-card>
            <x-card title="Your file">
                @if ($total === 0)
                    <label class="drop dx-drop" for="dxFile" x-data="{ over: false }" x-bind:class="{ over: over }" x-on:dragover.prevent="over = true" x-on:dragleave.prevent="over = false" x-on:drop.prevent="over = false; $refs.f.files = $event.dataTransfer.files; $refs.f.dispatchEvent(new Event('change'))">
                        <x-icon name="upload" :size="24" /><b>Drop the filled file here, or click to choose</b><span>Excel (.xlsx) or CSV, up to 4 MB and 5,000 rows</span>
                        <input id="dxFile" x-ref="f" type="file" class="sr" wire:model="file" accept=".xlsx,.csv">
                    </label>
                    <div class="dx-up" wire:loading.flex wire:target="file"><span class="dx-spin"></span>Uploading the file</div>
                    @error('file')<p class="err" style="margin-top:8px">{{ $message }}</p>@enderror
                    <div class="row" style="margin-top:14px"><button type="button" class="btn" wire:click="back"><x-icon name="left" />Back</button><span class="sp"></span><button type="button" class="btn btn-p" wire:click="check" wire:loading.attr="disabled" wire:target="file,check" @disabled(! $file)><x-icon name="search" />Check the file</button></div>
                @else
                    <x-note kind="ok"><b>{{ number_format($total) }}</b> <span>rows found. The columns match the template. Nothing is saved yet.</span></x-note>
                    <div class="tbl-wrap" style="margin-top:12px"><table class="tbl compact"><thead><tr>@foreach ($columns as $c)<th><asis-48>{{ $c[0] }}</asis-48></th>@endforeach</tr></thead><tbody>
                        @foreach ($preview as $i => $row)<tr wire:key="pv-{{ $i }}">@foreach ($columns as $c)<td><asis-48>{{ $row[$c[0]] ?? '' }}</asis-48></td>@endforeach</tr>@endforeach
                    </tbody></table></div>
                    @if ($total > count($preview))<p class="muted sm" style="margin-top:8px">Only the first rows are shown.</p>@endif
                    <div class="row" style="margin-top:14px"><button type="button" class="btn" wire:click="pick('{{ $set }}')"><x-icon name="left" />Another file</button><span class="sp"></span><button type="button" class="btn btn-p" wire:click="start"><x-icon name="upload" />Start the import</button></div>
                @endif
            </x-card>
        </div>
    @elseif ($step === 3)
        <div wire:key="s3e" class="stack">
            <x-card title="What the file will hold" :sub="$info[0]">
                <div class="dx-count"><b>{{ number_format($total) }}</b><span>rows will be in the file</span></div>
                <div class="muted sm" style="margin:14px 0 6px">Columns</div>
                <div class="row wrap" style="gap:6px">@foreach ($head as $h)<span class="chip"><asis-48>{{ $h }}</asis-48></span>@endforeach</div>
                <div class="muted sm" style="margin:16px 0 6px">Format</div>
                <div class="seg" role="group" aria-label="Format"><button type="button" @class(['on' => $format === 'xlsx']) wire:click="$set('format', 'xlsx')">Excel (.xlsx)</button><button type="button" @class(['on' => $format === 'csv']) wire:click="$set('format', 'csv')">CSV</button></div>
                <div class="row" style="margin-top:18px"><button type="button" class="btn" wire:click="back"><x-icon name="left" />Back</button><span class="sp"></span><button type="button" class="btn btn-p" wire:click="start" @disabled($total === 0)><x-icon name="download" />Start the export</button></div>
            </x-card>
        </div>
    @elseif ($step === 4 && $mode === 'import')
        @php $pct = $total ? min(100, (int) floor($done * 100 / $total)) : 0; @endphp
        <div wire:key="s4i" class="card dx-run" x-data="{ async run() { try { while (! (await $wire.work())) {} } catch (e) {} } }" x-init="run()">
            <div class="dx-ring" style="--p: {{ $pct }}"><b>{{ $pct }}%</b></div>
            <h2><span>Importing</span> <span class="dx-what">{{ $info[0] }}</span></h2>
            <p class="muted"><span>Rows done</span> <b>{{ number_format($done) }} / {{ number_format($total) }}</b></p><p class="muted sm">Keep this page open.</p>
            <div class="prog dx-prog"><i style="width: {{ $pct }}%"></i></div>
            <div class="dx-nums"><div class="ok"><b>{{ number_format($saved) }}</b><span>saved</span></div><div @class(['bad' => $skipped > 0])><b>{{ number_format($skipped) }}</b><span>skipped</span></div><div><b>{{ number_format(max(0, $total - $done)) }}</b><span>left</span></div></div>
            @if ($problems)<ul class="dx-log">@foreach (array_slice($problems, -3) as $i => $p)<li wire:key="pl-{{ count($problems) - 3 + $i }}"><asis-48>{{ $p }}</asis-48></li>@endforeach</ul>@endif
        </div>
    @elseif ($step === 4)
        <div wire:key="s4e" class="card dx-run" x-data x-init="$wire.download()">
            <div class="dx-ring spin"><x-icon name="download" :size="22" /></div>
            <h2><span>Exporting</span> <span class="dx-what">{{ $info[0] }}</span></h2>
            <ul class="dx-stages"><li class="done"><x-icon name="check" :size="14" /><b>{{ number_format($total) }}</b> <span>rows counted</span></li><li class="now"><span class="dx-spin"></span>Writing the file</li><li>Sending it to your browser</li></ul>
        </div>
    @else
        <div wire:key="s5" class="card dx-run dx-end">
            <div @class(['dx-ring', 'full', 'warn' => $mode === 'import' && $saved === 0])><x-icon :name="$mode === 'import' && $saved === 0 ? 'alert' : 'check'" :size="26" /></div>
            @if ($mode === 'import')
                <h2>{{ $saved > 0 ? 'The import is finished' : 'Nothing was imported' }}</h2>
                <div class="dx-nums"><div class="ok"><b>{{ number_format($saved) }}</b><span>saved</span></div><div @class(['bad' => $skipped > 0])><b>{{ number_format($skipped) }}</b><span>skipped</span></div></div>
                @if ($set === 'suppliers' && $saved > 0)<p class="muted">The new suppliers wait for approval before they can be invited.</p>@endif
            @else
                <h2>The export is ready</h2>
                <p class="muted"><b>{{ number_format($total) }}</b> <span>rows were written. The file is in your downloads.</span></p>
            @endif
            <div class="row wrap" style="justify-content:center;gap:8px;margin-top:6px">
                @if ($mode === 'export')<button type="button" class="btn" wire:click="download"><x-icon name="download" />Download again</button>@endif
                @if ($seeUrl && ($mode === 'export' || $saved > 0))<a class="btn btn-p" href="{{ $seeUrl }}" wire:navigate><x-icon name="eye" />{{ $mode === 'import' ? 'See what was imported' : 'Open the list' }}</a>@endif
                <button type="button" class="btn" wire:click="restart"><x-icon name="refresh" />{{ $mode === 'import' ? 'Import something else' : 'Export something else' }}</button>
            </div>
            @if ($problems)
                <div class="dx-skips"><div class="muted sm">Skipped rows and why (200 at most)</div><ul class="dx-log all">@foreach ($problems as $i => $p)<li wire:key="pe-{{ $i }}"><asis-48>{{ $p }}</asis-48></li>@endforeach</ul></div>
            @endif
        </div>
    @endif
</div>
