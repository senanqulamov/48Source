<div>
    <x-ph title="Business network" desc="Your trading partners and the documents that flow between you and them." :crumbs="[['Business network']]" />
    <x-strip :items="$strip" />
    <div class="tabs" role="tablist" style="margin-bottom:var(--s3)">
        <button type="button" role="tab" aria-selected="{{ $tab === 'partners' ? 'true' : 'false' }}" class="tab {{ $tab === 'partners' ? 'on' : '' }}" wire:click="$set('tab', 'partners')">Partners<span class="n">{{ $stats['total'] }}</span></button>
        <button type="button" role="tab" aria-selected="{{ $tab === 'feed' ? 'true' : 'false' }}" class="tab {{ $tab === 'feed' ? 'on' : '' }}" wire:click="$set('tab', 'feed')">Document exchange</button>
    </div>
    @if ($tab === 'partners')
        <div class="tabs" role="tablist" style="margin-bottom:var(--s3)">
            @foreach ($quick as $k => [$l, $n])<button type="button" role="tab" aria-selected="{{ $status === $k ? 'true' : 'false' }}" class="tab {{ $status === $k ? 'on' : '' }}" wire:click="$set('status', '{{ $k }}')">{{ $l }}<span class="n">{{ $n }}</span></button>@endforeach
        </div>
        <x-card :flush="true">
            @if ($directory->isEmpty())<x-empty icon="building" title="No suppliers here" text="Suppliers appear here with their connection status." />
            @else<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Supplier</th><th>Status</th><th class="num hide-md">Orders</th><th></th></tr></thead><tbody>
                @foreach ($directory as $row)
                    <tr><td class="tmain"><div class="t1">{{ $row['supplier']->name }}</div><div class="t2 mono">{{ $row['supplier']->country ?: '-' }}@if ($row['since']) · since {{ $row['since']->format('M Y') }}@endif</div></td>
                        <td>@if ($row['status'] === 'none')<span class="badge">Off network</span>@else<x-badge :status="$row['status']" :label="\App\Models\NetworkConnection::STATUSES[$row['status']] ?? $row['status']" />@endif</td>
                        <td class="num mono hide-md">{{ $row['orders'] }}</td>
                        <td class="num">@perm('network', 'E')
                            @if ($row['status'] === 'connected')<button class="btn btn-sm" wire:click="connect({{ $row['supplier']->id }}, 'suspended')">Suspend</button>
                            @elseif ($row['status'] === 'none')<button class="btn btn-sm btn-p" wire:click="connect({{ $row['supplier']->id }}, 'invited')">Invite</button>
                            @else<button class="btn btn-sm btn-p" wire:click="connect({{ $row['supplier']->id }}, 'connected')">Connect</button>@endif
                        @endperm</td></tr>
                @endforeach
            </tbody></table></div>@endif
        </x-card>
    @else
        <x-card title="Document exchange" sub="Orders out, invoices in" :flush="true">
            @if ($feed->isEmpty())<div class="card-b faint">No documents have been exchanged yet.</div>
            @else<ul class="list">@foreach ($feed as $e)
                <li><span class="sla-icon {{ $e['direction'] === 'out' ? 'info' : 'ok' }}"><x-icon :name="$e['direction'] === 'out' ? 'up' : 'down'" :size="16" /></span><div class="grow"><div class="t1">{{ $e['detail'] }} · {{ $e['supplier'] }}</div><div class="t2 mono">{{ $e['ref'] }} · {{ $e['direction'] === 'out' ? 'sent' : 'received' }}</div></div><time class="muted sm">{{ $e['at']?->diffForHumans() }}</time></li>
            @endforeach</ul>@endif
        </x-card>
    @endif
</div>
