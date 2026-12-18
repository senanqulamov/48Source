<div class="ask-pn">
    <div class="ask-hd"><span class="ask-orb" aria-hidden="true"><x-icon name="spark" :size="16" /></span><div class="ask-hd-t"><h2>Ask 48Source</h2><p>Your records and the handbook</p></div><span class="sp"></span>
        @if ($messages->isNotEmpty())<button type="button" class="icon-btn" x-data x-on:click="$dispatch('ask-clear')" aria-label="New chat" title="New chat"><x-icon name="compose" :size="16" /></button>@endif
        @if (auth()->user()->isAdmin())<a class="icon-btn hide-sm" href="{{ route('ask') }}" wire:navigate aria-label="Open the full page" title="Open the full page"><x-icon name="panel" :size="15" /></a>@endif
        @if (\App\Services\MessageService::mayOpen(auth()->user()))<button type="button" class="icon-btn" x-data x-on:click="$dispatch('ask-close'); $dispatch('mi-open')" aria-label="Messages" title="Messages"><x-icon name="mail" :size="16" /></button>@endif
        <button type="button" class="icon-btn ask-wide-b" x-data="{ w: false }" x-on:click="w = ! w; $dispatch('ask-wide')" aria-label="Larger or smaller" title="Larger or smaller"><span x-show="! w"><x-icon name="expand" :size="16" /></span><span x-show="w" x-cloak><x-icon name="shrink" :size="16" /></span></button>
        <button type="button" class="icon-btn" x-data x-on:click="$dispatch('ask-close')" aria-label="Close" title="Close"><x-icon name="x" /></button></div>
    @include('livewire.partials.ask-chat')
</div>
