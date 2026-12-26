/* 48Source interface behaviour: custom select and date controls, popovers, tooltips, toasts, table helpers.
   Plain script, no build step. Loaded once and kept across wire:navigate page changes. */
(() => {
  'use strict';
  if (window.__ui48) return; window.__ui48 = true;
  const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'})[c]);
  const ic = (n, s = 16) => { const t = document.getElementById('ic-' + n); return t ? t.innerHTML.replace(/width="\d+" height="\d+"/, `width="${s}" height="${s}"`) : ''; };
  const MN = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
  const tx = s => (window.I18N || {})[s] || s;
  const MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'].map(tx);
  const pad = n => String(n).padStart(2, '0');
  const iso = d => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
  const addD = (v, n) => { const d = new Date(v + 'T12:00'); d.setDate(d.getDate() + n); return iso(d); };
  const fd = v => { if (!v) return ''; const [d, t] = v.split('T'), [y, m, dd] = d.split('-').map(Number); return `${dd} ${tx(MN[m - 1])} ${y}` + (t ? `, ${t.slice(0, 5)}` : ''); };
  const fire = el => { el.dispatchEvent(new Event('input', {bubbles: true})); el.dispatchEvent(new Event('change', {bubbles: true})); };
  const isDate = el => el.tagName === 'INPUT' && (el.type === 'date' || el.type === 'datetime-local');

  /* ---------- popover ---------- */
  let POP = null, CS = null, DP = null;
  const alpinePops = new Set();
  function closeAlpinePops(except = null) { alpinePops.forEach(pop => { if (pop !== except) pop.close(); }); }
  // A page that was left takes its popups with it. Without this every page ever opened stays in memory, and the browser slows down the longer it runs.
  function dropGonePops() { alpinePops.forEach(pop => { if (! pop.$el || ! pop.$el.isConnected) alpinePops.delete(pop); }); }
  document.addEventListener('livewire:navigated', () => setTimeout(dropGonePops, 0));
  function closePop() { if (POP) { POP.el.remove(); POP = null; } }
  /* An open list stays with its field: when the page scrolls or the window changes size it moves, it does not close. */
  let popMove = 0;
  function movePop() { if (popMove) return; popMove = requestAnimationFrame(() => { popMove = 0; if (!POP) return; if (!document.contains(POP.anchor)) return closePop(); const st = POP.el.scrollTop; placePop(POP.anchor, POP.el, POP.o); POP.el.scrollTop = st; }); }
  function placePop(anchor, p, o = {}) {
    const edge = 8, gap = 6, r = anchor.getBoundingClientRect(), w = Math.min(o.w || 220, innerWidth - edge * 2);
    p.style.width = w + 'px';
    const below = innerHeight - r.bottom - edge, above = r.top - edge, down = below >= above, free = down ? below : above;
    let h, top;
    if (o.fit) {
      /* A calendar is shown whole: no scrollbar. It goes below the field or above it, and when neither side has room it moves just enough to stay on the screen; on a very low screen the days get smaller instead. */
      const room = innerHeight - edge * 2; p.style.maxHeight = 'none'; p.style.overflowY = 'visible'; p.style.removeProperty('--dp-c'); h = p.offsetHeight;
      if (h > room) { const rows = Math.max(1, Math.ceil(p.querySelectorAll('.dp-g:not(.dp-w) > *').length / 7)); p.style.setProperty('--dp-c', Math.max(30, Math.floor(44 - (h - room) / rows)) + 'px'); h = p.offsetHeight; }
      if (h > room) { p.style.maxHeight = room + 'px'; p.style.overflowY = 'auto'; h = room; }
      top = below - gap >= h ? r.bottom + gap : above - gap >= h ? r.top - h - gap : (down ? r.bottom + gap : r.top - h - gap);
      top = Math.max(edge, Math.min(top, innerHeight - h - edge));
    } else {
      p.style.maxHeight = Math.max(1, Math.min(320, free - gap)) + 'px'; p.style.overflowY = 'auto';
      h = p.offsetHeight; top = down ? r.bottom + gap : r.top - h - gap;
    }
    let left = o.left ? r.left : r.right - w; left = Math.max(edge, Math.min(left, innerWidth - w - edge));
    p.style.left = left + 'px'; p.style.top = top + 'px';
    /* The list is on the page body, so these are screen coordinates. Do not measure it again here: its opening animation scales it and would give a wrong offset. */
    return {width: w + 'px', left: p.style.left, top: p.style.top, maxHeight: p.style.maxHeight};
  }
  function openPop(anchor, html, o = {}) {
    closePop();
    closeAlpinePops();
    const p = document.createElement('div'); p.className = 'pop'; p.setAttribute('role', 'menu'); p.innerHTML = html;
    const overlay = anchor.closest('.modal,.drawer');
    if (o.keepFocus && overlay && typeof p.showPopover === 'function') {
      /* The top layer keeps viewport positioning while the dropdown stays inside the dialog's focus trap. */
      p.setAttribute('popover', 'manual');
      overlay.appendChild(p);
      p.showPopover();
    } else {
      document.body.appendChild(p);
      if (overlay) p.classList.add('pop-top');
    }
    placePop(anchor, p, o); POP = {el: p, anchor, o};
    return p;
  }

  /* ---------- custom select and date picker ---------- */
  function csSync(s) {
    const b = s.nextElementSibling; if (!b || !b.classList.contains('cs')) return; const v = b.querySelector('.cs-v');
    if (s.tagName === 'SELECT') v.textContent = s.options[s.selectedIndex] ? s.options[s.selectedIndex].text : '';
    else { v.textContent = s.value ? fd(s.value) : tx(s.type === 'date' ? 'Select a date' : 'Select date and time'); v.classList.toggle('none', !s.value); }
    b.disabled = s.disabled; b.classList.toggle('err', s.classList.contains('err'));
  }
  function enhance(root = document) {
    $$('.cs', root).forEach(b => { const s = b.previousElementSibling; if (!s || !s.classList.contains('native-hide')) b.remove(); });
    $$('select,input[type=date],input[type=datetime-local]', root).forEach(s => {
      if (s.closest('[data-native]')) return;
      const nx = s.nextElementSibling;
      if (s.classList.contains('native-hide') && nx && nx.classList.contains('cs')) return csSync(s);
      const sel = s.tagName === 'SELECT', b = document.createElement('button'); b.type = 'button';
      b.className = 'cs ' + s.className.replace('native-hide', '') + (sel ? '' : ' input dp'); b.dataset.cs = sel ? 'sel' : 'dp'; b.setAttribute('aria-haspopup', sel ? 'listbox' : 'dialog');
      if (s.style.width) b.style.width = s.style.width; if (s.style.height) b.style.height = s.style.height;
      const lb = s.id && document.querySelector(`label[for="${s.id}"]`), l = s.getAttribute('aria-label') || (lb ? lb.textContent : '');
      if (l) b.setAttribute('aria-label', l.trim());
      b.innerHTML = sel ? `<span class="cs-v"></span>${ic('down', 15)}` : `${ic('cal', 15)}<span class="cs-v"></span>`;
      s.classList.add('native-hide'); s.tabIndex = -1; s.setAttribute('aria-hidden', 'true'); s.after(b); csSync(s);
    });
    $$('textarea', root).forEach(autoGrow);
    $$('[data-indet]', root).forEach(c => { c.indeterminate = true; });
    $$('.tbl-wrap,.cmp-wrap', root).forEach(w => { if (!w.hasAttribute('tabindex')) { w.tabIndex = 0; w.setAttribute('role', 'region'); if (!w.getAttribute('aria-label')) w.setAttribute('aria-label', 'Table, scrollable'); } edges(w); });
  }
  function edges(w) { w.classList.toggle('can-l', w.scrollLeft > 2); w.classList.toggle('can-r', w.scrollLeft + w.clientWidth < w.scrollWidth - 2); }
  function autoGrow(t) { if (!t.offsetParent || t.hasAttribute('data-own')) return; t.style.height = 'auto'; t.style.height = Math.max(84, t.scrollHeight + 2) + 'px'; }
  function csOpen(b) {
    if (POP && POP.anchor === b) return closePop(); const s = b.previousElementSibling; CS = s;
    const find = s.options.length > 7 ? `<div class="cs-find"><input type="search" placeholder="${tx('Search')}" aria-label="${tx('Search options')}" autocomplete="off"></div>` : '';
    const ppl = s.hasAttribute('data-people'); let cap = null;
    const ini = n => { const w = n.trim().split(/\s+/); return ((w[0] || ' ')[0] + (w.length > 1 ? w[w.length - 1][0] : '')).toUpperCase(); };
    const body = o => ppl && o.value ? `<span class="cs-who"><span class="avatar av${(o.text.length % 4) + 1}" aria-hidden="true">${esc(ini(o.text))}</span><span><b>${esc(o.text)}</b>${o.dataset.sub ? `<small>${esc(o.dataset.sub)}</small>` : ''}</span></span>${o.dataset.tag ? `<span class="tag">${esc(o.dataset.tag)}</span>` : ''}` : `<span style="flex:1;min-width:0">${esc(o.text)}</span>`;
    const p = openPop(b, find + [...s.options].map((o, i) => { const c = ppl && o.value && o.dataset.cap && o.dataset.cap !== cap ? `<div class="cs-cap">${esc(cap = o.dataset.cap)}</div>` : ''; return c + `<button type="button" class="pop-i ${i === s.selectedIndex ? 'on' : ''}" role="option" aria-selected="${i === s.selectedIndex}" ${o.disabled ? 'disabled' : ''} data-pick="${i}">${body(o)}${i === s.selectedIndex ? `<span class="k">${ic('check', 15)}</span>` : ''}</button>`; }).join('') + `<div class="cs-none" hidden>${tx('Nothing matches')}</div>`, {w: Math.max(b.offsetWidth, ppl ? 380 : 200), left: true, keepFocus: true});
    p.setAttribute('role', 'listbox'); p.classList.add('cs-pop');
    const on = p.querySelector('.on') || p.querySelector('button');
    if (on) p.scrollTop = Math.max(0, on.offsetTop + on.offsetHeight - p.clientHeight);
    const f = p.querySelector('.cs-find input'); (f || on)?.focus({preventScroll: true});
  }
  function csFilter(input) {
    const q = input.value.trim().toLowerCase(); let n = 0;
    $$('[data-pick]', POP.el).forEach(o => { const hit = !q || o.textContent.toLowerCase().includes(q); o.hidden = !hit; if (hit) n++; });
    $$('.cs-cap', POP.el).forEach(c => { let e = c.nextElementSibling, any = false; while (e && !e.classList.contains('cs-cap')) { if (e.matches('[data-pick]') && !e.hidden) any = true; e = e.nextElementSibling; } c.hidden = !any; });
    const none = POP.el.querySelector('.cs-none'); if (none) none.hidden = n > 0;
    POP.el.scrollTop = 0;
  }
  function dpHTML() {
    const {el, y, m} = DP, first = new Date(y, m, 1), lead = (first.getDay() + 6) % 7, n = new Date(y, m + 1, 0).getDate(), min = (el.min || '').slice(0, 10), t = iso(new Date()), cur = (el.value || '').slice(0, 10);
    let cells = ''; for (let i = 0; i < lead; i++) cells += '<span></span>';
    for (let d = 1; d <= n; d++) { const v = iso(new Date(y, m, d)); cells += `<button type="button" class="dp-d ${v === cur ? 'on' : ''} ${v === t ? 'today' : ''}" ${min && v < min ? 'disabled' : ''} data-day="${v}" aria-label="${fd(v)}" aria-pressed="${v === cur}">${d}</button>`; }
    const [hh, mm] = DP.time ? DP.time.split(':') : ['', ''];
    const time = DP.time ? `<div class="dp-time"><span class="lbl">${tx('Time')}</span><span class="tm"><button type="button" data-tm="h,-1" aria-label="${tx('Hour down')}">${ic('left', 14)}</button><input inputmode="numeric" maxlength="2" value="${hh}" data-tmi="h" aria-label="${tx('Hour')}"><button type="button" data-tm="h,1" aria-label="${tx('Hour up')}">${ic('right', 14)}</button></span><b>:</b><span class="tm"><button type="button" data-tm="m,-5" aria-label="${tx('Minutes down')}">${ic('left', 14)}</button><input inputmode="numeric" maxlength="2" value="${mm}" data-tmi="m" aria-label="${tx('Minutes')}"><button type="button" data-tm="m,5" aria-label="${tx('Minutes up')}">${ic('right', 14)}</button></span></div><div class="dp-chips">${['09:00', '12:00', '17:00', '18:00', '23:59'].map(t => `<button type="button" class="${t === DP.time ? 'on' : ''}" data-tset="${t}">${t}</button>`).join('')}</div>` : '';
    return `<div class="dp-h"><button type="button" class="icon-btn" data-nav="-1" aria-label="${tx('Previous month')}">${ic('left')}</button><b>${MONTHS[m]} ${y}</b><button type="button" class="icon-btn" data-nav="1" aria-label="${tx('Next month')}">${ic('right')}</button></div><div class="dp-g dp-w">${['Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa', 'Su'].map(d => `<span>${tx(d)}</span>`).join('')}</div><div class="dp-g">${cells}</div>${time}<div class="dp-f"><button type="button" class="btn btn-sm btn-g" data-day="">${tx('Clear')}</button><span class="sp"></span>${[['In a week', 7], ['In 2 weeks', 14], ['In a month', 30]].map(q => `<button type="button" class="btn btn-sm" data-day="${addD(t, q[1])}">${tx(q[0])}</button>`).join('')}${DP.time ? `<button type="button" class="btn btn-sm btn-p" data-done>${tx('Done')}</button>` : ''}</div>`;
  }
  function dpOpen(b) {
    if (POP && POP.anchor === b) return closePop(); const el = b.previousElementSibling, t = iso(new Date()), min = (el.min || '').slice(0, 10);
    const d = new Date(((el.value || '').slice(0, 10) || (min > t ? min : t)) + 'T12:00');
    DP = {el, y: d.getFullYear(), m: d.getMonth(), time: el.type === 'datetime-local' ? ((el.value || '').split('T')[1] || '17:00').slice(0, 5) : null};
    const p = openPop(b, dpHTML(), {w: DP.time ? 372 : 346, left: true, fit: true}); p.classList.add('dp-pop'); p.setAttribute('role', 'dialog'); placePop(POP.anchor, p, POP.o);
    const f = p.querySelector('.dp-d.on,.dp-d.today:not([disabled]),.dp-d:not([disabled])'); if (f) f.focus();
  }
  function tmSet(h, m) {
    h = ((h % 24) + 24) % 24; m = ((m % 60) + 60) % 60; DP.time = pad(h) + ':' + pad(m);
    const a = POP.el.querySelector('[data-tmi=h]'), b = POP.el.querySelector('[data-tmi=m]'); if (a) a.value = pad(h); if (b) b.value = pad(m);
    $$('[data-tset]', POP.el).forEach(c => c.classList.toggle('on', c.dataset.tset === DP.time));
    const d = (DP.el.value || '').slice(0, 10); if (d) dpSet(d, true);
  }
  function dpSet(day, keep) { const el = DP.el; el.value = day ? (DP.time ? `${day}T${DP.time}` : day) : ''; csSync(el); fire(el); if (!keep) { closePop(); if (document.contains(el) && el.nextElementSibling) el.nextElementSibling.focus(); } }

  let searchTimer = null, searchSeq = 0;
  function searchOpen(input) {
    const form = input.closest('[data-search-suggest]'); if (!form) return; const q = input.value.trim(), seq = ++searchSeq;
    clearTimeout(searchTimer); searchTimer = setTimeout(async () => {
      try { const data = await fetch(form.dataset.searchSuggest + '?q=' + encodeURIComponent(q), {headers: {Accept: 'application/json'}}).then(r => r.json()); if (seq !== searchSeq || document.activeElement !== input) return;
        const row = (r, i) => `<button type="button" class="pop-i" data-search-row="${i}" data-href="${esc(r.url)}">${ic(r.icon)}<span style="min-width:0"><b style="display:block">${esc(r.title)}</b><span class="muted sm">${esc(r.sub)}</span></span></button>`;
        const pages = data.pages.length ? `<div class="pop-h">${tx('Go to')}</div>${data.pages.map((r, i) => row(r, i)).join('')}` : '';
        const records = data.records.length ? `<div class="pop-h">${tx('Results')}</div>${data.records.map((r, i) => row(r, i + data.pages.length)).join('')}` : '';
        openPop(form, pages + records || `<div class="empty" style="padding:20px"><p>${q ? tx('No results for') + ' "' + esc(q) + '".' : tx('Go to')}</p></div>`, {w: Math.max(300, form.offsetWidth), left: true});
      } catch (_) { /* Search suggestions must never interrupt normal Enter navigation. */ }
    }, q.length < 2 ? 0 : 200);
  }

  document.addEventListener('click', e => {
    const t = e.target; if (!t.closest) return;
    if (POP && POP.el.contains(t)) {
      const pk = t.closest('[data-pick]'), day = t.closest('[data-day]'), nav = t.closest('[data-nav]'), go = t.closest('[data-href]'), tm = t.closest('[data-tm]'), ts = t.closest('[data-tset]');
      if (tm) { const [k, d] = tm.dataset.tm.split(','), [h, m] = DP.time.split(':').map(Number); k === 'h' ? tmSet(h + +d, m) : tmSet(h, Math.round(m / 5) * 5 + +d); }
      else if (ts) { const [h, m] = ts.dataset.tset.split(':').map(Number); tmSet(h, m); }
      else if (pk) { const s = CS, b = s.nextElementSibling; s.selectedIndex = +pk.dataset.pick; csSync(s); closePop(); fire(s); if (b && document.contains(b)) b.focus(); }
      else if (t.closest('[data-done]')) { const an = POP.anchor; closePop(); if (document.contains(an)) an.focus(); }
      else if (day) { const keep = !!DP.time && day.dataset.day !== '' && !!day.closest('.dp-g'); dpSet(day.dataset.day, keep); if (keep && POP) { POP.el.innerHTML = dpHTML(); placePop(POP.anchor, POP.el, POP.o); } }
      else if (nav) { const x = new Date(DP.y, DP.m + +nav.dataset.nav, 1); DP.y = x.getFullYear(); DP.m = x.getMonth(); POP.el.innerHTML = dpHTML(); placePop(POP.anchor, POP.el, POP.o); const f = POP.el.querySelector('.dp-d.on,.dp-d:not([disabled])'); if (f) f.focus(); }
      else if (go) { closePop(); window.Livewire.navigate(go.dataset.href); }
      return;
    }
    const cs = t.closest('.cs[data-cs]'); if (cs) { e.preventDefault(); return cs.dataset.cs === 'sel' ? csOpen(cs) : dpOpen(cs); }
    const rb = t.closest('[data-recent-btn]'); if (rb) return recentOpen(rb);
    if (POP) closePop();
    const l = t.closest('label[for]'); if (l) { const x = document.getElementById(l.htmlFor); if (x && x.classList.contains('native-hide') && x.nextElementSibling) { e.preventDefault(); x.nextElementSibling.focus(); } }
    const row = t.closest('[data-href]'); if (row && !t.closest('a,button,input,label,select,textarea,.cs')) window.Livewire.navigate(row.dataset.href);
  });
  document.addEventListener('change', e => { const t = e.target; if (t.classList && t.classList.contains('native-hide')) csSync(t); if (t.dataset && t.dataset.tmi && DP && POP) { const h = parseInt(POP.el.querySelector('[data-tmi=h]').value, 10) || 0, m = parseInt(POP.el.querySelector('[data-tmi=m]').value, 10) || 0; tmSet(Math.min(23, Math.max(0, h)), Math.min(59, Math.max(0, m))); } });
  document.addEventListener('input', e => { if (e.target.id === 'gsearch') searchOpen(e.target); if (e.target.tagName === 'TEXTAREA') autoGrow(e.target); if (POP && e.target.closest && e.target.closest('.cs-find')) csFilter(e.target); if (e.target.dataset && e.target.dataset.tmi) e.target.value = e.target.value.replace(/\D/g, ''); });
  document.addEventListener('focusin', e => { if (e.target.id === 'gsearch') searchOpen(e.target); });
  document.addEventListener('scroll', e => { const w = e.target; if (w.classList && (w.classList.contains('tbl-wrap') || w.classList.contains('cmp-wrap'))) edges(w); else if (POP && !(w.nodeType === 1 && POP.el.contains(w))) movePop(); tipHide(); }, true);
  window.addEventListener('resize', () => { movePop(); $$('.tbl-wrap,.cmp-wrap').forEach(edges); });
  document.addEventListener('keydown', e => {
    const a = document.activeElement, typing = a && /^(INPUT|TEXTAREA|SELECT)$/.test(a.tagName);
    if (POP && e.key === 'Escape') { e.stopPropagation(); const an = POP.anchor; closePop(); if (document.contains(an)) an.focus(); return; }
    if (POP && POP.anchor?.id === 'gsearch' && (e.key === 'ArrowUp' || e.key === 'ArrowDown')) { const rows = $$('[data-search-row]', POP.el); if (!rows.length) return; e.preventDefault(); const i = rows.indexOf(document.activeElement); rows[Math.max(0, Math.min(rows.length - 1, i + (e.key === 'ArrowDown' ? 1 : -1)))].focus(); return; }
    if (POP && e.key === 'Enter' && a.closest && a.closest('.cs-find')) { e.preventDefault(); const first = POP.el.querySelector('[data-pick]:not([hidden]):not([disabled])'); if (first) first.click(); return; }
    if (POP && a.dataset && a.dataset.tmi) { if (e.key === 'ArrowUp' || e.key === 'ArrowDown') { e.preventDefault(); const [h, m] = DP.time.split(':').map(Number), d = e.key === 'ArrowUp' ? 1 : -1; a.dataset.tmi === 'h' ? tmSet(h + d, m) : tmSet(h, m + d); } return; }
    if (POP && /^Arrow/.test(e.key)) {
      const cal = POP.el.classList.contains('dp-pop') && a.classList.contains('dp-d');
      const L = $$(cal ? '.dp-d:not([disabled])' : 'button:not([disabled]):not([hidden])', POP.el), i = L.indexOf(a); if (!L.length) return;
      const step = cal ? ({ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7})[e.key] : ({ArrowUp: -1, ArrowDown: 1})[e.key]; if (!step) return;
      e.preventDefault(); L[Math.max(0, Math.min(L.length - 1, i < 0 ? 0 : i + step))].focus(); return;
    }
    if (a && a.classList.contains('cs') && (e.key === 'ArrowDown' || e.key === 'ArrowUp')) { e.preventDefault(); a.click(); return; }
    if (e.key === '/' && !typing && !e.ctrlKey && !e.metaKey) { const s = $('.dt-search input'); if (s) { e.preventDefault(); s.focus(); s.select(); } }
    if (e.key === 'Enter' && a && a.dataset && a.dataset.href && a === e.target) window.Livewire.navigate(a.dataset.href);
  }, true);

  /* ---------- tooltips replace the browser's own ---------- */
  let TIP = null;
  function tipHide() { if (TIP) { TIP.remove(); TIP = null; } }
  function tipShow(el) {
    tipHide(); const txt = el.dataset.tip; if (!txt || el.classList.contains('brand') || (el.classList.contains('sb-item') && !$('.app.collapsed'))) return;
    TIP = document.createElement('div'); TIP.className = 'tip'; TIP.setAttribute('role', 'tooltip'); TIP.textContent = txt; document.body.appendChild(TIP);
    const r = el.getBoundingClientRect(), w = TIP.offsetWidth, h = TIP.offsetHeight, side = !!el.closest('.sb');
    let left = side ? r.right + 10 : r.left + r.width / 2 - w / 2, top = side ? r.top + r.height / 2 - h / 2 : r.bottom + 8;
    if (top + h > innerHeight - 6) top = r.top - h - 8;
    TIP.style.left = Math.max(6, Math.min(left, innerWidth - w - 6)) + 'px'; TIP.style.top = top + 'px'; TIP._for = el;
  }
  const tipOf = t => { if (t.hasAttribute('title')) { if (t.title) t.dataset.tip = t.title; t.removeAttribute('title'); } return t; };
  document.addEventListener('mouseover', e => { const t = e.target.closest && e.target.closest('[title],[data-tip]'); if (!t) return tipHide(); tipOf(t); if (!TIP || TIP._for !== t) tipShow(t); });
  document.addEventListener('focusin', e => { const t = e.target.closest && e.target.closest('[title],[data-tip]'); if (t && e.target.matches(':focus-visible')) tipShow(tipOf(t)); });
  ['mousedown', 'focusout'].forEach(ev => document.addEventListener(ev, tipHide, true));

  /* ---------- toasts ---------- */
  function toast(text, kind = 'check') {
    const box = $('#toasts'); if (!box || !text) return;
    const bad = kind === 'alert', type = bad ? 'bad' : (kind === 'info' ? 'info' : 'ok');
    // The same message again does not stack: the one on screen starts over.
    const same = [...box.children].find(x => x.dataset.text === text && !x.classList.contains('out'));
    if (same) { same.classList.remove('again'); void same.offsetWidth; same.classList.add('again'); same._arm(); return; }
    const t = document.createElement('div'); t.className = 'tst tst-' + type; t.dataset.text = text; t.setAttribute('role', bad ? 'alert' : 'status');
    const life = bad ? 6500 : Math.min(7000, 3200 + text.length * 35);
    const mark = bad ? '<path d="M12 7.5v5.5"/><path d="M12 16.6v.1"/>' : (type === 'info' ? '<path d="M12 11v5.5"/><path d="M12 7.4v.1"/>' : '<path class="tst-tick" d="M7.5 12.4l3 3 6-6.6"/>');
    t.innerHTML = `<span class="tst-ic" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">${mark}</svg></span><div class="tst-tx">${esc(text)}</div><button type="button" class="tst-x" aria-label="${esc(tx('Close'))}">${ic('x', 14)}</button><i class="tst-bar" style="animation-duration:${life}ms"></i>`;
    let timer = null, left = life, since = 0;
    const close = () => {
      if (t.classList.contains('out')) return; clearTimeout(timer);
      // The height closes too, so the messages below move up instead of jumping.
      t.style.height = t.offsetHeight + 'px'; void t.offsetHeight; t.classList.add('out'); t.style.height = '0px';
      setTimeout(() => t.remove(), 320);
    };
    const run = () => { since = Date.now(); clearTimeout(timer); timer = setTimeout(close, left); t.classList.remove('hold'); };
    const hold = () => { clearTimeout(timer); left = Math.max(900, left - (Date.now() - since)); t.classList.add('hold'); };
    t._arm = () => { left = life; const b = $('.tst-bar', t); b.style.animation = 'none'; void b.offsetWidth; b.style.animation = ''; b.style.animationDuration = life + 'ms'; run(); };
    t.addEventListener('mouseenter', hold); t.addEventListener('mouseleave', run);
    t.addEventListener('focusin', hold); t.addEventListener('focusout', run);
    t.addEventListener('click', e => { if (e.target.closest('.tst-x') || !window.getSelection().toString()) close(); });
    box.prepend(t); run();
    [...box.children].filter(x => !x.classList.contains('out')).slice(4).forEach(x => x.click());
  }
  window.addEventListener('toast', e => { const d = Array.isArray(e.detail) ? e.detail[0] : e.detail; if (d) toast(d.text, d.kind); });

  /* ---------- recently opened records, kept in this browser ---------- */
  const RK = '48source-recent';
  const recent = () => { try { return JSON.parse(localStorage.getItem(RK) || '[]'); } catch (_) { return []; } };
  function recentTrack() {
    const h = $('[data-recent]'); let L = recent();
    if (h) { const it = {t: h.dataset.recent, s: h.dataset.recentSub || '', u: location.pathname}; L = [it, ...L.filter(x => x.u !== it.u)].slice(0, 8); try { localStorage.setItem(RK, JSON.stringify(L)); } catch (_) {} }
    $$('[data-recent-btn]').forEach(b => { b.hidden = !L.length; });
  }
  function recentOpen(b) {
    if (POP && POP.anchor === b) return closePop();
    openPop(b, `<div class="pop-h">${tx('Recently opened')}</div>` + recent().map(x => `<button type="button" class="pop-i" data-href="${esc(x.u)}"><span style="flex:1;min-width:0"><span class="trunc" style="display:block">${esc(x.t)}</span><span class="faint xs">${esc(x.s)}</span></span></button>`).join(''), {w: 300});
  }

  /* ---------- numbers in the summary strip count up once per page ---------- */
  function countUp() {
    if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    $$('.strip-v').forEach(el => { if (el.dataset.done || !/^\d{1,6}$/.test(el.textContent.trim())) return; el.dataset.done = 1; const to = +el.textContent, t0 = performance.now();
      const step = now => { const k = Math.min(1, (now - t0) / 520); el.textContent = Math.round(to * (1 - Math.pow(1 - k, 3))); if (k < 1) requestAnimationFrame(step); }; if (to > 1) requestAnimationFrame(step); });
  }

  /* Rows and list entries with one main link behave like the prototype: the whole row is clickable and gets the hover. */
  function rows() {
    $$('.tbl tbody tr:not([data-href]):not(.sec):not([data-plain])').forEach(tr => { const a = tr.querySelector('td a[href]:not([target]):not([download])'); if (!a || tr.querySelectorAll('td a[href]').length > 3) return; tr.dataset.href = a.getAttribute('href'); tr.classList.add('click'); });
    $$('.list li:not([data-href]):not([data-plain])').forEach(li => { const a = li.querySelectorAll('a[href]'); if (a.length !== 1 || a[0].target || li.querySelector('button,input,select,textarea')) return; li.dataset.href = a[0].getAttribute('href'); li.classList.add('click'); });
  }
  /* Small transitions from the prototype: the table body fades on a filter or page change, tab content rises. */
  let TABFX = false;
  function fx(root) { (root || document).querySelectorAll('.tbl').forEach(t => { t.classList.remove('fx'); void t.offsetWidth; t.classList.add('fx'); }); }
  document.addEventListener('click', e => { if (e.target.closest && e.target.closest('.tabs a,.tabs button,.seg a,.seg button')) TABFX = true; }, true);
  function tabfx() { const pg = $('.page'); if (pg && TABFX) { pg.classList.remove('enter', 'tabfx'); void pg.offsetWidth; pg.classList.add('tabfx'); } TABFX = false; }
  function revealActiveSidebarItem() {
    const nav = $('.sb-nav'), active = $('.sb-nav .nv-gh.has') || $('.sb-nav .sb-item[aria-current="page"], .sb-nav .sb-item.on');
    if (!nav || !active) return;
    const navBox = nav.getBoundingClientRect(), itemBox = active.getBoundingClientRect();
    nav.scrollTop += itemBox.top - navBox.top - (nav.clientHeight - active.offsetHeight) / 2;
  }
  function boot() { rows(); tabfx(); closePop(); closeAlpinePops(); tipHide(); enhance(); recentTrack(); countUp(); requestAnimationFrame(revealActiveSidebarItem); const f = $('#toasts'); if (f && f.dataset.flash) { toast(f.dataset.flash); delete f.dataset.flash; } }
  document.addEventListener('livewire:navigated', boot);
  document.addEventListener('DOMContentLoaded', boot);
  document.addEventListener('livewire:init', () => {
    let keep = null;
    /* Only the part of the page that is being redrawn closes what is open inside it. Before, every background refresh (the messenger asks the server every few seconds) closed an open list anywhere on the page. */
    window.Livewire.hook('morph', ({el} = {}) => { const inside = n => !el || !n || el === n || el.contains(n); if (POP && inside(POP.anchor)) closePop(); alpinePops.forEach(pop => { if (inside(pop.$el)) pop.close(); }); const a = document.activeElement; keep = a && a.classList.contains('cs') && a.previousElementSibling ? a.previousElementSibling.id : null; });
    window.Livewire.hook('morphed', () => { if (POP && !document.contains(POP.anchor)) closePop(); rows(); tabfx(); enhance(); /* Livewire fills wire:model values just after the new fields appear: read the labels again once it has. */ setTimeout(() => $$('select.native-hide,input.native-hide').forEach(csSync), 0); setTimeout(() => $$('select.native-hide,input.native-hide').forEach(csSync), 120); if (keep) { const s = document.getElementById(keep); if (s && s.nextElementSibling) s.nextElementSibling.focus(); keep = null; } });
    window.Livewire.hook('commit', ({component, commit, succeed}) => { const list = commit && ((commit.updates && Object.keys(commit.updates).some(k => /^(search|q|status|page|sort|dir|per|f$|f\.)/.test(k))) || (commit.calls || []).some(c => /^(setStatus|toggleFacet|sortBy|gotoPage|nextPage|previousPage|clearFilters|setPage)/.test(c.method))); succeed(() => queueMicrotask(() => { enhance(); rows(); if (list && component && component.el) fx(component.el); })); });
  });
  document.addEventListener('alpine:init', () => {
    window.Alpine.data('pop', (o = {}) => ({
      open: false, pos: {}, trigger: null, _listening: false,
      init() { alpinePops.add(this); },
      destroy() { this.close(); alpinePops.delete(this); },
      toggle(btn) {
        if (this.open) return this.close(true);
        closePop(); closeAlpinePops(this); this.trigger = btn; this.open = true; this.listen();
        if (!o.inline) this.$nextTick(() => this.place(btn));
      },
      close(returnFocus = false) {
        const trigger = this.trigger; this.open = false; this.unlisten();
        if (returnFocus && trigger && document.contains(trigger)) trigger.focus();
      },
      listen() {
        if (this._listening) return; this._listening = true;
        this._outside = e => { const panel = this.$refs.p; if (this.open && !panel?.contains(e.target) && !this.trigger?.contains(e.target)) this.close(); };
        this._escape = e => { if (this.open && e.key === 'Escape') { e.stopPropagation(); this.close(true); } };
        this._dismiss = e => { if (!e || !this.$refs.p?.contains(e.target)) this.close(); };
        document.addEventListener('pointerdown', this._outside, true);
        document.addEventListener('keydown', this._escape, true);
        document.addEventListener('scroll', this._dismiss, true);
        window.addEventListener('resize', this._dismiss);
      },
      unlisten() {
        if (!this._listening) return; this._listening = false;
        document.removeEventListener('pointerdown', this._outside, true);
        document.removeEventListener('keydown', this._escape, true);
        document.removeEventListener('scroll', this._dismiss, true);
        window.removeEventListener('resize', this._dismiss);
      },
      place(btn) { this.pos = placePop(btn, this.$refs.p, o); },
    }));
    /* A long list of filter options: a few are shown, typing finds the rest, "Show all" opens the list inside its own scroll area. */
    window.Alpine.data('flist', () => ({
      t: '', more: false, shut: false,
      term() { return this.t.trim().toLocaleLowerCase(); },
      hit(el, keep) { const q = this.term(); return q ? (el.dataset.n || '').toLocaleLowerCase().includes(q) : (this.more || keep); },
      get none() { const q = this.term(); return !!q && ![...this.$root.querySelectorAll('[data-n]')].some(e => (e.dataset.n || '').toLocaleLowerCase().includes(q)); },
    }));
    /* The handbook page: sections, search and page details all work in the browser on text the server already rendered. */
    window.Alpine.data('handbook', () => ({
      view: 'start', q: '', n: 0, hits: {}, page: null, grp: -1, st: 0, done: [],
      init() {
        try { this.done = JSON.parse(localStorage.getItem('hb-done') || '[]'); } catch (e) { this.done = []; }
        this._read = () => { const h = decodeURIComponent(location.hash.slice(1)); if (!h) return; if (h.startsWith('page-')) { this.view = 'pages'; this.show(h.slice(5), true); } else if (this.has(h)) { this.view = h; this.page = null; } };
        this._read(); window.addEventListener('hashchange', this._read);
        this.$watch('q', () => this.filter());
        this.$watch('page', id => { const d = this.$refs.drawer, t = id && this.$refs['pd-' + id]; d.innerHTML = t ? t.innerHTML : ''; if (t) this.$nextTick(() => { const x = d.querySelector('[data-hb-close]'); if (x) x.focus(); }); });
      },
      destroy() { window.removeEventListener('hashchange', this._read); },
      has(v) { return !!this.$root.querySelector('[data-v="' + v.replace(/[^a-z0-9-]/gi, '') + '"]'); },
      on(v) { return this.q.trim() ? !!this.hits[v] : this.view === v; },
      go(v) { if (!this.has(v)) return; this.q = ''; this.page = null; this.view = v; history.replaceState(null, '', '#' + v); const m = document.getElementById('main'); if (m) m.scrollTop = 0; },
      open(to) { if (to.startsWith('page-')) { this.go('pages'); this.show(to.slice(5)); } else this.go(to); },
      show(id, quiet) { if (!this.$refs['pd-' + id]) return; this.page = id; if (!quiet) history.replaceState(null, '', '#page-' + id); },
      hide() { this.page = null; history.replaceState(null, '', '#' + this.view); },
      drawerClick(e) { if (e.target.closest('[data-hb-close]')) return this.hide(); const g = e.target.closest('[data-hb-go]'); if (g) this.go(g.dataset.hbGo); },
      step(id) { const el = document.getElementById('hb-' + id); if (!el) return; el.scrollIntoView({ behavior: 'smooth', block: 'center' }); el.classList.add('flash'); setTimeout(() => el.classList.remove('flash'), 1200); },
      tick(k) { this.done = this.done.includes(k) ? this.done.filter(x => x !== k) : this.done.concat(k); try { localStorage.setItem('hb-done', JSON.stringify(this.done)); } catch (e) {} },
      filter() {
        const words = this.q.trim().toLocaleLowerCase().split(/\s+/).filter(Boolean), hits = {}; let n = 0;
        this.$root.querySelectorAll('[data-e]').forEach(el => {
          const ok = !words.length || words.every(w => el.textContent.toLocaleLowerCase().includes(w));
          el.classList.toggle('hb-out', !ok);
          if (ok && words.length) { n++; const v = el.closest('[data-v]'); if (v) hits[v.dataset.v] = (hits[v.dataset.v] || 0) + 1; }
        });
        this.hits = hits; this.n = n;
      },
    }));
    window.Alpine.data('ov', () => ({ bye() { const s = this.$root; if (s.classList.contains('closing')) return; s.classList.add('closing'); setTimeout(() => this.$wire.close(), 160); } }));
  });
  /* ---------- confirmation window: every wire:confirm question is asked in the application's own dialog ---------- */
  let ASK = null;
  function askEnd(ok) {
    if (!ASK) return; const {box, el, key} = ASK; ASK = null;
    document.removeEventListener('keydown', key, true); box.classList.add('closing'); setTimeout(() => box.remove(), 160);
    if (!document.body.contains(el)) return;
    el.focus({preventScroll: true});
    if (!ok) return;
    // Livewire would ask again with the browser's own window, so its question is answered here for this one click.
    const own = el.__livewire_confirm; el.__livewire_confirm = run => run(); el.__asked = true;
    try { el.click(); } finally { el.__asked = false; if (own) el.__livewire_confirm = own; else delete el.__livewire_confirm; }
  }
  function ask(el) {
    const text = (el.getAttribute('wire:confirm') || '').replace(/\\n/g, '\n').trim() || tx('Please confirm');
    const label = (el.dataset.confirmLabel || el.textContent.replace(/\s+/g, ' ').trim() || el.getAttribute('aria-label') || '').trim();
    const danger = el.classList.contains('btn-d') || 'danger' in el.dataset || /^(remove|delete|destroy|disable|cancel|withdraw|end)/i.test(el.getAttribute('wire:click') || '');
    const box = document.createElement('div'); box.className = 'scrim'; box.id = 'ask';
    box.innerHTML = `<div class="modal" role="alertdialog" aria-modal="true" aria-labelledby="ask-t" aria-describedby="ask-b"><div class="ov-h"><h2 id="ask-t">${esc(label && label.length <= 48 ? label : tx('Please confirm'))}</h2><span class="sp"></span><button type="button" class="icon-btn" data-ask="0" aria-label="${esc(tx('Close'))}">${ic('x', 18) || '&times;'}</button></div><div class="ov-b"><div class="cf"><span class="cf-i ${danger ? 'bad' : ''}">${ic(danger ? 'alert' : 'check', 22)}</span><div id="ask-b" style="white-space:pre-line;padding-top:2px">${esc(text)}</div></div></div><div class="ov-f"><button type="button" class="btn" data-ask="0">${esc(tx('Cancel'))}</button><button type="button" class="btn ${danger ? 'btn-d solid' : 'btn-p'}" data-ask="1">${esc(label && label.length <= 32 ? label : tx('Confirm'))}</button></div></div>`;
    const key = e => {
      if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); askEnd(false); }
      else if (e.key === 'Tab') { const f = $$('button', box), i = f.indexOf(document.activeElement); e.preventDefault(); f[(i + (e.shiftKey ? -1 : 1) + f.length) % f.length].focus(); }
    };
    box.addEventListener('click', e => { const b = e.target.closest('[data-ask]'); if (b) askEnd(b.dataset.ask === '1'); else if (e.target === box) askEnd(false); });
    document.addEventListener('keydown', key, true); document.body.appendChild(box); ASK = {box, el, key};
    $('[data-ask="1"]', box).focus();
  }
  document.addEventListener('click', e => {
    const el = e.target.closest && e.target.closest('[wire\\:confirm]');
    if (!el || el.__asked || el.disabled || el.hasAttribute('wire:confirm.prompt')) return;
    e.preventDefault(); e.stopImmediatePropagation();
    if (!ASK) ask(el);
  }, true);
  document.addEventListener('livewire:navigate', () => { if (ASK) { document.removeEventListener('keydown', ASK.key, true); ASK.box.remove(); ASK = null; } });
  /* ---------- guided tour: walks through the pages the signed-in role really has ---------- */
  let TOUR = null;
  const tourKey = e => { if (!TOUR) return; if (e.key === 'Escape') { e.stopPropagation(); tourEnd(); } else if (e.key === 'ArrowRight' && TOUR.i < TOUR.steps.length - 1) tourGo(1); else if (e.key === 'ArrowLeft' && TOUR.i) tourGo(-1); };
  function tourEnd() { if (!TOUR) return; if (TOUR.box) TOUR.box.remove(); document.removeEventListener('keydown', tourKey, true); TOUR = null; }
  function tourGo(d) { TOUR.i += d; const st = TOUR.steps[TOUR.i]; if (st.path !== location.pathname) { TOUR.box.classList.add('moving'); window.Livewire.navigate(st.href); } else tourDraw(); }
  function tourDraw() {
    if (!TOUR) return; const st = TOUR.steps[TOUR.i], t = $('#tour-t').dataset;
    if (!TOUR.box || !document.body.contains(TOUR.box)) { TOUR.box = document.createElement('div'); TOUR.box.id = 'tour'; TOUR.box.innerHTML = `<div class="tour-hole"></div><div class="tour-card" role="dialog" aria-modal="true" aria-label="${tx('Guided tour')}"></div>`; document.body.appendChild(TOUR.box);
      TOUR.box.addEventListener('click', e => { const b = e.target.closest('[data-t]'); if (!b) return; b.dataset.t === 'x' ? tourEnd() : tourGo(+b.dataset.t); }); }
    TOUR.box.classList.remove('moving');
    const app = $('.app'); if (app && innerWidth <= 900) app.classList.add('navopen');
    const item = $$('.sb-item').find(e => e.getAttribute('href') === st.href); if (!item) return tourEnd();
    const el = item.closest('.nv-d') ? item.closest('.nv-d').querySelector('.nv-gh') : item;
    el.scrollIntoView({block: 'nearest'});
    const r = el.getBoundingClientRect(), hole = TOUR.box.querySelector('.tour-hole'), card = TOUR.box.querySelector('.tour-card'), last = TOUR.i === TOUR.steps.length - 1;
    Object.assign(hole.style, {left: r.left - 4 + 'px', top: r.top - 4 + 'px', width: r.width + 8 + 'px', height: r.height + 8 + 'px'});
    card.innerHTML = `<div class="muted sm">${esc(t.step.replace(':n', TOUR.i + 1).replace(':total', TOUR.steps.length))}</div><h3>${esc(st.title)}</h3><p>${esc(st.text)}</p><p class="muted sm" style="margin-top:6px">${esc(t.behind)}</p><div class="row" style="margin-top:14px"><button type="button" class="btn btn-sm btn-g" data-t="x">${esc(t.skip)}</button><span class="sp"></span>${TOUR.i ? `<button type="button" class="btn btn-sm" data-t="-1">${esc(t.back)}</button>` : ''}<button type="button" class="btn btn-sm btn-p" data-t="${last ? 'x' : '1'}">${esc(last ? t.finish : t.next)}</button></div>`;
    const h = card.offsetHeight, wide = innerWidth > 900;
    card.style.left = Math.max(12, Math.min(wide ? r.right + 18 : r.left, innerWidth - 332)) + 'px'; card.style.top = Math.max(12, Math.min(wide ? r.top - 8 : r.bottom + 14, innerHeight - h - 12)) + 'px';
    const b = card.querySelector('.btn-p'); if (b) b.focus();
  }
  function tour() {
    tourEnd();
    const steps = $$('.sb-item[data-tour]').filter(e => e.dataset.tour).map(e => ({href: e.getAttribute('href'), path: new URL(e.href).pathname, title: (e.dataset.tip || e.getAttribute('title') || e.querySelector('span').textContent).trim(), text: e.dataset.tour}));
    if (!steps.length) return;
    TOUR = {steps, i: 0, box: null}; document.addEventListener('keydown', tourKey, true);
    if (steps[0].path !== location.pathname) window.Livewire.navigate(steps[0].href); else tourDraw();
  }
  document.addEventListener('livewire:navigated', () => { if (TOUR) setTimeout(tourDraw, 60); });
  function shortcuts() {
    const t = $('#keys-t'); if (!t || $('#keys-ov')) return;
    const ov = document.createElement('div'); ov.className = 'scrim'; ov.id = 'keys-ov'; ov.innerHTML = t.innerHTML; document.body.appendChild(ov);
    const close = () => { ov.remove(); document.removeEventListener('keydown', esc2, true); }, esc2 = e => { if (e.key === 'Escape') { e.stopPropagation(); close(); } };
    ov.addEventListener('click', e => { if (e.target === ov || e.target.closest('[data-x]')) close(); }); document.addEventListener('keydown', esc2, true); ov.querySelector('button').focus();
  }
  document.addEventListener('keydown', e => { const a = document.activeElement; if (e.key === '?' && !(a && /^(INPUT|TEXTAREA|SELECT)$/.test(a.tagName)) && !e.ctrlKey && !e.metaKey) shortcuts(); });
  window.ui48 = {enhance, toast, tour, shortcuts};
})();

