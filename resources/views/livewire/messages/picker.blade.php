{{-- Choosing colleagues by name, or a whole department at once. --}}
<div class="m-pick">
    @if ($chosen->isNotEmpty())
        <div class="m-chips">@foreach ($chosen as $p)<span class="m-chip" wire:key="ch-{{ $p->id }}"><span class="avatar av{{ $p->id % 5 }}" aria-hidden="true"><asis-48>{{ $p->initials() }}</asis-48></span><asis-48>{{ $p->name }}</asis-48><button type="button" wire:click="unchoose({{ $p->id }})" aria-label="Remove"><x-icon name="x" size="12" /></button></span>@endforeach</div>
    @endif
    <input id="{{ $id }}" class="input" type="search" autocomplete="off" wire:model.live.debounce.250ms="who" placeholder="Type a name">
    @if ($found->isNotEmpty())
        <div class="m-found">@foreach ($found as $p)<button type="button" wire:key="fd-{{ $p->id }}" wire:click="choose({{ $p->id }})"><span class="avatar av{{ $p->id % 5 }}" aria-hidden="true"><asis-48>{{ $p->initials() }}</asis-48></span><span class="n"><asis-48>{{ $p->name }}</asis-48></span><span class="muted sm">{{ $p->roleLabel() }}</span></button>@endforeach</div>
    @elseif (trim($who) !== '')
        <p class="muted sm" style="margin:6px 0 0">Nobody with this name can be added.</p>
    @endif
    @if ($departments->isNotEmpty())
        <div class="m-deps"><span class="muted sm">Add a whole department:</span>@foreach ($departments as $did => $dn)<button type="button" class="tag" wire:key="dp-{{ $did }}" wire:click="chooseDepartment({{ $did }})"><asis-48>{{ $dn }}</asis-48></button>@endforeach</div>
    @endif
</div>
