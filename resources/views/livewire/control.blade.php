@php use App\Support\Modules; @endphp
<div>
    <x-ph title="Control console" desc="Vendor owner only. Turn modules and tables on or off, check the license, and lock the application." :crumbs="[['Control console']]">
        @if ($locked)<x-badge status="bad" label="Application locked" />@else<x-badge status="ok" label="Open" />@endif
    </x-ph>

    <x-tabs :on="$tab" :tabs="['overview' => 'Overview', 'modules' => 'Modules', 'data' => 'Data & tables', 'license' => 'License', 'audit' => 'Audit log', 'lock' => 'Lock']" />

    @if ($tab === 'overview')
        <x-facts :items="[
            ['Modules on', $modsOn.' / '.count($registry), 'product modules'],
            ['Active users', $users, 'in this instance'],
            ['License', $license['valid'] ? 'Valid' : ($license['grace'] ? 'In grace' : ($license['enforced'] ? 'Invalid' : 'Vendor mode')), $license['days_left'] !== null ? $license['days_left'].' days left' : 'not enforced'],
            ['Status', $locked ? 'Locked' : 'Open', $locked ? 'by '.$lockSource : 'running'],
        ]" />
        <x-card title="This instance" :flush="false">
            <dl class="kv" style="grid-template-columns:150px 1fr">
                <dt>Instance ID</dt><dd class="mono">{{ config('license.instance') ?: 'not set' }}</dd>
                <dt>License server</dt><dd class="mono">{{ config('license.server') ?: 'not set' }}</dd>
                <dt>Plan</dt><dd>{{ $license['plan'] }}</dd>
                <dt>Last license check</dt><dd>{{ $license['checked_at'] ? \Illuminate\Support\Carbon::parse($license['checked_at'])->diffForHumans() : 'never' }}</dd>
            </dl>
        </x-card>

    @elseif ($tab === 'modules')
        <x-card title="Modules and submodules" sub="Off hides the menu and refuses the routes. The stored data is kept." :flush="true">
            <ul class="list">
                @foreach ($registry as $mkey => [$mlabel, $micon, $subs])
                    @php [$on, $tot] = Modules::onCount($mkey); $modOn = Modules::enabled($mkey); @endphp
                    <li wire:key="m-{{ $mkey }}" data-plain>
                        <div class="grow"><div class="t1"><x-icon :name="$micon" :size="15" /> {{ $mlabel }}</div><div class="muted sm mono">{{ $mkey }}</div></div>
                        <x-badge :status="$on === $tot ? 'ok' : ($on === 0 ? 'draft' : 'warn')" :label="$modOn ? $on.' / '.$tot.' on' : 'off'" />
                        <button type="button" class="sw" role="switch" aria-checked="{{ $modOn ? 'true' : 'false' }}" wire:click="toggle('{{ $mkey }}')" aria-label="{{ __('Toggle') }}"></button>
                    </li>
                    @foreach ($subs as $skey => [$slabel])
                        @php $subOn = Modules::enabled("$mkey.$skey"); @endphp
                        <li wire:key="s-{{ $mkey }}-{{ $skey }}" style="padding-left:34px">
                            <div class="grow"><div class="t1">{{ $slabel }}</div><div class="muted sm mono">{{ $mkey }}.{{ $skey }}</div></div>
                            @if ($modOn)
                                <button type="button" class="sw" role="switch" aria-checked="{{ $subOn ? 'true' : 'false' }}" wire:click="toggle('{{ $mkey }}.{{ $skey }}')" aria-label="{{ __('Toggle') }}"></button>
                            @else
                                <span class="muted sm">module off</span>
                            @endif
                        </li>
                    @endforeach
                @endforeach
            </ul>
        </x-card>

    @elseif ($tab === 'data')
        <x-card title="Data and tables" sub="A table under an off module is locked. Turning one off hides its feature; the rows stay." :flush="true">
            <div class="tbl-wrap"><table class="tbl compact"><thead><tr><th>Table</th><th>Rows</th><th>Belongs to</th><th style="text-align:center">Reachable</th></tr></thead><tbody>
                @foreach ($tables as $t)
                    <tr wire:key="t-{{ $t['table'] }}"><td class="mono">{{ $t['table'] }}</td><td class="mono">{{ number_format($t['rows']) }}</td><td><span class="muted sm">{{ $t['module'] }} / {{ $t['sub'] }}</span></td>
                        <td style="text-align:center">@if ($t['modOn'])<button type="button" class="sw" role="switch" aria-checked="{{ $t['on'] ? 'true' : 'false' }}" wire:click="toggle('table.{{ $t['table'] }}')" aria-label="{{ __('Toggle') }}"></button>@else<span class="muted sm">locked</span>@endif</td></tr>
                @endforeach
            </tbody></table></div>
        </x-card>

    @elseif ($tab === 'license')
        <x-card :flush="false">
            <x-slot:title><span class="row" style="gap:8px">License <x-badge :status="$license['valid'] ? 'ok' : ($license['grace'] ? 'warn' : 'bad')" :label="ucfirst($license['reason'])" /></span></x-slot:title>
            <dl class="kv" style="grid-template-columns:150px 1fr">
                <dt>Enforced</dt><dd>{{ $license['enforced'] ? 'Yes' : 'No (vendor mode)' }}</dd>
                <dt>Plan</dt><dd>{{ $license['plan'] }}</dd>
                <dt>Seats</dt><dd>{{ $license['seats'] ?: '-' }}</dd>
                <dt>Valid until</dt><dd>{{ $license['expires'] ?? '-' }}</dd>
                <dt>Days left</dt><dd>{{ $license['days_left'] ?? '-' }}</dd>
                @if ($license['grace'])<dt>Grace ends</dt><dd><x-badge status="warn" :label="$license['grace_ends']" /></dd>@endif
                <dt>Last check</dt><dd>{{ $license['checked_at'] ? \Illuminate\Support\Carbon::parse($license['checked_at'])->diffForHumans() : 'never' }}</dd>
            </dl>
            <div class="row" style="margin-top:14px"><button type="button" class="btn" wire:click="recheck"><x-icon name="refresh" />Re-check now</button></div>
            <x-note>The customer agreed to license validation and the lock in the signed agreement. The lock screen names the vendor and how to reach them.</x-note>
        </x-card>

    @elseif ($tab === 'audit')
        <x-card title="Owner audit log" sub="Every action in this console, kept apart from the application." :flush="true">
            @if ($audits->isEmpty())<x-empty icon="clip" title="Nothing yet" text="Owner actions appear here." />@else
            <div class="tbl-wrap"><table class="tbl compact"><tbody>
                @foreach ($audits as $a)<tr wire:key="oa-{{ $a->id }}"><td class="muted" style="white-space:nowrap">{{ \Illuminate\Support\Carbon::parse($a->created_at)->format('j M H:i') }}</td><td>{{ $a->action }}@if ($a->detail) <span class="muted">- {{ $a->detail }}</span>@endif</td><td class="muted sm">{{ $a->actor }}</td><td class="muted sm mono">{{ $a->ip }}</td></tr>@endforeach
            </tbody></table></div>@endif
        </x-card>

    @elseif ($tab === 'lock')
        <x-card :flush="false">
            <x-slot:title><span style="color:var(--bad)">Lock application</span></x-slot:title>
            <x-slot:sub>Blocks every page and every action for all users. You keep full access and reopen it from here.</x-slot:sub>
            <x-note kind="bad">When locked, every page shows the lock screen and the server refuses every action, not just hides it. Users keep their data. Use it for non-payment or an emergency.</x-note>
            @if ($locked)
                <x-note kind="ok">Locked by <b>{{ $lockSource }}</b>@if ($lockedAt) at {{ \Illuminate\Support\Carbon::parse($lockedAt)->format('j M H:i') }}@endif.@if ($lockReasonNow)<br>Reason: {{ $lockReasonNow }}@endif</x-note>
                <form wire:submit="unlock" class="stack" style="max-width:360px;margin-top:12px">
                    <x-field label="Confirm with your password" for="up" name="password"><input id="up" type="password" class="input" wire:model="password" autocomplete="off"></x-field>
                    <button type="submit" class="btn btn-p"><x-icon name="unlock" />Unlock the application</button>
                </form>
            @else
                <form wire:submit="lock" class="stack" style="max-width:420px;margin-top:12px">
                    <x-field label="Reason (kept in the audit log)" for="lr" name="lockReason"><input id="lr" class="input" wire:model="lockReason" placeholder="non-payment - invoice INV-0042" autocomplete="off"></x-field>
                    <x-field label="Confirm with your password" for="lp" name="password"><input id="lp" type="password" class="input" wire:model="password" autocomplete="off"></x-field>
                    <button type="submit" class="btn btn-d"><x-icon name="lock" />Lock now</button>
                </form>
            @endif
        </x-card>
    @endif
</div>
