{{-- One department of the structure chart with the departments inside it. --}}
<li wire:key="sd-{{ $d->id }}">
    <div @class(['w-node', 'st-dep', 'on' => $sel === 'd:' . $d->id])>
        <span class="st-ic" aria-hidden="true"><x-icon name="users" :size="14" /></span>
        <a href="#" wire:click.prevent="pick('d:{{ $d->id }}')"><b><asis-48>{{ $d->name }}</asis-48></b><span>@if ($d->head)<asis-48>{{ $d->head->name }}</asis-48>@else No head @endif</span></a>
        <span class="st-n" title="People">{{ $d->people }}</span>
    </div>
    @php $kids = $all->where('parent_id', $d->id); @endphp
    @if ($kids->isNotEmpty() && $depth < 6)<ul>@foreach ($kids as $kid)@include('livewire.hcm.structure-dep', ['d' => $kid, 'all' => $all, 'depth' => $depth + 1])@endforeach</ul>@endif
</li>
