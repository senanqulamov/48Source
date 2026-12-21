<div>
    @if ($line)
        <x-card title="Who does what" sub="on this purchase">
            <ol class="steps-v pw-steps">
                @foreach ($line['steps'] as $s)
                    <li class="{{ $s['state'] === 'done' ? 'done' : ($s['state'] === 'now' ? 'now' : '') }}" wire:key="ls-{{ $s['key'] }}">
                        <div class="row" style="gap:6px"><b>{{ $s['label'] }}</b>
                            @if ($s['state'] === 'now')@if ($s['late'])<span class="badge b-bad"><span>Late</span> <span class="mono">{{ $s['days'] }}</span> <span>d</span></span>@elseif ($s['days'] > 0)<span class="badge b-warn"><span>Waiting</span> <span class="mono">{{ $s['days'] }}</span> <span>d</span></span>@else<span class="badge b-info">Now</span>@endif @endif
                            @if ($s['given'])<span class="tag">Given by hand</span>@endif
                            <span class="sp"></span>
                            @if ($may && ! $line['closed'] && $s['state'] !== 'done')
                                @if ($s['given'])<button type="button" class="btn btn-sm btn-g" wire:click="release('{{ $s['key'] }}')" title="The rule decides again">By the rule</button>@endif
                                <button type="button" class="btn btn-sm btn-g" wire:click="give('{{ $s['key'] }}')">Give</button>
                            @endif
                        </div>
                        <div class="pw-row"><x-who :p="$s['doer']" :small="true" /></div>
                        @if ($s['checker'])<div class="pw-row"><span class="muted sm">Checks:</span> <x-who :p="$s['checker']" :small="true" /></div>@endif
                        <div class="faint xs">@if ($s['state'] === 'done' && $s['done_at'])<span>Done</span> {{ $s['done_at']->format('j M Y') }}@elseif ($s['state'] === 'now' && $s['due'])<span>Due</span> {{ $s['due']->format('j M Y') }}@elseif ($s['allowed'])<span>Time allowed:</span> <span class="mono">{{ $s['allowed'] }}</span> <span>d</span>@endif</div>
                    </li>
                @endforeach
            </ol>
            @if ($line['now'] && $may)<div class="row wrap" style="margin-top:14px"><button type="button" class="btn btn-sm" wire:click="remind" wire:loading.attr="disabled"><x-icon name="bell" :size="14" />Remind</button></div>@endif
        </x-card>
    @endif

    @if ($modal === 'give')
        <x-modal title="Give this step to a colleague">
            <form class="stack" wire:submit="save" id="lineGive" novalidate>
                <p class="muted" style="margin:0">{{ \App\Services\PurchaseLine::STEPS[$step] ?? '' }}</p>
                <x-field label="Colleague" for="lgTo"><select id="lgTo" class="select" wire:model="to" data-search><option value="">Choose a person</option>@foreach ($people as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></x-field>
                <x-field label="Note" for="lgNote" :opt="true"><input id="lgNote" class="input" wire:model="note" maxlength="200"></x-field>
            </form>
            <x-slot:foot><button type="button" class="btn" wire:click="close">Cancel</button><button type="submit" form="lineGive" class="btn btn-p">Give the step</button></x-slot:foot>
        </x-modal>
    @endif
</div>
