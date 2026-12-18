@php
    use App\Support\Handbook as Book; use App\Support\Money;
    $P = $b['pages']; $procs = $b['processes'];
    $badge = fn (string $label) => '<span class="badge '.(($v = $b['badge'][$label] ?? '') ? 'b-'.$v : '').'">'.e($label).'</span>';
    $lane = fn (array $steps) => collect($steps)->map(fn ($s, $i) => ($i ? '<span class="hb-arrow" aria-hidden="true">&rsaquo;</span>' : '').$badge($s))->implode('');
    $sections = array_filter([
        'start' => ['Start here', 'dash'], 'processes' => ['Processes', 'pulse'], 'pages' => ['Every page', 'cols'], 'lists' => ['Working with lists', 'filter'],
        'statuses' => ['Statuses', 'flag'], 'reminders' => ['Reminders and deadlines', 'bell'], 'tax' => $b['finance'] ? ['Tax and accounts', 'sliders'] : null,
        'access' => $b['matrix'] ? ['Who sees what', 'lock'] : null, 'shortcuts' => ['Keyboard shortcuts', 'panel'], 'questions' => ['Common questions', 'info'], 'words' => ['Words used', 'file'],
    ]);
    $counts = ['processes' => count($procs), 'pages' => count($P), 'questions' => count($b['faq'])];
