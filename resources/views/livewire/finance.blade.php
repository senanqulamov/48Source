@php
    use App\Support\Money; use App\Support\Tax;
    $noun = ['tax' => 'tax codes', 'cc' => 'cost centres', 'proj' => 'projects', 'gl' => 'ledger accounts', 'cat' => 'categories'][$tab];
    $one = ['tax' => 'tax code', 'cc' => 'cost centre', 'proj' => 'project', 'gl' => 'ledger account'][$tab] ?? '';
    $quick = $tab === 'cat' ? ['' => ['All', $counts['']], 'set' => ['With an account', $counts['set']], 'none' => ['Without', $counts['none']]] : ['' => ['All', $counts['']], 'on' => ['Active', $counts['on']], 'off' => ['Switched off', $counts['off']]];
    $facets = $tab === 'tax' ? ['kind' => ['Applied', \App\Models\TaxCode::KINDS]] : ($tab === 'gl' ? ['type' => ['Type', \App\Models\LedgerAccount::TYPES]] : []);
@endphp
<div>
    <x-ph title="Tax and account assignment" desc="Every order and invoice line carries a tax code and says where the cost belongs. Totals show net, tax and the amount payable." :crumbs="[['Finance'], ['Tax & accounts']]">
        @if ($canEdit && $tab !== 'cat')<button type="button" class="btn btn-p" wire:click="add"><x-icon name="plus" />Add {{ $one }}</button>@endif
    </x-ph>
    <x-strip :items="$strip" />

    <x-card title="Rules" sub="Used when a new order is raised">
        <form wire:submit="saveRules" class="fin-rules" novalidate>
            <x-field label="Default tax code" for="finTax" help="Put on every line of a new order. The buyer can change it per line until an invoice arrives.">
                <select id="finTax" class="select" wire:model="defaultTax" @disabled(! $canEdit)><option value="">None - orders carry no tax</option>@foreach ($taxCodes as $t)<option value="{{ $t->code }}">{{ $t->code }} - {{ $t->name }}</option>@endforeach</select>
            </x-field>
            <div class="field"><label for="finCc">Cost centre</label>
                <label class="row fin-check"><input id="finCc" type="checkbox" class="chk" wire:model="requireCc" @disabled(! $canEdit)><span>Require a cost centre on every line</span></label>
                <span class="help">When on, a requisition cannot be sent for approval and an order cannot be issued while a line has no cost centre.</span>
            </div>
            @if ($canEdit)<div class="fin-save"><button type="submit" class="btn btn-p" wire:loading.attr="disabled">Save rules</button></div>@endif
        </form>
    </x-card>

    <div style="margin-top:16px"><x-tabs :on="$tab" :tabs="$tabs" /></div>

    <x-dt :lw="$this" :rows="$rows" :id="'fin' . $tab" :search="$tab === 'cat' ? 'Search category' : 'Search code or name'" :label="'Search ' . $noun" :noun="$noun" :all="$all" :quick="$quick" :facets="$facets" :export="true"
        :cols="['tax' => ['kind' => 'Applied', 'used' => 'Lines'], 'cc' => ['owner' => 'Budget owner', 'budget' => 'Budget', 'used' => 'Committed'], 'proj' => ['manager' => 'Manager', 'ends' => 'Ends', 'used' => 'Lines'], 'gl' => ['type' => 'Type', 'used' => 'Used'], 'cat' => ['group' => 'Group']][$tab]">
        <x-slot:empty>
            @if ($tab === 'tax')<x-empty icon="sliders" title="No tax codes yet" text="Add the tax rates your company uses." />
            @elseif ($tab === 'cc')<x-empty icon="building" title="No cost centres yet" text="A cost centre says which part of the company pays for a purchase.">@if ($canEdit)<button type="button" class="btn btn-p" wire:click="add">Add cost centre</button>@endif</x-empty>
            @elseif ($tab === 'proj')<x-empty icon="flag" title="No projects yet" text="A project is an optional second dimension next to the cost centre.">@if ($canEdit)<button type="button" class="btn btn-p" wire:click="add">Add project</button>@endif</x-empty>
            @elseif ($tab === 'gl')<x-empty icon="file" title="No ledger accounts yet" text="Add the accounts from your chart of accounts that purchases are posted to.">@if ($canEdit)<button type="button" class="btn btn-p" wire:click="add">Add ledger account</button>@endif</x-empty>
            @else<x-empty icon="flag" title="No categories yet" text="Categories are added under Marketplace." />@endif
        </x-slot:empty>
        <x-slot:head>
            @if ($tab === 'cat')
                <x-th col="name">Category</x-th><th class="hide-sm" data-c="group">Group</th><th data-c="account" style="width:340px">Proposed ledger account</th>
            @else
                <x-th col="code" :sort="$sort ?: 'code'" :dir="$sort ? $dir : 'asc'">Code</x-th><x-th col="name">Name</x-th>
                @if ($tab === 'tax')<x-th col="rate_bp" :num="true">Rate</x-th><th class="hide-sm" data-c="kind">Applied</th>
                @elseif ($tab === 'cc')<th class="hide-md" data-c="owner">Budget owner</th><x-th col="budget_cents" :num="true" cls="hide-sm">Budget</x-th><th class="hide-sm" data-c="used" style="min-width:190px">Committed this year</th>
                @elseif ($tab === 'proj')<th class="hide-md" data-c="manager">Manager</th><x-th col="ends_on" cls="hide-sm">Ends</x-th>
                @else<x-th col="type" cls="hide-sm">Type</x-th>@endif
                @if ($tab !== 'cc')<th class="num hide-sm" data-c="used">{{ $tab === 'gl' ? 'Used' : 'Lines' }}</th>@endif
                <th data-c="status">Status</th>@if ($canEdit)<th style="width:150px"></th>@endif
            @endif
        </x-slot:head>
        @foreach ($rows as $r)
            @if ($tab === 'cat')
                <tr wire:key="fc-{{ $r->id }}" data-plain><td class="tmain" data-c="name"><div class="t1">{{ $r->name }}</div></td><td class="hide-sm muted" data-c="group">{{ $r->parent?->name ?? '-' }}</td>
                    <td data-c="account">@if ($canEdit)<select class="select" aria-label="Ledger account for {{ $r->name }}" wire:change="setAccount({{ $r->id }}, $event.target.value)"><option value="">None</option>@foreach ($accounts as $a)<option value="{{ $a->id }}" @selected($r->ledger_account_id === $a->id)>{{ $a->code }} - {{ $a->name }}</option>@endforeach</select>@else{{ $r->ledgerAccount ? $r->ledgerAccount->code . ' - ' . $r->ledgerAccount->name : '-' }}@endif</td></tr>
            @else
                @php $n = $usage[$r->id] ?? 0; @endphp
                <tr wire:key="f{{ $tab }}-{{ $r->id }}" data-plain @class(['off' => ! $r->is_active])><td class="mono b" data-c="code">{{ $r->code }}</td><td class="tmain" data-c="name"><div class="t1">{{ $r->name }}</div></td>
                    @if ($tab === 'tax')<td class="num mono" data-c="rate_bp">{{ Tax::percent($r->rate_bp) }}</td><td class="hide-sm" data-c="kind"><span class="tag">{{ \App\Models\TaxCode::KINDS[$r->kind] }}</span>@if ($defaultTax === $r->code) <span class="tag">Default</span>@endif</td>
                    @elseif ($tab === 'cc')
                        @php $com = $committed[$r->id] ?? 0; $pct = $r->budget_cents ? min(100, intdiv($com * 100, max(1, $r->budget_cents))) : null; @endphp
                        <td class="hide-md" data-c="owner">{{ $r->owner?->name ?? '-' }}</td><td class="num mono hide-sm" data-c="budget_cents">{{ $r->budget_cents === null ? '-' : Money::format($r->budget_cents) }}</td>
                        <td class="hide-sm" data-c="used">@if ($pct !== null)<div class="row"><span class="mono sm" style="width:40px">{{ $pct }}%</span><div class="prog {{ $pct >= 100 ? 'bad' : ($pct >= 80 ? 'warn' : 'ok') }}" style="flex:1"><i style="width:{{ $pct }}%"></i></div></div><div class="t2 mono">{{ Money::format($com) }}</div>@else<span class="mono">{{ Money::format($com) }}</span>@endif</td>
                    @elseif ($tab === 'proj')<td class="hide-md" data-c="manager">{{ $r->manager?->name ?? '-' }}</td><td class="hide-sm" data-c="ends_on">{{ $r->ends_on?->format('j M Y') ?? '-' }}</td>
                    @else<td class="hide-sm" data-c="type"><span class="tag">{{ \App\Models\LedgerAccount::TYPES[$r->type] }}</span></td>@endif
                    @if ($tab !== 'cc')<td class="num mono hide-sm" data-c="used">{{ $n }}</td>@endif
                    <td data-c="status"><x-badge :status="$r->is_active ? 'ok' : 'mute'" :label="$r->is_active ? 'Active' : 'Switched off'" /></td>
                    @if ($canEdit)<td class="num" style="white-space:nowrap"><button type="button" class="btn btn-sm" wire:click="edit({{ $r->id }})">Edit</button>
                        <button type="button" class="btn btn-sm" wire:click="toggle({{ $r->id }})">{{ $r->is_active ? 'Switch off' : 'Switch on' }}</button>
                        @if (! $n)<button type="button" class="icon-btn" wire:click="remove({{ $r->id }})" wire:confirm="Delete {{ $r->code }}? This cannot be undone." aria-label="Delete {{ $r->code }}" title="Delete"><x-icon name="trash" :size="15" /></button>@endif</td>@endif
                </tr>
            @endif
        @endforeach
    </x-dt>

    @if ($modal === 'form')
        <x-modal :title="($editId ? 'Edit ' : 'Add ') . $one">
            <form class="stack" wire:submit="save" id="finForm" novalidate>
                <div class="fin-two"><x-field label="Code" for="ffCode" help="Short and unique, for example {{ ['tax' => 'V18', 'cc' => 'CC-2100', 'proj' => 'PRJ-01', 'gl' => '7110'][$tab] }}."><input id="ffCode" class="input mono" wire:model="form.code" maxlength="{{ $tab === 'tax' ? 12 : 20 }}" autofocus></x-field>
                    <x-field label="Name" for="ffName"><input id="ffName" class="input" wire:model="form.name" maxlength="160"></x-field></div>
                @if ($tab === 'tax')
                    <div class="fin-two"><x-field label="How it is applied" for="ffKind"><select id="ffKind" class="select" wire:model.live="form.kind">@foreach (\App\Models\TaxCode::KINDS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></x-field>
                        @if (in_array($form['kind'], ['standard', 'reverse'], true))<x-field label="Rate, %" for="ffRate"><input id="ffRate" class="input mono" inputmode="decimal" wire:model="form.rate" placeholder="18"></x-field>@endif</div>
                    <x-note kind="info">@if ($form['kind'] === 'reverse')<b>Reverse charge:</b> the tax is shown and declared by the buyer. It is not added to what the supplier is paid.@elseif ($form['kind'] === 'standard')The tax is added to the net amount and paid to the supplier.@else No tax is added. The code still appears on the line and in the accounting export.@endif</x-note>
                @elseif ($tab === 'cc')
                    <div class="fin-two"><x-field label="Budget owner" for="ffOwner" :opt="true"><select id="ffOwner" class="select" wire:model="form.owner_id"><option value="">Nobody</option>@foreach ($people as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></x-field>
                        <x-field label="Budget for the year" for="ffBudget" :opt="true"><input id="ffBudget" class="input mono" inputmode="decimal" wire:model="form.budget" placeholder="0.00"></x-field></div>
                @elseif ($tab === 'proj')
                    <div class="fin-two"><x-field label="Manager" for="ffMgr" :opt="true"><select id="ffMgr" class="select" wire:model="form.manager_id"><option value="">Nobody</option>@foreach ($people as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></x-field>
                        <x-field label="Ends on" for="ffEnd" :opt="true"><input id="ffEnd" type="date" class="input" wire:model="form.ends_on"></x-field></div>
                @else
                    <x-field label="Type" for="ffType"><select id="ffType" class="select" wire:model="form.type">@foreach (\App\Models\LedgerAccount::TYPES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></x-field>
                @endif
            </form>
            <x-slot:foot><button type="button" class="btn" wire:click="close">Cancel</button><button type="submit" form="finForm" class="btn btn-p">Save</button></x-slot:foot>
        </x-modal>
    @endif
</div>
