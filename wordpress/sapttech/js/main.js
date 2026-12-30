// Mobile menu
const burger = document.querySelector('.burger');
const menu = document.getElementById('menu');

function setMenu(open) {
  menu.classList.toggle('open', open);
  burger.setAttribute('aria-expanded', open);
  burger.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
}
burger.addEventListener('click', () => setMenu(!menu.classList.contains('open')));
menu.addEventListener('click', (e) => { if (e.target.closest('a')) setMenu(false); });
document.addEventListener('keydown', (e) => {
  if (e.key !== 'Escape') return;
  const openDrop = drops.find(isOpen);
  if (openDrop) { setDrop(null); trigger(openDrop).focus(); }
  else if (menu.classList.contains('open')) { setMenu(false); burger.focus(); }
});

// Menu dropdowns: open on hover with a mouse, on click with touch or keyboard
const drops = [...menu.querySelectorAll('.dd')];
const wide = matchMedia('(min-width:1181px)');
let closeTimer;

function trigger(drop) { return drop.querySelector('.dt'); }
function isOpen(drop) { return trigger(drop).getAttribute('aria-expanded') === 'true'; }
function setDrop(open) {
  clearTimeout(closeTimer);
  drops.forEach((d) => trigger(d).setAttribute('aria-expanded', d === open));
}
drops.forEach((drop) => {
  const byMouse = (e) => e.pointerType === 'mouse' && wide.matches;
  drop.addEventListener('pointerenter', (e) => { if (byMouse(e)) setDrop(drop); });
  drop.addEventListener('pointerleave', (e) => {
    if (byMouse(e)) closeTimer = setTimeout(() => setDrop(null), 250);
  });
  trigger(drop).addEventListener('click', (e) => {
    // Hover has already opened it, so a mouse click should not close it again
    if (byMouse(e) && isOpen(drop)) return;
    setDrop(isOpen(drop) ? null : drop);
  });
  drop.addEventListener('focusout', (e) => {
    if (wide.matches && isOpen(drop) && e.relatedTarget && !drop.contains(e.relatedTarget)) setDrop(null);
  });
});
menu.addEventListener('click', (e) => { if (e.target.closest('a')) setDrop(null); });
document.addEventListener('pointerdown', (e) => { if (!menu.contains(e.target)) setDrop(null); });
wide.addEventListener('change', () => { setDrop(null); setMenu(false); });

// Technology tabs (click, or left and right arrow keys)
const tabs = [...document.querySelectorAll('[role=tab]')];

function selectTab(tab) {
  tabs.forEach((t) => {
    const on = t === tab;
    t.setAttribute('aria-selected', on);
    t.tabIndex = on ? 0 : -1;
    document.getElementById(t.getAttribute('aria-controls')).hidden = !on;
  });
}
tabs.forEach((tab, i) => {
  tab.addEventListener('click', () => selectTab(tab));
  tab.addEventListener('keydown', (e) => {
    const step = { ArrowRight: 1, ArrowLeft: -1 }[e.key];
    if (!step) return;
    const next = tabs[(i + step + tabs.length) % tabs.length];
    selectTab(next);
    next.focus();
  });
});

// Open a tab from the link, for example pricing.html#ppc or index.html#tab-1
function openLinkedTab() {
  const id = location.hash.slice(1);
  const linked = tabs.find((t) => t.id === id || t.id === 'tab-' + id);
  if (linked) selectTab(linked);
}
openLinkedTab();
window.addEventListener('hashchange', openLinkedTab);

// Contact form: sent to WordPress, which saves it under Leads and emails it
const form = document.getElementById('contact-form');
if (form) form.addEventListener('submit', async (e) => {
  e.preventDefault();
  const note = form.querySelector('.note');
  const button = form.querySelector('button');
  const data = new FormData(form);
  data.append('ajax', '1');
  button.disabled = true;
  try {
    const res = await fetch(form.getAttribute('action'), { method: 'POST', body: data });
    const reply = await res.json();
    note.textContent = reply.message;
    if (reply.ok) form.reset();
  } catch (err) {
    note.textContent = 'We could not send this. Please check your connection and try again.';
  }
  note.hidden = false;
  button.disabled = false;
});
