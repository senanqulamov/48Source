<div>
    @if ($tiles)
        <section class="card gl" aria-label="The purchase at a glance">
            <div class="gl-tiles">
                @foreach ($tiles as $t)
                    @if ($t['key'])<button type="button" class="gl-t" wire:click="show('{{ $t['key'] }}')" wire:key="gl-{{ $loop->index }}">
                    @elseif ($t['url'])<a class="gl-t" href="{{ $t['url'] }}" wire:navigate wire:key="gl-{{ $loop->index }}">
                    @else<div class="gl-t" wire:key="gl-{{ $loop->index }}">@endif
                        <span class="l">{{ $t['label'] }}</span>
                        <b>@if ($t['plain']){{ $t['value'] }}@else<asis-48>{{ $t['value'] }}</asis-48>@endif</b>
                        @if ($t['sub'] !== '')<small>{{ $t['sub'] }}</small>@endif
                        @if ($t['key'] || $t['url'])<x-icon name="right" :size="14" />@endif
                    @if ($t['key'])</button>@elseif ($t['url'])</a>@else</div>@endif
                @endforeach
            </div>
        </section>
    @endif

    @if ($d)
        <div class="scrim" x-data="{ bye() { const s = this.$root; if (s.classList.contains('closing')) return; s.classList.add('closing'); setTimeout(() => this.$wire.shut(), 160); } }" x-on:click.self="bye()" x-on:keydown.escape.window="bye()" wire:key="peek-{{ $key }}">
            <aside class="drawer gl-dr" role="dialog" aria-modal="true" aria-label="{{ $d['title'] }}">
                <div class="ov-h"><h2><asis-48>{{ $d['title'] }}</asis-48></h2><span class="sp"></span><button type="button" class="icon-btn" x-on:click="bye()" aria-label="Close"><x-icon name="x" /></button></div>
                <div class="ov-b"><div class="stack">
                    @if ($d['head'])
                        @php $parts = array_values(array_filter(preg_split('/\s+/u', trim($d['head']['name'])))); $ini = mb_strtoupper(mb_substr($parts[0] ?? '?', 0, 1) . (count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '')); @endphp
                        <div class="row" style="gap:12px"><span class="avatar lg av{{ (crc32($d['head']['name']) % 4) + 1 }}" aria-hidden="true">{{ $ini }}</span><div><div class="b"><asis-48>{{ $d['head']['name'] }}</asis-48></div><div class="muted sm">{{ $d['head']['sub'] }}</div></div></div>
                    @endif
                    @if ($d['badge'])<div><x-badge :status="$d['badge'][0]" :label="$d['badge'][1]" /></div>@endif
                    @if ($d['text'])<p class="muted" style="margin:0">{{ $d['text'] }}</p>@endif
                    @if ($d['kv'])
                        <dl class="kv">
                            @foreach ($d['kv'] as $r)
                                <dt>{{ $r['k'] }}</dt>
                                <dd @class(['mono' => $r['mono']])>@if ($r['key'])<button type="button" class="gl-lk" wire:click="show('{{ $r['key'] }}')">@endif @if ($r['plain'])<asis-48 style="display:inline">{{ $r['v'] }}</asis-48>@else{{ $r['v'] }}@endif @if ($r['key'])</button>@endif</dd>
                            @endforeach
                        </dl>
                    @endif
                    @if ($d['table'])
                        <div class="tbl-wrap"><table class="gl-tb"><thead><tr>@foreach ($d['table']['head'] as $i => $hd)<th @class(['num' => $i > 0])>{{ $hd }}</th>@endforeach</tr></thead><tbody>
                            @foreach ($d['table']['rows'] as $row)<tr>@foreach ($row as $i => $c)<td @class(['num' => $i > 0, 'mono' => $i > 0 && ($d['table']['head'][$i] ?? '') !== 'Result'])>@if ($i === 0)<asis-48>{{ $c }}</asis-48>@else{{ $c }}@endif</td>@endforeach</tr>@endforeach
                        </tbody></table></div>
                    @endif
                    @foreach ($d['lists'] as $list)
                        <div><h3 class="lbl" style="margin:4px 0 8px"><asis-48 style="display:inline">{{ $list['title'] }}</asis-48></h3>
                            <ul class="list gl-list">
                                @foreach ($list['rows'] as $r)
                                    <li><div class="grow"><div class="t1">@if ($r['key'])<button type="button" class="gl-lk" wire:click="show('{{ $r['key'] }}')">@endif @if ($r['plain'])<asis-48 style="display:inline">{{ $r['main'] }}</asis-48>@else{{ $r['main'] }}@endif @if ($r['key'])</button>@endif</div>@if ($r['sub'] !== '')<div class="muted sm">@if ($r['subPlain'])<asis-48>{{ $r['sub'] }}</asis-48>@else{{ $r['sub'] }}@endif</div>@endif</div>@if ($r['label'])<x-badge :status="$r['status']" :label="$r['label']" />@endif</li>
                                @endforeach
                            </ul></div>
                    @endforeach
                </div></div>
                @if ($d['buttons'] || $d['act'])
                    <div class="ov-f" style="border-radius:0">
                        @foreach ($d['buttons'] as $b)<a @class(['btn', 'btn-p' => $b['main'] && ! $d['act']]) href="{{ $b['url'] }}" wire:navigate>{{ $b['label'] }}</a>@endforeach
                        @if ($d['act'] === 'ho')<button type="button" class="btn btn-p" wire:click="act('ho')">Hand over</button>@elseif ($d['act'] === 'cf')<button type="button" class="btn btn-p" wire:click="act('cf')">Confirm</button>@endif
                    </div>
                @endif
            </aside>
        </div>
    @endif
</div>
