            <div @class(['ask-chat', 'card' => ! $panel]) x-data="{
                    pending: '', busy: false, far: false, at: '', h: '',
                    fit() {
                        const r = this.$root; if (r.closest('.ask-pn')) { return }
                        let sc = r.parentElement; while (sc && sc !== document.body && ! /(auto|scroll)/.test(getComputedStyle(sc).overflowY)) { sc = sc.parentElement }
                        const top = r.getBoundingClientRect().top + (sc && sc !== document.body ? sc.scrollTop : window.scrollY);
                        this.h = Math.max(340, window.innerHeight - top - (window.innerWidth < 760 ? 12 : 28)) + 'px';
                    },
                    bottom(smooth) { this.$nextTick(() => { const b = this.$refs.box; b.scrollTo({ top: b.scrollHeight, behavior: smooth ? 'smooth' : 'auto' }) }) },
                    grow() { const t = this.$refs.q; t.style.height = ''; if (t.value) { t.style.height = Math.min(Math.max(t.scrollHeight, 36), 132) + 'px' } },
                    go(text, run) {
                        text = (text ?? this.$refs.q.value).trim();
                        if (! text || this.busy) { return }
                        this.pending = text; this.busy = true;
                        this.$refs.q.value = ''; this.grow(); this.bottom(true);
                        Promise.resolve(run ? run() : $wire.pick(text)).finally(() => { this.pending = ''; this.busy = false; this.$refs.q.focus({ preventScroll: true }) });
                    },
                    shown() {
                        this.$nextTick(() => {
                            const b = this.$refs.box, all = b.querySelectorAll('.ask-a:not(.ask-wait)'), last = all[all.length - 1];
                            if (! last) { return }
                            last.classList.add('fresh');
                            const q = last.previousElementSibling;
                            // The question goes to the top, so the answer is read from its first line.
                            b.scrollTo({ top: Math.max(0, (q && q.classList.contains('bub') ? q : last).offsetTop - 12), behavior: 'smooth' });
                        })
                    }
                }" x-init="fit(); bottom(false); if (window.innerWidth >= 760 && ! $root.closest('.ask-pn')) { $refs.q.focus({ preventScroll: true }) }" x-bind:style="h ? { height: h } : {}" x-on:resize.window.debounce.100ms="fit()" x-on:asked.window="shown()">
                <div class="bubbles ask-box" x-ref="box" aria-live="polite" x-on:scroll.passive="far = $el.scrollHeight - $el.scrollTop - $el.clientHeight > 260">
                    @if ($messages->isEmpty())
                        <div class="ask-hello" x-show="! pending"><span class="ask-mark" aria-hidden="true"><x-icon name="star" :size="20" /></span><h2>What do you want to know?</h2><p class="muted">Figures from your records, how to do something, what a status means, or what is waiting for you.</p><p class="faint xs">English, Azərbaycanca, Русский</p></div>
                    @endif
                    @foreach ($messages as $m)
                        @php $a = $m->answer; @endphp
                        <asis-48 wire:key="q-{{ $m->id }}" class="bub me"><span>{{ $m->question }}</span><time>{{ $m->created_at->format('H:i') }}</time></asis-48>
                        <div class="ask-a" wire:key="a-{{ $m->id }}">
                            <asis-48>
                                @if (! empty($a['note']))<p class="ask-note"><x-icon name="clock" :size="13" />{{ $a['note'] }}</p>@endif
                                @if ($a['title'] !== '')<h3 class="ask-t">{{ $a['title'] }}</h3>@endif
                                @if (! empty($a['from']))<div class="faint xs ask-from">{{ $a['from'] }}</div>@endif
                                @foreach ($a['text'] as $t)<p>{{ $t }}</p>@endforeach
                                @if (! empty($a['facts']))<div class="ask-facts">@foreach ($a['facts'] as $f)<div class="ask-fact"><span>{{ $f[0] }}</span><b>{{ $f[1] }}</b>@if (! empty($f[2]))<small>{{ $f[2] }}</small>@endif</div>@endforeach</div>@endif
                                @if (! empty($a['table']['rows']))<div class="ask-tw"><table class="ask-tbl"><thead><tr>@foreach ($a['table']['head'] as $i => $h)<th @class(['r' => in_array($i, $a['table']['num'] ?? [], true)])>{{ $h }}</th>@endforeach</tr></thead><tbody>@foreach ($a['table']['rows'] as $row)<tr>@foreach ($row as $i => $cell)<td @class(['r' => in_array($i, $a['table']['num'] ?? [], true)])>@if (is_array($cell))<a class="mono" href="{{ $cell[1] }}" wire:navigate>{{ $cell[0] }}</a>@else{{ $cell }}@endif</td>@endforeach</tr>@endforeach</tbody></table></div>@endif
                                @if ($a['steps'])@if (! empty($a['stepsLabel']))<h4 class="lbl ask-then">{{ $a['stepsLabel'] }}</h4>@endif<ol class="ask-steps">@foreach ($a['steps'] as $s)<li @class(['mine' => $s['mine']])><span class="tag">{{ $s['who'] }}</span> {{ $s['text'] }}</li>@endforeach</ol>@endif
                                @if ($a['points'])<ul class="ask-points">@foreach ($a['points'] as $p)<li>{{ $p }}</li>@endforeach</ul>@endif
                                @if ($a['links'])<div class="row wrap ask-links">@foreach ($a['links'] as $link)<a @class(['btn', 'btn-sm', 'btn-p' => ($link[2] ?? '') === 'start']) href="{{ $link[1] }}" wire:navigate>@if (($link[2] ?? '') === 'start')<x-icon name="plus" :size="14" />@endif{{ $link[0] }}</a>@endforeach</div>@endif
                                @if ($a['more'])<div class="row wrap ask-more"><span class="faint xs ask-rel">{{ \App\Support\Translator::text('Related', $a['lang']) }}</span>@foreach ($a['more'] as $more)<button type="button" class="chip" x-on:click="go(@js($more))">{{ $more }}</button>@endforeach</div>@endif
                            </asis-48>
                            @if (! in_array($m->kind, ['talk'], true))
                                <div class="ask-rate">
                                    @if ($m->helpful === null)<span class="faint xs">Did this help?</span><button type="button" class="icon-btn" wire:click="rate({{ $m->id }}, true)" aria-label="Yes, this helped" title="Yes"><x-icon name="check" :size="14" /></button><button type="button" class="icon-btn" wire:click="rate({{ $m->id }}, false)" aria-label="No, this did not help" title="No"><x-icon name="x" :size="14" /></button>
                                    @else<span class="faint xs">{{ $m->helpful ? 'Marked as helpful' : 'Marked as not helpful' }}</span>@endif
                                </div>
                            @endif
                        </div>
                    @endforeach
                    <asis-48 class="bub me ask-pend" x-show="pending" x-cloak><span x-text="pending"></span><time x-text="at"></time></asis-48>
                    <div class="ask-a ask-wait" x-show="busy" x-cloak x-transition:enter="ask-w" x-transition:enter-start="ask-w0"><span class="ask-dots" aria-hidden="true"><i></i><i></i><i></i></span><span class="sr">Looking it up</span></div>
                </div>
                <button type="button" class="ask-jump" x-show="far" x-cloak x-transition.opacity.duration.150ms x-on:click="bottom(true)" aria-label="Go to the latest answer" title="Go to the latest answer"><x-icon name="down" :size="16" /></button>
                @if ($panel)<div class="row wrap ask-start" x-show="! busy"><button type="button" class="chip ask-here" x-on:click="go($el.innerText, () => $wire.here(window.location.pathname))"><x-icon name="info" :size="13" />What can I do on this page?</button></div>@endif
                @if ($messages->isEmpty() && $starters)
                    <asis-48 class="row wrap ask-start" x-show="! busy">@foreach ($starters as $s)<button type="button" class="chip" x-on:click="go(@js($s))">{{ $s }}</button>@endforeach</asis-48>
                @endif
                <form class="ask-form" x-on:submit.prevent="go()">
                    <label class="sr" for="askQ{{ $panel ? 'p' : '' }}">Your question</label>
                    <div class="ask-in">
                        <textarea id="askQ{{ $panel ? 'p' : '' }}" x-ref="q" data-own rows="1" maxlength="500" autocomplete="off" enterkeyhint="send" placeholder="Type your question" x-on:input="grow()" x-on:keydown.enter="if (! $event.shiftKey && ! $event.isComposing) { $event.preventDefault(); go() }"></textarea>
                        <button type="submit" class="ask-send" x-bind:disabled="busy" aria-label="Ask" title="Ask"><x-icon name="send" :size="17" /></button>
                    </div>
                    <p class="faint xs ask-hint">Enter to send, Shift+Enter for a new line</p>
                </form>
            </div>
