@php
    use App\Services\MessageService;
    use App\Support\MessageText;
    $pid = $pid ?? '';
@endphp
<div class="m-find"><x-icon name="search" /><input class="input" type="search" wire:model.live.debounce.300ms="find" placeholder="Find a conversation" aria-label="Find a conversation">
    @if ($pid === '')<button type="button" class="icon-btn" wire:click="openSearch" title="Search in the messages" aria-label="Search in the messages"><x-icon name="filter" /></button>@endif</div>
<div class="m-seg" role="tablist">
    @foreach (array_filter(['all' => 'All', 'unread' => 'Unread', 'mentions' => $staff ? 'Mentions' : null, 'suppliers' => $staff ? 'Suppliers' : null]) as $key => $label)
        <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" @class(['on' => $tab === $key]) wire:click="setTab('{{ $key }}')"><span>{{ $label }}</span>@if (in_array($key, ['unread', 'mentions']) && $counts[$key] > 0)<span class="n">{{ $counts[$key] }}</span>@endif</button>
    @endforeach
</div>
<div class="m-list">
    @foreach ($groups as $kind => $caption)
        @php $rows = $list->where('kind', $kind); @endphp
        @continue($rows->isEmpty())
        @if ($caption)<div class="m-cap">{{ $caption }}</div>@endif
        @foreach ($rows as $cv)
            @php
                $un = $unread[$cv->id] ?? null;
                $lm = $last[$cv->id] ?? null;
                $other = $cv->kind === 'direct' ? $cv->people->firstWhere('id', '!=', $u->id) : null;
                $title = $cv->kind === 'supplier' && $staff ? ($cv->supplier?->name ?? $cv->subject) : $cv->titleFor($u);
                $isMuted = (bool) $cv->members->first()?->muted;
            @endphp
            <a wire:key="cv-{{ $cv->id }}" href="{{ route('messages.index', ['c' => $cv->id]) }}" wire:click.prevent="pick({{ $cv->id }})" @class(['m-i', 'on' => $c === $cv->id, 'un' => $un !== null])>
                <span @class(['m-av', 'grp' => $cv->kind === 'group', 'sup' => $cv->kind === 'supplier', 'doc' => $cv->kind === 'document'])>
                    @if ($cv->kind === 'direct')<span class="avatar av{{ ($other?->id ?? 0) % 5 }}" aria-hidden="true"><asis-48>{{ $other?->initials() ?? '?' }}</asis-48></span>@if (MessageService::isActive($other))<i title="Active now"></i>@endif
                    @elseif ($cv->kind === 'document')<span class="avatar" aria-hidden="true"><x-icon name="file" /></span>
                    @else<span class="avatar" aria-hidden="true"><asis-48>{{ $cv->initials() }}</asis-48></span>@endif
                </span>
                <span class="g">
                    <b><span class="t"><asis-48>{{ $title }}</asis-48></span>@if ($isMuted)<x-icon name="bell" size="12" class="m-mu" />@endif<time><asis-48>{{ $short($cv->last_message_at) }}</asis-48></time></b>
                    <span class="p">
                        <span class="x">@if ($cv->kind === 'supplier' && $staff)<asis-48>{{ $cv->subject }}</asis-48><span aria-hidden="true"> / </span>@endif
                            @if (! $lm)<span>No messages yet</span>
                            @elseif ($lm->gone())<span>Message deleted</span>
                            @else @if ($lm->user_id === $u->id)<span>You:</span> @elseif ($cv->kind !== 'direct')<asis-48>{{ $first($lm->user?->name ?? '') }}:</asis-48> @endif<asis-48>{{ $lm->body !== '' ? mb_strimwidth($lm->body, 0, 90, '...') : ($lm->files->first()?->name ?? '') }}</asis-48>
                            @endif
                        </span>
                        @if ($un)<span @class(['m-u', 'at' => $un['at']]) aria-label="Unread"><asis-48>{{ $un['at'] ? '@' : ($un['n'] > 99 ? '99+' : $un['n']) }}</asis-48></span>@endif
                    </span>
                </span>
            </a>
        @endforeach
    @endforeach
    @if ($list->isEmpty())
        <div class="m-none"><x-icon name="mail" size="22" /><b>{{ $find !== '' || $tab !== 'all' ? 'Nothing here' : 'No conversations yet' }}</b><span>{{ $find !== '' || $tab !== 'all' ? 'Try another word or the All tab.' : 'Start one with "New conversation".' }}</span></div>
    @endif
</div>
