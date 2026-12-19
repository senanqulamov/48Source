@php
    use App\Services\MessageService;
    $pid = 'p-';
    $other = $open && $open->kind === 'direct' ? $open->people->firstWhere('id', '!=', $u->id) : null;
    $title = $open ? ($open->kind === 'supplier' && $staff ? ($open->supplier?->name ?? $open->subject) : $open->titleFor($u)) : '';
    $muted = $open ? (bool) $v['mine']?->muted : false;
@endphp
{{-- The Messages island and its panel. Opens, grows and goes back to the island the way the assistant does. --}}
<div class="mi-dock" wire:poll.8s="pulse"
     x-data="{ open: false, wide: false, peek: null, pt: null,
        set(v, c) { this.place(); if (this.open === v && ! c) { return } this.open = v; if (! v) { this.wide = false } document.body.classList.toggle('mi-on', v); this.peek = null; if (v) { window.dispatchEvent(new CustomEvent('ask-close')) } c ? this.$wire.openChat(c) : this.$wire.show(v) },
        place() { const a = document.querySelector('.ask' + '-fab'); document.documentElement.style.setProperty('--ask-h', (a && getComputedStyle(a).display !== 'none' ? a.offsetHeight + 8 : 0) + 'px') },
        tell(d) { if (this.open || document.querySelector('.m')) { return } this.peek = d; clearTimeout(this.pt); this.pt = setTimeout(() => { this.peek = null }, 6000) } }"
     x-init="document.body.classList.toggle('mi-on', open); place(); setTimeout(() => place(), 400); addEventListener('resize', () => place()); document.addEventListener('livewire:navigated', () => { place(); setTimeout(() => place(), 300); if (open && document.querySelector('.m')) { set(false) } document.body.classList.toggle('mi-on', open) });
        new MutationObserver(() => { if (open && document.body.classList.contains('ask-on')) { set(false) } }).observe(document.body, { attributes: true, attributeFilter: ['class'] })"
     x-bind:class="{ on: open, wide: open && wide }" x-on:mi-open.window="if (! document.querySelector('.m')) { set(true) }" x-on:mi-peek.window="tell($event.detail)"
     x-on:keydown.window="if (($event.ctrlKey || $event.metaKey) && $event.key.toLowerCase() === 'm' && ! document.querySelector('.m')) { $event.preventDefault(); set(! open) } else if ($event.key === 'Escape' && open && ! document.querySelector('.scrim')) { set(false) }">
    <button type="button" class="mi-fab" x-on:click="set(true)" aria-label="Messages" title="Messages" aria-haspopup="dialog" aria-keyshortcuts="Control+M"><span class="ask-orb" aria-hidden="true"><x-icon name="mail" :size="15" /></span>@if ($n > 0)<span class="mi-n" wire:key="mi-n-{{ $n }}"><asis-48>{{ $n > 99 ? '99+' : $n }}</asis-48></span>@endif</button>
    <button type="button" class="mi-peek" x-bind:class="{ on: peek }" x-on:click="set(true, peek.c)" aria-label="Open the new message" x-bind:tabindex="peek ? 0 : -1"><span class="avatar" x-bind:class="peek ? 'av' + peek.av : ''" x-text="peek ? peek.ini : ''" aria-hidden="true"></span><span class="g"><b x-text="peek ? peek.name : ''"></b><span x-text="peek ? peek.text : ''"></span></span></button>
    <div class="mi-veil" x-on:click="set(false)"></div>

    <aside @class(['mi-side', 'chat' => $shown && $open]) role="dialog" aria-label="Messages" x-bind:aria-hidden="(! open).toString()" x-bind:inert="! open">
        <div class="mi-hd">
            <h2 class="sr">Messages</h2>
            <div class="pt-tabs" role="tablist"><button type="button" role="tab" class="on" aria-selected="true"><x-icon name="mail" :size="15" /><span>Messages</span>@if ($n > 0)<span class="mi-n" wire:key="mi-t-{{ $n }}"><asis-48>{{ $n > 99 ? '99+' : $n }}</asis-48></span>@endif</button><button type="button" role="tab" aria-selected="false" x-on:click="set(false); $dispatch('ask-toggle')"><x-icon name="spark" :size="15" /><span>Ask</span></button></div><span class="sp"></span>
            <button type="button" class="icon-btn" wire:click="compose" aria-label="New conversation" title="New conversation"><x-icon name="compose" :size="16" /></button>
            <a class="icon-btn hide-sm" href="{{ route('messages.index', $shown && $open ? ['c' => $open->id] : []) }}" wire:navigate x-on:click="set(false)" aria-label="Open the Messages page" title="Open the Messages page"><x-icon name="panel" :size="15" /></a>
            <button type="button" class="icon-btn mi-wide-b" x-on:click="wide = ! wide" aria-label="Larger or smaller" title="Larger or smaller"><span x-show="! wide"><x-icon name="expand" :size="16" /></span><span x-show="wide" x-cloak><x-icon name="shrink" :size="16" /></span></button>
            <button type="button" class="icon-btn" x-on:click="set(false)" aria-label="Minimize" title="Minimize"><x-icon name="down" /></button>
        </div>
        <div class="mi-body">
            @if (! $shown)
                <div class="mi-wait" aria-hidden="true">@for ($i = 0; $i < 6; $i++)<div><span class="sk c"></span><span class="sk" style="width:{{ 55 + ($i * 13) % 35 }}%"></span></div>@endfor</div>
            @else
                <div class="mi-v">
                    <div class="mi-list" aria-label="Conversations">@include('livewire.messages.partials.list')</div>
                    <div class="mi-chat" wire:key="p-conv-{{ $open?->id ?? 0 }}">
                        @if ($open)
                            <div class="m-h mi-ch"><button type="button" class="icon-btn mi-back" wire:click="back" aria-label="Back to the list"><x-icon name="left" /></button>
                                @include('livewire.messages.partials.head')
                                <button type="button" class="icon-btn" wire:click="mute" aria-label="{{ $muted ? 'Unmute' : 'Mute' }}" title="{{ $muted ? 'Unmute' : 'Mute' }}"><x-icon name="bell" :size="15" /></button>
                            </div>
                            @include('livewire.messages.partials.conv')
                        @else
                            <div class="m-none"><x-icon name="mail" size="26" /><b>Choose a conversation</b><span>Pick one on the left to read it and reply.</span></div>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </aside>
    @if ($shown)@include('livewire.messages.partials.new')@endif
</div>
