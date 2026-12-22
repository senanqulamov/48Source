<div>
    @if ($line)
        <x-card title="Who does what" sub="on this purchase" :flush="true">
            <x-slot:act>
                @if ($line['now'] && $may)
                    <button type="button" class="btn btn-sm" wire:click="remind" wire:loading.attr="disabled"><x-icon name="bell" :size="14" />Remind</button>
                @endif
            </x-slot:act>
            <ol class="pw-grid" style="--pw-rows: {{ (int) ceil(count($line['steps']) / 2) }}">
                @foreach ($line['steps'] as $i => $s)
                    <li wire:key="ls-{{ $s['key'] }}" @class(['pw-it', 'pw-now' => $s['state'] === 'now', 'pw-todo' => $s['state'] === 'todo'])>
                        <div class="pw-step"><span @class(['pw-dot', 'done' => $s['state'] === 'done', 'now' => $s['state'] === 'now']) aria-hidden="true">@if ($s['state'] === 'done')<x-icon name="check" :size="12" />@else {{ $i + 1 }} @endif</span><div><b>{{ $s['label'] }}</b>@if ($s['given']) <div><span class="tag">Given by hand</span></div> @endif</div></div>
                        <div class="pw-who"><x-who :p="$s['doer']" :small="true" />@if ($s['checker']) <div class="pw-chk"><span>Checks:</span> @if ($s['checker']['kind'] === 'group'){{ $s['checker']['label'] }}@else<asis-48>{{ $s['checker']['label'] }}</asis-48>@endif</div> @endif</div>
                        <div class="pw-when">
                            @if ($s['state'] === 'done')
                                <span class="muted"><span>Done</span>@if ($s['done_at']) {{ $s['done_at']->format('j M Y') }}@endif</span>
                            @elseif ($s['state'] === 'now')
                                @if ($s['late'])
                                    <span class="badge b-bad"><span>Late</span> <span class="mono">{{ $s['days'] }}</span> <span>d</span></span>
                                @elseif ($s['days'] > 0)
                                    <span class="badge b-warn"><span>Waiting</span> <span class="mono">{{ $s['days'] }}</span> <span>d</span></span>
                                @else
                                    <span class="badge b-info">Now</span>
                                @endif
                                @if ($s['due'])
                                    <div class="t2"><span>Due</span> {{ $s['due']->format('j M Y') }}</div>
                                @endif
                            @elseif ($s['allowed'])
                                <span class="faint"><span>Time allowed:</span> <span class="mono">{{ $s['allowed'] }}</span> <span>d</span></span>
                            @endif
                        </div>
                        <div class="pw-act">
                            @if ($may && ! $line['closed'] && $s['state'] !== 'done')
                                @if ($s['given'])
                                    <button type="button" class="btn btn-sm btn-g" wire:click="release('{{ $s['key'] }}')" title="The rule decides again">By the rule</button>
                                @endif
                                <button type="button" class="btn btn-sm" wire:click="give('{{ $s['key'] }}')">Give</button>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ol>
        </x-card>
    @endif

    @if ($modal === 'give')
        <x-modal title="Give this step to a colleague">
            <form class="stack" wire:submit="save" id="lineGive" novalidate>
                <p class="muted" style="margin:0"><b style="color:var(--text)">{{ \App\Support\CompanyRoles::JOBS[$job] ?? (\App\Services\PurchaseLine::STEPS[$step] ?? '') }}</b> · <asis-48 style="display:inline">{{ $line['doc']['number'] }}</asis-48></p>
                <x-field label="Colleague" for="lgTo"><x-person-select id="lgTo" wire:model="to" :people="$people" /></x-field>
                @if ($people && $why)
                    <div class="pw-why"><span>{{ $why['shown'] }} of {{ $why['total'] }} people fit this step.</span>
                        @if ($why['roles'])<span class="r-chips"><span>Roles:</span>@foreach ($why['roles'] as $r)<span class="tag">{{ $r }}</span>@endforeach</span>@endif
                        @if ($why['company'])<span>{{ $why['own'] ? 'People of '.$why['company'].' and of the holding.' : $why['company'].' has nobody for this step, so people of the other companies are offered.' }}</span>@endif</div>
                @endif
                @if (! $people)<x-note kind="warn">Nobody fits this step in this company: no role that does it has people here. <a class="link" href="{{ route('hcm.roles') }}" wire:navigate>Open the roles</a></x-note>@endif
                <x-field label="Note" for="lgNote" :opt="true"><input id="lgNote" class="input" wire:model="note" maxlength="200"></x-field>
            </form>
            <x-slot:foot><button type="button" class="btn" wire:click="close">Cancel</button><button type="submit" form="lineGive" class="btn btn-p">Give the step</button></x-slot:foot>
        </x-modal>
    @endif
</div>
