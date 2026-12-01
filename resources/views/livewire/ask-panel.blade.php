<div class="ask-pn">
    <div class="ov-h"><span class="ask-mark sm" aria-hidden="true"><x-icon name="star" :size="15" /></span><h2>Ask 48Source</h2><span class="sp"></span>
        @if ($messages->isNotEmpty())<button type="button" class="icon-btn" wire:click="clear" wire:confirm="Clear this conversation?" aria-label="Clear conversation" title="Clear conversation"><x-icon name="trash" :size="15" /></button>@endif
        <a class="icon-btn" href="{{ route('ask') }}" wire:navigate aria-label="Open the full page" title="Open the full page"><x-icon name="panel" :size="15" /></a>
        <button type="button" class="icon-btn" x-on:click="$dispatch('ask-close')" aria-label="Close" title="Close"><x-icon name="x" /></button></div>
    @include('livewire.partials.ask-chat')
</div>
