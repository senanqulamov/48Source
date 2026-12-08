@php $quick = ['' => ['All', $counts->sum()], 'new' => ['New', $counts['new'] ?? 0], 'seen' => ['Seen', $counts['seen'] ?? 0], 'done' => ['Done', $counts['done'] ?? 0]]; $tone = ['problem' => 'bad', 'idea' => 'info', 'question' => 'warn', 'praise' => 'ok']; @endphp
<div>
    <x-ph title="Feedback" desc="What people sent with a double click on a page: their words, the page and the place they pointed at." :crumbs="[['Feedback']]" />
    <x-dt :lw="$this" :rows="$rows" id="fb" search="Search the text or the page" label="Search feedback" noun="messages" :all="$all" :quick="$quick">
        <x-slot:empty><x-empty icon="inbox" title="No feedback yet" text="It appears here when someone double clicks a page and sends a message." /></x-slot:empty>
        <x-slot:head><x-th col="created_at" :sort="$sort ?: 'created_at'">Received</x-th><x-th col="kind">Kind</x-th><th>Message</th><th class="hide-sm">Page</th><th class="hide-sm">From</th><x-th col="status">Status</x-th></x-slot:head>
        @foreach ($rows as $f)
            <tr wire:key="fb-{{ $f->id }}" class="click" wire:click="show({{ $f->id }})" tabindex="0" wire:keydown.enter="show({{ $f->id }})"><td class="muted" style="white-space:nowrap">{{ $f->created_at->format('j M Y, H:i') }}</td>
                <td><x-badge :status="$tone[$f->kind] ?? 'mute'" :label="$f->kindLabel()" /></td>
                <td class="tmain"><div class="trunc" style="max-width:420px"><asis-48>{{ $f->message }}</asis-48></div>@if ($f->file_path)<div class="t2"><x-icon name="paperclip" :size="12" /> <span>File attached</span></div>@endif</td>
                <td class="hide-sm"><div class="trunc muted" style="max-width:220px"><asis-48>{{ $f->page_title ?: $f->url }}</asis-48></div></td>
                <td class="hide-sm"><asis-48>{{ $f->user?->name ?? '-' }}</asis-48></td>
                <td><x-badge :status="['new' => 'warn', 'seen' => 'info', 'done' => 'ok'][$f->status] ?? 'mute'" :label="$f->statusLabel()" /></td></tr>
        @endforeach
    </x-dt>
    @if ($current)
        @php $c = $current->context ?? []; $px = ($c['w'] ?? 0) ? min(100, round(($c['x'] ?? 0) * 100 / $c['w'])) : 50; $py = ($c['h'] ?? 0) ? min(100, round(($c['y'] ?? 0) * 100 / $c['h'])) : 50; @endphp
        <x-drawer :title="$current->kindLabel()">
            <div class="fb-msg"><asis-48>{{ $current->message }}</asis-48></div>
            <div class="fb-where" style="margin:14px 0">
                <span class="fb-map" aria-hidden="true"><i style="left: {{ $px }}%; top: {{ $py }}%"></i></span>
                <span class="fb-where-t"><span class="muted sm">Where they pointed</span><b><asis-48>{{ $current->page_title ?: $current->url }}</asis-48></b>@if ($current->element)<span class="fb-el"><asis-48>{{ $current->element }}</asis-48></span>@endif</span>
            </div>
            @if ($current->file_path)
                @if ($current->isImage())<a href="{{ route('feedback.file', $current) }}" target="_blank" rel="noopener"><img class="fb-shot" src="{{ route('feedback.file', $current) }}" alt="Attached picture" loading="lazy"></a>@endif
                <p style="margin:8px 0 14px"><a class="btn btn-sm" href="{{ route('feedback.file', $current) }}" target="_blank" rel="noopener"><x-icon name="download" :size="14" /><asis-48>{{ $current->file_name ?: 'file' }}</asis-48></a></p>
            @endif
            <dl class="kv" style="grid-template-columns:130px 1fr;margin-bottom:14px">
                <dt>From</dt><dd><asis-48>{{ $current->user?->name ?? '-' }}</asis-48> @if ($current->user)<span class="muted">(<asis-48>{{ $current->user->email }}</asis-48>)</span>@endif</dd>
                <dt>Received</dt><dd>{{ $current->created_at->format('j M Y, H:i') }}</dd>
                <dt>Page</dt><dd><a href="{{ url($current->url) }}" wire:navigate><asis-48>{{ $current->url }}</asis-48></a></dd>
                <dt>Screen</dt><dd><asis-48>{{ ($c['w'] ?? '?') }} x {{ ($c['h'] ?? '?') }}{{ ! empty($c['theme']) ? ', '.$c['theme'] : '' }}{{ ! empty($c['locale']) ? ', '.$c['locale'] : '' }}</asis-48></dd>
                @if (! empty($c['path']))<dt>Part of the page</dt><dd class="mono sm"><asis-48>{{ $c['path'] }}</asis-48></dd>@endif
                @if (! empty($c['agent']))<dt>Browser</dt><dd class="muted sm"><asis-48>{{ $c['agent'] }}</asis-48></dd>@endif
                <dt>Status</dt><dd><x-badge :status="['new' => 'warn', 'seen' => 'info', 'done' => 'ok'][$current->status] ?? 'mute'" :label="$current->statusLabel()" />@if ($current->handler) <span class="muted sm"><asis-48>{{ $current->handler->name }}</asis-48></span>@endif</dd>
            </dl>
            @perm('system', 'E')<x-field label="Note for the team" for="fbNote" :opt="true" name="note"><textarea id="fbNote" class="textarea" rows="3" maxlength="2000" wire:model="note"></textarea></x-field>@endperm
            <x-slot:foot><span class="sp"></span>@perm('system', 'E')@if ($current->status === 'done')<button type="button" class="btn" wire:click="mark({{ $current->id }}, 'new')">Back to new</button>@else<button type="button" class="btn" wire:click="mark({{ $current->id }}, 'seen')">Save the note</button><button type="button" class="btn btn-p" wire:click="mark({{ $current->id }}, 'done')"><x-icon name="check" />Mark as done</button>@endif @endperm</x-slot:foot>
        </x-drawer>
    @endif
</div>
