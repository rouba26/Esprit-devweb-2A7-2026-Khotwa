// The stage: puts the creature in its window and plays its moods, gestures and small acts.
import * as T from 'three';
import { Creature, clamp, lerp, smooth } from './creature.js';
import { Place } from './place.js';
const PI = Math.PI, ease = t => t < .5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2;
// one resting state, and what each mood changes in it
const CALM = { glow: .85, ember: .3, shift: .1, open: 1, lid: .04, lidTilt: 0, shut: 1, eye: 1, browY: 0, browTilt: 0, brow: 0, smile: .022, mouthW: .05, mouthO: 0, mouthY: .452, blush: .45, squash: 1, puff: 1, lift: 0, hop: 0, lean: 0, nod: 0, turn: 0, tip: 0, sway: .6, beat: 1.1, pulse: 1.5, hug: 0, arms: 0, wave: 0, step: 0, droop: 0, x: 0, company: .3, near: 0, windows: .42, rain: 0, rise: .5, shake: 0 };
export const MOODS = {
  0: { windows: .35, smile: .02 },
  1: { glow: .46, ember: 1, shift: .5, open: .8, lid: .27, lidTilt: -.36, brow: .75, browTilt: -.5, browY: .004, smile: 0, mouthW: .032, blush: .38, squash: .885, nod: .05, sway: .3, beat: .6, pulse: 1.0, hug: 1, droop: 1, company: 1, near: 9, windows: 1, rise: .22, tip: .1 },
  2: { glow: .62, ember: .9, shift: .36, open: .9, lid: .15, lidTilt: -.3, brow: .7, browTilt: -.42, browY: .008, smile: .004, mouthW: .038, squash: .95, sway: .4, beat: .75, pulse: 1.2, hug: .55, droop: .6, company: .7, near: 4, windows: .8, rain: 1, rise: .3 },
  3: { glow: .85, shift: .08, smile: .02, sway: .6, near: 1, windows: .5 },
  4: { glow: 1.08, ember: 0, shift: .16, smile: .034, mouthW: .064, blush: .6, squash: 1.02, sway: 1, beat: 1.6, pulse: 1.8, arms: .12, near: 1, windows: .42, rise: .9, eye: 1.04 },
  5: { glow: 1.32, ember: 0, shift: .26, smile: .04, mouthW: .072, mouthO: .62, mouthY: .462, blush: .8, squash: 1.04, sway: 1.5, beat: 2.5, pulse: 2.2, arms: .5, step: .6, near: 2, windows: .4, rise: 1.7, eye: 1.1 } };
// the word chosen after the mood: it only colours the way the companion stays with you
export const FEELS = {
  anxious: { pulse: 3.4, open: 1.02, lid: 0, brow: .8, browTilt: -.5, mouthW: .026, smile: .001, shake: .5, hug: .9 }, sad: { lid: .28, lidTilt: -.4, brow: .8, browTilt: -.6, rain: 1, droop: 1, smile: -.008, tip: .12 },
  angry: { ember: 1, shift: .62, glow: 1.0, brow: .8, browTilt: .26, browY: -.008, smile: -.003, mouthW: .036, pulse: 2.6, lid: .1, lidTilt: .12, squash: .96, blush: .75, hug: 0 }, lonely: { x: 0, near: 9, company: 1, open: 1.06, lid: 0, eye: 1.13, brow: .6, browTilt: -.4, smile: .012, windows: 1 },
  tired: { open: .5, lid: .46, lidTilt: -.1, pulse: .8, beat: .5, sway: .3, squash: .92, brow: 0, droop: .7, glow: .55, smile: .01 }, craving: { open: 1.02, lid: 0, brow: .45, browTilt: -.16, smile: .016, mouthW: .042, hug: 0, arms: .1, glow: .95, near: 5, shake: 0 },
  calm: { open: .6, lid: .3, sway: .5, beat: .8, pulse: 1.1, smile: .03, mouthO: 0, arms: 0, step: 0 }, hopeful: { lookUp: .7, open: 1.05, eye: 1.1, smile: .034, rise: 1.3, windows: .8 }, proud: { squash: 1.07, puff: 1.03, arms: -.1, lid: .12, smile: .036, mouthO: 0, blush: .7, step: 0 }, grateful: { open: .05, shut: 1, hug: .9, smile: .034, blush: .9, mouthO: 0, step: 0, arms: 0, near: 3 } };
