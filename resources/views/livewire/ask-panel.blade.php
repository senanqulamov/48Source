<div class="ask-pn">
    @php $withMessages = \App\Services\MessageService::mayOpen(auth()->user()); $unreadNow = $withMessages ? app(\App\Services\MessageService::class)->unread(auth()->user()) : 0; @endphp
    <div class="ask-hd">
        @if ($withMessages)
            {{-- Two tabs: one click from the assistant to Messages and back. --}}
            <h2 class="sr">Ask 48Source</h2>
            <div class="pt-tabs" role="tablist"><button type="button" role="tab" aria-selected="false" x-data x-on:click="$dispatch('ask-close'); $dispatch('mi-open')"><x-icon name="mail" :size="15" /><span>Messages</span><span class="mi-n" x-data="{ n: {{ (int) $unreadNow }} }" x-on:mi-count.window="n = $event.detail.n" x-show="n > 0" x-cloak><asis-48 x-text="n > 99 ? '99+' : n">{{ $unreadNow > 99 ? '99+' : $unreadNow }}</asis-48></span></button><button type="button" role="tab" class="on" aria-selected="true"><x-icon name="spark" :size="15" /><span>Ask</span></button></div>
        @else
            <span class="ask-orb" aria-hidden="true"><x-icon name="spark" :size="16" /></span><div class="ask-hd-t"><h2>Ask 48Source</h2><p>Your records and the handbook</p></div>
        @endif
        <span class="sp"></span>
        @if ($messages->isNotEmpty())<button type="button" class="icon-btn" x-data x-on:click="$dispatch('ask-clear')" aria-label="New chat" title="New chat"><x-icon name="compose" :size="16" /></button>@endif
        @if (auth()->user()->isAdmin())<a class="icon-btn hide-sm" href="{{ route('ask') }}" wire:navigate aria-label="Open the full page" title="Open the full page"><x-icon name="panel" :size="15" /></a>@endif
        <button type="button" class="icon-btn ask-wide-b" x-data="{ w: false }" x-on:click="w = ! w; $dispatch('ask-wide')" aria-label="Larger or smaller" title="Larger or smaller"><span x-show="! w"><x-icon name="expand" :size="16" /></span><span x-show="w" x-cloak><x-icon name="shrink" :size="16" /></span></button>
        <button type="button" class="icon-btn" x-data x-on:click="$dispatch('ask-close')" aria-label="Close" title="Close"><x-icon name="x" /></button></div>
    @include('livewire.partials.ask-chat')
</div>
