@php
    use App\Services\MessageService;
    use App\Support\MessageText;
    $today = now()->format('Y-m-d');
    $yesterday = now()->subDay()->format('Y-m-d');
    $short = fn ($at) => $at === null ? '' : ($at->format('Y-m-d') === $today ? $at->format('H:i') : ($at->gt(now()->subDays(6)) ? $at->format('D') : $at->format('j M')));
    $first = fn (string $name) => explode(' ', trim($name))[0];
    $nameList = $open ? $v['names']->pluck('name')->all() : [];
    $canNote = $open && $open->kind === 'supplier' && $sourcing;
    $groups = $staff ? ['direct' => 'Direct', 'group' => 'Groups', 'supplier' => 'Suppliers', 'document' => 'About documents'] : ['supplier' => null];
@endphp
<div wire:poll.7s="pulse">
    <x-ph title="Messages" :desc="$staff ? 'Write to a colleague, a group or a supplier. Talk about a document stays with the document.' : 'Conversations with the buyer.'" :crumbs="[['Messages']]">
        <a class="btn" href="{{ route('messages.setup') }}" wire:navigate><x-icon name="sliders" />Settings</a>
        <button type="button" class="btn btn-p" wire:click="compose"><x-icon name="plus" />New conversation</button>
    </x-ph>

    <div @class(['m', 'wide' => $panel && $open, 'has-open' => $open || $searching]) x-data x-init="const f = () => { let y = 0, n = $el; while (n && ! n.classList.contains('content')) { y += n.offsetTop; n = n.offsetParent } $el.style.setProperty('--m-top', Math.round(y + (n ? n.getBoundingClientRect().top : 0)) + 'px') }; f(); addEventListener('resize', f); new MutationObserver(() => requestAnimationFrame(f)).observe($el, { attributes: true, attributeFilter: ['class'] })">
        {{-- The list --}}
        <aside class="m-l" aria-label="Conversations">
            <div class="m-find"><x-icon name="search" /><input class="input" type="search" wire:model.live.debounce.300ms="find" placeholder="Find a conversation" aria-label="Find a conversation">
                <button type="button" class="icon-btn" wire:click="openSearch" title="Search in the messages" aria-label="Search in the messages"><x-icon name="filter" /></button></div>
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
        </aside>

        {{-- The middle: search, a conversation, or nothing chosen --}}
        @if ($searching)
            <section class="m-c" aria-label="Search in the messages">
                <div class="m-h"><button type="button" class="icon-btn m-back" wire:click="closeSearch" aria-label="Back"><x-icon name="left" /></button><div class="g"><b>Search in the messages</b><span class="s">Only conversations you are part of are searched.</span></div><button type="button" class="icon-btn" wire:click="closeSearch" aria-label="Close the search"><x-icon name="x" /></button></div>
                <div class="m-sbar">
                    <div class="m-find"><x-icon name="search" /><input class="input" type="search" wire:model.live.debounce.350ms="s" placeholder="Words from a message" aria-label="Words from a message" x-init="$el.focus()"></div>
                    @if ($c)<div class="m-sel"><select class="select" wire:model.live="sf.in" aria-label="Where"><option value="all">In every conversation</option><option value="this">In the open conversation</option></select></div>@endif
                    <div class="m-sel"><select class="select" wire:model.live="sf.days" aria-label="When"><option value="">Any time</option><option value="7">Last 7 days</option><option value="30">Last 30 days</option><option value="365">Last 12 months</option></select></div>
                    <label class="m-chk"><input type="checkbox" wire:model.live="sf.files"><span>With a file</span></label>
                </div>
                <div class="m-b plain">
                    @if (mb_strlen(trim($s)) < 2 && ! $sf['files'])
                        <div class="m-none"><x-icon name="search" size="22" /><b>Type at least two letters</b><span>Or tick "With a file" to list every file sent to you.</span></div>
                    @elseif ($hits->isEmpty())
                        <div class="m-none"><x-icon name="search" size="22" /><b>Nothing found</b><span>Check the spelling or widen the period.</span></div>
                    @else
                        <p class="muted sm" style="margin:0 0 4px"><b>{{ $hits->count() }}</b> <span>{{ $hits->count() >= 50 ? 'newest messages shown' : 'found' }}</span></p>
                        @foreach ($hits as $hit)
                            @php $hc = $hit->conversation; $ht = $hc->kind === 'supplier' && $staff ? ($hc->supplier?->name ?? $hc->subject) : ($hc->kind === 'direct' ? '' : $hc->titleFor($u)); @endphp
                            <div class="m-hit" wire:key="hit-{{ $hit->id }}">
                                <div class="row"><span class="avatar av{{ $hit->user_id % 5 }}" aria-hidden="true"><asis-48>{{ $hit->user?->initials() }}</asis-48></span><b>@if ($hit->user_id === $u->id)<span>You</span>@else<asis-48>{{ $hit->user?->name }}</asis-48>@endif</b>
                                    <span class="muted sm">@if ($ht === '')<span>Direct chat</span>@else<asis-48>{{ $ht }}</asis-48>@endif <asis-48>· {{ $hit->created_at->format('j M Y, H:i') }}</asis-48></span>@if ($hit->kind === 'note')<span class="tag">Internal note</span>@endif<span class="sp"></span><button type="button" class="btn btn-sm" wire:click="pick({{ $hc->id }})">Open</button></div>
                                @if ($hit->body !== '')<p><asis-48>{!! MessageText::marked($hit->body, $s) !!}</asis-48></p>@endif
                                @foreach ($hit->files as $file)<a class="m-f" href="{{ route('files.show', $file) }}" target="_blank" rel="noopener"><span class="ic"><x-icon name="file" /></span><span class="fg"><asis-48>{{ $file->name }}</asis-48><small><asis-48>{{ $file->sizeLabel() }}</asis-48></small></span><x-icon name="download" /></a>@endforeach
                            </div>
                        @endforeach
                    @endif
                </div>
            </section>
        @elseif ($open)
            @php
                $other = $open->kind === 'direct' ? $open->people->firstWhere('id', '!=', $u->id) : null;
                $title = $open->kind === 'supplier' && $staff ? ($open->supplier?->name ?? $open->subject) : $open->titleFor($u);
                $muted = (bool) $v['mine']?->muted;
            @endphp
            <section class="m-c" aria-label="Conversation" wire:key="conv-{{ $open->id }}">
                <div class="m-h">
                    <button type="button" class="icon-btn m-back" wire:click="back" aria-label="Back to the list"><x-icon name="left" /></button>
                    <span @class(['m-av', 'grp' => $open->kind === 'group', 'sup' => $open->kind === 'supplier', 'doc' => $open->kind === 'document'])>
                        @if ($open->kind === 'direct')<span class="avatar av{{ ($other?->id ?? 0) % 5 }}" aria-hidden="true"><asis-48>{{ $other?->initials() ?? '?' }}</asis-48></span>@if (MessageService::isActive($other))<i></i>@endif
                        @elseif ($open->kind === 'document')<span class="avatar" aria-hidden="true"><x-icon name="file" /></span>
                        @else<span class="avatar" aria-hidden="true"><asis-48>{{ $open->initials() }}</asis-48></span>@endif
                    </span>
                    <div class="g"><b><asis-48>{{ $title }}</asis-48></b>
                        <span class="s">
                            @if ($open->kind === 'direct')<span>{{ $other?->roleLabel() ?? 'Colleague' }}</span>@if (MessageService::isActive($other))<span class="m-dot">active now</span>@endif
                            @elseif ($open->kind === 'group')<span>Group</span><span class="m-dot"><b>{{ $open->members->count() }}</b> <span>people</span></span>
                            @elseif ($open->kind === 'document')<span>About a document</span><span class="m-dot"><b>{{ $open->members->count() }}</b> <span>people</span></span>
                            @elseif ($staff)<span>Supplier</span><span class="m-dot"><asis-48>{{ $open->subject }}</asis-48></span>
                            @else<span>With the buyer</span>@endif
                            @if ($muted)<span class="m-dot">muted</span>@endif
                        </span>
                    </div>
                    <button type="button" class="icon-btn" wire:click="openSearch" title="Search in the messages" aria-label="Search in the messages"><x-icon name="search" /></button>
                    <button type="button" @class(['icon-btn', 'on' => $panel]) wire:click="togglePanel" title="Details" aria-label="Details" aria-pressed="{{ $panel ? 'true' : 'false' }}"><x-icon name="panel" /></button>
                </div>
                @if ($open->kind === 'supplier' && $staff)
                    <div class="m-out"><x-icon name="eye" /><span><b>The supplier reads this conversation.</b> @if ($v['theirs']->isNotEmpty())<asis-48>{{ $v['theirs']->take(3)->implode(', ') }}</asis-48>@if ($v['theirs']->count() > 3) <span>and others</span>@endif @else<span>Nobody at the supplier has an account yet.</span>@endif</span></div>
                @endif
                @if ($v['card'])
                    <div class="m-doc"><span class="u-ic"><x-icon :name="$v['card'][3]" /></span><div class="g"><b><asis-48>{{ $v['card'][1] }}</asis-48></b><span>{{ $v['card'][0] }}</span></div><a class="btn btn-sm" href="{{ $v['card'][2] }}" wire:navigate>Open the document</a></div>
                @endif

                <div class="m-b" wire:key="thread-{{ $open->id }}" x-data="{ stick: true, on: null, bottom() { this.$el.scrollTop = this.$el.scrollHeight } }" x-init="$nextTick(() => bottom()); new ResizeObserver(() => { if (stick) bottom() }).observe($el)"
                     x-on:scroll.passive="stick = $el.scrollHeight - $el.scrollTop - $el.clientHeight < 90" x-on:m-sync.window="const f = $event.detail && $event.detail.force; setTimeout(() => { if (f || stick) bottom() }, 40)">
                    @if ($v['more'])<button type="button" class="btn btn-sm m-more" wire:click="earlier" wire:loading.attr="disabled">Show earlier messages</button>@endif
                    @if ($thread->isEmpty())<div class="m-none"><x-icon name="mail" size="22" /><b>Nothing written yet</b><span>Say hello.</span></div>@endif
                    @php $prevKey = null; $prevDay = null; $prevAt = null; $newShown = false; @endphp
                    @foreach ($thread as $m)
                        @php $day = $m->created_at->format('Y-m-d'); @endphp
                        @if ($day !== $prevDay)
                            <div class="m-day" wire:key="day-{{ $day }}">@if ($day === $today)<span>Today</span>@elseif ($day === $yesterday)<span>Yesterday</span>@else<asis-48>{{ $m->created_at->format($m->created_at->year === now()->year ? 'D j M' : 'j M Y') }}</asis-48>@endif</div>
                            @php $prevDay = $day; $prevKey = null; @endphp
                        @endif
                        @if ($m->kind === 'system')
                            @php [$did, $what] = $m->line(); $prevKey = null; @endphp
                            <div class="m-sys" wire:key="m-{{ $m->id }}"><asis-48>{{ $m->user?->name }}</asis-48> <span>{{ $did }}</span>@if ($what !== '') <asis-48>{{ $what }}</asis-48>@endif <asis-48>· {{ $m->created_at->format('H:i') }}</asis-48></div>
                            @continue
                        @endif
                        @if (! $newShown && $newFrom !== null && $m->id > $newFrom && $m->user_id !== $u->id)
                            @php $newShown = true; $prevKey = null; @endphp
                            @if ($newFrom > 0 || ! $loop->first)<div class="m-new" wire:key="new-line"><span>New</span></div>@endif
                        @endif
                        @php
                            $me = $m->user_id === $u->id;
                            $key = $m->user_id.'-'.$m->kind;
                            $same = $prevKey === $key && $prevAt && $m->created_at->diffInMinutes($prevAt, true) < 5;
                            $prevKey = $key; $prevAt = $m->created_at;
                            $mayChange = MessageService::canChange($m, $u);
                            $tally = $m->reactions->groupBy('emoji');
                        @endphp
                        <div @class(['m-r', 'me' => $me, 'same' => $same]) wire:key="m-{{ $m->id }}" id="m-{{ $m->id }}">
                            <span class="avatar av{{ $m->user_id % 5 }}" aria-hidden="true"><asis-48>{{ $m->user?->initials() }}</asis-48></span>
                            <div class="w">
                                <div class="m-who">@if ($me)<span>You</span>@else<asis-48>{{ $m->user?->name }}</asis-48>@endif @if ($m->kind === 'note')<span class="m-dot">internal note</span>@endif <asis-48>· {{ $m->created_at->format('H:i') }}</asis-48>@if ($m->edited_at && ! $m->gone())<span class="m-dot">edited</span>@endif</div>
                                @if ($m->gone())
                                    <div class="m-bu gone"><x-icon name="trash" size="14" /><span>This message was deleted.</span></div>
                                @elseif ($editing === $m->id)
                                    <div class="m-bu editing"><label class="sr" for="m-edit">Change the message</label><textarea id="m-edit" class="textarea" rows="3" wire:model="editBody" x-init="$el.focus()" x-on:keydown.escape.stop="$wire.noEdit()" x-on:keydown.ctrl.enter="$wire.saveEdit()"></textarea>
                                        <div class="row" style="margin-top:8px"><span class="sp"></span><button type="button" class="btn btn-sm" wire:click="noEdit">Cancel</button><button type="button" class="btn btn-sm btn-p" wire:click="saveEdit" wire:loading.attr="disabled">Save</button></div></div>
                                @else
                                    <div @class(['m-bu', 'note' => $m->kind === 'note']) x-on:click="on = on === {{ $m->id }} ? null : {{ $m->id }}">
                                        @if ($m->replyTo)<a class="m-q" href="#m-{{ $m->reply_to_id }}" x-on:click.stop><b>@if ($m->replyTo->user_id === $u->id)<span>You</span>@else<asis-48>{{ $m->replyTo->user?->name }}</asis-48>@endif</b>@if ($m->replyTo->gone())<span>This message was deleted.</span>@else<asis-48>{{ mb_strimwidth($m->replyTo->body !== '' ? $m->replyTo->body : 'File', 0, 110, '...') }}</asis-48>@endif</a>@endif
                                        @if ($m->body !== '')<div class="m-t"><asis-48>{!! MessageText::html($m->body, $nameList, $v['refs'], $open->isPrivate()) !!}</asis-48></div>@endif
                                        @foreach ($m->files as $file)<a class="m-f" href="{{ route('files.show', $file) }}" target="_blank" rel="noopener" x-on:click.stop><span class="ic"><x-icon name="file" /></span><span class="fg"><asis-48>{{ $file->name }}</asis-48><small><asis-48>{{ $file->sizeLabel() }}</asis-48></small></span><x-icon name="download" /></a>@endforeach
                                        @if ($m->pinned_at)<span class="m-pin" title="Pinned"><x-icon name="tack" size="12" /></span>@endif
                                        <div class="m-tools" :class="{ on: on === {{ $m->id }} }" x-on:click.stop>
                                            @foreach (MessageService::REACTIONS as $emoji)<button type="button" class="e" wire:click="react({{ $m->id }}, '{{ $emoji }}')" aria-label="React"><asis-48>{{ $emoji }}</asis-48></button>@endforeach
                                            <span class="bar"></span>
                                            <button type="button" wire:click="reply({{ $m->id }})" title="Reply" aria-label="Reply" x-on:click="on = null; $nextTick(() => document.getElementById('msg-b')?.focus())"><x-icon name="reply" /></button>
                                            @if ($staff)<button type="button" wire:click="pin({{ $m->id }})" title="{{ $m->pinned_at ? 'Unpin' : 'Pin' }}" aria-label="{{ $m->pinned_at ? 'Unpin' : 'Pin' }}"><x-icon name="tack" /></button>@endif
                                            @if ($mayChange)<button type="button" wire:click="edit({{ $m->id }})" title="Change" aria-label="Change"><x-icon name="edit" /></button>
                                                <button type="button" wire:click="remove({{ $m->id }})" wire:confirm="Delete this message for everybody?" title="Delete" aria-label="Delete"><x-icon name="trash" /></button>@endif
                                        </div>
                                    </div>
                                @endif
                                @if ($tally->isNotEmpty())
                                    <div class="m-re">@foreach ($tally as $emoji => $rs)<button type="button" wire:key="re-{{ $m->id }}-{{ $loop->index }}" @class(['on' => $rs->contains('user_id', $u->id)]) wire:click="react({{ $m->id }}, '{{ $emoji }}')" aria-label="React"><asis-48>{{ $emoji }} {{ $rs->count() }}</asis-48></button>@endforeach</div>
                                @endif
                                @if ($v['seen'] && $v['seen']['id'] === $m->id)
                                    <div class="m-seen">@if ($open->kind === 'direct')<span>Seen</span>@elseif ($open->kind === 'group')<span>Seen by</span> <b>{{ count($v['seen']['names']) }}</b> <span>of</span> <b>{{ $v['seen']['of'] }}</b>@else<span>Seen by</span> <asis-48>{{ collect($v['seen']['names'])->take(2)->implode(', ') }}</asis-48>@endif</div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Writing --}}
                <div class="m-w" x-data="{ names: @js($open->isPrivate() && $open->kind === 'group' ? [...$nameList, 'everyone'] : $nameList), enter: @js($prefs['enter_sends']), open: false, hits: [], i: 0,
                        look() { const t = this.$refs.t, m = t.value.slice(0, t.selectionStart).match(/\x40([^\s\x40]*)$/u); if (! m) { this.open = false; return } const q = m[1].toLowerCase(); this.hits = this.names.filter(n => n.toLowerCase().includes(q)).slice(0, 6); this.i = 0; this.open = this.hits.length > 0 },
                        put(n) { const t = this.$refs.t, a = t.value.slice(0, t.selectionStart).replace(/\x40([^\s\x40]*)$/u, '\x40' + n + ' '), b = t.value.slice(t.selectionStart); t.value = a + b; t.dispatchEvent(new Event('input', { bubbles: true })); this.open = false; t.focus(); t.setSelectionRange(a.length, a.length) },
                        at() { const t = this.$refs.t; t.focus(); t.setRangeText('\x40', t.selectionStart, t.selectionEnd, 'end'); t.dispatchEvent(new Event('input', { bubbles: true })); this.look() },
                        key(e) { if (this.open) { if (e.key === 'ArrowDown') { e.preventDefault(); this.i = (this.i + 1) % this.hits.length; return } if (e.key === 'ArrowUp') { e.preventDefault(); this.i = (this.i + this.hits.length - 1) % this.hits.length; return } if (e.key === 'Enter' || e.key === 'Tab') { e.preventDefault(); this.put(this.hits[this.i]); return } if (e.key === 'Escape') { e.stopPropagation(); this.open = false; return } }
                            if (e.key === 'Enter' && ! e.isComposing && ((this.enter && ! e.shiftKey) || (! this.enter && (e.ctrlKey || e.metaKey)))) { e.preventDefault(); this.$wire.send() } } }">
                    <div class="m-pop" x-show="open" x-cloak role="listbox" aria-label="People"><template x-for="(n, k) in hits" :key="n"><button type="button" role="option" :class="{ on: k === i }" x-on:mousedown.prevent="put(n)"><span class="m-pa" x-text="n.slice(0, 1).toUpperCase()"></span><span x-text="n"></span></button></template></div>
                    @if ($replyTo && ($rm = $thread->firstWhere('id', $replyTo)))
                        <div class="m-reply"><span><b>Reply to</b> <asis-48>{{ $rm->user_id === $u->id ? '' : $rm->user?->name.': ' }}{{ mb_strimwidth($rm->body !== '' ? $rm->body : ($rm->files->first()?->name ?? ''), 0, 120, '...') }}</asis-48></span><button type="button" class="icon-btn" wire:click="noReply" aria-label="Cancel the reply"><x-icon name="x" /></button></div>
                    @endif
                    @if ($canNote)
                        <div class="seg m-to"><button type="button" @class(['on' => ! $asNote]) wire:click="$set('asNote', false)">To the supplier</button><button type="button" @class(['on' => $asNote]) wire:click="$set('asNote', true)"><x-icon name="lock" size="13" />Internal note</button></div>
                    @endif
                    <div @class(['m-box', 'note' => $asNote])>
                        @if ($files !== [])
                            <div class="m-chips">@foreach ($files as $i => $file)<span class="m-chip" wire:key="up-{{ $i }}"><x-icon name="paperclip" size="13" /><asis-48>{{ mb_strimwidth($file->getClientOriginalName(), 0, 40, '...') }}</asis-48><button type="button" wire:click="dropFile({{ $i }})" aria-label="Remove the file"><x-icon name="x" size="12" /></button></span>@endforeach</div>
                        @endif
                        <label class="sr" for="msg-b">Message</label>
                        <textarea id="msg-b" placeholder="{{ $asNote ? 'A note for your own side. The supplier does not see it.' : ($open->kind === 'supplier' && $staff ? 'Write to the supplier. They will see it.' : 'Write a message') }}" x-ref="t" rows="2" wire:model="body" maxlength="5000" x-on:keydown="key($event)" x-on:input="look()" x-on:blur="setTimeout(function () { open = false }, 150)"></textarea>
                        <div class="row m-act">
                            @if ($filesOn)<label class="icon-btn" title="Attach a file" aria-label="Attach a file"><x-icon name="paperclip" /><input type="file" class="sr" wire:model="files" multiple accept=".pdf,.png,.jpg,.jpeg,.webp,.xlsx,.xls,.docx,.doc,.csv,.txt"></label>@endif
                            <button type="button" class="icon-btn" x-on:click="at()" title="Mention somebody" aria-label="Mention somebody"><asis-48>@</asis-48></button>
                            <span class="muted xs" wire:loading wire:target="files">Uploading...</span>
                            <span class="sp"></span>
                            <span class="muted xs m-hint">{{ $prefs['enter_sends'] ? 'Enter sends, Shift+Enter makes a new line.' : 'Ctrl+Enter sends.' }}</span>
                            <button type="button" class="btn btn-p btn-sm" wire:click="send" wire:loading.attr="disabled" wire:target="send,files"><x-icon name="send" />{{ $asNote ? 'Add note' : 'Send' }}</button>
                        </div>
                    </div>
                    @error('files.*')<span class="help" style="color:var(--bad)">{{ $message }}</span>@enderror
                </div>
            </section>
        @else
            <section class="m-c m-idle"><div class="m-none"><x-icon name="mail" size="26" /><b>Choose a conversation</b><span>Pick one on the left to read it and reply.</span><button type="button" class="btn btn-p btn-sm" style="margin-top:10px" wire:click="compose"><x-icon name="plus" />New conversation</button></div></section>
        @endif

        {{-- Details --}}
        @if ($panel && $open)
            <aside class="m-d" aria-label="Details">
                <div class="row"><h3><asis-48>{{ $title }}</asis-48></h3><span class="sp"></span><button type="button" class="icon-btn" wire:click="togglePanel" aria-label="Close the details"><x-icon name="x" /></button></div>
                @if ($open->kind === 'group')<p class="muted sm" style="margin:0">@if ($open->description)<asis-48>{{ $open->description }}</asis-48>@else<span>No description.</span>@endif</p>
                @elseif ($open->kind === 'direct')<p class="muted sm" style="margin:0">Only the two of you read this chat.</p>
                @elseif ($open->kind === 'document')<p class="muted sm" style="margin:0">Whoever may open the document can join this thread with the Discuss button on it. Suppliers do not read it.</p>
                @elseif ($staff)<p class="muted sm" style="margin:0">The buyer side and this supplier read it. Internal notes stay on your side.</p>@endif
                <div class="row m-dact">
                    <button type="button" class="btn btn-sm" wire:click="mute"><x-icon name="bell" />{{ $muted ? 'Unmute' : 'Mute' }}</button>
                    @if ($open->kind === 'group' && $v['owner'])<button type="button" class="btn btn-sm" wire:click="openRename"><x-icon name="edit" />Rename</button>@endif
                    @if ($open->kind === 'group')<button type="button" class="btn btn-sm btn-d" wire:click="leave" wire:confirm="Leave this group? You will no longer see what is written in it.">Leave</button>@endif
                    @if ($open->kind === 'document' && $v['mine'])<button type="button" class="btn btn-sm" wire:click="unfollow" wire:confirm="Leave this thread? The Discuss button on the document brings you back.">Leave</button>@endif
                    @if ($open->kind === 'supplier' && $staff && $open->supplier)<a class="btn btn-sm" href="{{ route('suppliers.show', $open->supplier) }}" wire:navigate>Open the supplier</a>@endif
                </div>

                <div class="sec"><span>Pinned</span><b>{{ $v['pinned']->count() }}</b></div>
                @forelse ($v['pinned'] as $pm)
                    <a class="m-f" href="#m-{{ $pm->id }}" wire:key="pin-{{ $pm->id }}"><span class="ic"><x-icon name="tack" /></span><span class="fg"><asis-48>{{ mb_strimwidth($pm->body !== '' ? $pm->body : 'File', 0, 70, '...') }}</asis-48><small><asis-48>{{ $pm->user?->name }} · {{ $pm->created_at->format('j M') }}</asis-48></small></span></a>
                @empty
                    <p class="muted sm" style="margin:0">Pin a message to keep it at hand.</p>
                @endforelse

                @if ($open->isPrivate() || $open->kind === 'document')
                    <div class="sec"><span>People</span><b>{{ $open->members->count() }}</b><span class="sp"></span>@if ($open->kind === 'group')<button type="button" class="link" wire:click="openAdd">Add</button>@endif</div>
                    @foreach ($open->people->sortBy('name') as $p)
                        @php $row = $open->members->firstWhere('user_id', $p->id); @endphp
                        <div class="m-p" wire:key="p-{{ $p->id }}"><span class="m-av"><span class="avatar av{{ $p->id % 5 }}" aria-hidden="true"><asis-48>{{ $p->initials() }}</asis-48></span>@if (MessageService::isActive($p))<i></i>@endif</span><span class="n"><asis-48>{{ $p->name }}</asis-48></span>
                            @if ($p->id === $u->id)<span class="r">You</span>@elseif ($row?->role === 'owner')<span class="r">Owner</span>@endif
                            @if ($open->kind === 'group' && $v['owner'] && $p->id !== $u->id)
                                <button type="button" class="icon-btn" wire:click="handOver({{ $p->id }})" wire:confirm="Hand the group over to this person? You stay in it as a member." title="Make owner" aria-label="Make owner"><x-icon name="shield" size="14" /></button>
                                <button type="button" class="icon-btn" wire:click="kick({{ $p->id }})" wire:confirm="Remove this person from the group?" title="Remove" aria-label="Remove"><x-icon name="x" size="14" /></button>
                            @endif
                        </div>
                    @endforeach
                @endif

                <div class="sec"><span>Files</span><b>{{ $v['docFiles']->count() }}</b></div>
                @forelse ($v['docFiles'] as $file)
                    <a class="m-f" href="{{ route('files.show', $file) }}" target="_blank" rel="noopener" wire:key="f-{{ $file->id }}"><span class="ic"><x-icon name="file" /></span><span class="fg"><asis-48>{{ $file->name }}</asis-48><small><asis-48>{{ $file->uploader?->name }} · {{ $file->created_at->format('j M') }}</asis-48></small></span></a>
                @empty
                    <p class="muted sm" style="margin:0">No files yet.</p>
                @endforelse

                @if ($v['mentioned'] !== [])
                    <div class="sec"><span>Documents mentioned</span><b>{{ count($v['mentioned']) }}</b></div>
                    <div class="m-refs">@foreach ($v['mentioned'] as $number => [$url, $icon])<a class="m-ref" href="{{ $url }}" wire:navigate><x-icon :name="$icon" /><asis-48>{{ $number }}</asis-48></a>@endforeach</div>
                @endif
            </aside>
        @endif
    </div>

    {{-- New conversation --}}
    @if ($modal === 'new')
        <x-modal title="New conversation">
            @if ($staff)
                <div class="m-kinds" role="radiogroup" aria-label="Kind of conversation">
                    <button type="button" role="radio" aria-checked="{{ $new['kind'] === 'direct' ? 'true' : 'false' }}" @class(['on' => $new['kind'] === 'direct']) wire:click="kind('direct')"><span class="u-ic"><x-icon name="user" /></span><b>Direct</b><span>One colleague.</span></button>
                    <button type="button" role="radio" aria-checked="{{ $new['kind'] === 'group' ? 'true' : 'false' }}" @class(['on' => $new['kind'] === 'group']) wire:click="kind('group')" @disabled(! $mayGroup)><span class="u-ic"><x-icon name="users" /></span><b>Group</b><span>{{ $mayGroup ? 'Several people, with a name.' : 'Made by administrators.' }}</span></button>
                    @if ($sourcing)<button type="button" role="radio" aria-checked="{{ $new['kind'] === 'supplier' ? 'true' : 'false' }}" @class(['on' => $new['kind'] === 'supplier']) wire:click="kind('supplier')"><span class="u-ic"><x-icon name="building" /></span><b>Supplier</b><span>The supplier reads it too.</span></button>@endif
                </div>
            @endif
            <div class="stack" style="gap:14px">
                @if ($new['kind'] === 'supplier' || ! $staff)
                    @if ($sourcing)<x-field label="Supplier" for="nm-s"><select id="nm-s" class="select" wire:model="new.supplier_id"><option value="">Choose a supplier</option>@foreach ($suppliers as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></x-field>@endif
                    <x-field label="Subject" for="nm-t"><input id="nm-t" class="input" wire:model="new.subject" maxlength="180"></x-field>
                    @if ($sourcing)<x-field label="About" for="nm-a" :opt="true" help="A document number, such as PO-2026-0931. The conversation then shows the document."><input id="nm-a" class="input" wire:model="new.about"></x-field>@endif
                    <x-field label="Message" for="nm-b"><textarea id="nm-b" class="textarea" rows="4" wire:model="new.body"></textarea></x-field>
                @else
                    @if ($new['kind'] === 'group')<x-field label="Name of the group" for="nm-n"><input id="nm-n" class="input" wire:model="new.name" maxlength="120" placeholder="Such as: Tender committee, steel"></x-field>@endif
                    <div class="field"><label for="nm-w">{{ $new['kind'] === 'group' ? 'People' : 'Colleague' }}</label>
                        @include('livewire.messages.picker', ['id' => 'nm-w'])
                    </div>
                    @if ($new['kind'] === 'group' && $sourcing)<x-field label="About" for="nm-a" :opt="true" help="A document number, such as PO-2026-0931."><input id="nm-a" class="input" wire:model="new.about"></x-field>@endif
                    <x-field label="First message" for="nm-b" :opt="true"><textarea id="nm-b" class="textarea" rows="3" wire:model="new.body"></textarea></x-field>
                @endif
            </div>
            <x-slot:foot><button type="button" class="btn" x-on:click="bye()">Cancel</button><button type="button" class="btn btn-p" wire:click="start" wire:loading.attr="disabled">{{ $new['kind'] === 'group' && $staff ? 'Create group' : ($new['kind'] === 'direct' && $staff ? 'Open chat' : 'Send') }}</button></x-slot:foot>
        </x-modal>
    @endif

    @if ($modal === 'add' && $open)
        <x-modal title="Add people">
            <div class="field"><label for="ad-w">People</label>@include('livewire.messages.picker', ['id' => 'ad-w'])</div>
            <x-slot:foot><button type="button" class="btn" x-on:click="bye()">Cancel</button><button type="button" class="btn btn-p" wire:click="addPeople" wire:loading.attr="disabled">Add to the group</button></x-slot:foot>
        </x-modal>
    @endif

    @if ($modal === 'rename' && $open)
        <x-modal title="Rename the group"><div class="stack" style="gap:14px">
            <x-field label="Name of the group" for="rn-n"><input id="rn-n" class="input" wire:model="grp.name" maxlength="120"></x-field>
            <x-field label="What the group is for" for="rn-d" :opt="true"><textarea id="rn-d" class="textarea" rows="3" wire:model="grp.description" maxlength="500"></textarea></x-field></div>
            <x-slot:foot><button type="button" class="btn" x-on:click="bye()">Cancel</button><button type="button" class="btn btn-p" wire:click="rename" wire:loading.attr="disabled">Save</button></x-slot:foot>
        </x-modal>
    @endif
</div>
