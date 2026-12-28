// "How it works": the companion explains what the island is for and shows every button.
// Plays once for each account (cookie khotwa_world, one year: the marks of the accounts that saw it here). The footer button that replays the welcome tour resets it too.
const COOKIE = 'khotwa_world', safe = location.protocol === 'https:' ? '; Secure' : '';
const marks = () => (document.cookie.split('; ').find(c => c.startsWith(COOKIE + '=')) || '').slice(COOKIE.length + 1).split('.').filter(Boolean);
export const guideSeen = mark => marks().includes(mark);
const touch = () => matchMedia('(pointer:coarse)').matches;

const STEPS = [
  { title: 'This island is yours', text: 'It is here to help you keep going, one small goal at a time. Each goal you finish makes it grow. A hard day never takes anything away.', view: 'home' },
  { at: '[data-panel=goals]', title: 'Everything starts with a goal', text: 'Pick one that suits you or write your own. Mark the days you do it, then press “I did it” when it is finished.', view: 'close' },
  { at: '[data-panel=map]', title: 'Goals open new islands', text: 'A finished goal lays a stone in the water and often brings a gift. With enough stones you reach the next island. There are four to discover.', view: 'far' },
  { at: '.jw-zoom', title: 'Look around', only3d: 1, play: 1, view: 'home', text: () => touch() ? 'Try it now. Slide one finger sideways to pull the sea, and touch the water. The round arrows turn the island, + and − bring you closer or further.' : 'Try it now. Pull the sea with your mouse to reach another island, and touch the water. The round arrows turn the island, + and − bring you closer or further.' },
  { at: '[data-panel=arrange]', title: 'Make it look like you', text: 'Move the objects you received. Change the house, the season, the weather or your companion.', view: 'close' },
  { at: '[data-act=inside]', and: '[data-act=photo]', title: 'Go inside, or take a photo', text: 'Inside, your finished goals wait on a shelf with the words you kept. Photo saves a picture of your island on your device.', view: 'close' },
  { at: '.jw-hardbtn', title: 'For the hard days', text: 'Press this whenever you need to. You can write what happened and find a calm corner, people to talk to or a professional. In an emergency, call 190.', view: 'home', last: 1 },
];

/** o: root, world (or null), companion picture and name, hasGoal(), goals() opens the ideas, done() */
export function guide(o) {
  let box = null, i = 0, L = [], from = null; const { root } = o, $ = s => root.querySelector(s), shown = e => e && !e.hidden && e.getClientRects().length > 0;
  const place = () => {
    if (!box) return; const s = L[i], a = s.at && $(s.at), b = s.and && $(s.and), R = root.getBoundingClientRect(), spot = box.querySelector('.jw-spot'), card = box.querySelector('.jw-guide-card'), w = root.clientWidth, dock = $('#jw-dock').getBoundingClientRect(); let mid = w / 2, foot = dock.top - R.top - 18; spot.hidden = !shown(a);
    if (shown(a)) { const q = [a, b].filter(shown).map(e => e.getBoundingClientRect()), l = Math.min(...q.map(r => r.left)) - R.left - 5, r = Math.max(...q.map(r => r.right)) - R.left + 5, t = Math.min(...q.map(r => r.top)) - R.top - 5, m = Math.max(...q.map(r => r.bottom)) - R.top + 5; Object.assign(spot.style, { left: l + 'px', top: t + 'px', width: r - l + 'px', height: m - t + 'px' }); mid = (l + r) / 2; foot = t - 18; }
    const cw = card.offsetWidth, x = Math.max(10, Math.min(w - cw - 10, mid - cw / 2)); card.style.left = x + 'px'; card.style.top = Math.max(84, foot - card.offsetHeight) + 'px'; card.style.setProperty('--tip', Math.max(26, Math.min(cw - 26, mid - x)) + 'px'); card.classList.toggle('has-tip', !!shown(a));
  };
  const show = n => {
    i = n; const s = L[i], end = i === L.length - 1, q = k => box.querySelector(k); q('h2').textContent = s.title; q('p').textContent = typeof s.text === 'function' ? s.text() : s.text; q('small').textContent = `${i + 1} of ${L.length}`; q('[data-g=back]').hidden = !i; q('[data-g=skip]').hidden = end; q('[data-g=next]').textContent = !end ? 'Next' : o.hasGoal() ? 'Start' : 'Choose my first goal';
    box.classList.toggle('is-play', !!s.play); if (o.world && s.view) o.world.go(s.view, 1300); place(); q('h2').focus({ preventScroll: true });
  };
  const close = then => { if (!box) return; box.remove(); box = null; root.classList.remove('is-guide'); removeEventListener('resize', place); if (o.world && !o.world.inside) o.world.go('home', 1100); if (then) then(); else if (from && document.contains(from)) from.focus({ preventScroll: true }); };
  const key = e => { if (e.key === 'Escape') { e.stopPropagation(); close(o.done); } };
  return {
    get on() { return !!box; }, close,
    open() {
      if (box) return; document.cookie = `${COOKIE}=${[...marks().filter(m => m !== root.dataset.guide), root.dataset.guide].slice(-20).join('.')}; Max-Age=31536000; Path=/; SameSite=Lax${safe}`; from = document.activeElement; root.classList.add('is-guide'); root.scrollIntoView({ block: 'start' }); L = STEPS.filter(s => (!s.only3d || o.world) && (!s.at || shown($(s.at))));
      box = document.createElement('div'); box.className = 'jw-guide'; box.innerHTML = `<div class="jw-shade"></div><div class="jw-spot" hidden></div><div class="jw-guide-card" role="dialog" aria-label="How it works"><img alt="" src="${o.picture()}" width="220" height="220"><h2 tabindex="-1"></h2><p></p><div class="jw-guide-row"><small></small><button type="button" class="or-link" data-g="skip">Skip</button><button type="button" class="mn-btn-soft" data-g="back">Back</button><button type="button" class="btn btn-primary" data-g="next"></button></div></div>`;
      box.addEventListener('click', e => { e.stopPropagation(); const g = e.target.closest('[data-g]')?.dataset.g; if (g === 'skip') close(o.done); else if (g === 'back') show(i - 1); else if (g === 'next') i < L.length - 1 ? show(i + 1) : close(o.hasGoal() ? o.done : o.goals); }); box.addEventListener('keydown', key);
      root.append(box); addEventListener('resize', place); show(0);
    },
  };
}
