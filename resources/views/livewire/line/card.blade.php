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
                        <div class="pw-step"><span @class(['pw-dot', 'done' => $s['state'] === 'done', 'now' => $s['state'] === 'now']) aria-hidden="true">@if ($s['state'] === 'done')<x-icon name="check" :size="12" />@else {{ $i + 1 }} @endif</span><div><b>{{ $s['label'] }}</b>@if ($s['given']) <div><span class="tag">Given by hand</span></div> @endif
                            @if (! empty($s['part']) && $s['part'][1] > 0)<div class="t2"><span class="mono">{{ \App\Support\Money::qty($s['part'][0]) }}</span> <span>of</span> <span class="mono">{{ \App\Support\Money::qty($s['part'][1]) }}</span> <span>{{ $s['key'] === 'handover' ? 'handed over' : 'confirmed' }}</span></div>@endif</div></div>
                        <div class="pw-who"><x-who :p="$s['doer']" :small="true" :peek="true" />@if ($s['checker']) <div class="pw-chk"><span>Checks:</span> @if ($s['checker']['kind'] === 'group'){{ $s['checker']['label'] }}@else<asis-48>{{ $s['checker']['label'] }}</asis-48>@endif</div> @endif</div>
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
                            @if ($s['key'] === 'handover' && $s['state'] === 'now' && $canGive)<button type="button" class="btn btn-sm btn-p" wire:click="handOver">Hand over</button>@endif
                            @if ($s['key'] === 'confirm' && $s['state'] === 'now' && $canConfirm)<button type="button" class="btn btn-sm btn-p" wire:click="confirmOpen">Confirm</button>@endif
                            @if ($may && ! $line['closed'] && $s['state'] !== 'done' && $s['key'] !== 'confirm')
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

    @if ($modal === 'handover' && $ho)
        <x-modal title="Hand over the goods">
            <form class="stack" wire:submit="saveHandover" id="lineHo" novalidate>
                <p class="muted" style="margin:0"><b style="color:var(--text)">Hand-over</b> · <asis-48 style="display:inline">{{ $ho['po']->number }}</asis-48>@if ($ho['po']->site) · <asis-48 style="display:inline">{{ $ho['po']->site->name }}</asis-48>@endif</p>
                <x-field label="Hand over to" for="hoTo"><x-person-select id="hoTo" wire:model="hto" :people="$ho['people']" /></x-field>
                <div class="pw-why"><span>The person who asked, or a colleague of the same department.</span></div>
                <div class="tbl-wrap"><table class="tbl compact" style="min-width:0"><thead><tr><th>Item</th><th class="num">At the site</th><th style="width:130px">Hand over now</th></tr></thead><tbody>
                    @foreach ($ho['po']->items as $i)
                        @if (isset($ho['lines'][$i->id]))
                            <tr wire:key="ho-{{ $i->id }}"><td class="t1"><asis-48>{{ $i->name }}</asis-48></td><td class="num mono">{{ \App\Support\Money::qty($ho['lines'][$i->id]['at']) }} <span class="faint"><asis-48 style="display:inline">{{ $i->unit }}</asis-48></span></td>
                                <td><input class="input mono" inputmode="decimal" wire:model="hq.{{ $i->id }}" aria-label="Hand over now: {{ $i->name }}" @disabled($ho['lines'][$i->id]['at'] <= 0)></td></tr>
                        @endif
                    @endforeach
                </tbody></table></div>
                <x-field label="Note" for="hoNote" :opt="true"><input id="hoNote" class="input" wire:model="hnote" maxlength="200"></x-field>
                <div class="pw-why"><span>What you do not hand over now stays at the site and can be handed over later. The person who gets the goods confirms in My work.</span></div>
            </form>
            <x-slot:foot><button type="button" class="btn" wire:click="close">Cancel</button><button type="submit" form="lineHo" class="btn btn-p" wire:loading.attr="disabled">Hand over</button></x-slot:foot>
        </x-modal>
    @elseif ($modal === 'confirm' && $cf)
        <x-modal title="Confirm what you got">
            <div class="stack">
                <p class="muted" style="margin:0"><b style="color:var(--text)"><asis-48 style="display:inline">{{ $cf->number }}</asis-48></b> · <asis-48 style="display:inline">{{ $cf->order->number }}</asis-48> · <span>handed over by</span> <asis-48 style="display:inline">{{ $cf->giver?->name }}</asis-48>, {{ $cf->created_at->format('j M Y') }}@if ($cf->site) · <asis-48 style="display:inline">{{ $cf->site->name }}</asis-48>@endif</p>
                <div class="tbl-wrap"><table class="tbl compact" style="min-width:0"><thead><tr><th>Item</th><th class="num">Handed over</th></tr></thead><tbody>
                    @foreach ($cf->items as $it)<tr><td class="t1"><asis-48>{{ $it->orderItem?->name }}</asis-48></td><td class="num mono">{{ \App\Support\Money::qty($it->quantity_milli) }} <span class="faint"><asis-48 style="display:inline">{{ $it->orderItem?->unit }}</asis-48></span></td></tr>@endforeach
                </tbody></table></div>
                @if ($cf->note)<x-note kind="info"><asis-48>{{ $cf->note }}</asis-48></x-note>@endif
                <x-field label="Note" for="cfNote" :opt="true" help="Needed when you send it back: what is missing or damaged."><input id="cfNote" class="input" wire:model="hnote" maxlength="200"></x-field>
                <div class="pw-why"><span>Confirm closes this hand-over. Send back returns the goods to the keeper as an open step, with your note.</span></div>
            </div>
            <x-slot:foot><button type="button" class="btn" wire:click="close">Cancel</button><button type="button" class="btn" wire:click="sendBack" wire:loading.attr="disabled">Not right, send back</button><button type="button" class="btn btn-p" wire:click="confirmHandover" wire:loading.attr="disabled">Confirm</button></x-slot:foot>
        </x-modal>
    @endif
</div>
