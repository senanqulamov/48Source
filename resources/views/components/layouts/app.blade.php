@php
    $u = auth()->user();
    $nav = \App\Support\Nav::for($u);
    $unread = $u->unreadNotifications()->count();
    $current = request()->route()?->getName() ?? '';
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" data-theme="{{ $u->theme }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Workspace' }} · 48Source</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500..800&family=Onest:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/extra.css') }}?v={{ filemtime(public_path('css/extra.css')) }}">
    <script>window.I18N = @json(\App\Support\Translator::forScripts())</script>
    <meta name="user-tz" content="{{ \App\Support\UserTime::tz() }}" data-auto="{{ $u->timezone_auto ? 1 : 0 }}">
    <script>(function(){try{var m=document.querySelector('meta[name=user-tz]'),z=Intl.DateTimeFormat().resolvedOptions().timeZone;if(!m||!z||m.dataset.auto!=='1'||z===m.content||sessionStorage.getItem('tz48')===z)return;sessionStorage.setItem('tz48',z);fetch('{{ route('prefs.timezone') }}',{method:'POST',headers:{'X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content,'Content-Type':'application/json','Accept':'application/json'},body:JSON.stringify({timezone:z})}).then(function(r){if(r.ok)location.reload()})}catch(e){}})();</script>
    <script src="{{ asset('js/ui.js') }}?v={{ filemtime(public_path('js/ui.js')) }}" defer data-navigate-once></script>
</head>
<body>
<div class="app" :class="{ navopen: nav, collapsed: collapsed }"
     x-data="{ nav: false, collapsed: localStorage.getItem('sb') === '1', allp: false, q: '', items: [], pins: [],
        load() { try { const p = JSON.parse(localStorage.getItem('nav-pins') || '[]'); this.pins = Array.isArray(p) ? p : [] } catch (e) { this.pins = [] } },
        pages() { if (! this.items.length) { this.items = [...this.$root.querySelectorAll('.sb-nav a.sb-item:not(.nv-here)')].map(function (a) { const c = a.querySelector('.sb-count'); return { g: a.dataset.g || '', h: a.getAttribute('href'), l: a.querySelector('span').textContent.trim(), i: a.querySelector('svg').outerHTML, c: c ? c.textContent.trim() : '', on: a.classList.contains('on') } }) } return this.items },
        pinned() { const all = this.pages(), pins = this.pins; return pins.map(function (h) { return all.find(function (it) { return it.h === h }) }).filter(Boolean) },
        pin(h) { this.pins = this.pins.includes(h) ? this.pins.filter(function (x) { return x !== h }) : [...this.pins, h]; try { localStorage.setItem('nav-pins', JSON.stringify(this.pins)) } catch (e) {} },
        found() { const q = this.q.trim().toLowerCase(), out = []; this.pages().forEach(function (it) { if (q && ! it.l.toLowerCase().includes(q) && ! it.g.toLowerCase().includes(q)) { return } let grp = out.find(function (x) { return x.g === it.g }); if (! grp) { grp = { g: it.g, items: [] }; out.push(grp) } grp.items.push(it) }); return out } }"
     x-init="load()">
    <nav class="sb" aria-label="Primary">
        <div class="sb-top"><div class="sb-brand"><a class="brand" href="{{ route('dashboard') }}" wire:navigate aria-label="48Source home"><span class="mark" aria-hidden="true">48</span><span class="brand-name">48Source</span></a><x-attribution /></div></div>
        @php
            $navGrouped = collect($nav)->sum(fn ($g) => count($g[1])) >= \App\Support\Nav::GROUPED_FROM;
            $navArea = fn ($r) => str_starts_with($r, 'market.') ? implode('.', array_slice(explode('.', $r), 0, 2)) : \Illuminate\Support\Str::before($r, '.');
            $navCur = ['market.basket' => 'market.shop', 'inventory' => 'market.stock', 'ewm' => 'market.stock'][$navArea($current)] ?? $navArea($current);
            $navOn = fn ($it) => $navCur === $navArea($it['route']) && ($it['route'] !== 'quotes.invitations' || str_starts_with($current, 'quotes'));
        @endphp
        @if ($navGrouped)
            {{-- A long menu shows its groups; the pages of a group open beside it. "All pages" lists everything with a search. --}}
            <div class="sb-nav nv" x-data="{ g: null, tog(k, btn) { this.g = this.g === k ? null : k; if (this.g === null) { return } this.$nextTick(function () { const f = btn.parentElement.querySelector('.nv-fly'), r = btn.getBoundingClientRect(); if (innerWidth > 900) { f.style.left = (r.right + 12) + 'px'; f.style.top = Math.max(12, Math.min(r.top - 8, innerHeight - f.offsetHeight - 12)) + 'px' } else { f.style.left = ''; f.style.top = '' } }) } }"
                 x-on:click.outside="g = null" x-on:keydown.escape.window="g = null" x-on:resize.window="g = null" x-on:scroll.passive="if (innerWidth > 900) { g = null }">
                <button type="button" class="nv-all" x-on:click="g = null; q = ''; allp = true" aria-label="{{ __('All pages') }}" aria-haspopup="dialog"><x-icon name="cols" :size="17" /><span>{{ __('All pages') }}</span><kbd>Ctrl /</kbd></button>
                <template x-if="pinned().length"><div class="nv-pins"><div class="sb-label">{{ __('Pinned') }}</div><template x-for="it in pinned()" :key="it.h"><a class="nv-pin" :class="{ on: it.on }" :href="it.h" :title="it.l" x-on:click.prevent="Livewire.navigate(it.h)"><span class="ic" x-html="it.i"></span><span class="l" x-text="it.l"></span><span class="sb-count" x-show="it.c" x-text="it.c"></span></a></template></div></template>
                @foreach ($nav as $gk => [$group, $items, $gicon])
                    @if (count($items) === 1)
                        @php $it = $items[0]; $on = $navOn($it); @endphp
                        <a @class(['sb-item', 'on' => $on]) href="{{ $it['url'] }}" wire:navigate @if ($on) aria-current="page" @endif title="{{ $it['label'] }}" data-tour="{{ $it['tip'] }}" data-g="{{ $group }}"><x-icon :name="$it['icon']" :size="17" /><span>{{ $it['label'] }}</span>@if ($it['count'])<span class="sb-count">{{ $it['count'] }}</span>@endif</a>
                    @else
                        @php $here = collect($items)->first($navOn); $sum = collect($items)->sum('count'); @endphp
                        <div class="nv-d" :class="{ open: g === {{ $gk }} }">
                            <button type="button" @class(['nv-gh', 'has' => $here]) x-on:click="tog({{ $gk }}, $el)" :aria-expanded="g === {{ $gk }}" aria-haspopup="menu" aria-label="{{ $group }}"><x-icon :name="$gicon" :size="17" /><span class="l">{{ $group }}</span>@if ($sum)<span class="sb-count">{{ $sum > 999 ? '999+' : $sum }}</span>@endif<span class="ch" aria-hidden="true"><x-icon name="right" :size="15" /></span></button>
                            {{-- The page you are on stays in the menu as its own row under its group. --}}
                            @if ($here)<a class="sb-item on nv-here" href="{{ $here['url'] }}" wire:navigate aria-current="page" title="{{ $here['label'] }}"><x-icon :name="$here['icon']" :size="17" /><span>{{ $here['label'] }}</span>@if ($here['count'])<span class="sb-count">{{ $here['count'] }}</span>@endif</a>@endif
                            <div class="nv-fly" role="menu" aria-label="{{ $group }}"><div class="nv-fh">{{ $group }}</div>
                                @foreach ($items as $it)
                                    @php $on = $navOn($it); @endphp
                                    <a @class(['sb-item', 'on' => $on]) role="menuitem" href="{{ $it['url'] }}" wire:navigate title="{{ $it['label'] }}" data-tour="{{ $it['tip'] }}" data-g="{{ $group }}"><x-icon :name="$it['icon']" :size="17" /><span>{{ $it['label'] }}</span>@if ($it['count'])<span class="sb-count">{{ $it['count'] }}</span>@endif</a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>
        @else
            <div class="sb-nav">
                @foreach ($nav as [$group, $items])
                    <div class="sb-group"><div class="sb-label">{{ $group }}</div>
                        @foreach ($items as $it)
                            @php $on = $navOn($it); @endphp
                            <a @class(['sb-item', 'on' => $on]) href="{{ $it['url'] }}" wire:navigate @if ($on) aria-current="page" @endif title="{{ $it['label'] }}" data-tour="{{ $it['tip'] }}"><x-icon :name="$it['icon']" :size="17" /><span>{{ $it['label'] }}</span>@if ($it['count'])<span class="sb-count">{{ $it['count'] }}</span>@endif</a>
                        @endforeach
                    </div>
                @endforeach
            </div>
        @endif
        <div class="sb-foot"><a @class(['sb-item', 'on' => $current === 'settings']) href="{{ route('settings') }}" wire:navigate title="Settings"><x-icon name="sliders" :size="17" /><span>{{ __('Settings') }}</span></a></div>
    </nav>
    <div class="sb-scrim" x-show="nav" x-on:click="nav = false" x-cloak></div>
    @if ($navGrouped)
        <div class="nv-over" x-show="allp" x-cloak x-transition.opacity.duration.200ms x-on:click.self="allp = false" x-on:keydown.escape.window="allp = false"
             x-on:keydown.window="if (($event.ctrlKey || $event.metaKey) && $event.key === '/') { $event.preventDefault(); q = ''; allp = ! allp }" x-effect="if (allp) { $nextTick(function () { $refs.nq.focus() }) }">
            <div class="nv-mega" role="dialog" aria-modal="true" aria-label="{{ __('All pages') }}">
                <div class="nv-mh"><x-icon name="search" :size="18" /><input type="search" x-ref="nq" x-model="q" placeholder="{{ __('Find a page') }}" aria-label="{{ __('Find a page') }}" autocomplete="off" x-on:keydown.enter.prevent="const f = found(); if (f.length) { allp = false; Livewire.navigate(f[0].items[0].h) }"><button type="button" class="icon-btn" x-on:click="allp = false" aria-label="{{ __('Close') }}"><x-icon name="x" /></button></div>
                <div class="nv-mb">
                    <template x-for="grp in found()" :key="grp.g"><div class="nv-mc"><h3 x-text="grp.g"></h3>
                        <template x-for="it in grp.items" :key="it.h"><div class="nv-ml" :class="{ on: it.on }"><a :href="it.h" x-on:click.prevent="allp = false; nav = false; Livewire.navigate(it.h)"><span class="ic" x-html="it.i"></span><span class="l" x-text="it.l"></span><span class="c" x-show="it.c" x-text="it.c"></span></a><button type="button" class="st" :class="{ pin: pins.includes(it.h) }" x-on:click="pin(it.h)" :aria-pressed="pins.includes(it.h).toString()" aria-label="{{ __('Pin to the menu') }}" title="{{ __('Pin to the menu') }}"><x-icon name="star" :size="15" /></button></div></template>
                    </div></template>
                    <div class="nv-none" x-show="found().length === 0">{{ __('No page with this name.') }}</div>
                </div>
            </div>
        </div>
    @endif
    <div class="main">
        <header class="topbar">
            <button type="button" class="icon-btn menu-btn" x-on:click="nav = true" aria-label="Open navigation"><x-icon name="menu" :size="18" /></button>
            <button type="button" class="icon-btn collapse-btn" x-on:click="collapsed = !collapsed; localStorage.setItem('sb', collapsed ? '1' : '0')" aria-label="Collapse sidebar"><x-icon name="panel" :size="18" /></button>
            <span class="portal hide-md" title="You are signed in as {{ $u->roleLabel() }}"><x-icon name="shield" :size="14" />{{ __(':role workspace', ['role' => __($u->roleLabel())]) }}</span>
            <form class="tb-search" role="search" action="{{ route('search') }}" method="get" data-search-suggest="{{ route('search.suggest') }}" x-data x-on:submit.prevent="Livewire.navigate('{{ route('search') }}?q=' + encodeURIComponent($refs.q.value))" x-on:keydown.window.ctrl.k.prevent="$refs.q.focus()">
                <x-icon name="search" /><input x-ref="q" id="gsearch" name="q" type="search" placeholder="{{ __('Search requests, orders, suppliers…') }}" aria-label="Global search" autocomplete="off" value="{{ request('q') }}"><kbd>Ctrl K</kbd>
            </form>
            <div class="tb-actions">
                @if ($u->isSourcing() && $u->allowed('rfqs', 'C'))
                    <a class="btn btn-sm btn-p" href="{{ route('rfqs.create') }}" wire:navigate style="margin-right:6px"><x-icon name="plus" :size="14" /><span class="hide-md">New RFQ</span></a>
                @endif
                <div class="acct-wrap hide-sm" x-data="pop({ inline: true })">
                    <button type="button" class="btn btn-sm btn-g" x-on:click="toggle($el)" aria-label="{{ __('Language') }}" :aria-expanded="open" title="{{ __('Language') }}"><x-icon name="globe" :size="15" />{{ strtoupper(app()->getLocale()) }}</button>
                    <div class="pop acct-pop" role="menu" x-ref="p" x-show="open" x-cloak wire:ignore.self x-transition.opacity style="width:190px">
                        <div class="pop-h">{{ __('Language') }}</div>
                        @foreach (config('procurement.locales') as $code => $name)
                            <form method="post" action="{{ route('prefs.locale') }}">@csrf<input type="hidden" name="locale" value="{{ $code }}"><button class="pop-i {{ app()->getLocale() === $code ? 'on' : '' }}" type="submit"><span style="flex:1">{{ $name }}</span>@if (app()->getLocale() === $code)<span class="k"><x-icon name="check" :size="15" /></span>@endif</button></form>
                        @endforeach
                    </div>
                </div>
                @if (request()->routeIs('ask'))<a class="icon-btn on" href="{{ route('ask') }}" wire:navigate aria-label="{{ __('Ask 48Source') }}" title="{{ __('Ask 48Source') }}"><x-icon name="star" :size="17" /></a>
                @else<button type="button" class="icon-btn" x-data x-on:click="$dispatch('ask-toggle')" aria-label="{{ __('Ask 48Source') }}" title="{{ __('Ask 48Source') }}" aria-haspopup="dialog"><x-icon name="star" :size="17" /></button>@endif
                <div class="acct-wrap hide-sm" x-data="pop({ inline: true })">
                    <button type="button" class="icon-btn" x-on:click="toggle($el)" aria-label="{{ __('Help') }}" :aria-expanded="open" title="{{ __('Help') }}"><x-icon name="info" :size="17" /></button>
                    <div class="pop acct-pop" role="menu" x-ref="p" x-show="open" x-cloak x-transition.opacity style="width:270px">
                        <div class="pop-h">{{ __('Help') }}</div>
                        <button type="button" class="pop-i" x-on:click="open = false; ui48.tour()"><x-icon name="pin" /><span style="flex:1"><b style="display:block">{{ __('Take the tour') }}</b><span class="faint xs">{{ __('Visit every page of your workspace') }}</span></span></button>
                        <button type="button" class="pop-i" x-on:click="open = false; ui48.shortcuts()"><x-icon name="sliders" /><span style="flex:1">{{ __('Keyboard shortcuts') }}</span><span class="k"><kbd>?</kbd></span></button>
                        <a class="pop-i" href="{{ route('ask') }}" wire:navigate><x-icon name="star" /><span style="flex:1"><b style="display:block">{{ __('Ask 48Source') }}</b><span class="faint xs">{{ __('Ask a question in your own words') }}</span></span></a>
                        <a class="pop-i" href="{{ route('handbook') }}" wire:navigate><x-icon name="file" /><span style="flex:1"><b style="display:block">{{ __('Handbook') }}</b><span class="faint xs">{{ __('Every process and page, explained') }}</span></span></a>
                        <a class="pop-i" href="{{ route('privacy') }}" wire:navigate><x-icon name="shield" />{{ __('Privacy and your data') }}</a>
                        @if ($u->allowed('system'))<a class="pop-i" href="{{ route('system.index') }}" wire:navigate><x-icon name="server" />{{ __('System status') }}</a>@endif
                        <hr><div class="pop-h" style="text-transform:none;font-weight:500">{{ __('Signed in as') }} {{ $u->email }}</div>
                    </div>
                </div>
                <button type="button" class="icon-btn hide-sm" x-data x-on:click="const t = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark'; window.ui48.theme(t); fetch('{{ route('prefs.theme') }}', { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Content-Type': 'application/json' }, body: JSON.stringify({ theme: t }) })" aria-label="Switch between light and dark theme" title="Light / dark theme"><x-icon name="moon" :size="17" /></button>
                <a class="icon-btn" href="{{ route('notifications.index') }}" wire:navigate aria-label="Notifications, {{ $unread }} unread" title="Notifications"><x-icon name="bell" :size="17" />@if ($unread)<span class="dot"></span>@endif</a>
                <div class="acct-wrap" x-data="pop({ inline: true })">
                    <button type="button" class="acct" x-on:click="toggle($el)" aria-label="Account menu" :aria-expanded="open"><span class="avatar av{{ $u->id % 5 }}" aria-hidden="true">{{ $u->initials() }}</span><span class="hide-md b sm">{{ $u->name }}</span></button>
                    <div class="pop acct-pop" role="menu" x-ref="p" x-show="open" x-cloak wire:ignore.self x-transition.opacity>
                        <div class="pop-h">{{ $u->email }}<br>{{ $u->supplier?->name ?? config('app.org', 'Buyer organisation') }}</div><hr>
                        <a class="pop-i" href="{{ route('settings') }}" wire:navigate><x-icon name="sliders" />{{ __('Settings') }}</a>
                        <form method="post" action="{{ route('logout') }}">@csrf<button class="pop-i" type="submit"><x-icon name="logout" />{{ __('Sign out') }}</button></form>
                    </div>
                </div>
            </div>
        </header>
        <main class="content" id="main" tabindex="-1"><div class="page enter">{{ $slot }}</div></main>
    </div>
</div>
<livewire:feedback-box />
@unless (request()->routeIs('ask'))
    @persist('ask-panel')
        <div class="ask-dock" x-data="{ open: false, wide: false, sel: '', at: {}, set(v) { this.open = v; document.body.classList.toggle('ask-on', v); if (v) { setTimeout(() => this.$refs.side.querySelector('textarea')?.focus({ preventScroll: true }), 320) } },
                // Text selected on the page: a small button under it opens the panel with the questions that can be asked about it.
                pick() { const s = window.getSelection(), t = s && s.rangeCount ? s.toString().replace(/\s+/g, ' ').trim() : '', n = s && s.anchorNode, el = n && (n.nodeType === 1 ? n : n.parentElement);
                    if (t.length < 2 || t.length > 300 || ! el || ! el.closest('#main') || el.closest('input,textarea,select,[contenteditable],.ask-dock') || document.querySelector('.scrim')) { this.sel = ''; return }
                    const r = s.getRangeAt(0).getBoundingClientRect(), below = r.bottom + 44 < window.innerHeight;
                    this.sel = t; this.at = { top: (below ? r.bottom + 8 : Math.max(8, r.top - 40)) + 'px', left: Math.min(Math.max(8, r.left + r.width / 2 - 70), window.innerWidth - 160) + 'px' } },
                about() { const t = this.sel; this.sel = ''; window.getSelection()?.removeAllRanges(); this.set(true); setTimeout(() => window.dispatchEvent(new CustomEvent('ask-about', { detail: { text: t } })), 60) } }"
            x-init="let w; document.addEventListener('selectionchange', () => { clearTimeout(w); w = setTimeout(() => pick(), 250) }); window.addEventListener('scroll', () => { sel = '' }, { passive: true, capture: true })"
            x-bind:class="{ on: open, wide: open && wide }" x-on:ask-toggle.window="set(! open)" x-on:ask-close.window="set(false)" x-on:ask-wide.window="wide = ! wide"
            x-on:keydown.window="if (($event.ctrlKey || $event.metaKey) && $event.key.toLowerCase() === 'j') { $event.preventDefault(); set(! open) } else if ($event.key === 'Escape' && open && ! document.querySelector('.scrim')) { set(false) }">
            <button type="button" class="ask-fab" x-on:click="set(true)" aria-label="{{ __('Ask 48Source') }}" aria-haspopup="dialog"><span class="ask-orb" aria-hidden="true"><x-icon name="spark" :size="15" /></span><span class="ask-fab-t">{{ __('Ask') }}</span><kbd>Ctrl J</kbd></button>
            <button type="button" class="ask-sel" x-show="sel && ! open" x-cloak x-bind:style="at" x-on:mousedown.prevent x-on:click="about()"><x-icon name="spark" :size="13" />{{ __('Ask about this') }}</button>
            <div class="ask-veil" x-on:click="set(false)"></div>
            <aside class="ask-side" x-ref="side" role="dialog" aria-label="{{ __('Ask 48Source') }}" x-bind:aria-hidden="(! open).toString()" x-bind:inert="! open">
                <livewire:ask :panel="true" lazy />
            </aside>
        </div>
    @endpersist
@endunless
@if (auth()->check() && \App\Services\MessageService::mayOpen(auth()->user()))
    @persist('messages-panel')
        <livewire:messages.panel />
    @endpersist
@endif
<div id="tour-t" hidden data-next="{{ __('Next') }}" data-back="{{ __('Back') }}" data-finish="{{ __('Finish') }}" data-skip="{{ __('Skip the tour') }}" data-step="{{ __('Step :n of :total') }}" data-behind="{{ __('The page behind this card is the one being described.') }}"></div>
<template id="keys-t"><div class="modal" role="dialog" aria-modal="true" aria-label="{{ __('Keyboard shortcuts') }}"><div class="ov-h"><h2>{{ __('Keyboard shortcuts') }}</h2><span class="sp"></span><button type="button" class="icon-btn" data-x aria-label="Close"><x-icon name="x" /></button></div><div class="ov-b"><div class="keys">
    <kbd>Ctrl K</kbd><span>{{ __('Search everything') }}</span><kbd>/</kbd><span>{{ __('Search the table on this page') }}</span><kbd>Enter</kbd><span>{{ __('Open the selected row') }}</span><kbd>Esc</kbd><span>{{ __('Close a window, a menu or the tour') }}</span><kbd>Ctrl J</kbd><span>{{ __('Ask 48Source') }}</span><kbd>Ctrl M</kbd><span>{{ __('Messages') }}</span>@if ($navGrouped)<kbd>Ctrl /</kbd><span>{{ __('All pages') }}</span>@endif<kbd>{{ __('Double click') }}</kbd><span>{{ __('Send feedback about what you see') }}</span>
    <kbd>&larr; &rarr;</kbd><span>{{ __('Previous or next day in a calendar, previous or next step in the tour') }}</span><kbd>&uarr; &darr;</kbd><span>{{ __('Move in a list of options, change the time') }}</span><kbd>Ctrl Enter</kbd><span>{{ __('Send a message') }}</span><kbd>?</kbd><span>{{ __('Show this list') }}</span>
</div></div></div></template>
<div id="toasts" aria-live="polite" @if (session('toast')) data-flash="{{ session('toast') }}" @endif></div>
@foreach (['down', 'cal', 'check', 'left', 'right', 'alert', 'x'] as $i)<template id="ic-{{ $i }}"><x-icon :name="$i" /></template>@endforeach
</body>
</html>
