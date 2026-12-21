{{-- A company (or the holding) of the structure chart, with its departments when it is open. --}}
@php $open = in_array($u->id, $shown, true); $tops = $u->departments->filter(fn ($d) => ! $d->parent_id || ! $u->departments->contains('id', $d->parent_id)); @endphp
<div @class(['w-node', 'st-unit', 'st-top' => $u->is_group, 'on' => $sel === 'c:' . $u->id])>
    <span class="st-ic" aria-hidden="true"><x-icon name="building" :size="15" /></span>
    <a href="#" wire:click.prevent="pick('c:{{ $u->id }}')"><b><asis-48>{{ $u->name }}</asis-48></b><span>@if ($u->head)<asis-48>{{ $u->head->name }}</asis-48>@else No head @endif</span>
        <span class="st-meta"><span class="mono">{{ $u->departments->count() }}</span> <span>departments</span> · <span class="mono">{{ $u->sites->count() }}</span> <span>sites</span> · <span class="mono">{{ $people[$u->id] ?? 0 }}</span> <span>people</span></span></a>
    @if ($tops->isNotEmpty())<button type="button" class="c" wire:click="toggle({{ $u->id }})" aria-expanded="{{ $open ? 'true' : 'false' }}" aria-label="{{ $open ? 'Hide the departments' : 'Show the departments' }}">{{ $tops->count() }}<x-icon :name="$open ? 'up' : 'down'" :size="11" /></button>@endif
</div>
