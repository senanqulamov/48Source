@php
    use App\Services\MessageService;
    use App\Support\MessageText;
    $pid = $pid ?? '';
@endphp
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
        <div @class(['m-r', 'me' => $me, 'same' => $same]) wire:key="m-{{ $m->id }}" id="{{ $pid }}m-{{ $m->id }}">
            <span class="avatar av{{ $m->user_id % 5 }}" aria-hidden="true"><asis-48>{{ $m->user?->initials() }}</asis-48></span>
            <div class="w">
                <div class="m-who">@if ($me)<span>You</span>@else<asis-48>{{ $m->user?->name }}</asis-48>@endif @if ($m->kind === 'note')<span class="m-dot">internal note</span>@endif <asis-48>· {{ $m->created_at->format('H:i') }}</asis-48>@if ($m->edited_at && ! $m->gone())<span class="m-dot">edited</span>@endif</div>
                @if ($m->gone())
                    <div class="m-bu gone"><x-icon name="trash" size="14" /><span>This message was deleted.</span></div>
                @elseif ($editing === $m->id)
                    <div class="m-bu editing"><label class="sr" for="{{ $pid }}m-edit">Change the message</label><textarea id="{{ $pid }}m-edit" class="textarea" rows="3" wire:model="editBody" x-init="$el.focus()" x-on:keydown.escape.stop="$wire.noEdit()" x-on:keydown.ctrl.enter="$wire.saveEdit()"></textarea>
                        <div class="row" style="margin-top:8px"><span class="sp"></span><button type="button" class="btn btn-sm" wire:click="noEdit">Cancel</button><button type="button" class="btn btn-sm btn-p" wire:click="saveEdit" wire:loading.attr="disabled">Save</button></div></div>
                @else
                    <div @class(['m-bu', 'note' => $m->kind === 'note']) x-on:click="on = on === {{ $m->id }} ? null : {{ $m->id }}">
                        @if ($m->replyTo)<a class="m-q" href="#{{ $pid }}m-{{ $m->reply_to_id }}" x-on:click.stop><b>@if ($m->replyTo->user_id === $u->id)<span>You</span>@else<asis-48>{{ $m->replyTo->user?->name }}</asis-48>@endif</b>@if ($m->replyTo->gone())<span>This message was deleted.</span>@else<asis-48>{{ mb_strimwidth($m->replyTo->body !== '' ? $m->replyTo->body : 'File', 0, 110, '...') }}</asis-48>@endif</a>@endif
                        @if ($m->body !== '')<div class="m-t"><asis-48>{!! MessageText::html($m->body, $nameList, $v['refs'], $open->isPrivate()) !!}</asis-48></div>@endif
                        @foreach ($m->files as $file)<a class="m-f" href="{{ route('files.show', $file) }}" target="_blank" rel="noopener" x-on:click.stop><span class="ic"><x-icon name="file" /></span><span class="fg"><asis-48>{{ $file->name }}</asis-48><small><asis-48>{{ $file->sizeLabel() }}</asis-48></small></span><x-icon name="download" /></a>@endforeach
                        @if ($m->pinned_at)<span class="m-pin" title="Pinned"><x-icon name="tack" size="12" /></span>@endif
                        <div class="m-tools" :class="{ on: on === {{ $m->id }} }" x-on:click.stop>
                            @foreach (MessageService::REACTIONS as $emoji)<button type="button" class="e" wire:click="react({{ $m->id }}, '{{ $emoji }}')" aria-label="React"><asis-48>{{ $emoji }}</asis-48></button>@endforeach
                            <span class="bar"></span>
                            <button type="button" wire:click="reply({{ $m->id }})" title="Reply" aria-label="Reply" x-on:click="on = null; $nextTick(() => document.getElementById('{{ $pid }}msg-b')?.focus())"><x-icon name="reply" /></button>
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
        <label class="sr" for="{{ $pid }}msg-b">Message</label>
        <textarea id="{{ $pid }}msg-b" placeholder="{{ $asNote ? 'A note for your own side. The supplier does not see it.' : ($open->kind === 'supplier' && $staff ? 'Write to the supplier. They will see it.' : 'Write a message') }}" x-ref="t" rows="2" wire:model="body" maxlength="5000" x-on:keydown="key($event)" x-on:input="look()" x-on:blur="setTimeout(function () { open = false }, 150)"></textarea>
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