const NUM = Object.keys(CALM);

export class Stage {
  constructor(canvas, o = {}) {
    this.cv = canvas; this.o = o; this.m = o.still ? 0 : 1; this.low = !!o.low; const r = this.r = new T.WebGLRenderer({ canvas, antialias: true, powerPreference: 'low-power', preserveDrawingBuffer: !!o.keep, alpha: !!o.clear });
    r.toneMapping = T.NeutralToneMapping; r.toneMappingExposure = 1.08; this.dpr = Math.min(o.dpr || window.devicePixelRatio || 1, this.low ? 1.5 : 1.75);
    this.scene = new T.Scene(); if (!o.clear) this.scene.background = new T.Color('#0C1530'); this.cam = new T.PerspectiveCamera(30, 1, .1, 80); this.place = new Place({ low: this.low }); this.scene.add(this.place.group); this.pet = new Creature({ low: this.low }); this.pet.root.position.set(0, .012, .25); this.scene.add(this.pet.root);
    this.s = { ...CALM }; this.goal = { ...CALM }; this.t = 0; this.acts = []; this.gaze = [0, 0]; this.ptr = [0, 0]; this.next = { blink: 1.5, look: 2, act: 7 }; this.wink = 1; this.col = new T.Color(); this.last = 0; this.quiet = 0; this.side = 1; this.shade = 0; this.costs = []; this.setMood(0); this._loop = this.loop.bind(this);
  }
  setMood(m, feel) { this.mood = m; this.feel = feel || null; const d = MOODS[m] || {}, f = FEELS[feel] || {}; this.goal = { ...CALM, ...d, ...f }; if (m <= 2 && feel === 'angry') this.goal.glow = .9; this.quiet = 0; if (this.o.still) this.jump(); this.wake(); }
  jump() { for (const k of NUM) this.s[k] = this.goal[k]; }
  look(c, f, w) { this.pet.look(c, f, w); this.wake(); }
  sky(n) { this.place.setSky(n); this.wake(); }
  size(w, h, at = .5, up = .5) {   // at, up: where the companion stands in the picture (0 to 1)
    this.w = w; this.h = h; this.r.setPixelRatio(this.dpr); this.r.setSize(w, h, false); const a = w / h, c = this.cam; c.aspect = a; const tall = a < 1.1, d = tall ? 7.5 + Math.max(0, .8 - a) * 7.5 : Math.max(8.1, Math.min(10.5, 13.8 / a)); c.position.set(0, 1.62, d); c.lookAt(0, tall ? 1.28 : 1.42, 0); c.setViewOffset(w, h, Math.round((.5 - at) * w), Math.round((.5 - up) * h), w, h); c.updateProjectionMatrix(); c.updateMatrixWorld(); this.wake(); if (this.p) this.r.render(this.scene, this.cam);
  }
  where(v) { const p = v.clone().project(this.cam); return [(p.x + 1) / 2 * this.w, (1 - p.y) / 2 * this.h]; }
  bodySpot() { const a = this.where(new T.Vector3(-.64, 1.76, .25)), b = this.where(new T.Vector3(.64, 0, .25)); return { x: a[0], y: a[1], w: b[0] - a[0], h: b[1] - a[1] }; }
  point(x, y) { this.ptr = [clamp(x, -1, 1), clamp(y, -1, 1)]; this.seen = this.t; this.quiet = 0; }
  // ---- gestures: f(progress 0..1, state)
  act(name, sec, f, end) { if (!this.m) { end && end(); return; } this.acts = this.acts.filter(a => a.name !== name); this.acts.push({ name, sec, f, end, t: 0 }); this.quiet = 0; this.wake(); }
  busy(n) { return this.acts.some(a => n ? a.name === n : true); }
  arrive(done) { this.act('arrive', 3.6, (k, s) => { const p = ease(clamp(k / .62)), up = 1 - p; s.x += up * up * 1.9; s.hop += up * 2.1 + Math.sin(k * 9) * .16 * up; s.puff *= lerp(.12, 1, smooth(.3, .74, k)); s.lean += -.5 * up; const b = clamp((k - .62) / .2); if (b > 0 && b < 1) s.squash *= 1 - Math.sin(b * PI) * .2; s.open = k < .8 ? .05 : s.open; s.shut = -1; if (k > .84) { const q = (k - .84) / .16; s.lookX = Math.sin(q * PI * 2) * .7; } }, done); }
  stroke() { const low = this.mood && this.mood <= 2, n = this.pats = (this.pats || 0) + 1; this.act('stroke', low ? 2.6 : 1.7, (k, s) => { const w = Math.sin(clamp(k * 1.15) * PI); s.open = lerp(s.open, .02, smooth(0, .35, w)); s.shut = 1; s.smile = lerp(s.smile, .036, w); s.mouthO *= 1 - w; s.blush = lerp(s.blush, 1, w); s.brow *= 1 - w; s.glow += .26 * w; s.lean += Math.sin(k * PI * (low ? 2 : 5)) * (low ? .07 : .06) * w; s.squash *= 1 - .05 * w; if (!low) { s.hop += Math.abs(Math.sin(k * PI * 2)) * .08 * w; s.arms += .4 * w; } s.rise += 2 * w; }); return n; }
  hello() { this.act('wave', 2.2, (k, s) => { const w = Math.sin(k * PI); s.wave = smooth(0, .5, w); s.lean += -.07 * w; s.smile = Math.max(s.smile, .03 * w); }); }
  hop(n = 1) { this.act('hop', .62 * n, (k, s) => { const q = (k * n) % 1, j = Math.sin(clamp((q - .18) / .64) * PI); s.hop += j * .26; s.squash *= 1 + j * .07 - (q < .18 ? Math.sin(q / .18 * PI) * .12 : q > .82 ? Math.sin((q - .82) / .18 * PI) * .12 : 0); s.arms += j * .7; }); }
  dance(done) { this.act('dance', 8, (k, s) => { const w = smooth(0, .06, k) * smooth(1, .94, k), b = k * 8 * 2.15 * PI; s.lean += Math.sin(b) * .17 * w; s.x += Math.sin(b * .5) * .22 * w; s.hop += Math.abs(Math.sin(b)) * .1 * w; s.arms += (.55 + .5 * Math.sin(b * 2)) * w; s.turn += Math.sin(b * .5) * .5 * w + (k > .46 && k < .6 ? ease((k - .46) / .14) * PI * 2 : 0); s.step = w; s.tip += Math.sin(b) * .3 * w; if (Math.sin(b * .5) > .2) { s.open = lerp(s.open, .02, w); s.shut = 1; } s.mouthO = Math.max(s.mouthO, .5 * w); s.mouthW = lerp(s.mouthW, .066, w); s.brow *= 1 - w; s.glow += .2 * w; s.rise += 1.4 * w; }, done); if (!this.m) this.glad(); }
  glad() { const g = this.goal; this.goal = { ...g, smile: .038, open: .03, shut: 1, mouthO: 0 }; this.jump(); this.wake(); }
  nod() { this.act('nod', 1.3, (k, s) => { s.nod += Math.sin(k * PI * 4) * .09 * (1 - k); s.smile = Math.max(s.smile, .022); }); }
  stay(on) { this.near = on; this.wake(); }
  sleep(on) { this.dream = on; if (!on) this.stretch(); this.wake(); }
  breathe(p) { this.br = p ? { ...p, at: this.t, from: this.brv || 0 } : null; this.wake(); }   // {to, sec}: grows to 1 or lets go to 0
  /** a grain of light goes from the page (x, y in pixels) into its hands, then out to the sky */
  give(x, y, done, keep = true) {
    const sp = this.place.spark, ray = new T.Vector3(x / this.w * 2 - 1, 1 - y / this.h * 2, .5).unproject(this.cam).sub(this.cam.position).normalize(), a = this.cam.position.clone().addScaledVector(ray, 5.2), hand = new T.Vector3(0, .5, .86), n = this.place.kept.length, out = new T.Vector3(-1.1 + (n * .83 % 2.2), 2.1 + (n * .47 % 1), -5);
    const star = () => { const q = sp.clone(); q.material = sp.material.clone(); q.material.opacity = .85; q.material.depthTest = true; q.position.copy(out); q.scale.setScalar(.42); this.place.group.add(q); this.place.kept.push(q); if (this.place.kept.length > 12) this.place.group.remove(this.place.kept.shift()); this.wake(); };
    if (!this.m) { if (keep) star(); done && done(); return; }
    this.act('give', keep ? 7 : 3.4, (k, s) => { const T1 = keep ? .3 : .6, u = clamp(k / T1); if (k < (keep ? .62 : 1)) { sp.position.lerpVectors(a, hand, ease(u)); sp.position.y += Math.sin(u * PI) * .3; sp.material.opacity = smooth(0, .1, k) * (keep ? 1 : smooth(1, .8, k)); sp.scale.setScalar(.5 + .06 * Math.sin(this.t * 6)); s.hug = Math.max(s.hug, smooth(T1 * .5, T1, k)); s.lookY = lerp(s.lookY, -.8, smooth(T1 * .6, T1, k)); if (u >= 1) { s.open = .03; s.shut = -1; s.nod += .06; s.glow += .15 * smooth(T1, T1 + .15, k); } } else { const q = ease(clamp((k - .62) / .34)); sp.position.lerpVectors(hand, out, q); sp.position.y += Math.sin(q * PI) * .7; sp.scale.setScalar(lerp(.5, .42, q)); s.hug *= 1 - q; s.arms += .5 * Math.sin(q * PI); s.lookY = .9; s.lookX = out.x * .4; s.open = 1; s.brow = 0; s.smile = Math.max(s.smile, .02); } }, () => { sp.material.opacity = 0; if (keep) star(); done && done(); });
  }
  light(n) { this.extra = n; this.wake(); }   // small lights called by the "five things"
  // ---- time
  wake() { if (this.o.manual) return; if (!this.raf && this.on) { this.last = 0; this.raf = requestAnimationFrame(this._loop); } this.idle = 0; }
  run(on) { this.on = on; if (!on && this.raf) { cancelAnimationFrame(this.raf); this.raf = 0; } if (on) this.wake(); }
  loop(now) {
    this.raf = 0; if (!this.on) return; const real = this.last ? (now - this.last) / 1000 : .016; this.last = now; this.frame(Math.min(real, .05));
    // keeps the pictures flowing on a weak chip: a little less resolution, never back and forth
    if (this.m && real < .3) { this.costs.push(real); if (this.costs.length >= 50) { const s = this.costs.sort((a, b) => a - b)[25]; this.costs = []; const floor = Math.min(1, devicePixelRatio || 1); if (s > .027 && this.dpr > floor) { this.dpr = Math.max(floor, this.dpr * .84); this.size2 && this.size2(); } } }
    if (this.m || (this.idle = (this.idle || 0) + 1) < 4) this.raf = requestAnimationFrame(this._loop);
  }
  frame(dt) {
    const s = this.s, g = this.goal; this.t += dt; const t = this.t, q = 1 - Math.exp(-dt * 2.6); if (!this.m) this.jump(); else { for (const k of NUM) s[k] = lerp(s[k], g[k], k === 'glow' || k === 'rain' || k === 'windows' ? 1 - Math.exp(-dt * 1.5) : q); }
    // eyes: follow the visitor, wander, blink
    const n = this.next, idle = t - (this.seen || -99) > 3.5; if (t > n.look) { n.look = t + 1.6 + Math.random() * 3; this.wander = Math.random() > .45 ? [0, 0] : [(Math.random() - .5) * 1.5, (Math.random() - .35) * .9]; } const w = this.wander || [0, 0], to = !this.m ? [this.side * .25, 0] : idle ? w : this.ptr, e = 1 - Math.exp(-dt * 7); this.gaze[0] = lerp(this.gaze[0], to[0], e); this.gaze[1] = lerp(this.gaze[1], to[1] + (g.lookUp || 0), e);
    if (t > n.blink) { this.bl = .17; n.blink = t + 2 + Math.random() * 4; if (Math.random() < .16) n.blink = t + .28; } if (this.bl > 0) { this.bl -= dt; this.wink = Math.abs(1 - 2 * clamp(this.bl / .17)); } else this.wink = 1;
    if (this.m && t > n.act && !this.busy() && !this.br && !this.dream && !this.near) { n.act = t + 7 + Math.random() * 7; const m = this.mood; if (m >= 4) Math.random() > .4 ? this.hop(m === 5 ? 3 : 1) : this.hello(); else if (m === 3 || !m) Math.random() > .5 ? this.hello() : this.stretch(); else this.sigh(); }
    const p = { ...s, lookX: this.gaze[0], lookY: this.gaze[1], wink: this.m ? this.wink : 1 }; if (p.shake) p.lean += Math.sin(t * 31) * .006 * p.shake * this.m;
    this.nearK = lerp(this.nearK || 0, this.near ? 1 : 0, this.m ? 1 - Math.exp(-dt * 1.3) : 1); if (this.nearK > .01) { const k = this.nearK; p.lean += -.07 * k; p.open = lerp(p.open, .42 + .25 * Math.sin(t * .35), k); p.lid = lerp(p.lid, .3, k); p.smile = lerp(p.smile, .022, k); p.brow *= 1 - k; p.mouthO *= 1 - k; p.arms *= 1 - k; p.step *= 1 - k; p.near = Math.max(p.near, 6 * k); p.pulse = lerp(p.pulse, 1, k); }
    this.dreamK = lerp(this.dreamK || 0, this.dream ? 1 : 0, this.m ? 1 - Math.exp(-dt * .9) : 1); if (this.dreamK > .01) { const k = this.dreamK; p.open = lerp(p.open, .02, k); p.shut = lerp(p.shut, -1, k); p.glow = lerp(p.glow, .5, k); p.squash *= 1 - .07 * k + .02 * k * Math.sin(t * 1.1); p.lean += .1 * k; p.nod += .07 * k; p.brow *= 1 - k; p.mouthO *= 1 - k; p.smile = lerp(p.smile, .014, k); p.arms *= 1 - k; p.step *= 1 - k; p.sway *= 1 - .8 * k; }
    if (this.extra) p.near = Math.max(p.near, this.extra);
    for (const a of [...this.acts]) { a.t += dt; const k = Math.min(1, a.t / a.sec); a.f(k, p); if (k >= 1) { this.acts.splice(this.acts.indexOf(a), 1); a.end && a.end(); } }
    if (this.br) { const b = this.br; this.brv = lerp(b.from, b.to, smooth(0, 1, (t - b.at) / b.sec)); } else this.brv = lerp(this.brv || 0, 0, 1 - Math.exp(-dt * 2)); const b = this.brv; if (b > .002 || this.br) { const k = this.brk = lerp(this.brk || 0, this.br ? 1 : 0, 1 - Math.exp(-dt * 3)); p.puff *= 1 + .2 * b; p.squash *= 1 + .05 * b; p.glow = lerp(p.glow, .42 + 1.0 * b, k); p.open = lerp(p.open, .03, k); p.shut = lerp(p.shut, -1, k); p.hug *= 1 - k; p.arms = lerp(p.arms, .5 * b, k); p.brow *= 1 - k; p.smile = lerp(p.smile, .016, k); p.mouthO = 0; p.pulse = .01; p.sway *= 1 - k; p.lift += .03 * b; p.step = 0; } else this.brk = 0;
    p.rise = clamp(p.rise, 0, 3); this.pet.root.position.x = p.x; this.pet.root.position.z = .25 + this.nearK * .42; this.pet.root.scale.setScalar(1.24 + this.nearK * .06);
    this.pet.pose(p, t, this.m); this.col.copy(this.pet.u.uCol.value).lerp(new T.Color('#FFC27A'), .28); this.place.step(t, dt, p, this.col, this.m); this.p = p;
    this.r.render(this.scene, this.cam);
  }
  stretch() { this.act('stretch', 2.4, (k, s) => { const w = Math.sin(k * PI); s.squash *= 1 + .08 * w; s.arms += .9 * smooth(.2, 1, w); s.open = lerp(s.open, .05, smooth(.4, .9, w)); s.shut = -1; }); }
  sigh() { this.act('sigh', 3, (k, s) => { const w = k < .4 ? smooth(0, .4, k) : 1 - smooth(.4, 1, k); s.squash *= 1 + .05 * w; s.puff *= 1 + .025 * w; if (k > .45) { s.open = lerp(s.open, .3, Math.sin((k - .45) / .55 * PI)); s.glow += .06 * Math.sin((k - .45) / .55 * PI); } }); }
}