@endphp
<div class="hbk" x-data="handbook">
    <link rel="stylesheet" href="{{ asset('css/handbook.css') }}?v={{ filemtime(public_path('css/handbook.css')) }}">
    <x-ph title="Handbook" desc="Every process, every page and every status, explained for your role. Search, or pick a topic." :crumbs="[['Help'], ['Handbook']]">
        @if ($admin)
            <label class="row hb-as"><span class="muted sm" style="white-space:nowrap">Show for</span>
                <select class="select" aria-label="Show the handbook for a role" x-on:change="Livewire.navigate('{{ route('handbook') }}' + ($event.target.value === '{{ $me->role }}' ? '' : '?role=' + $event.target.value))">@foreach ($roles as $k => $l)<option value="{{ $k }}" @selected($b['role'] === $k)>{{ $l }}</option>@endforeach</select></label>
        @endif
        <button type="button" class="btn" x-on:click="window.print()"><x-icon name="download" />Print</button>
    </x-ph>
    @unless ($b['own'])<div style="margin-bottom:16px"><x-note kind="info">You are reading the handbook as another role sees it. Links to pages are switched off here.</x-note></div>@endunless

    <x-strip :items="[['l' => 'Processes', 'v' => count($procs), 's' => 'step by step'], ['l' => 'Pages', 'v' => count($P), 's' => 'in your menu'], ['l' => 'Record types', 'v' => count($b['statuses']), 's' => 'with every status explained'], ['l' => 'Common questions', 'v' => count($b['faq']), 's' => 'answered']]" />

    <div class="hb-find"><x-icon name="search" :size="18" /><input type="search" x-model.debounce.150ms="q" x-ref="q" placeholder="Search the handbook: a page, a status, a question" aria-label="Search the handbook" autocomplete="off" x-on:keydown.escape="q = ''"><span class="muted sm" x-show="q.trim()" x-cloak><span x-text="n"></span> <span>found</span></span><button type="button" class="icon-btn" x-show="q" x-cloak x-on:click="q = ''; $refs.q.focus()" aria-label="Clear search"><x-icon name="x" :size="15" /></button></div>

    <div class="hb-grid">
        <nav class="card hb-toc" aria-label="Handbook contents" x-show="!q.trim()">
            <ul class="list">
                @foreach ($sections as $k => [$l, $i])
                    <li class="click" tabindex="0" role="link" :class="(view === '{{ $k }}' || ('{{ $k }}' === 'processes' && view.startsWith('process-'))) && 'on'" x-on:click="go('{{ $k }}')" x-on:keydown.enter="go('{{ $k }}')" data-plain><x-icon :name="$i" /><div class="grow">{{ $l }}</div>@isset($counts[$k])<span class="sb-count">{{ $counts[$k] }}</span>@endisset</li>
                    @if ($k === 'processes')
                        @foreach ($procs as $p)<li class="click hb-sub" tabindex="0" role="link" :class="view === 'process-{{ $p['id'] }}' && 'on'" x-on:click="go('process-{{ $p['id'] }}')" x-on:keydown.enter="go('process-{{ $p['id'] }}')" data-plain><div class="grow">{{ $p['short'] }}</div></li>@endforeach
                    @endif
                @endforeach
            </ul>
        </nav>

        <div class="hb-body" :class="q.trim() && 'hb-wide'">
            <section class="card" x-show="q.trim() && !n" x-cloak><x-empty icon="search" title="Nothing found" text="Try a shorter word." /></section>

            {{-- ============ start ============ --}}
            <div data-v="start" x-show="on('start')">
                <h2 class="hb-h" x-show="q.trim()" x-cloak>Start here</h2>
                @if ($b['first'])
                    <x-card :title="'Your first day'" :sub="$b['roleLabel']" :flush="true" data-e>
                        <ul class="list hb-check">
                            @foreach ($b['first'] as $i => [$text, $to])
                                @php $key = $b['role'].$i; @endphp
                                <li :class="done.includes('{{ $key }}') && 'done'" x-on:click="tick('{{ $key }}')" data-plain><span class="hb-box"><x-icon name="check" :size="13" /></span><div class="grow">{{ $text }}</div><button type="button" class="btn btn-sm" x-on:click.stop="open('{{ $to }}')">Show me</button></li>
                            @endforeach
                        </ul>
                    </x-card>
                @endif
                <div class="grid g-2" style="margin-top:16px;align-items:start">
                    <x-card title="The screen" data-e>
                        <div class="hb-map"><div><b>Menu</b><span>Your pages, in groups. The lime numbers show what is waiting.</span></div><div class="col"><div><b>Top bar</b><span>Search, language, Help, light or dark theme, notifications and your account.</span></div><div><b>Page</b><span>The path and Back at the top, then the title and main buttons, a black band of key figures, and the list or the record.</span></div></div></div>
                    </x-card>
                    <x-card title="Help inside the application" sub="The round i button in the top bar" :flush="true" data-e>
                        <ul class="list"><li><x-icon name="pin" /><div class="grow"><b>Take the tour</b><div class="muted sm">Visit every page of your workspace</div></div></li>
                            <li><x-icon name="sliders" /><div class="grow"><b>Keyboard shortcuts</b><div class="muted sm">Press the question mark key on any page</div></div><button type="button" class="btn btn-sm" x-on:click="go('shortcuts')">Show</button></li>
                            <li><x-icon name="shield" /><div class="grow"><b>Privacy and your data</b><div class="muted sm">What is stored about you and who can see it</div></div><a class="btn btn-sm" href="{{ route('privacy') }}" wire:navigate>Open</a></li></ul>
                    </x-card>
                </div>
                <x-card title="Signing in" style="margin-top:16px" data-e>
                    <ul class="hb-ul"><li>You get an invitation by email with a link to set your password.</li><li>A password needs at least 10 characters, with letters and numbers.</li><li>Two-step sign-in can be turned on under Settings: after your password you enter a code, so a stolen password alone is not enough.</li><li>Choose English, Azerbaijani or Russian with the language button in the top bar.</li></ul>
                </x-card>
                <x-card title="Roles" sub="What you see depends on your role and on what the administrator allows" :flush="true" style="margin-top:16px">
                    <div class="tbl-wrap"><table class="tbl tbl-fit"><thead><tr><th>Role</th><th>Who it is</th><th>Works with</th></tr></thead><tbody>
                        @foreach ($b['roleInfo'] as [$rk, $who, $works])<tr data-e><td class="b">{{ $roles[$rk] ?? $rk }} @if ($rk === $b['role'])<span class="tag">This handbook</span>@endif</td><td class="hb-wrap">{{ $who }}</td><td class="muted hb-wrap">{{ $works }}</td></tr>@endforeach
                    </tbody></table></div>
                </x-card>
            </div>

            {{-- ============ processes ============ --}}
            <div data-v="processes" x-show="on('processes')">
                <h2 class="hb-h">Processes</h2><p class="hb-lead">Each process from the first step to the last, and who does each step.</p>
                <div class="grid g-2">
                    @foreach ($procs as $p)
                        <section class="card hb-pc click" tabindex="0" role="link" x-on:click="go('process-{{ $p['id'] }}')" x-on:keydown.enter="go('process-{{ $p['id'] }}')" data-e data-plain><div class="card-b">
                            <div class="row" style="margin-bottom:8px"><span class="hb-ic"><x-icon :name="$p['icon']" :size="18" /></span><div class="grow"><b class="hb-pn">{{ $p['name'] }}</b></div><x-icon name="right" /></div>
                            <p class="muted" style="margin:0 0 12px">{{ $p['sum'] }}</p>@if ($p['lane'])<div class="hb-lane">{!! $lane($p['lane']) !!}</div>@endif
                        </div></section>
                    @endforeach
                </div>
            </div>

            @foreach ($procs as $p)
                @php $n = count($p['steps']); $people = array_values(array_filter($p['actors'], fn ($a) => $a !== 'system')); $firstPage = $P[$p['steps'][0]['page']] ?? null; @endphp
                <div data-v="process-{{ $p['id'] }}" x-show="on('process-{{ $p['id'] }}')" x-cloak>
                    <div class="row hb-back" x-show="!q.trim()"><button type="button" class="btn btn-sm btn-g" x-on:click="go('processes')"><x-icon name="left" :size="14" />All processes</button></div>
                    <h2 class="hb-h">{{ $p['name'] }}</h2><p class="hb-lead">{{ $p['sum'] }}</p>
                    <div class="stack">
                        <section class="card" x-show="!q.trim()">
                            <div class="card-h"><h2 class="card-t">Who does what, in order</h2><span class="card-s">Choose a number to jump to the step</span><span class="sp"></span>@if ($p['lane'])<div class="hb-lane">{!! $lane($p['lane']) !!}</div>@endif</div>
                            <div class="hb-swim">
                                @foreach ($p['actors'] as $a)
                                    <div class="r" style="grid-template-columns:130px repeat({{ $n }},minmax(44px,1fr))"><div class="n">{{ Book::ACTORS[$a][1] }}</div>
                                        @foreach ($p['steps'] as $i => $s)<div class="c">@if ($s['who'] === $a)<button type="button" class="hb-dot {{ Book::ACTORS[$a][0] }}" x-on:click="step('{{ $p['id'] }}-{{ $i }}')" aria-label="Step {{ $i + 1 }}">{{ $i + 1 }}</button>@endif</div>@endforeach
                                    </div>
                                @endforeach
                            </div>
                        </section>
                        <x-card title="Steps" :flush="true">
                            @foreach ($p['steps'] as $i => $s)
                                @php $pg = $P[$s['page']] ?? null; @endphp
                                <div class="hb-step" id="hb-{{ $p['id'] }}-{{ $i }}" data-e><span class="todo-n">{{ $i + 1 }}</span><div>
                                    <span class="hb-who {{ Book::ACTORS[$s['who']][0] }}">{{ Book::ACTORS[$s['who']][1] }}</span>@if ($s['mine']) <span class="tag">Your step</span>@endif
                                    <p>{{ $s['text'] }}</p>
                                    @if ($pg)<button type="button" class="hb-where" x-on:click="show('{{ $pg['id'] }}')"><x-icon name="pin" :size="13" /><span>{{ $pg['group'] }}</span><span aria-hidden="true">&rsaquo;</span><span>{{ $pg['label'] }}</span></button>@endif
                                </div></div>
                            @endforeach
                        </x-card>
                        @if ($p['id'] === 'requisition' && $b['levels'])
                            <x-card title="Approval steps" sub="Set by your company" :flush="true" data-e>
                                <div class="tbl-wrap"><table class="tbl tbl-fit"><thead><tr><th>Step</th><th class="num">From an estimated total of</th></tr></thead><tbody>@foreach ($b['levels'] as $l)<tr><td class="b">{{ $l['label'] }}</td><td class="num mono">{{ Money::format($l['from']) }}</td></tr>@endforeach</tbody></table></div>
                            </x-card>
                        @endif
                        @if ($p['notes'])<x-card title="Good to know"><div class="stack" style="gap:10px">@foreach ($p['notes'] as $t)<div data-e><x-note kind="info">{{ $t }}</x-note></div>@endforeach</div></x-card>@endif
                        @php $qs = array_filter($b['faq'], fn ($f) => $f['process'] === $p['id']); @endphp
                        @if ($qs)<x-card title="Questions people ask here" :flush="true">@foreach ($qs as $f)<details class="hb-q"><summary>{{ $f['q'] }}<x-icon name="down" /></summary><p>{{ $f['a'] }}</p></details>@endforeach</x-card>@endif
                    </div>
                </div>
            @endforeach

            {{-- ============ pages ============ --}}
            <div data-v="pages" x-show="on('pages')" x-cloak>
                <h2 class="hb-h">Every page</h2><p class="hb-lead">What each page is for and what you can do there. Choose a row for the details.</p>
                <div class="tabs" role="tablist" x-show="!q.trim()"><button type="button" class="tab" :class="grp === -1 && 'on'" x-on:click="grp = -1">All<span class="n">{{ count($P) }}</span></button>@foreach ($b['groups'] as $gi => $g)<button type="button" class="tab" :class="grp === {{ $gi }} && 'on'" x-on:click="grp = {{ $gi }}">{{ $g }}<span class="n">{{ count(array_filter($P, fn ($x) => $x['group'] === $g)) }}</span></button>@endforeach</div>
                <section class="card dt"><div class="tbl-wrap"><table class="tbl"><thead><tr><th>Page</th><th>What it is for</th></tr></thead><tbody>
                    @foreach ($P as $pg)
                        <tr class="click" tabindex="0" data-e data-plain x-show="q.trim() || grp === -1 || grp === {{ array_search($pg['group'], $b['groups'], true) }}" x-on:click="show('{{ $pg['id'] }}')" x-on:keydown.enter="show('{{ $pg['id'] }}')">
                            <td class="tmain"><div class="t1">{{ $pg['name'] }}</div><div class="t2 hb-path"><span>{{ $pg['group'] }}</span>@if ($pg['label'] !== $pg['name'] || $pg['sub'])<span aria-hidden="true">&rsaquo;</span><span>{{ $pg['label'] }}</span>@endif @if ($pg['sub'])<span aria-hidden="true">&rsaquo;</span><span>{{ $pg['sub'] }}</span>@endif</div></td>
                            <td class="muted hb-wrap">{{ $pg['what'] }}<span class="hb-hid">@foreach ($pg['can'] as $c)<span>{{ $c }}</span> @endforeach<span>{{ $pg['tip'] }}</span></span></td></tr>
                    @endforeach
                </tbody></table></div></section>
            </div>

            {{-- ============ lists ============ --}}
            <div data-v="lists" x-show="on('lists')" x-cloak>
                <h2 class="hb-h">Working with lists</h2><p class="hb-lead">Every list in 48Source is the same table. Learn it once and it works everywhere.</p>
                <section class="card dt" x-show="!q.trim()" aria-hidden="true"><div class="dt-top"><div class="dt-search"><x-icon name="search" /><input type="search" placeholder="Search" disabled tabindex="-1"></div><div class="dt-tools"><span class="hb-pin">1</span><div class="seg"><button type="button" class="on" tabindex="-1">All<span class="n">42</span></button><button type="button" tabindex="-1">Open<span class="n">7</span></button><button type="button" tabindex="-1">Closed<span class="n">9</span></button></div><span class="hb-pin">2</span><button type="button" class="fbtn on" tabindex="-1">Category<span class="n">1</span><x-icon name="down" :size="14" /></button><button type="button" class="fbtn" tabindex="-1">Buyer<x-icon name="down" :size="14" /></button><span class="hb-pin">3</span><span class="sp"></span><button type="button" class="icon-btn" tabindex="-1"><x-icon name="cols" :size="17" /></button><span class="hb-pin">5</span><button type="button" class="icon-btn" tabindex="-1"><x-icon name="download" :size="17" /></button><span class="hb-pin">6</span></div></div>
                    <div><div class="dt-chips"><button type="button" class="fchip" tabindex="-1"><span class="faint">Category</span><x-icon name="x" :size="12" /></button><button type="button" class="link sm" tabindex="-1">Clear all</button></div>
                    <div class="tbl-wrap"><table class="tbl"><thead><tr><th style="width:40px"><input type="checkbox" class="chk" tabindex="-1"></th><th><button type="button" class="on" tabindex="-1">Request<span class="sorti asc"><x-icon name="up" :size="12" /></span></button> <span class="hb-pin">4</span></th><th>Deadline</th><th class="num">Quotations</th><th>Status</th></tr></thead><tbody>
                        @foreach ([['RFQ-2026-0118', '2 Dec', '4 / 5', 'Open'], ['RFQ-2026-0112', '24 Nov', '3 / 4', 'Closed'], ['RFQ-2026-0104', '11 Nov', '5 / 5', 'Awarded']] as $i => $r)<tr><td><input type="checkbox" class="chk" tabindex="-1" @checked($i === 0)></td><td class="tmain"><div class="t1 mono">{{ $r[0] }}</div></td><td class="mono">{{ $r[1] }}</td><td class="num mono">{{ $r[2] }}</td><td>{!! $badge($r[3]) !!}</td></tr>@endforeach
                    </tbody></table></div>
                    <div class="dt-foot"><span class="mono">1-3 / 3</span><span class="sp"></span><span class="row" style="gap:8px">Rows <span class="tag">10</span> <span class="hb-pin">7</span></span><nav class="pgn"><button type="button" class="pg on" tabindex="-1">1</button></nav></div></div>
                </section>
                <x-card title="What each part does" sub="The numbers match the example" :flush="true" style="margin-top:16px">
                    <div class="hb-legend">
                        @foreach ([['Search', 'Type a number, a title or a name. The list narrows while you type.'], ['Quick filter', 'The buttons with counts: one click shows only that status.'], ['Filters', 'Tick one or more values. Active filters appear as tags under the toolbar; remove one, or clear them all.'], ['Sort', 'Choose a column heading to sort by it. Choose it again to reverse the order.'], ['Columns', 'Hide the columns you do not need. The main column always stays.'], ['Export', 'Excel or CSV of exactly what is shown after search and filters.'], ['Rows and pages', 'Choose how many rows to show, and move between pages.'], ['Bulk actions', 'Tick rows and a bar appears at the bottom: export only those rows, send a reminder, invite to a request and so on.']] as $i => [$t, $d])
                            <div data-e><span class="hb-pin">{{ $i < 7 ? $i + 1 : '+' }}</span><div><b>{{ $t }}</b><div class="muted sm">{{ $d }}</div></div></div>
                        @endforeach
                    </div>
                </x-card>
                <div style="margin-top:16px" data-e><x-note kind="info">To open a record, choose anywhere on its row. With the keyboard, move to the row with Tab and press Enter.</x-note></div>
            </div>

            {{-- ============ statuses ============ --}}
            <div data-v="statuses" x-show="on('statuses')" x-cloak>
                <h2 class="hb-h">Statuses</h2><p class="hb-lead">What each status means, in the order a record normally moves through them.</p>
                <div class="tabs" role="tablist" x-show="!q.trim()">@foreach ($b['statuses'] as $i => $s)<button type="button" class="tab" :class="st === {{ $i }} && 'on'" x-on:click="st = {{ $i }}">{{ $s['name'] }}<span class="n">{{ count($s['rows']) }}</span></button>@endforeach</div>
                @foreach ($b['statuses'] as $i => $s)
                    <x-card :title="$s['name']" :flush="true" x-show="q.trim() || st === {{ $i }}" style="margin-bottom:16px">
                        <div class="tbl-wrap"><table class="tbl tbl-fit"><thead><tr><th style="width:220px">Status</th><th>What it means</th></tr></thead><tbody>@foreach ($s['rows'] as [$name, $text])<tr data-e><td>{!! $badge($name) !!}</td><td class="hb-wrap">{{ $text }}</td></tr>@endforeach</tbody></table></div>
                    </x-card>
                @endforeach
                <div data-e><x-note kind="info">Colours mean the same everywhere: blue is in progress, amber is waiting or needs attention, green is done, red is stopped or refused.</x-note></div>
            </div>

            {{-- ============ reminders ============ --}}
            <div data-v="reminders" x-show="on('reminders')" x-cloak>
                <h2 class="hb-h">Reminders and deadlines</h2><p class="hb-lead">The system checks every hour and sends each reminder once. The numbers below are the ones in force now.</p>
                <x-card title="Every reminder" :flush="true">
                    <div class="tbl-wrap"><table class="tbl tbl-fit"><thead><tr><th>Reminder</th><th>Who is told</th><th>When</th><th class="num">Days</th><th></th></tr></thead><tbody>
                        @foreach ($b['reminders'] as [$name, $whom, $when, $days, $adj])<tr data-e><td class="b">{{ $name }}</td><td class="hb-wrap">{{ $whom }}</td><td class="hb-wrap">{{ $when }}</td><td class="num mono b">{{ $days ?? '' }}</td><td>@if ($adj)<span class="badge b-info">Adjustable</span>@else<span class="badge">Fixed</span>@endif</td></tr>@endforeach
                    </tbody></table></div>
                </x-card>
                <div class="stack" style="margin-top:16px;gap:10px"><div data-e><x-note kind="info">An administrator changes the adjustable numbers on the SLA tracker page.</x-note></div>
                    <div data-e><x-note kind="warn">If no reminders arrive, an administrator opens the SLA tracker. When the hourly check has never run, that page shows what the server needs.</x-note></div></div>
            </div>

            {{-- ============ tax ============ --}}
            @if ($b['finance'])
                <div data-v="tax" x-show="on('tax')" x-cloak>
                    <h2 class="hb-h">Tax and account assignment</h2><p class="hb-lead">Amounts are always stored net; tax is kept beside them.</p>
                    <div class="grid g-2" style="align-items:start">
                        <x-card title="How tax gets onto a document" :flush="true"><ul class="list">@foreach (['The administrator chooses a default tax code. Until then, orders carry no tax.', 'A new order gets the default code on every line. The buyer can change it line by line.', 'The rate is copied onto the line, so changing a tax code later never changes an existing order.', 'An invoice takes the tax from its order line. Once an invoice has arrived, the tax code of the order is locked.', 'Reverse-charge tax is shown separately and is not added to what the supplier is paid.'] as $i => $t)<li data-e data-plain><span class="todo-n">{{ $i + 1 }}</span><div class="grow">{{ $t }}</div></li>@endforeach</ul></x-card>
                        <x-card title="Where the cost belongs" :flush="true"><ul class="list">@foreach (['Cost centre and project are chosen on requisition lines and follow the line to the request and the order.', 'The ledger account is proposed by the category and can be changed on the order line.', 'If the company requires a cost centre, a requisition cannot be submitted and an order cannot be issued without one.', 'Suppliers see the tax but never the cost centre, project or account.', 'The cost centres list shows what is committed this year against each budget.'] as $t)<li data-e data-plain><x-icon name="check" /><div class="grow">{{ $t }}</div></li>@endforeach</ul></x-card>
                    </div>
                </div>
            @endif

            {{-- ============ who sees what ============ --}}
            @if ($b['matrix'])
                <div data-v="access" x-show="on('access')" x-cloak>
                    <h2 class="hb-h">Who sees what</h2><p class="hb-lead">Which role has which page in its menu now. You can narrow this for each role under Users & access.</p>
                    <section class="card dt"><div class="tbl-wrap"><table class="tbl hb-mx"><thead><tr><th>Page</th>@foreach ($roles as $l)<th>{{ $l }}</th>@endforeach</tr></thead><tbody>
                        @foreach ($b['matrix'] as $id => $row)@php $pg = collect(\App\Support\HandbookContent::PAGES)->firstWhere('id', $id); @endphp<tr data-e><td>{{ $pg['name'] }}</td>@foreach (array_keys($roles) as $rk)<td>@if ($row[$rk] ?? false)<span class="hb-yes"><x-icon name="check" /></span>@else<span class="hb-no">-</span>@endif</td>@endforeach</tr>@endforeach
                    </tbody></table></div></section>
                </div>
            @endif

            {{-- ============ shortcuts ============ --}}
            <div data-v="shortcuts" x-show="on('shortcuts')" x-cloak>
                <h2 class="hb-h">Keyboard shortcuts</h2><p class="hb-lead">They work on every page of the application.</p>
                <x-card><div class="keys">@foreach (Book::KEYS as [$k, $t])<kbd>{{ $k }}</kbd><span data-e>{{ $t }}</span>@endforeach</div></x-card>
            </div>

            {{-- ============ questions ============ --}}
            <div data-v="questions" x-show="on('questions')" x-cloak>
                <h2 class="hb-h">Common questions</h2><p class="hb-lead">The things people ask most often.</p>
                <section class="card">@foreach ($b['faq'] as $f)<details class="hb-q" data-e :open="!!q.trim()"><summary>{{ $f['q'] }}<x-icon name="down" /></summary><p>{{ $f['a'] }}</p></details>@endforeach</section>
            </div>

            {{-- ============ words ============ --}}
            <div data-v="words" x-show="on('words')" x-cloak>
                <h2 class="hb-h">Words used in 48Source</h2><p class="hb-lead">Short explanations of the terms you meet on the pages.</p>
                <x-card :flush="true"><div class="tbl-wrap"><table class="tbl tbl-fit"><tbody>@foreach ($b['glossary'] as [$w, $t])<tr data-e><td class="b" style="width:220px">{{ $w }}</td><td class="muted hb-wrap">{{ $t }}</td></tr>@endforeach</tbody></table></div></x-card>
            </div>
        </div>
    </div>

    {{-- details of one page, shown in a drawer --}}
    @foreach ($P as $pg)
        <template x-ref="pd-{{ $pg['id'] }}">
            <div class="ov-h"><h2>{{ $pg['name'] }}</h2><span class="sp"></span><button type="button" class="icon-btn" data-hb-close aria-label="Close"><x-icon name="x" /></button></div>
            <div class="ov-b">
                <p class="hb-what">{{ $pg['what'] }}</p>
                <div class="kv" style="margin-bottom:18px"><span class="muted">Where</span><span class="hb-path"><span>{{ $pg['group'] }}</span>@if ($pg['label'] !== $pg['name'] || $pg['sub'])<span aria-hidden="true">&rsaquo;</span><span>{{ $pg['label'] }}</span>@endif @if ($pg['sub'])<span aria-hidden="true">&rsaquo;</span><span>{{ $pg['sub'] }}</span>@endif</span></div>
                @if ($pg['can'])<h3 class="hb-h3">What you can do here</h3><ul class="list hb-box-list">@foreach ($pg['can'] as $c)<li data-plain><x-icon name="check" /><div class="grow">{{ $c }}</div></li>@endforeach</ul>@endif
                @if ($pg['tip'])<x-note kind="info">{{ $pg['tip'] }}</x-note>@endif
                @php $rel = array_filter($procs, fn ($pr) => in_array($pg['id'], array_column($pr['steps'], 'page'), true)); @endphp
                @if ($rel)<h3 class="hb-h3" style="margin-top:18px">Used in these processes</h3><ul class="list hb-box-list">@foreach ($rel as $pr)<li class="click" tabindex="0" data-hb-go="process-{{ $pr['id'] }}" data-plain><x-icon :name="$pr['icon']" /><div class="grow">{{ $pr['name'] }}</div><x-icon name="right" /></li>@endforeach</ul>@endif
            </div>
            @if ($pg['url'])<div class="ov-f" style="border-radius:0"><span class="sp"></span><a class="btn btn-p" href="{{ $pg['url'] }}" wire:navigate>Open this page</a></div>@endif
        </template>
    @endforeach
    <div class="scrim" x-show="page" x-cloak x-on:click.self="hide()" x-on:keydown.escape.window="page && hide()"><aside class="drawer" role="dialog" aria-modal="true" aria-label="Page details" x-ref="drawer" x-on:click="drawerClick($event)" x-on:keydown.enter="drawerClick($event)"></aside></div>
</div>