/* ================= motion: the same movement for every part of the interface =================
   Windows and menus grow out of the place that was clicked, the marker of the tabs slides, cards and windows change
   their height smoothly when their content changes, new rows and blocks rise in, sections open and close with their
   height, the theme changes with one soft cross-fade, pages show a small loader, and a double click opens the feedback
   window. Everything is skipped when the person asked for reduced motion. */
(() => {
  'use strict';
  const calm = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const EASE = 'cubic-bezier(.2,.8,.2,1)';
  const seen = el => { const r = el.getBoundingClientRect(); return r.width > 0 && r.bottom > 0 && r.top < window.innerHeight; };

  /* ---------- where the person clicked or pressed Enter: windows and menus open out of that place ---------- */
  let px = null, py = null, pt = 0;
  document.addEventListener('pointerdown', e => { px = e.clientX; py = e.clientY; pt = Date.now(); }, true);
  document.addEventListener('keydown', e => { if (e.key !== 'Enter' && e.key !== ' ') return; const a = document.activeElement; if (!a || a === document.body) return; const r = a.getBoundingClientRect(); px = r.left + r.width / 2; py = r.top + r.height / 2; pt = Date.now(); }, true);
  function origin(el) {
    if (!el || px === null || Date.now() - pt > 2500) return;
    const own = el.style.animation; el.style.animation = 'none';
    const r = el.getBoundingClientRect(); el.style.animation = own;
    if (!r.width || !r.height) return;
    const lim = (v, size) => Math.max(-.15 * size, Math.min(1.15 * size, v));
    el.style.setProperty('--ox', lim(px - r.left, r.width).toFixed(0) + 'px');
    el.style.setProperty('--oy', lim(py - r.top, r.height).toFixed(0) + 'px');
  }

  /* ---------- the marker of the tabs slides to the chosen tab ---------- */
  function pill(t) {
    const on = t.querySelector(':scope > .on');
    if (!on || calm()) { t.classList.remove('mo'); return; }
    t.style.setProperty('--tx', on.offsetLeft + 'px'); t.style.setProperty('--ty', on.offsetTop + 'px');
    t.style.setProperty('--tw', on.offsetWidth + 'px'); t.style.setProperty('--th', on.offsetHeight + 'px');
    if (!t.classList.contains('mo')) requestAnimationFrame(() => t.classList.add('mo'));
  }
  const pills = () => document.querySelectorAll('.tabs,.seg').forEach(pill);
  // The marker moves at once, before the server answers.
  document.addEventListener('click', e => {
    const tab = e.target.closest('.tabs > .tab,.seg > button'); if (!tab || calm() || tab.disabled) return;
    const t = tab.parentElement; if (!t.classList.contains('mo')) return;
    t.style.setProperty('--tx', tab.offsetLeft + 'px'); t.style.setProperty('--ty', tab.offsetTop + 'px'); t.style.setProperty('--tw', tab.offsetWidth + 'px');
    // When the choice changes nothing on the server, the marker goes back to the chosen one.
    setTimeout(() => t.isConnected && pill(t), 1500);
  });
  window.addEventListener('resize', pills);
  if (document.fonts && document.fonts.ready) document.fonts.ready.then(pills);

  /* ---------- sections open and close with their height ---------- */
  document.addEventListener('click', e => {
    const s = e.target.closest('summary'); if (!s || calm() || e.defaultPrevented) return;
    const d = s.parentElement; if (!d || d.tagName !== 'DETAILS' || e.target.closest('a,button,input,select,label')) return;
    e.preventDefault(); if (d._moving) return;
    const from = d.offsetHeight, opening = !d.open;
    d.open = !opening ? false : true; const to = d.offsetHeight; if (!opening) d.open = true;
    if (Math.abs(to - from) < 4) { d.open = opening; return; }
    const keep = d.style.overflow; d.style.overflow = 'hidden'; d._moving = true;
    const a = d.animate([{height: from + 'px'}, {height: to + 'px'}], {duration: opening ? 300 : 220, easing: EASE});
    a.onfinish = a.oncancel = () => { d.open = opening; d.style.overflow = keep; d._moving = false; };
  });

  /* ---------- what appears: windows, menus and parts shown by a condition ---------- */
  function reveal(el) {
    if (calm() || !seen(el)) return;
    el.animate([{opacity: 0, transform: 'translateY(-6px)'}, {opacity: 1, transform: 'none'}], {duration: 240, easing: EASE});
  }
  function start() {
    pills();
    new MutationObserver(list => {
      for (const m of list) {
        if (m.type === 'childList') {
          m.addedNodes.forEach(n => { if (n.nodeType !== 1) return;
            if (n.matches('.scrim')) origin(n.querySelector('.modal')); else if (n.matches('.pop')) origin(n);
            else if (n.querySelector) { const w = n.querySelector('.scrim .modal'); if (w) origin(w); if (n.querySelector('.tabs,.seg')) requestAnimationFrame(pills); } });
          continue;
        }
        const el = m.target;
        if (el === document.documentElement) continue;
        const was = /display:\s*none/.test(m.oldValue || ''), now = el.style.display === 'none';
        if (!was || now || !el.hasAttribute('x-show')) continue;
        if (el.matches('.pop')) { origin(el); continue; }
        if ([...el.attributes].some(a => a.name.startsWith('x-transition')) || el.closest('.ask-dock,.ask-chat,.pop,svg') || el.offsetHeight < 22) continue;
        reveal(el);
      }
    }).observe(document.body, {subtree: true, childList: true, attributes: true, attributeFilter: ['style'], attributeOldValue: true});
  }
  if (document.body) start(); else document.addEventListener('DOMContentLoaded', start);

  /* ---------- the theme: one cross-fade of the whole picture, drawn by the browser, instead of a transition on every element ---------- */
  window.ui48.theme = t => {
    const set = () => { document.documentElement.dataset.theme = t; };
    if (calm() || !document.startViewTransition) return set();
    document.documentElement.classList.add('vt-theme');
    const v = document.startViewTransition(set);
    v.finished.finally(() => document.documentElement.classList.remove('vt-theme'));
  };

  /* ---------- opening a page: the old page steps back at once, and a small loader shows when the answer takes a moment ---------- */
  let navTimer = 0;
  function loader() { let l = document.getElementById('nav-load'); if (!l) { l = document.createElement('div'); l.id = 'nav-load'; l.setAttribute('aria-hidden', 'true'); l.innerHTML = '<i></i><span></span>'; document.body.appendChild(l); } return l; }
  document.addEventListener('livewire:navigate', () => {
    document.body.classList.add('nav-go'); clearTimeout(navTimer);
    navTimer = setTimeout(() => loader().classList.add('on'), 140);
  });
  document.addEventListener('livewire:navigated', () => {
    clearTimeout(navTimer); document.body.classList.remove('nav-go');
    const l = document.getElementById('nav-load'); if (l && l.classList.contains('on')) { l.classList.add('end'); setTimeout(() => l.classList.remove('on', 'end'), 260); }
  });

  /* ---------- waiting: a button, link or tab that asks the server shows a small spinner at the right of its text until the answer is on the page ---------- */
  const waits = new Map(); let hit = null, hitAt = 0, linger = null, lingerT = 0;
  const waitable = t => (t && t.closest ? t.closest('button,a,[role=tab],.btn,.chip') : null);
  const fresh = () => (hit && Date.now() - hitAt < 400 && document.contains(hit) ? hit : null);
  function waitOff(el) {
    const w = waits.get(el); if (!w) return; clearTimeout(w.show); clearTimeout(w.kill); waits.delete(el);
    el.classList.remove('is-wait'); el.removeAttribute('aria-busy');
    Array.from(el.children).forEach(c => { if (c.classList.contains('wait-i')) c.remove(); else c.classList.remove('wait-h'); });
    const bar = document.contains(el) ? el.closest('.tabs,.seg') : null; if (bar) requestAnimationFrame(() => pill(bar));
  }
  function waitOn(el) {
    if (!el || !document.contains(el)) return null;
    let w = waits.get(el); if (w) return w;
    w = {n: 0, show: 0, kill: 0}; waits.set(el, w);
    /* A short answer shows nothing: the spinner comes only when the wait can be felt. */
    w.show = setTimeout(() => {
      if (!waits.has(el) || !document.contains(el)) return;
      const s = document.createElement('i'); s.className = 'wait-i'; s.setAttribute('aria-hidden', 'true');
      const end = el.lastChild && el.lastChild.nodeType === 3 && !el.lastChild.textContent.trim() ? el.lastElementChild : el.lastChild;
      /* An icon that already stands at the right (an arrow, a chevron) or alone gives its place to the spinner. */
      if (end && end.nodeType === 1 && end.tagName.toLowerCase() === 'svg') end.classList.add('wait-h');
      const bar = el.closest('.tabs,.seg'), count = bar ? el.querySelector(':scope > .n') : null;
      /* On a tab the spinner stands where the count was, with the same width, so the row does not move. */
      if (count) { const w = count.offsetWidth; count.classList.add('wait-h'); s.style.margin = '0 ' + Math.max(0, (w - 12) / 2) + 'px'; }
      el.appendChild(s); el.classList.add('is-wait'); el.setAttribute('aria-busy', 'true');
      /* The marker already stands on the pressed tab: it only grows with it, it never goes back to the old one. */
      if (bar && !count && bar.classList.contains('mo')) { bar.style.setProperty('--tx', el.offsetLeft + 'px'); bar.style.setProperty('--tw', el.offsetWidth + 'px'); }
    }, 100);
    w.kill = setTimeout(() => waitOff(el), 20000);
    return w;
  }
  function waitDone(el) {
    const w = waits.get(el); if (!w) return; w.n--; if (w.n > 0) return;
    /* One press can ask twice in a row (the page, then the window it opens): the spinner stays for both. */
    linger = el; clearTimeout(lingerT);
    lingerT = setTimeout(() => { const x = waits.get(el); if (x && x.n <= 0) waitOff(el); if (linger === el) linger = null; }, 140);
  }
  /* A link that opens a page starts on the press of the mouse or of Enter, before the click itself: all three are noted. */
  function noteHit(e) {
    if (e.type === 'keydown' ? (e.key !== 'Enter' && e.key !== ' ') : e.button) return;
    if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    const el = waitable(e.target);
    if (!el || el.disabled || el.getAttribute('target') === '_blank' || el.closest('[data-no-wait]')) { if (e.type !== 'keydown') hit = null; return; }
    hit = el; hitAt = Date.now();
  }
  ['mousedown', 'click', 'keydown'].forEach(t => document.addEventListener(t, noteHit, true));
  document.addEventListener('livewire:init', () => {
    window.Livewire.hook('commit', ({succeed, fail}) => {
      const el = fresh() || linger; const w = el ? waitOn(el) : null; if (!w) return;
      w.n++; let over = false; const end = () => { if (over) return; over = true; setTimeout(() => waitDone(el), 0); };
      succeed(end); fail(end);
    });
  });
  document.addEventListener('livewire:navigate', () => { const el = fresh() || linger; const w = el ? waitOn(el) : null; if (w) w.n++; });
  document.addEventListener('livewire:navigated', () => { Array.from(waits.keys()).forEach(waitOff); linger = null; hit = null; });

  /* ---------- closing: a drawer or a window slides out, whichever way it was closed ---------- */
  /* Close and Cancel start the motion at once, before the server answers. */
  document.addEventListener('click', e => {
    const b = e.target.closest && e.target.closest('.scrim [wire\\:click="close"],.scrim [wire\\:click="close()"],.scrim [wire\\:click="shut"]');
    const s = b && !b.disabled ? b.closest('.scrim') : null; if (s && !calm() && !s.classList.contains('closing')) { s.classList.add('closing'); s._bye = Date.now(); }
  }, true);
  /* Closed by the server (after a save, or from another part of the page): a copy plays the way out. */
  document.addEventListener('livewire:init', () => {
    window.Livewire.hook('morph.removing', ({el}) => {
      if (!el || !el.classList || calm()) return;
      (el.classList.contains('scrim') ? [el] : Array.from(el.querySelectorAll ? el.querySelectorAll('.scrim') : [])).forEach(sc => {
        /* Already on its way out: a quick answer must not cut the motion short, the copy finishes it from the same point. */
        const gone = sc.classList.contains('closing') ? (sc._bye ? Date.now() - sc._bye : 999) : 0;
        if (gone >= 170 || getComputedStyle(sc).display === 'none' || getComputedStyle(sc).position !== 'fixed') return;
        /* The copy is a picture only: nothing in it is wired to the page. */
        const g = sc.cloneNode(true); [g, ...g.querySelectorAll('*')].forEach(n => Array.from(n.attributes).forEach(at => { if (/^(wire:|x-|@|:|id$|name$|for$)/.test(at.name)) n.removeAttribute(at.name); }));
        g.querySelectorAll('script,template').forEach(n => n.remove()); g.setAttribute('x-ignore', ''); g.setAttribute('aria-hidden', 'true'); g.classList.add('closing');
        if (gone) [g, ...g.querySelectorAll('.drawer,.modal')].forEach(n => { n.style.animationDelay = -gone + 'ms'; });
        document.body.appendChild(g); setTimeout(() => g.remove(), 200);
      });
    });
  });

  /* ---------- feedback: a double click on a page opens the window, with the place that was pointed at ----------
     Buttons, links, fields and rows that open something keep their own click: there the double click does nothing. */
  document.addEventListener('dblclick', e => {
    const host = document.querySelector('.fb-host'); if (!host || host.dataset.on !== '1' || !window.Livewire) return;
    const el = e.target; if (!el || !el.closest || el.closest('input,textarea,select,button,a,label,summary,[contenteditable],[role=button],[role=tab],tr.click,[data-go],[wire\\:click],[onclick],.scrim,.pop,.ask-dock,.toasts,.seg,.tabs,th,#tour')) return;
    const sel = window.getSelection && window.getSelection(); if (sel && sel.removeAllRanges) sel.removeAllRanges();
    const block = el.closest('tr,li,.card,.strip > *,.note,.field,section,header,aside,main') || el;
    const text = s => (s || '').replace(/\s+/g, ' ').trim();
    const head = block.closest('.card') && block.closest('.card').querySelector('.card-t');
    const path = []; for (let n = el; n && n !== document.body && path.length < 4; n = n.parentElement) path.unshift(n.tagName.toLowerCase() + (n.id ? '#' + n.id : (n.classList[0] ? '.' + n.classList[0] : '')));
    window.Livewire.dispatch('feedback-at', {ctx: {
      url: location.pathname + location.search, title: text(document.title), element: text((head ? text(head.textContent) + ': ' : '') + text(block.innerText || el.innerText).slice(0, 220)),
      path: path.join(' > '), x: Math.round(e.clientX), y: Math.round(e.clientY), w: window.innerWidth, h: window.innerHeight, scroll: Math.round((document.getElementById('main') || document.documentElement).scrollTop),
      theme: document.documentElement.dataset.theme || '', agent: navigator.userAgent}});
  });
  document.addEventListener('livewire:navigated', () => requestAnimationFrame(pills));

  /* ---------- content that changes after an answer of the server ---------- */
  document.addEventListener('livewire:init', () => {
    const L = window.Livewire, fresh = new WeakSet(); let count = 0, reset = 0;
    // The marker of the tabs keeps its place while the page is redrawn.
    L.hook('morph.updating', ({el, toEl}) => { if (el.classList && (el.classList.contains('tabs') || el.classList.contains('seg')) && el.classList.contains('mo') && toEl && toEl.classList) { toEl.classList.add('mo'); toEl.style.cssText = el.style.cssText; } });
    L.hook('morphed', () => requestAnimationFrame(pills));
    // New rows and blocks rise in, a few at a time.
    L.hook('morph.added', ({el}) => {
      if (!el || el.nodeType !== 1 || calm()) return;
      const inside = el.parentElement && fresh.has(el.parentElement); fresh.add(el);
      if (inside || !el.matches('tr,li,.card,.note,.field,.empty,.kv,.chip,.stack > *,.grid > *') || el.closest('.ask-box,.pop,.toasts')) return;
      const i = count++; clearTimeout(reset); reset = setTimeout(() => { count = 0; }, 400);
      if (i > 30 || !seen(el)) return;
      el.animate([{opacity: 0, transform: 'translateY(8px)'}, {opacity: 1, transform: 'none'}], {duration: 320, delay: Math.min(i, 10) * 26, easing: EASE, fill: 'backwards'});
    });
    // Cards and windows change their height smoothly when their content changes.
    L.hook('commit', ({component, succeed}) => {
      if (calm() || !component || !component.el) return;
      const before = [...component.el.querySelectorAll('.card,.modal,.note')].filter(seen).slice(0, 16).map(e => [e, e.offsetHeight]);
      if (!before.length) return;
      succeed(() => queueMicrotask(() => requestAnimationFrame(() => before.forEach(([e, h]) => {
        if (!e.isConnected || e._sizing) return; const n = e.offsetHeight;
        if (!h || !n || Math.abs(n - h) < 8 || Math.abs(n - h) > 1200) return;
        const keep = e.style.overflow; e.style.overflow = 'hidden'; e._sizing = true;
        const a = e.animate([{height: h + 'px'}, {height: n + 'px'}], {duration: 300, easing: EASE});
        a.onfinish = a.oncancel = () => { e.style.overflow = keep; e._sizing = false; };
      }))));
    });
  });
})();
