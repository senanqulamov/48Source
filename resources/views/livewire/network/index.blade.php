<div>
    <x-ph title="Business network" desc="Your trading partners and the documents that flow between you. Open a partner to onboard, message and track them." :crumbs="[['Business network']]" />
    <x-strip :items="$strip" />
    <x-tabs :on="$tab" :tabs="['partners' => ['Partners', $stats['total']], 'feed' => 'Document exchange', 'onboarding' => ['Onboarding', $stats['connected']]]" />
    @if ($tab === 'partners')
        <div class="tabs" role="tablist" style="margin-bottom:var(--s3)">
            @foreach ($quick as $k => [$l, $n])<button type="button" role="tab" aria-selected="{{ $status === $k ? 'true' : 'false' }}" class="tab {{ $status === $k ? 'on' : '' }}" wire:click="$set('status', '{{ $k }}')">{{ $l }}<span class="n">{{ $n }}</span></button>@endforeach
        </div>
        <x-card :flush="true">
            @if ($directory->isEmpty())<div class="card-b"><x-empty icon="building" title="No suppliers here" text="Suppliers appear here with their connection status." /></div>
            @else<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Supplier</th><th>Status</th><th class="num hide-md">Orders</th><th></th></tr></thead><tbody>
                @foreach ($directory as $row)
                    <tr class="click" wire:click="openPartner({{ $row['supplier']->id }})" tabindex="0"><td class="tmain"><div class="t1">{{ $row['supplier']->name }}</div><div class="t2 mono">{{ $row['supplier']->country ?: '-' }}@if ($row['since']) · since {{ $row['since']->format('M Y') }}@endif</div></td>
                        <td>@if ($row['status'] === 'none')<span class="badge">Off network</span>@else<x-badge :status="$row['status']" :label="\App\Models\NetworkConnection::STATUSES[$row['status']] ?? $row['status']" />@endif</td>
                        <td class="num mono hide-md">{{ $row['orders'] }}</td>
                        <td class="num">@perm('network', 'E')
                            @if ($row['status'] === 'connected')<button class="btn btn-sm" wire:click.stop="connect({{ $row['supplier']->id }}, 'suspended')">Suspend</button>
                            @elseif ($row['status'] === 'none')<button class="btn btn-sm btn-p" wire:click.stop="connect({{ $row['supplier']->id }}, 'invited')">Invite</button>
                            @else<button class="btn btn-sm btn-p" wire:click.stop="connect({{ $row['supplier']->id }}, 'connected')">Connect</button>@endif
                        @endperm</td></tr>
                @endforeach
            </tbody></table></div>@endif
        </x-card>
    @elseif ($tab === 'feed')
        <x-card title="Document exchange" sub="Orders out, invoices in" :flush="true">
            @if ($feed->isEmpty())<div class="card-b faint">No documents have been exchanged yet.</div>
            @else<ul class="list">@foreach ($feed as $e)
                <li><span class="sla-icon {{ $e['direction'] === 'out' ? 'info' : 'ok' }}"><x-icon :name="$e['direction'] === 'out' ? 'up' : 'down'" :size="16" /></span><div class="grow"><div class="t1">{{ $e['detail'] }} · {{ $e['supplier'] }}</div><div class="t2 mono">{{ $e['ref'] }} · {{ $e['direction'] === 'out' ? 'sent' : 'received' }}</div></div><time class="muted sm">{{ $e['at']?->diffForHumans() }}</time></li>
            @endforeach</ul>@endif
        </x-card>
    @else
        <x-card :flush="true">
            @if ($onboarding->isEmpty())<div class="card-b"><x-empty icon="check" title="No connected partners yet" text="Connect a supplier on the Partners tab to start onboarding them." /></div>
            @else<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Partner</th><th style="width:30%">Onboarding</th><th class="num">Progress</th><th></th></tr></thead><tbody>
                @foreach ($onboarding as $row)
                    <tr class="click" wire:click="openPartner({{ $row['supplier']->id }})" tabindex="0"><td class="tmain"><div class="t1">{{ $row['supplier']->name }}</div><div class="t2">{{ $row['done'] }} of {{ $row['total'] }} steps done</div></td>
                        <td><div class="prog {{ $row['pct'] === 100 ? 'ok' : 'warn' }}" style="width:100%"><i style="width:{{ $row['pct'] }}%"></i></div></td>
                        <td class="num mono">{{ $row['pct'] }}%</td><td class="num"><x-icon name="right" /></td></tr>
                @endforeach
            </tbody></table></div>@endif
        </x-card>
    @endif

    @if ($modal === 'partner' && $drawer)
        <x-drawer :title="$drawer['supplier']->name">
            <div class="stack">
                <div class="row" style="justify-content:space-between;align-items:center">
                    @if ($drawer['status'] === 'none')<span class="badge">Off network</span>@else<x-badge :status="$drawer['status']" :label="\App\Models\NetworkConnection::STATUSES[$drawer['status']] ?? $drawer['status']" />@endif
                    @perm('network', 'E')<div class="row" style="gap:6px">
                        @if ($drawer['status'] === 'connected')<button class="btn btn-sm" wire:click="connect({{ $drawer['supplier']->id }}, 'suspended')">Suspend</button>
                        @elseif ($drawer['status'] === 'none')<button class="btn btn-sm btn-p" wire:click="connect({{ $drawer['supplier']->id }}, 'invited')">Invite</button>
                        @else<button class="btn btn-sm btn-p" wire:click="connect({{ $drawer['supplier']->id }}, 'connected')">Connect</button>@endif
                    </div>@endperm
                </div>

                <x-card title="Onboarding" :flush="true">
                    <ul class="list">@foreach ($drawer['onboarding'] as [$label, $done])<li><span class="sla-icon {{ $done ? 'ok' : '' }}"><x-icon :name="$done ? 'check' : 'clock'" :size="15" /></span><div class="grow"><div class="t1">{{ $label }}</div></div><span class="faint sm">{{ $done ? 'Done' : 'Pending' }}</span></li>@endforeach</ul>
                </x-card>

                @perm('network', 'E')
                <div class="stack" style="gap:8px">
                    <div class="lbl">Message the partner</div>
                    <input class="input" wire:model="msg.subject" placeholder="Subject">
                    <textarea class="input" rows="2" wire:model="msg.body" placeholder="Your message"></textarea>
                    <button class="btn btn-p" wire:click="message"><x-icon name="mail" :size="14" />Send message</button>
                </div>
                @endperm

                <x-card title="Recent activity" :flush="true">
                    @if ($drawer['feed']->isEmpty() && $drawer['events']->isEmpty())<div class="card-b faint">No activity yet.</div>
                    @else<ul class="list">
                        @foreach ($drawer['feed'] as $e)<li><span class="sla-icon {{ $e['direction'] === 'out' ? 'info' : 'ok' }}"><x-icon :name="$e['direction'] === 'out' ? 'up' : 'down'" :size="15" /></span><div class="grow"><div class="t1">{{ $e['detail'] }}</div><div class="t2 mono">{{ $e['ref'] }}</div></div><time class="muted sm">{{ $e['at']?->diffForHumans() }}</time></li>@endforeach
                        @foreach ($drawer['events'] as $ev)<li><span class="sla-icon"><x-icon name="edit" :size="15" /></span><div class="grow"><div class="t1">{{ $ev->detail }}</div></div><time class="muted sm">{{ $ev->created_at?->diffForHumans() }}</time></li>@endforeach
                    </ul>@endif
                </x-card>

                @perm('network', 'E')
                <div class="stack" style="gap:8px"><div class="lbl">Add a note</div><div class="grid-2"><input class="input" wire:model="note" placeholder="Internal note"><button class="btn" wire:click="addNote">Add note</button></div></div>
                @endperm
            </div>
            <x-slot:foot><button class="btn" wire:click="close">Close</button></x-slot:foot>
        </x-drawer>
    @endif
</div>
