// One section, one screen. A section that is taller than the screen keeps its heading and
// shows the rest as slides. Nothing is removed: without JavaScript the page simply scrolls.
(() => {
  const GRID = '.sc,.evi,.two,.sv,.ind,.rg,.bg,.st6,.tk,.rw,.nums,.tm,.pr,.apps,.lgr,.lg,.tg,.pl,.ls,.ck,.rd,.stk,.gb,.sh,.duo,.g2,ul,ol,.how,.pn,.tb,.nt,.hd,.two2,.pp';
  const WHOLE = 'figure,details,blockquote,table,form,.tw,.gl,.feat,.more,.pj,.nvs,.cp,.lead,img,p,h1,h2,h3';
  const HEAD = '.sh,.hd,.tabs,h2,.ey';
  const TAIL = '.ct,.navigation,.nav-links,.bs2,.fine';
  const probe = document.createElement('div');
  probe.style.cssText = 'position:absolute;top:0;width:0;height:100vh;height:100svh;visibility:hidden;pointer-events:none';
  document.body.append(probe);

  let undo = [];
  let shrunk = 0;
  let last = '';
  const high = (el) => el.getBoundingClientRect().height;
  const set = (el, prop, value) => {
    const old = el.style[prop];
    el.style[prop] = value;
    undo.push(() => { el.style[prop] = old; });
  };
  const shell = (el) => { const c = el.cloneNode(false); c.removeAttribute('id'); return c; };

  /** Makes the pictures in a box smaller so that the box loses `over` pixels. */
  function shrink(box, over, least = 110) {
    const g = box.matches('.gl') ? box : box.querySelector('.gl');
    if (g) {
      const rows = getComputedStyle(g).gridTemplateRows.split(' ').length;
      const now = parseFloat(getComputedStyle(g).gridAutoRows) || 200;
      const size = Math.floor(now - over / rows - 1);
      if (size >= 70) set(g, 'gridAutoRows', size + 'px');
      return;
    }
    const pics = (box.matches('img') ? [box] : [...box.querySelectorAll('img')]).filter((i) => high(i) > 120);
    pics.forEach((i) => {
      const size = Math.floor(high(i) - over - 1);
      if (size < least) return;
      shrunk += Math.round(over);
      set(i, 'height', size + 'px');
      if (!i.closest('.pj,.feat,.lead,.bg,.bl1')) set(i, 'objectFit', 'contain');
      else set(i, 'objectFit', 'cover');
    });
  }

  function slides(nodes, room) {
    const box = document.createElement('div');
    box.className = 'sld';
    box.innerHTML = '<div class="trk" tabindex="0" role="group" aria-label="Slides"></div><div class="nvs"><button type="button" aria-label="Previous slide"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg></button><span></span><button type="button" aria-label="Next slide"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg></button></div>';
    const first = nodes[0];
    const parent = first.parentNode;
    const after = nodes[nodes.length - 1].nextSibling;
    parent.insertBefore(box, first);
    const track = box.firstChild;
    nodes.forEach((n) => n.remove());
    undo.push(() => { nodes.forEach((n) => parent.insertBefore(n, after)); box.remove(); });
    let limit = Math.max(room(), 160);

    let page;
    const fresh = () => { page = document.createElement('div'); page.className = 'pn'; track.append(page); };
    const over = () => high(page) - limit;

    // chain: the boxes around the current item, rebuilt on every slide
    function open(chain) {
      let at = page;
      return chain.map((c) => { const s = shell(c); at.append(s); at = s; return s; });
    }
    function place(node, chain, live) {
      let host = live.length ? live[live.length - 1] : page;
      host.append(node);
      if (over() <= 0.5) return live;
      const parts = node.matches(GRID) && !node.matches(WHOLE) ? [...node.children] : [];
      // nothing else on this slide, or only the heading that belongs to the item
      const alone = () => {
        const walk = document.createTreeWalker(page, NodeFilter.SHOW_TEXT);
        while (walk.nextNode()) {
          const t = walk.currentNode;
          if (t.data.trim() && !node.contains(t) && !t.parentElement.closest('h1,h2,h3,h4')) return false;
        }
        return [...page.querySelectorAll('img')].every((i) => node.contains(i));
      };
      const flat = parts.length > 1 || (parts.length === 1 && parts[0].matches(GRID) && !parts[0].matches(WHOLE));
      if (!alone() && node.matches('.evi,figure,.dbl') && high(node) - over() > 200) {
        // a picture that nearly fits is made smaller instead of leaving half a slide empty
        const mark = undo.length;
        shrink(node, over(), 240);
        if (over() <= 0.5) return live;
        while (undo.length > mark) undo.pop()();
      }
      if (flat) return split(node, parts, chain, live);
      if (!alone()) {
        node.remove();
        // a heading at the end of the slide moves on with the item it belongs to
        const last = host.lastElementChild;
        const title = last && last.matches('h2,h3') ? last : null;
        if (title) title.remove();
        live.slice().reverse().forEach((s) => { if (!s.childNodes.length) s.remove(); });
        fresh();
        live = open(chain);
        if (title) (live.length ? live[live.length - 1] : page).append(title);
        return place(node, chain, live);
      }
      const art = node.querySelector('.il');
      if (art) set(art, 'display', 'none');
      shrink(node, over());
      if (over() > 0.5) {
        const kids = [...node.children];
        const deep = kids.length > 1 || (kids.length === 1 && kids[0].children.length && !kids[0].matches(WHOLE));
        if (deep && !node.matches('details,blockquote,table,form,.pj,.feat,.more,p')) return split(node, kids, chain, live);
        page.classList.add('dense');
        if (over() <= 0.5) { fresh(); return open(chain); }
        page.classList.add('scr');
        page.style.maxHeight = limit + 'px';
        fresh();
        return open(chain);
      }
      return live;
    }
    function split(node, parts, chain, live) {
      node.remove();
      undo.push(() => parts.forEach((x) => node.append(x)));
      const c = [...chain, node];
      const host = live.length ? live[live.length - 1] : page;
      const s = shell(node);
      if (node.matches('.evi') && parts.length > 1) s.classList.add('many'); // keeps its columns
      host.append(s);
      let l = [...live, s];
      parts.forEach((x) => { l = place(x, c, l); });
      return l.slice(0, chain.length);
    }
    const base = undo.length;
    const pack = (size) => {
      while (undo.length > base) undo.pop()();
      track.replaceChildren();
      limit = size;
      shrunk = 0;
      fresh();
      nodes.forEach((n) => place(n, [], []));
      const full = [...track.children].filter((p) => p.textContent.trim() || p.querySelector('img'));
      return [full.length, track.querySelectorAll(':scope > .scr, :scope > .dense').length, shrunk];
    };
    // the lowest slides that still give the same number of slides: no empty last slide
    const most = limit;
    const want = pack(most);
    if (want[0] > 1) {
      let good = most;
      for (const part of [0.88, 0.76, 0.64, 0.52]) {
        const got = pack(most * part);
        if (got.some((v, i) => v > want[i])) break;
        good = most * part;
      }
      pack(good);
      limit = most;
    }
    [...track.children].forEach((p) => { if (!p.textContent.trim() && !p.querySelector('img')) p.remove();
      else p.querySelectorAll('*').forEach((e) => { if (!e.childNodes.length && e.matches(GRID) && e.matches('ul,ol,.stk,.rd,.sc,.evi,.two,.rw,.sh')) e.remove(); }); });

    if (innerWidth > 1000) pair(track, limit);

    // arrows and counter
    const [prev, next] = box.querySelectorAll('.nvs button');
    const count = box.querySelector('.nvs span');
    const total = track.children.length;
    if (total < 2) { box.querySelector('.nvs').remove(); track.removeAttribute('tabindex'); return; }
    const step = () => track.children[1].offsetLeft - track.children[0].offsetLeft;
    const at = () => Math.max(0, Math.min(total - 1, Math.round(track.scrollLeft / (step() || 1))));
    const show = () => { const i = at(); count.textContent = `${i + 1} / ${total}`; prev.disabled = i === 0; next.disabled = i === total - 1; };
    const calm = matchMedia('(prefers-reduced-motion:reduce)');
    const go = (d) => track.scrollTo({ left: (at() + d) * step(), behavior: calm.matches ? 'auto' : 'smooth' });
    prev.addEventListener('click', () => go(-1));
    next.addEventListener('click', () => go(1));
    track.addEventListener('keydown', (e) => {
      if (e.target !== track) return;
      if (e.key === 'ArrowRight') { e.preventDefault(); go(1); }
      if (e.key === 'ArrowLeft') { e.preventDefault(); go(-1); }
    });
    track.addEventListener('scroll', show, { passive: true });
    show();
    if (innerWidth <= 700) {
      // on phones the box is as high as the slide in view
      const grow = () => { track.style.height = high(track.children[at()]) + 'px'; };
      const watch = new ResizeObserver(grow);
      [...track.children].forEach((p) => watch.observe(p));
      let rest;
      track.addEventListener('scroll', () => { clearTimeout(rest); rest = setTimeout(grow, 90); }, { passive: true });
      undo.push(() => watch.disconnect());
      grow();
    }
  }

  /** On wide screens two slides with little on them (a card, a picture) go side by side on one. */
  function pair(track, limit) {
    const small = (p) => p && !p.matches('.scr') && p.children.length === 1 && p.firstChild.matches('.sc,.evi,.rd') && p.firstChild.children.length < 3 && !p.querySelector('.sc>:nth-child(2),.evi>:nth-child(2)');
    for (let a = track.firstChild; a; a = a.nextSibling) {
      const b = a.nextSibling;
      if (!small(a) || !small(b)) continue;
      const other = b.firstChild;
      a.append(other);
      a.classList.add('dbl');
      if (high(a) > limit + 0.5) { b.append(other); a.classList.remove('dbl'); } else b.remove();
    }
  }

  /** On wide screens a lone card and the picture next to it share a row. */
  function couple(section) {
    const lone = (e) => e && e.matches('.sc,.evi') && e.children.length === 1;
    section.querySelectorAll('.stk').forEach((stack) => {
      for (let a = stack.firstElementChild; a; a = a.nextElementSibling) {
        const b = a.nextElementSibling;
        if (!lone(a) || !lone(b) || a.matches('.evi') === b.matches('.evi')) continue;
        const row = document.createElement('div');
        row.className = 'dbl';
        a.before(row);
        const [x, y] = [a, b];
        row.append(x, y);
        undo.push(() => row.replaceWith(x, y));
        a = row;
      }
    });
  }

  /** Finds the part of a section that should slide. `room` is measured with that part taken out. */
  function cut(root, wrap, space) {
    const kids = [...root.children].filter((k) => high(k) > 0 || k.hidden);
    const roomFor = () => space - high(wrap);
    if (!kids.length) return;
    const panels = kids.filter((k) => k.matches('[role=tabpanel]'));
    if (panels.length) {
      const seen = panels.map((p) => p.hidden);
      panels.forEach((p) => { p.hidden = true; });
      panels.forEach((p) => {
        p.hidden = false;
        if (high(wrap) > space) { if (p.children.length === 1) cut(p, wrap, space); else slides([...p.children], roomFor); }
        p.hidden = true;
      });
      panels.forEach((p, i) => { p.hidden = seen[i]; });
      return;
    }
    if (kids.length === 1) {
      const k = kids[0];
      if (k.matches(WHOLE) || !k.children.length) { shrink(k, high(wrap) - space); return; }
      if (k.matches(GRID) && !k.matches('.duo,.g2,.stk,.tb,.nt,.hd,.gb,.pp')) { slides([k], roomFor); return; }
      cut(k, wrap, space);
      return;
    }
    const style = getComputedStyle(root);
    const across = style.display === 'grid' && style.gridTemplateColumns.split(' ').length > 1;
    if (across && !root.matches('.stk')) {
      const tall = kids.slice().sort((a, b) => high(b) - high(a))[0];
      const rest = kids.filter((k) => k !== tall);
      if (!tall.children.length) { shrink(tall, high(wrap) - space); return; }
      slides([...tall.children], () => {
        const old = rest.map((r) => r.style.display);
        rest.forEach((r) => { r.style.display = 'none'; });
        const r = roomFor();
        rest.forEach((x, i) => { x.style.display = old[i]; });
        return r;
      });
      return;
    }
    let from = 0;
    let to = kids.length;
    while (from < kids.length - 1 && kids[from].matches(HEAD)) from += 1;
    while (to > from + 1 && kids[to - 1].matches(TAIL)) to -= 1;
    const tabbed = kids.find((k) => k.querySelector(':scope > [role=tabpanel]'));
    if (tabbed) { cut(tabbed, wrap, space); return; }
    const fixed = high(wrap) - kids.slice(from, to).reduce((s, k) => s + high(k), 0);
    if (from === 0 && (root.matches('.stk') ? kids.length === 2 && high(kids[0]) < space * 0.3 : high(kids[0]) < space * 0.42)) from = 1;
    if (fixed > space * 0.55) { from = 0; to = kids.length; }
    const flow = kids.slice(from, to);
    slides(flow, roomFor);
  }

  function fit() {
    const screen = high(probe);
    const now = innerWidth + 'x' + Math.round(screen);
    if (now === last) return;
    last = now;
    undo.reverse().forEach((f) => f());
    undo = [];
    document.querySelectorAll('.one').forEach((s) => s.classList.remove('one'));
    if (screen < 560) return; // phones on their side: normal scrolling
    const bar = high(document.querySelector('.bar'));
    document.querySelectorAll('main > section, main > .pg').forEach((s) => {
      const wrap = s.querySelector(':scope > .w');
      if (!wrap || s.querySelector('.prose, .lgl')) return;
      s.classList.add('one');
      if (innerWidth > 1000) couple(s);
      const style = getComputedStyle(s);
      const space = screen - (s.matches('.pg') ? 0 : bar) - parseFloat(style.paddingTop) - parseFloat(style.paddingBottom);
      if (high(wrap) > space + 1) {
        if (s.matches('.pg')) {
          const v = s.querySelector('.vz');
          if (v && innerWidth <= 1000) {
            const size = Math.floor(high(v) - (high(wrap) - space));
            if (size >= 130) set(v, 'height', size + 'px'); else if (!v.matches('.photo')) set(v, 'display', 'none'); else set(v, 'height', '130px');
            if (v.scrollHeight > v.clientHeight + 1 && v.querySelector('.big3')) set(v, 'height', 'auto');
          }
        }
        // price plans stay side by side: their lists start closed and open on click
        if (high(wrap) > space + 1) s.querySelectorAll('.pr details[open]').forEach((d) => {
          d.open = false;
          undo.push(() => { d.open = true; });
        });
        // drawings give way first
        const art = [...s.querySelectorAll('.sv .il')];
        if (art.length && innerWidth > 1000) {
          const size = Math.floor(high(art[0]) - (high(wrap) - space) - 1);
          art.forEach((d) => { if (size >= 64) set(d, 'height', size + 'px'); else set(d, 'display', 'none'); });
        }
        if (high(wrap) > space + 1 && !s.querySelector('form.form')) cut(wrap, wrap, space);
        if (high(wrap) > space + 1 && !s.matches('.pg')) { set(s, 'paddingTop', '8px'); set(s, 'paddingBottom', '8px'); }
      }
    });
  }

  function toLink() {
    const el = location.hash.length > 1 && document.getElementById(decodeURIComponent(location.hash.slice(1)));
    if (el) el.scrollIntoView({ behavior: 'instant', block: 'start' });
  }
  fit();
  toLink();
  if (document.fonts) document.fonts.ready.then(() => { last = ''; fit(); toLink(); });
  // load the pictures further down early, so that no empty boxes show while scrolling
  addEventListener('load', () => document.querySelectorAll('img[loading=lazy]').forEach((i) => { i.loading = 'eager'; }));
  let timer;
  addEventListener('resize', () => { clearTimeout(timer); timer = setTimeout(fit, 150); });
  addEventListener('beforeprint', () => { undo.reverse().forEach((f) => f()); undo = []; last = ''; });
  addEventListener('afterprint', fit);
})();
