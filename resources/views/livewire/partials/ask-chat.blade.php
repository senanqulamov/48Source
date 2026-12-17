            <div @class(['ask-chat', 'card' => ! $panel]) x-data="{
                    pending: '', busy: false, far: false, at: '', h: '', step: 0, seen: 0, gone: false, tm: null, ti: null, ok: 0, hold: null,
                    fit() {
                        const r = this.$root; if (r.closest('.ask-pn')) { return }
                        let sc = r.parentElement; while (sc && sc !== document.body && ! /(auto|scroll)/.test(getComputedStyle(sc).overflowY)) { sc = sc.parentElement }
                        const top = r.getBoundingClientRect().top + (sc && sc !== document.body ? sc.scrollTop : window.scrollY);
                        this.h = Math.max(340, window.innerHeight - top - (window.innerWidth < 760 ? 12 : 28)) + 'px';
                    },
                    bottom(smooth) { this.$nextTick(() => { const b = this.$refs.box; b.scrollTo({ top: b.scrollHeight, behavior: smooth ? 'smooth' : 'auto' }) }) },
                    grow() { const t = this.$refs.q; t.style.height = ''; if (t.value) { t.style.height = Math.min(Math.max(t.scrollHeight, 24), 132) + 'px' } },
                    async go(text, run) {
                        text = (text ?? this.$refs.q.value).trim();
                        if (! text || this.busy) { return }
                        if (this.gone) { await this.wipe() }
                        this.pending = text; this.busy = true; this.step = 0; this.seen = 0;
                        this.at = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', hour12: false });
                        // Thinking, going deeper, thinking more, putting it together; a long wait goes round the last three.
                        this.ti = setInterval(() => { this.step = this.step >= 3 ? 1 : this.step + 1; this.seen = Math.max(this.seen, this.step) }, 1900);
                        this.$refs.q.value = ''; this.grow();
                        // The new question goes to the top, with the thinking below it; the previous answer collapses so nothing overlaps.
                        this.$nextTick(() => {
                            const b = this.$refs.box;
                            b.querySelectorAll('.ask-a, .bub.me').forEach(e => { e.style.minHeight = '' });
                            const pend = b.querySelector('.ask-pend'), wait = b.querySelector('.ask-wait');
                            if (pend && wait) {
                                wait.style.minHeight = Math.max(0, b.clientHeight - pend.offsetHeight - 72) + 'px';
                                b.scrollTo({ top: Math.max(0, pend.offsetTop - 12), behavior: 'smooth' });
                            } else { this.bottom(true) }
                        });
                        Promise.resolve(run ? run() : $wire.pick(text, window.location.pathname)).finally(() => { clearInterval(this.ti); this.pending = ''; this.busy = false; const w = this.$refs.box.querySelector('.ask-wait'); if (w) { w.style.minHeight = '' } this.$refs.q.focus({ preventScroll: true }) });
                    },
                    // The words of a new answer appear one after another; figures, tables and buttons follow the text.
                    words(el) {
                        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) { return }
                        let n = 0;
                        const walk = node => [...node.childNodes].forEach(c => {
                            if (c.nodeType === 3) {
                                const f = document.createDocumentFragment();
                                c.textContent.split(/(\s+)/).forEach(w => { if (! w.trim()) { f.append(w); return } const s = document.createElement('span'); s.className = 'ask-w1'; s.style.animationDelay = Math.min(n++ * 16, 1400) + 'ms'; s.textContent = w; f.append(s) });
                                c.replaceWith(f);
                            } else if (c.nodeType === 1 && ! c.closest('table,.ask-facts,.ask-links,.ask-more,.ask-note')) { walk(c) }
                        });
                        el.querySelectorAll('.ask-body > p:not(.ask-note), .ask-body > h3, .ask-body > ol, .ask-body > ul').forEach(walk);
                        el.style.setProperty('--ask-after', Math.min(n * 16, 1400) * .6 + 'ms');
                    },
                    shown() {
                        this.$nextTick(() => {
                            const b = this.$refs.box, all = b.querySelectorAll('.ask-a:not(.ask-wait)'), last = all[all.length - 1];
                            if (! last) { return }
                            b.querySelectorAll('.ask-a, .bub.me').forEach(e => { if (e !== last) { e.style.minHeight = '' } });
                            last.classList.add('fresh'); this.words(last);
                            const q = last.previousElementSibling;
                            // The question goes to the top, so the answer is read from its first line.
                            last.style.minHeight = Math.max(0, b.clientHeight - (q ? q.offsetHeight : 0) - 56) + 'px';
                            b.scrollTo({ top: Math.max(0, (q && q.classList.contains('bub') ? q : last).offsetTop - 12), behavior: 'smooth' });
                        })
                    },
                    // New chat: the messages leave at once, and for a few seconds the person can take it back.
                    clear() {
                        if (this.busy || this.gone) { return }
                        const b = this.$refs.box; b.classList.add('going');
                        setTimeout(() => { b.classList.remove('going'); this.gone = true; b.scrollTop = 0; this.tm = setTimeout(() => this.wipe(), 6000) }, 300);
                    },
                    // The place in the conversation is kept: when another page opens the panel stays where it was left, and
                    // after a full reload it comes back to the same place.
                    key() { return 'ask-at' + (this.$root.closest('.ask-pn') ? '-panel' : '') },
                    keep() { if (this.hold === null && ! this.gone) { try { sessionStorage.setItem(this.key(), String(Math.round(this.$refs.box.scrollTop))) } catch (e) {} } },
                    back() { let y = null; try { y = sessionStorage.getItem(this.key()) } catch (e) {} if (y === null) { return false } this.$nextTick(() => { this.$refs.box.scrollTop = Number(y) }); return true },
                    undo() { clearTimeout(this.tm); this.gone = false; this.bottom(false) },
                    wipe() { clearTimeout(this.tm); return $wire.clear().then(() => { this.gone = false }) },
                    copy(id, el) {
                        const t = el.closest('.ask-a').querySelector('.ask-body').innerText.trim();
                        (navigator.clipboard ? navigator.clipboard.writeText(t) : Promise.reject()).then(() => { this.ok = id; setTimeout(() => { this.ok = 0 }, 1600) }).catch(() => {});
                    }
                }" x-init="fit(); if ($refs.box.querySelector('.ask-a') && ! back()) { bottom(false) }
                    document.addEventListener('livewire:navigating', () => { if ($root.isConnected) { hold = $refs.box.scrollTop } });
                    document.addEventListener('livewire:navigated', () => { if ($root.isConnected && hold !== null) { const y = hold; requestAnimationFrame(() => { $refs.box.scrollTop = y; hold = null }) } });
                    if (window.innerWidth >= 760 && ! $root.closest('.ask-pn')) { $refs.q.focus({ preventScroll: true }) }" x-bind:style="h ? { height: h } : {}" x-on:resize.window.debounce.100ms="fit()" x-on:asked.window="shown()" x-on:ask-clear.window="clear()" x-on:ask-about.window="if ($root.closest('.ask-pn')) { const t = $event.detail.text; go('“' + (t.length > 80 ? t.slice(0, 79) + '…' : t) + '”', () => $wire.about(t, window.location.pathname)) }">
                <div class="bubbles ask-box" x-ref="box" x-bind:class="{ gone: gone }" aria-live="polite" x-on:scroll.passive="far = $el.scrollHeight - $el.scrollTop - $el.clientHeight > 260; keep()">
                    <div @class(['ask-hello', 'has' => $messages->isNotEmpty()]) x-show="! pending">
                        <h2><span>Hello,</span> <asis-48>{{ \Illuminate\Support\Str::before(auth()->user()->name, ' ') }}.</asis-48><br><span>What do you need?</span></h2>
                        <p class="muted">Ask in your own words. I look at your records and the handbook, and nothing changes without your confirmation.</p>
                        <p class="faint xs">English, Azərbaycanca, Русский</p>
                        @if ($starters)
                            <asis-48 class="ask-sugs">@foreach (array_slice($starters, 0, $panel ? 4 : 6) as $i => $s)<button type="button" class="ask-sug" style="animation-delay: {{ 80 + $i * 60 }}ms" x-on:click="go(@js($s))"><span class="ask-sug-i" aria-hidden="true"><x-icon :name="['inbox', 'file', 'truck', 'help', 'chart', 'users'][$i % 6]" :size="16" /></span><span>{{ $s }}</span></button>@endforeach</asis-48>
                        @endif
                    </div>
                    @foreach ($messages as $m)
                        @php $a = $m->answer; @endphp
                        <asis-48 wire:key="q-{{ $m->id }}" class="bub me"><span>{{ $m->question }}</span><time>{{ $m->created_at->format('H:i') }}</time></asis-48>
                        <div class="ask-a" wire:key="a-{{ $m->id }}" x-data="{ cm: false }">
                            <asis-48 class="ask-body">
                                @if (! empty($a['note']))<p class="ask-note"><x-icon name="clock" :size="13" />{{ $a['note'] }}</p>@endif
                                @if ($a['title'] !== '')<h3 class="ask-t">{{ $a['title'] }}</h3>@endif
                                @if (! empty($a['from']))<div class="faint xs ask-from">{{ $a['from'] }}</div>@endif
                                @foreach ($a['text'] as $t)<p>{{ $t }}</p>@endforeach
                                @if (! empty($a['facts']))<div class="ask-facts">@foreach ($a['facts'] as $f)<div class="ask-fact"><span>{{ $f[0] }}</span><b>{{ $f[1] }}</b>@if (! empty($f[2]))<small>{{ $f[2] }}</small>@endif</div>@endforeach</div>@endif
                                @if (! empty($a['table']['rows']))<div class="ask-tw"><table class="ask-tbl"><thead><tr>@foreach ($a['table']['head'] as $i => $h)<th @class(['r' => in_array($i, $a['table']['num'] ?? [], true)])>{{ $h }}</th>@endforeach</tr></thead><tbody>@foreach ($a['table']['rows'] as $row)<tr>@foreach ($row as $i => $cell)<td @class(['r' => in_array($i, $a['table']['num'] ?? [], true)])>@if (is_array($cell))<a class="mono" href="{{ $cell[1] }}" wire:navigate>{{ $cell[0] }}</a>@else{{ $cell }}@endif</td>@endforeach</tr>@endforeach</tbody></table></div>@endif
                                @if ($a['steps'])@if (! empty($a['stepsLabel']))<h4 class="lbl ask-then">{{ $a['stepsLabel'] }}</h4>@endif<ol class="ask-steps">@foreach ($a['steps'] as $s)<li @class(['mine' => $s['mine']])><span class="tag">{{ $s['who'] }}</span> {{ $s['text'] }}</li>@endforeach</ol>@endif
                                @if ($a['points'])@if (! empty($a['pointsLabel']))<h4 class="lbl ask-then">{{ $a['pointsLabel'] }}</h4>@endif<ul class="ask-points">@foreach ($a['points'] as $p)<li>{{ $p }}</li>@endforeach</ul>@endif
                                @if (! empty($a['sources']))<div class="faint xs ask-src">{{ ['az' => 'Mənbə', 'ru' => 'Источник'][$a['lang']] ?? 'Source' }}: @foreach ($a['sources'] as $src){{ $src['title'] ?? $src['doc'] }}, {{ ['az' => 'səh.', 'ru' => 'с.'][$a['lang']] ?? 'p.' }} {{ $src['page'] }}@if (! $loop->last); @endif @endforeach</div>@endif
                                @if (! empty($a['saying']))@php $sy = $a['saying']; @endphp<figure class="ask-saying">@if (! empty($sy['lead']))<p class="ask-saying-lead">{{ $sy['lead'] }}</p>@endif<blockquote lang="{{ $sy['lang'] ?? 'az' }}">{{ $sy['text'] }}</blockquote>@if (! empty($sy['meaning']))<p class="ask-saying-m">{{ $sy['meaning'] }}</p>@endif<figcaption class="faint xs">@if (($sy['source'] ?? '') === 'folk')— {{ \App\Support\Translator::text(($sy['lang'] ?? 'en') === 'ru' ? 'Russian proverb' : 'English proverb', $a['lang']) }}@else— {{ $sy['author'] ?? \App\Support\Translator::text('Azerbaijani proverb', $a['lang']) }} · {{ $sy['source'] === 'atalar-sozleri.pdf' ? 'Atalar sözləri' : 'Sitatlar və aforizmlər' }}, {{ \App\Support\Translator::text('p.', $a['lang']) }} {{ $sy['page'] }}@endif</figcaption></figure>@endif
                                @if ($a['links'])<div class="row wrap ask-links">@foreach ($a['links'] as $link)<a @class(['btn', 'btn-sm', 'btn-p' => ($link[2] ?? '') === 'start']) href="{{ $link[1] }}" wire:navigate>@if (($link[2] ?? '') === 'start')<x-icon name="plus" :size="14" />@endif{{ $link[0] }}</a>@endforeach</div>@endif
                                @if (! empty($a['asks']))@if (! empty($a['asksLabel']))<h4 class="lbl ask-then">{{ $a['asksLabel'] }}</h4>@endif<div class="row wrap ask-more ask-asks">@foreach ($a['asks'] as $q)<button type="button" class="chip" x-on:click="go(@js($q[1]))" title="{{ $q[1] }}">{{ $q[0] }}</button>@endforeach</div>@endif
                                @if ($a['more'])<div class="row wrap ask-more"><span class="faint xs ask-rel">{{ \App\Support\Translator::text('Related', $a['lang']) }}</span>@foreach ($a['more'] as $more)<button type="button" class="chip" x-on:click="go(@js($more))">{{ $more }}</button>@endforeach</div>@endif
                            </asis-48>
                            <div class="ask-tools">
                                <span class="sp"></span>
                                <button type="button" class="icon-btn" x-on:click="copy({{ $m->id }}, $el)" aria-label="Copy the answer" title="Copy the answer"><span x-show="ok !== {{ $m->id }}"><x-icon name="copy" :size="14" /></span><span x-show="ok === {{ $m->id }}" x-cloak class="ask-ok"><x-icon name="check" :size="14" /></span></button>
                                @if (! in_array($m->kind, ['talk'], true))
                                    <button type="button" @class(['icon-btn', 'on' => $m->helpful === true]) wire:click="rate({{ $m->id }}, true)" aria-label="Yes, this helped" title="Yes, this helped" aria-pressed="{{ $m->helpful === true ? 'true' : 'false' }}"><x-icon name="thumb" :size="14" /></button>
                                    <button type="button" @class(['icon-btn', 'ask-down', 'on' => $m->helpful === false]) wire:click="rate({{ $m->id }}, false)" aria-label="No, this did not help" title="No, this did not help" aria-pressed="{{ $m->helpful === false ? 'true' : 'false' }}"><x-icon name="thumb" :size="14" /></button>
                                @endif
                                <button type="button" class="icon-btn" x-on:click="go(@js($m->question))" aria-label="Answer again" title="Answer again"><x-icon name="refresh" :size="14" /></button>
                                @if ($canComment)<button type="button" class="icon-btn" x-bind:class="{ on: cm }" x-on:click="cm = ! cm" aria-label="Comment on this answer" title="Comment on this answer"><x-icon name="edit" :size="14" /></button>@endif
                            </div>
                            @if ($canComment)
                                @php $rv = $m->reviews->first(); $said = $rv?->comment; $taught = $rv?->corrected_answer; $k = $m->id.($panel ? 'p' : ''); @endphp
                                <form class="ask-cmt" wire:key="c-{{ $m->id }}" x-show="cm || {{ $said || $taught ? 'true' : 'false' }}" x-cloak x-data="{ open: {{ $said || $taught ? 'false' : 'true' }}, text: @js((string) $said), better: @js((string) $taught), teach: {{ $taught ? 'true' : 'false' }} }" x-on:submit.prevent="if (text.trim() || better.trim()) { $wire.comment({{ $m->id }}, text.trim(), teach ? better.trim() : '').then(() => open = false) }">
                                    @if ($said || $taught)<div class="ask-cmt-saved" x-show="! open">@if ($said)<p><span class="faint xs">Your comment</span> <span>{{ $said }}</span></p>@endif @if ($taught)<p><span class="faint xs">The answer you taught</span> <span>{{ $taught }}</span></p>@endif <button type="button" class="link xs" x-on:click="open = true">Edit</button></div>@endif
                                    <div x-show="open" @if ($said || $taught) x-cloak @endif>
                                        <div class="ask-cmt-in"><label class="sr" for="askC{{ $k }}">Comment on this answer</label><input id="askC{{ $k }}" class="input" data-own x-model="text" maxlength="2000" autocomplete="off" placeholder="Comment on this answer (what was right or wrong)"><button type="submit" class="icon-btn" aria-label="Save the comment" title="Save the comment"><x-icon name="send" :size="14" /></button></div>
                                        <button type="button" class="link xs" x-show="! teach" x-on:click="teach = true; $nextTick(() => $refs.b{{ $k }}.focus())">Teach the right answer</button>
                                        <div class="ask-cmt-in" x-show="teach" x-cloak><label class="sr" for="askB{{ $k }}">The answer it should have given</label><textarea id="askB{{ $k }}" x-ref="b{{ $k }}" class="textarea" data-own rows="3" maxlength="4000" x-model="better" placeholder="The answer it should have given"></textarea><button type="submit" class="icon-btn" aria-label="Save the answer" title="Save the answer"><x-icon name="send" :size="14" /></button></div>
                                    </div>
                                </form>
                            @endif
                        </div>
                    @endforeach
                    <asis-48 class="bub me ask-pend" x-show="pending" x-cloak><span x-text="pending"></span><time x-text="at"></time></asis-48>
                    <div class="ask-a ask-wait" x-show="busy" x-cloak x-transition:enter="ask-w" x-transition:enter-start="ask-w0">
                        {{-- Signal: a field of points a wave runs through, the phrase of the moment, and one bar per phrase. --}}
                        <div class="ask-sig">
                            <div class="ask-sig-f" aria-hidden="true">@for ($r = 0; $r < 4; $r++)@for ($c = 0; $c < 18; $c++)<i style="--d:{{ number_format($c * .07 + abs($r - 1.5) * .09, 2) }}s"></i>@endfor @endfor</div>
                            <div class="ask-sig-t"><span class="ask-step" x-show="step === 0">Thinking</span><span class="ask-step" x-show="step === 1" x-cloak>Going deeper</span><span class="ask-step" x-show="step === 2" x-cloak>Thinking more</span><span class="ask-step" x-show="step === 3" x-cloak>Putting it together</span></div>
                            <div class="ask-sig-s" aria-hidden="true"><span class="on"></span><span x-bind:class="{ on: seen >= 1 }"></span><span x-bind:class="{ on: seen >= 2 }"></span><span x-bind:class="{ on: seen >= 3 }"></span></div>
                        </div>
                    </div>
                    <div class="ask-undo" x-show="gone" x-cloak x-transition.opacity.duration.200ms><span>Chat cleared</span><button type="button" x-on:click="undo()">Undo</button></div>
                </div>
                <button type="button" class="ask-jump" x-show="far" x-cloak x-transition.opacity.duration.150ms x-on:click="bottom(true)" aria-label="Go to the latest answer" title="Go to the latest answer"><x-icon name="down" :size="16" /></button>
                <form class="ask-form" x-on:submit.prevent="go()">
                    <label class="sr" for="askQ{{ $panel ? 'p' : '' }}">Your question</label>
                    <div class="ask-in">
                        <textarea id="askQ{{ $panel ? 'p' : '' }}" x-ref="q" data-own rows="1" maxlength="500" autocomplete="off" enterkeyhint="send" placeholder="Type your question" x-on:input="grow()" x-on:keydown.enter="if (! $event.shiftKey && ! $event.isComposing) { $event.preventDefault(); go() }"></textarea>
                        <div class="ask-bar">
                            @if ($panel)<button type="button" class="ask-ctx" x-bind:disabled="busy" x-on:click="go($el.innerText, () => $wire.here(window.location.pathname))"><x-icon name="pin" :size="12" />What can I do on this page?</button>@endif
                            <span class="sp"></span>
                            <button type="submit" class="ask-send" x-bind:disabled="busy" aria-label="Ask" title="Ask"><x-icon name="up" :size="17" /></button>
                        </div>
                    </div>
                    <p class="faint xs ask-hint">Enter to send, Shift+Enter for a new line</p>
                </form>
            </div>
