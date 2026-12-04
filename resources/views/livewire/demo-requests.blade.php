@php $quick = ['' => ['All', $counts->sum()], 'new' => ['New', $counts['new'] ?? 0], 'contacted' => ['Contacted', $counts['contacted'] ?? 0], 'closed' => ['Closed', $counts['closed'] ?? 0]]; @endphp
<div>
    <x-ph title="Demo requests" desc="People who asked for a demonstration on the public page. Write to them, then mark the request." :crumbs="[['Demo requests']]" />
    <x-dt :lw="$this" :rows="$rows" id="dm" search="Search name, company or email" label="Search demo requests" noun="requests" :all="$all" :quick="$quick">
        <x-slot:empty><x-empty icon="inbox" title="No demo requests yet" text="They appear here when someone sends the form on the public page." /></x-slot:empty>
        <x-slot:head><x-th col="created_at" :sort="$sort ?: 'created_at'">Received</x-th><x-th col="company">Company</x-th><th>Contact</th><th class="hide-sm">What they buy</th><x-th col="status">Status</x-th></x-slot:head>
        @foreach ($rows as $d)
            <tr wire:key="dm-{{ $d->id }}" class="click" wire:click="show({{ $d->id }})" tabindex="0" wire:keydown.enter="show({{ $d->id }})"><td class="muted" style="white-space:nowrap">{{ $d->created_at->format('j M Y, H:i') }}</td>
                <td class="tmain"><div class="t1"><asis-48>{{ $d->company }}</asis-48></div><div class="t2"><asis-48>{{ $d->name }}</asis-48></div></td>
                <td><div><asis-48>{{ $d->email }}</asis-48></div><div class="muted sm"><asis-48>{{ $d->phone ?: '-' }}</asis-48></div></td>
                <td class="hide-sm"><div class="trunc" style="max-width:360px"><asis-48>{{ $d->note ?: '-' }}</asis-48></div></td>
                <td><x-badge :status="['new' => 'warn', 'contacted' => 'info', 'closed' => 'ok'][$d->status] ?? 'mute'" :label="$d->statusLabel()" /></td></tr>
        @endforeach
    </x-dt>
    @if ($current)
        <x-drawer :title="$current->company">
            <dl class="kv" style="grid-template-columns:130px 1fr;margin-bottom:14px"><dt>Name</dt><dd><asis-48>{{ $current->name }}</asis-48></dd><dt>Email</dt><dd><a href="mailto:{{ $current->email }}"><asis-48>{{ $current->email }}</asis-48></a></dd><dt>Phone</dt><dd><asis-48>{{ $current->phone ?: '-' }}</asis-48></dd><dt>Received</dt><dd>{{ $current->created_at->format('j M Y, H:i') }}</dd><dt>Page language</dt><dd>{{ strtoupper($current->locale) }}</dd><dt>Status</dt><dd><x-badge :status="['new' => 'warn', 'contacted' => 'info', 'closed' => 'ok'][$current->status] ?? 'mute'" :label="$current->statusLabel()" /></dd>@if ($current->handler)<dt>Handled by</dt><dd>{{ $current->handler->name }}, {{ $current->handled_at?->format('j M Y, H:i') }}</dd>@endif</dl>
            <div class="muted sm" style="margin-bottom:6px">What they buy</div>
            <div style="padding:14px;border:1px solid var(--line);border-radius:12px;background:var(--surface-2);white-space:pre-line"><asis-48>{{ $current->note ?: '-' }}</asis-48></div>
            <x-slot:foot><span class="sp"></span>@perm('system', 'E')@if ($current->status !== 'new')<button type="button" class="btn" wire:click="mark({{ $current->id }}, 'new')">Back to new</button>@endif @if ($current->status !== 'closed')<button type="button" class="btn" wire:click="mark({{ $current->id }}, 'closed')">Close</button>@endif @if ($current->status === 'new')<button type="button" class="btn btn-p" wire:click="mark({{ $current->id }}, 'contacted')"><x-icon name="check" />Mark as contacted</button>@endif @endperm</x-slot:foot>
        </x-drawer>
    @endif
</div>
