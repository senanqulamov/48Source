            <div @class(['ask-chat', 'card' => ! $panel]) x-data="{ down() { this.$nextTick(() => { const b = this.$refs.box; b.scrollTop = b.scrollHeight }) } }" x-init="down()" x-on:asked.window="down()">
                <div class="bubbles ask-box" x-ref="box" aria-live="polite">
                    @if ($messages->isEmpty())
                        <div class="ask-hello"><span class="ask-mark" aria-hidden="true"><x-icon name="star" :size="20" /></span><h2>What do you want to know?</h2><p class="muted">Figures from your records, how to do something, what a status means, or what is waiting for you.</p><p class="faint xs">English, Azərbaycanca, Русский</p></div>
                    @endif
                    @foreach ($messages as $m)
                        @php $a = $m->answer; @endphp
                        <asis-48 wire:key="q-{{ $m->id }}" class="bub me"><span>{{ $m->question }}</span><time>{{ $m->created_at->format('H:i') }}</time></asis-48>
                        <div class="ask-a" wire:key="a-{{ $m->id }}">
                            <asis-48>
                                @if ($a['title'] !== '')<h3 class="ask-t">{{ $a['title'] }}</h3>@endif
                                @if (! empty($a['from']))<div class="faint xs ask-from">{{ $a['from'] }}</div>@endif
                                @foreach ($a['text'] as $t)<p>{{ $t }}</p>@endforeach
                                @if (! empty($a['facts']))<div class="ask-facts">@foreach ($a['facts'] as $f)<div class="ask-fact"><span>{{ $f[0] }}</span><b>{{ $f[1] }}</b>@if (! empty($f[2]))<small>{{ $f[2] }}</small>@endif</div>@endforeach</div>@endif
                                @if (! empty($a['table']['rows']))<div class="ask-tw"><table class="ask-tbl"><thead><tr>@foreach ($a['table']['head'] as $i => $h)<th @class(['r' => in_array($i, $a['table']['num'] ?? [], true)])>{{ $h }}</th>@endforeach</tr></thead><tbody>@foreach ($a['table']['rows'] as $row)<tr>@foreach ($row as $i => $cell)<td @class(['r' => in_array($i, $a['table']['num'] ?? [], true)])>@if (is_array($cell))<a class="mono" href="{{ $cell[1] }}" wire:navigate>{{ $cell[0] }}</a>@else{{ $cell }}@endif</td>@endforeach</tr>@endforeach</tbody></table></div>@endif
                                @if ($a['steps'])@if (! empty($a['stepsLabel']))<h4 class="lbl ask-then">{{ $a['stepsLabel'] }}</h4>@endif<ol class="ask-steps">@foreach ($a['steps'] as $s)<li @class(['mine' => $s['mine']])><span class="tag">{{ $s['who'] }}</span> {{ $s['text'] }}</li>@endforeach</ol>@endif
                                @if ($a['points'])<ul class="ask-points">@foreach ($a['points'] as $p)<li>{{ $p }}</li>@endforeach</ul>@endif
                                @if ($a['links'])<div class="row wrap ask-links">@foreach ($a['links'] as $link)<a @class(['btn', 'btn-sm', 'btn-p' => ($link[2] ?? '') === 'start']) href="{{ $link[1] }}" wire:navigate>@if (($link[2] ?? '') === 'start')<x-icon name="plus" :size="14" />@endif{{ $link[0] }}</a>@endforeach</div>@endif
                                @if ($a['more'])<div class="row wrap ask-more"><span class="faint xs ask-rel">{{ \App\Support\Translator::text('Related', $a['lang']) }}</span>@foreach ($a['more'] as $more)<button type="button" class="chip" wire:click="pick(@js($more))">{{ $more }}</button>@endforeach</div>@endif
                            </asis-48>
                            @if (! in_array($m->kind, ['talk'], true))
                                <div class="ask-rate">
                                    @if ($m->helpful === null)<span class="faint xs">Did this help?</span><button type="button" class="icon-btn" wire:click="rate({{ $m->id }}, true)" aria-label="Yes, this helped" title="Yes"><x-icon name="check" :size="14" /></button><button type="button" class="icon-btn" wire:click="rate({{ $m->id }}, false)" aria-label="No, this did not help" title="No"><x-icon name="x" :size="14" /></button>
                                    @else<span class="faint xs">{{ $m->helpful ? 'Marked as helpful' : 'Marked as not helpful' }}</span>@endif
                                </div>
                            @endif
                        </div>
                    @endforeach
                    <div class="ask-a ask-wait" wire:loading wire:target="send, pick, here"><span class="ask-dots" aria-hidden="true"><i></i><i></i><i></i></span><span class="sr">Looking it up</span></div>
                </div>
                @if ($panel)<div class="row wrap ask-start"><button type="button" class="chip ask-here" x-on:click="$wire.here(window.location.pathname)"><x-icon name="info" :size="13" />What can I do on this page?</button></div>@endif
                @if ($messages->isEmpty() && $starters)
                    <asis-48 class="row wrap ask-start">@foreach ($starters as $s)<button type="button" class="chip" wire:click="pick(@js($s))">{{ $s }}</button>@endforeach</asis-48>
                @endif
                <form class="ask-form" wire:submit="send">
                    <label class="sr" for="askQ{{ $panel ? 'p' : '' }}">Your question</label>
                    <input id="askQ{{ $panel ? 'p' : '' }}" class="input" wire:model="question" maxlength="500" autocomplete="off" placeholder="Type your question"@if (! $panel) autofocus @endif>
                    <button type="submit" class="btn btn-p" wire:loading.attr="disabled" wire:target="send, pick, here"><x-icon name="send" />Ask</button>
                </form>
            </div>
