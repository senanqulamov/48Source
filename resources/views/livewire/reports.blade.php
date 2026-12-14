@php use App\Support\Money; @endphp
<div>
    @php
        $head = [
            'spend' => ['Spend & budgets', 'Where the money goes: by category, supplier and department, how much is under contract, and how each budget is holding.'],
            'savings' => ['Savings', 'What each awarded request saved against its budget and against the average quotation.'],
            'kpis' => ['KPI reports', 'Calculated from your requests, quotations and purchase orders for the chosen period. Award a request or add a quotation and the figures change.'],
        ][$page];
    @endphp
    <x-ph :title="$head[0]" :desc="$head[1]" :crumbs="[[$head[0]]]">
        @if ($page === 'kpis')<div class="seg" role="group" aria-label="Period">@foreach ([3, 6, 12] as $m)<button type="button" class="{{ $period === $m ? 'on' : '' }}" aria-pressed="{{ $period === $m ? 'true' : 'false' }}" wire:click="$set('period', {{ $m }})">{{ $m }} months</button>@endforeach</div>
        @else<div style="width:110px"><select class="select" wire:model.live="year" aria-label="Year">@foreach ($years as $y)<option value="{{ $y }}">{{ $y }}</option>@endforeach</select></div>@endif
        <button type="button" class="btn" wire:click="export"><x-icon name="download" />Excel</button>
    </x-ph>
    @if ($page === 'spend')
        @php
            $short = fn (int $cents) => $cents >= 100000000 ? '$' . number_format($cents / 100000000, 2) . 'M' : Money::format($cents, 'USD', false);
            $k = fn (int $cents) => '$' . number_format($cents / 100000) . 'k';
            $pct = $an['total'] ? (int) round($an['covered'] * 100 / $an['total']) : 0;
            $rowsOf = fn ($list, int $take = 7) => $list->take($take)->map(fn ($r) => [$r['name'], $r['cents'], $k($r['cents'])])->all();
            $top = $an['bySupplier']->first();
            $share = $top && $an['total'] ? (int) round($top['cents'] * 100 / $an['total']) : 0;
        @endphp
        <x-strip :items="[
            ['l' => 'Total spend', 'v' => $short($an['total']), 's' => $an['count'] . ' orders'],
            ['l' => 'Under contract', 'v' => $pct . '%', 's' => Money::format($an['total'] - $an['covered'], 'USD', false) . ' outside contracts'],
            ['l' => 'Paid', 'v' => $short($an['paid']), 's' => $an['paidCount'] . ' invoices'],
            ['l' => 'Budgets exceeded', 'v' => $over, 's' => 'of ' . $budgetCount . ' categories', 'c' => $over ? 'bad' : ''],
        ]" />
        <x-tabs :on="$tab" :tabs="['spend' => 'Analysis', 'budgets' => 'Budgets by category', 'centres' => 'Cost centres and projects', 'rates' => 'Exchange rates']" />
    @endif
    @if ($tab === 'spend')
        <div class="grid g-2">
            <x-card title="Spend by month" :sub="'$ thousand, ' . $year">{!! \App\Support\Chart::bars(['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'], array_map(fn ($c) => (int) round($c / 100000), array_values($an['months'])), null, '$') !!}</x-card>
            <x-card title="Spend by category">{!! \App\Support\Chart::hbars($rowsOf($an['byCategory']), 'No spend yet.') !!}</x-card>
            <x-card title="Top suppliers" :sub="$share > 30 ? $top['name'] . ' holds ' . $share . '% - dependency risk' : 'No supplier above 30% of spend'">{!! \App\Support\Chart::hbars($rowsOf($an['bySupplier']), 'No spend yet.') !!}</x-card>
            <x-card title="Spend by department">{!! \App\Support\Chart::hbars($rowsOf($an['byDepartment']), 'No spend yet.') !!}</x-card>
        </div>
        <div style="margin-top:16px">
            <x-card title="Spend records" :sub="$an['count'] . ' records'" :flush="true">
                @if ($an['records']->isEmpty())<x-empty icon="chart" title="No spend in {{ $year }}" text="Issued purchase orders appear here." />
                @else<div class="tbl-wrap"><table class="tbl compact"><thead><tr><th>Record</th><th class="hide-sm">Type</th><th>Supplier</th><th class="hide-md">Category</th><th class="hide-md">Department</th><th>Date</th><th class="num">Amount</th></tr></thead><tbody>
                    @foreach ($an['records']->take(100) as $o)
                        <tr class="click" data-href="{{ route('orders.show', $o) }}" tabindex="0"><td class="mono b">{{ $o->number }}</td><td class="hide-sm">Purchase order</td><td class="t1">{{ $o->supplier->name }}</td><td class="hide-md">{{ $o->rfq?->category?->name ?? 'No category' }}</td><td class="hide-md">{{ $o->buyer?->department ?: 'No department' }}</td><td style="white-space:nowrap">{{ $o->created_at->format('j M') }}</td><td class="num mono b">{{ Money::format($o->total_cents, $o->currency, false) }}</td></tr>
                    @endforeach
                </tbody></table></div>
                @if ($an['count'] > 100)<div class="pager">Showing the latest 100 of {{ $an['count'] }} records. Export for the full list.</div>@endif
                @endif
            </x-card>
        </div>
    @elseif ($tab === 'budgets')
        <x-card title="Budgets by category" :sub="$year . ' · against committed spend of the whole company'" :flush="true">
            <x-slot:act>@perm('spend', 'E')<button type="button" class="btn btn-sm" wire:click="open('budget')"><x-icon name="plus" :size="14" />Set a budget</button>@endperm</x-slot:act>
            <div class="bud-mode"><div><b>When a requisition or an order would go over its budget</b><p class="muted sm" style="margin:2px 0 0">A budget covers its category and every category under it. Orders count from the day they are issued.</p></div>
                <div class="seg" role="group" aria-label="Budget control">@foreach (\App\Services\BudgetService::MODES as $k => $label)<button type="button" @class(['on' => $budgetMode === $k]) @perm('spend', 'E') wire:click="budgetMode('{{ $k }}')" @else disabled @endperm aria-pressed="{{ $budgetMode === $k ? 'true' : 'false' }}">{{ $label }}</button>@endforeach</div></div>
            @if ($budgets->isEmpty())<x-empty icon="chart" title="No budgets for {{ $year }}" text="Set a yearly budget for a category to see how much of it is committed." />
            @else<div class="tbl-wrap"><table class="tbl" style="min-width:0"><thead><tr><th>Category</th><th class="num">Budget</th><th class="num">Committed</th><th class="num">Left</th><th>Used</th></tr></thead><tbody>
                @foreach ($budgets as $b)<tr><td class="tmain"><div class="t1">{{ $b['name'] }}</div>@if ($b['under'])<div class="muted xs">With <span class="mono">{{ $b['under'] }}</span> categories under it</div>@endif@if (! empty($b['missing']))<div class="xs" style="color:var(--warn)">Not counted, no exchange rate: <span class="mono">{{ implode(', ', $b['missing']) }}</span></div>@endif</td><td class="num mono">{{ Money::format($b['amount'], $b['currency'], false) }}</td><td class="num mono b">{{ Money::format($b['used'], $b['currency'], false) }}</td><td class="num mono" @if ($b['left'] < 0) style="color:var(--bad)" @endif>{{ $b['left'] < 0 ? '-' : '' }}{{ Money::format(abs($b['left']), $b['currency'], false) }}</td>
                    <td style="min-width:180px"><div class="row"><span class="mono sm" style="width:44px">{{ $b['pct'] }}%</span><div class="prog {{ $b['pct'] > 100 ? 'bad' : ($b['pct'] >= 80 ? 'warn' : 'ok') }}" style="flex:1"><i style="width:{{ min(100, $b['pct']) }}%"></i></div>@if ($b['pct'] > 100)<x-badge status="bad" label="Over" />@elseif ($b['pct'] >= 80)<x-badge status="warn" label="Nearly used" />@endif</div></td></tr>@endforeach
            </tbody></table></div>@endif
        </x-card>
    @elseif ($tab === 'savings')
        <x-strip :items="[['l' => 'Awarded value', 'v' => Money::format($savings['awarded'], 'USD', false), 's' => $savings['rows']->count() . ' awarded requests'], ['l' => 'Saved against budget', 'v' => Money::format(max(0, $savings['vsBudget']), 'USD', false), 's' => 'budget minus awarded value'], ['l' => 'Saved against average quote', 'v' => Money::format(max(0, $savings['vsAverage']), 'USD', false), 's' => 'average complete quotation minus award']]" />
        <x-card title="Awarded requests" :flush="true">
            @if ($savings['rows']->isEmpty())<x-empty icon="award" title="No awards in {{ $year }}" text="Savings are measured when a request is awarded." />
            @else<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Request</th><th class="num">Quotations</th><th class="num">Budget</th><th class="num">Average quote</th><th class="num">Awarded</th><th class="num">Against budget</th><th class="num">Against average</th></tr></thead><tbody>
                @foreach ($savings['rows'] as $r)<tr class="click" wire:click="openRfq({{ $r['rfq']->id }})" tabindex="0"><td class="tmain"><div class="t1">{{ $r['rfq']->title }}</div><div class="t2 mono">{{ $r['rfq']->number }}</div></td><td class="num mono">{{ $r['quotes'] }}</td><td class="num mono">{{ $r['budget'] ? Money::format($r['budget'], 'USD', false) : '-' }}</td><td class="num mono">{{ $r['average'] !== null ? Money::format($r['average'], 'USD', false) : '-' }}</td><td class="num mono b">{{ Money::format($r['awarded'], 'USD', false) }}</td>
                    @foreach (['vsBudget', 'vsAverage'] as $k)<td class="num mono" style="color:var({{ $r[$k] === null ? '--text-3' : ($r[$k] >= 0 ? '--ok' : '--bad') }})">{{ $r[$k] === null ? '-' : ($r[$k] < 0 ? '-' : '') . Money::format(abs($r[$k]), 'USD', false) }}</td>@endforeach</tr>@endforeach
            </tbody></table></div>@endif
        </x-card>
    @elseif ($tab === 'kpis')
        @php
            $pub = array_sum($kr['published']); $aw = array_sum($kr['awarded']);
            $part = $kr['invited'] ? (int) round($kr['quoted'] * 100 / $kr['invited']) : 0;
            $avg = $kr['cycle'] ? (int) round(array_sum($kr['cycle']) / count($kr['cycle'])) : null;
            $short = fn (int $cents) => $cents >= 100000000 ? '$' . number_format($cents / 100000000, 2) . 'M' : Money::format($cents, 'USD', false);
        @endphp
        <x-strip :items="[
            ['l' => 'RFQs published', 'v' => $pub, 's' => $aw . ' awarded · ' . ($pub ? (int) round($aw * 100 / $pub) : 0) . '% award rate'],
            ['l' => 'Quotation participation', 'v' => $part . '%', 's' => $kr['quoted'] . ' quotations from ' . $kr['invited'] . ' invitations', 'c' => $part >= 60 ? 'ok' : ''],
            ['l' => 'Awarded value', 'v' => $short($kr['total']), 's' => $kr['orders'] ? Money::format(intdiv($kr['total'], $kr['orders']), 'USD', false) . ' average award' : 'no awards in the period'],
            ['l' => 'Request-to-award time', 'v' => $avg === null ? '-' : $avg . ' d', 's' => $kr['cycle'] ? 'fastest ' . min($kr['cycle']) . ' d · slowest ' . max($kr['cycle']) . ' d' : 'no awarded requests'],
        ]" />
        <div class="grid g-2">
            <x-card title="RFQ trends" sub="Published and awarded per month"><div class="legend" style="margin-bottom:8px"><span><i style="background:var(--primary)"></i>Published</span><span><i style="background:var(--line-2)"></i>Awarded</span></div>{!! \App\Support\Chart::bars($kr['labels'], $kr['published'], $kr['awarded']) !!}</x-card>
            <x-card title="Quotation participation" sub="Share of invitations that became a quotation, %">{!! \App\Support\Chart::bars($kr['labels'], $kr['participation']) !!}</x-card>
            <x-card title="Purchasing activity" sub="$ thousand awarded per month">{!! \App\Support\Chart::bars($kr['labels'], array_map(fn ($c) => (int) round($c / 100000), $kr['volume']), null, '$') !!}</x-card>
            <x-card title="Spend by category">{!! \App\Support\Chart::hbars($kr['byCategory']->take(7)->map(fn ($r) => [$r['name'], $r['cents'], '$' . number_format($r['cents'] / 100000) . 'k'])->all(), 'No spend in the period.') !!}</x-card>
        </div>
        <div style="margin-top:16px">
            <x-card title="Supplier comparison" sub="Invitations, quotations and awards in the period" :flush="true">
                @if ($kr['suppliers']->isEmpty())<x-empty icon="building" title="No supplier activity" text="Suppliers appear here once they are invited to a published request." />
                @else<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Supplier</th><th class="hide-sm">Category</th><th class="num">Invited</th><th class="num">Quoted</th><th>Win rate</th><th class="num">Awarded value</th></tr></thead><tbody>
                    @foreach ($kr['suppliers'] as $sp)
                        <tr class="click" data-href="{{ route('suppliers.show', $sp['id']) }}" tabindex="0"><td class="t1">{{ $sp['name'] }}</td><td class="hide-sm muted">{{ $sp['category'] ?? 'No category' }}</td><td class="num mono">{{ $sp['invited'] }}</td><td class="num mono">{{ $sp['quoted'] }}</td>
                            <td style="min-width:150px"><div class="row"><span class="mono sm" style="width:40px">{{ $sp['win'] }}%</span><div class="prog" style="flex:1"><i style="width:{{ $sp['win'] }}%"></i></div></div></td><td class="num mono b">{{ Money::format($sp['value'], 'USD', false) }}</td></tr>
                    @endforeach
                </tbody></table></div>@endif
            </x-card>
        </div>
        <h3 class="lbl" style="margin:18px 0 8px">Service figures, {{ $year }}</h3>
        <div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(230px,1fr))">@foreach ($kpis as $name => $k)<x-card><div class="muted sm">{{ $name }}</div><div class="strip-v" style="font-size:32px;color:var(--text)" data-done="1">{{ $k['value'] }}</div><div class="muted sm">{{ $k['note'] }}</div></x-card>@endforeach</div>
    @endif
    @if ($page === 'spend' && $tab === 'centres')
        @foreach (['centres' => ['Budgets by cost centre', 'No cost centre has a budget'], 'projects' => ['Budgets by project', 'No project has a budget']] as $key => [$title, $none])
            <div style="margin-bottom:16px"><x-card :title="$title" :sub="$year . ' · order lines booked on it, in ' . $lines['currency']" :flush="true">
                <x-slot:act>@perm('spend', 'E')<button type="button" class="btn btn-sm" wire:click="lineBudget('{{ $key === 'centres' ? 'centre' : 'project' }}')"><x-icon name="plus" :size="14" />Set a budget</button>@endperm</x-slot:act>
                @if ($lines[$key]->isEmpty())<x-empty icon="chart" :title="$none" text="Set a budget to see how much of it the order lines have used." />
                @else<div class="tbl-wrap"><table class="tbl" style="min-width:0"><thead><tr><th>Code</th><th>Name</th><th class="num">Budget</th><th class="num">Committed</th><th class="num">Left</th><th>Used</th></tr></thead><tbody>
                    @foreach ($lines[$key] as $b)<tr><td class="mono b">{{ $b['code'] }}</td><td class="t1"><asis-48>{{ $b['name'] }}</asis-48></td><td class="num mono">{{ Money::format($b['amount'], $lines['currency'], false) }}</td><td class="num mono b">{{ Money::format($b['used'], $lines['currency'], false) }}</td><td class="num mono" @if ($b['left'] < 0) style="color:var(--bad)" @endif>{{ $b['left'] < 0 ? '-' : '' }}{{ Money::format(abs($b['left']), $lines['currency'], false) }}</td>
                        <td style="min-width:180px"><div class="row"><span class="mono sm" style="width:44px">{{ $b['pct'] }}%</span><div class="prog {{ $b['pct'] > 100 ? 'bad' : ($b['pct'] >= 80 ? 'warn' : 'ok') }}" style="flex:1"><i style="width:{{ min(100, $b['pct']) }}%"></i></div>@if ($b['pct'] > 100)<x-badge status="bad" label="Over" />@elseif ($b['pct'] >= 80)<x-badge status="warn" label="Nearly used" />@endif</div></td></tr>@endforeach
                </tbody></table></div>@endif
            </x-card></div>
        @endforeach
    @elseif ($page === 'spend' && $tab === 'rates')
        <x-card title="Exchange rates" :sub="'One unit of each currency in ' . $baseCurrency . ', the base currency. Budgets and reports add other currencies at these rates.'" :flush="true">
            <x-slot:act>@perm('spend', 'E')<button type="button" class="btn btn-sm" wire:click="open('rate')"><x-icon name="plus" :size="14" />Set a rate</button>@endperm</x-slot:act>
            <div class="tbl-wrap"><table class="tbl" style="min-width:0"><thead><tr><th>Currency</th><th>Name</th><th class="num">Rate</th><th>In force from</th><th></th></tr></thead><tbody>
                @foreach ($rateRows as $r)<tr wire:key="rate-{{ $r['code'] }}"><td class="mono b">{{ $r['code'] }}</td><td class="t1">{{ $r['name'] }}</td>
                    <td class="num mono">@if ($r['rate'])<span class="mono">1 {{ $r['code'] }} = {{ \App\Services\RateService::show($r['rate']) }} {{ $baseCurrency }}</span>@else<x-badge status="warn" label="No rate" />@endif</td>
                    <td>@if ($r['base'])<x-badge status="ok" label="Base currency" />@else{{ $r['from']?->format('j M Y') ?? '-' }}@endif</td>
                    <td class="num">@if (! $r['base'])@perm('spend', 'E')<button type="button" class="btn btn-sm" wire:click="baseCurrency('{{ $r['code'] }}')" wire:confirm="Make {{ $r['code'] }} the base currency? The rates of the other currencies must then be entered against it.">Make base</button>@endperm @endif</td></tr>@endforeach
            </tbody></table></div>
        </x-card>
        <x-note kind="info">A currency without a rate is left out of totals in another currency, and the page says which. Amounts on documents are never changed: rates are only used to add things up.</x-note>
    @endif
    @if ($modal === 'rate')
        <x-modal title="Set an exchange rate"><div class="stack" style="gap:14px">
            <x-field label="Currency" for="rt-c"><select id="rt-c" class="select" wire:model="r.currency"><option value="">Choose</option>@foreach ($allCurrencies as $code)@if ($code !== $baseCurrency)<option value="{{ $code }}">{{ $code }}</option>@endif @endforeach</select></x-field>
            <div class="fin-two"><x-field label="Rate" for="rt-r" :help="'How many ' . $baseCurrency . ' is one unit worth'"><input id="rt-r" class="input mono" inputmode="decimal" wire:model="r.rate" placeholder="1.70"></x-field>
                <x-field label="In force from" for="rt-f" :opt="true" help="Empty means today."><input id="rt-f" type="date" class="input" wire:model="r.from"></x-field></div></div>
            <x-slot:foot><button type="button" class="btn" x-on:click="bye()">Cancel</button><button type="button" class="btn btn-p" wire:click="saveRate">Save rate</button></x-slot:foot></x-modal>
    @endif
    @if ($modal === 'lbudget')
        <x-modal :title="'Set a budget for ' . $year"><div class="stack" style="gap:14px">
            <x-field :label="$lb['kind'] === 'project' ? 'Project' : 'Cost centre'" for="lb-i"><select id="lb-i" class="select" wire:model="lb.id"><option value="">Choose</option>@foreach (($lb['kind'] === 'project' ? $projectOptions : $centreOptions) as $o)<option value="{{ $o->id }}">{{ $o->code }} - {{ $o->name }}</option>@endforeach</select></x-field>
            <x-field label="Yearly budget" for="lb-a" :help="'In ' . $baseCurrency . '. Empty removes the budget.'"><input id="lb-a" class="input mono" inputmode="decimal" wire:model="lb.amount" placeholder="0.00"></x-field></div>
            <x-slot:foot><button type="button" class="btn" x-on:click="bye()">Cancel</button><button type="button" class="btn btn-p" wire:click="saveLineBudget">Save budget</button></x-slot:foot></x-modal>
    @endif
    @if ($modal === 'budget')
        <x-modal title="Set a budget for {{ $year }}"><div class="stack" style="gap:14px"><x-field label="Category" for="bd-c"><select id="bd-c" class="select" wire:model="b.category_id"><option value="">Choose a category</option>@foreach ($categories as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></x-field>
            <div class="fin-two"><x-field label="Yearly budget" for="bd-a" help="Saving again for the same category replaces the amount."><input id="bd-a" class="input mono" inputmode="decimal" wire:model="b.amount" placeholder="0.00"></x-field><x-field label="Currency" for="bd-u" help="Only orders in this currency count."><select id="bd-u" class="select" wire:model="b.currency"><option value="">Choose</option>@foreach ($currencies as $code)<option value="{{ $code }}">{{ $code }}</option>@endforeach</select></x-field></div></div>
            <x-slot:foot><button type="button" class="btn" x-on:click="bye()">Cancel</button><button type="button" class="btn btn-p" wire:click="saveBudget">Save budget</button></x-slot:foot></x-modal>
    @endif
    @if ($modal === 'saving' && $savingRfq)
        <x-drawer :title="$savingRfq['rfq']->number . ' - ' . $savingRfq['rfq']->title">
            <x-rfq-savings :row="$savingRfq" />
            <x-slot:foot><button class="btn" wire:click="close">Close</button></x-slot:foot>
        </x-drawer>
    @endif
</div>
