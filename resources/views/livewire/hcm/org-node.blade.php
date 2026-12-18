{{-- One person of the org chart with the people below them. --}}
<li wire:key="n-{{ $n['e']->id }}">
    <div @class(['w-node', 'away' => in_array($n['e']->id, $away, true)])>
        <span class="avatar av{{ $n['e']->id % 5 }}" aria-hidden="true">{{ $n['e']->initials() }}</span>
        <a href="{{ route('hcm.show', $n['e']->id) }}" wire:navigate><b>{{ $n['e']->name }}</b><span>{{ $n['e']->position ?: ($n['e']->department ?: '-') }}</span></a>
        @if ($n['direct'])<button type="button" class="c" wire:click="toggle({{ $n['e']->id }})" aria-expanded="{{ $n['open'] ? 'true' : 'false' }}" aria-label="{{ $n['open'] ? 'Hide the people below' : 'Show the people below' }}" title="{{ $n['below'] }}">{{ $n['below'] }}<x-icon :name="$n['open'] ? 'up' : 'down'" :size="11" /></button>@endif
    </div>
    @if ($n['kids'])<ul>@foreach ($n['kids'] as $kid)@include('livewire.hcm.org-node', ['n' => $kid])@endforeach</ul>@endif
</li>
