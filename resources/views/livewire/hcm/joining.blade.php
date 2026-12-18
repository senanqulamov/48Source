@php use App\Models\ChecklistItem; use App\Services\ChecklistService; @endphp
<div>
    <x-ph title="Joining & leaving" desc="A checklist for each person who starts or leaves, so that accounts, handovers and equipment are not forgotten." :crumbs="[['Workforce', route('hcm.index')], ['Joining & leaving']]">
        @perm('users', 'A')<button type="button" class="btn" wire:click="editSteps('joining')"><x-icon name="sliders" />Joining steps</button><button type="button" class="btn" wire:click="editSteps('leaving')"><x-icon name="sliders" />Leaving steps</button>@endperm
    </x-ph>
    <x-workforce-nav on="joining" />
    <div class="w-half">
        @foreach (['joining' => ['Joining', $joining, 'Nobody is joining', 'A checklist starts when you add an employee.'], 'leaving' => ['Leaving', $leaving, 'Nobody is leaving', 'A checklist starts when you record a departure on the page of a person.']] as $kind => [$title, $lists, $none, $hint])
            <x-card :title="$title">
                <x-slot:act><span class="tag">{{ $lists->count() }}</span></x-slot:act>
                @forelse ($lists as $list)
                    @php $e = $list->employee; $done = $list->items->whereNotNull('done_at')->count(); $all = $list->items->count(); @endphp
                    <div class="w-list" wire:key="cl-{{ $list->id }}">
                        <div class="row" style="margin-bottom:6px"><span class="avatar av{{ $e->id % 5 }}" aria-hidden="true">{{ $e->initials() }}</span><div style="min-width:0"><b><a href="{{ route('hcm.show', $e->id) }}" wire:navigate style="color:inherit;text-decoration:none">{{ $e->name }}</a></b>
                            <div class="muted sm">{{ $e->position ?: '-' }} · @if ($kind === 'joining')<span>{{ $e->notStarted() ? 'starts' : 'started' }}</span> {{ $e->join_date?->format('j M') }}@else<span>last day</span> {{ $e->last_day?->format('j M') }}@endif @if ($e->manager) · <span>manager</span> {{ $e->manager->name }}@endif</div></div><span class="sp"></span><b>{{ $done }} / {{ $all }}</b></div>
                        <div class="prog {{ $kind === 'joining' ? 'ok' : 'warn' }}" style="margin-bottom:8px"><i style="width:{{ $all ? round($done / $all * 100) : 0 }}%"></i></div>
                        @foreach ($list->items as $item)
                            @php $late = ! $item->done_at && $item->due_on && $item->due_on->lt(today()); @endphp
                            <div @class(['w-ck', 'ok' => (bool) $item->done_at]) wire:key="ci-{{ $item->id }}">
                                @if ($item->auto)<span class="x" title="The system ticks this step itself when it is done."><x-icon name="check" :size="12" /></span>
                                @else<button type="button" class="x" role="checkbox" aria-checked="{{ $item->done_at ? 'true' : 'false' }}" aria-label="{{ $item->text }}" wire:click="tick({{ $item->id }})"><x-icon name="check" :size="12" /></button>@endif
                                <span>{{ $item->text }}</span>
                                <span @class(['who', 'late' => $late])><span>{{ ChecklistItem::OWNERS[$item->owner] ?? $item->owner }}</span>@if ($item->done_at) · {{ $item->done_at->format('j M') }}@elseif ($item->due_on) · <span>due</span> {{ $item->due_on->format('j M') }}@endif</span>
                            </div>
                        @endforeach
                    </div>
                @empty
                    <x-empty icon="check" :title="$none" :text="$hint" />
                @endforelse
                @if ($kind === 'joining' && $soon->isNotEmpty())
                    <p class="u-sub">New people without a checklist</p>
                    @foreach ($soon as $s)
                        <div class="u-li" wire:key="so-{{ $s->id }}"><span class="avatar av{{ $s->id % 5 }}" aria-hidden="true">{{ $s->initials() }}</span><div class="g"><b>{{ $s->name }}</b><span>{{ $s->position ?: '-' }} · {{ $s->join_date->format('j M Y') }}</span></div>@perm('users', 'E')<button type="button" class="btn btn-sm" wire:click="start({{ $s->id }})">Start</button>@endperm</div>
                    @endforeach
                @endif
            </x-card>
        @endforeach
    </div>

    @if ($modal === 'steps')
        <x-modal :title="$kind === 'joining' ? 'Joining steps' : 'Leaving steps'" :wide="true">
            <p class="muted sm" style="margin:0 0 6px">Steps the system ticks itself are part of every checklist:</p>
            <div class="row" style="flex-wrap:wrap;gap:6px;margin-bottom:14px">@foreach (ChecklistService::SYSTEM[$kind] as $text)<span class="tag">{{ $text }}</span>@endforeach</div>
            <p class="u-sub" style="margin-top:0">Steps for people</p>
            @foreach ($steps as $i => $s)
                <div class="w-step" wire:key="st-{{ $i }}">
                    <input class="input" wire:model="steps.{{ $i }}.text" maxlength="160" placeholder="What has to be done" aria-label="Step">
                    <select class="select" wire:model="steps.{{ $i }}.owner" aria-label="Who does it">@foreach (ChecklistItem::OWNERS as $k => $l)@if ($k !== 'system')<option value="{{ $k }}">{{ $l }}</option>@endif @endforeach</select>
                    <input class="input" type="number" min="-60" max="365" wire:model="steps.{{ $i }}.days" aria-label="Days" title="{{ $kind === 'joining' ? 'Days after the first day' : 'Days after the last day; a minus is before it' }}">
                    <button type="button" class="icon-btn" wire:click="dropStep({{ $i }})" aria-label="Remove"><x-icon name="x" /></button>
                </div>
            @endforeach
            <button type="button" class="btn btn-sm" wire:click="addStep" style="margin-top:8px"><x-icon name="plus" :size="14" />Add a step</button>
            <p class="muted sm" style="margin:12px 0 0">{{ $kind === 'joining' ? 'The number is the days after the first day by which the step is due.' : 'The number is the days after the last day by which the step is due; a minus is before it.' }} <span>Checklists that are already running keep their steps.</span></p>
            <x-slot:foot><button type="button" class="btn" wire:click="close">Cancel</button><span class="sp"></span><button type="button" class="btn btn-p" wire:click="saveSteps" wire:loading.attr="disabled">Save</button></x-slot:foot>
        </x-modal>
    @endif
</div>
