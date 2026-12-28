// Sounds of the playground, made in the browser: nothing to download. What plays is only what was chosen by ear.
import { clamp, rand, any } from './kit.js';
export const PICK = { bubble: 2, sand: 3, brush: 1, crayon: 1, vol: { bubble: 48, sand: 49, draw: 52 } };   // chosen by the owner of the site, 0: silent
const NOTES = [523.25, 587.33, 659.25, 783.99, 880, 1046.5, 1174.7];

// three seconds of something rubbing on something, that loop without a seam
function texture(ctx, o) {
  const R = ctx.sampleRate, N = Math.round(R * 3), F = Math.round(R * .25), a = new Float32Array(N + F); let lo = 0, hi = 0, am = 1, to = 1, left = 0;
  const kl = 1 - Math.exp(-6.283 * o.top / R), kh = 1 - Math.exp(-6.283 * o.low / R);
  for (let i = 0; i < a.length; i++) { if (left-- <= 0) { to = rand(1 - o.rough, 1); left = R / o.rate * rand(.5, 1.5); } am += (to - am) * Math.min(1, o.rate * 9 / R); lo += (Math.random() * 2 - 1 - lo) * kl; hi += (lo - hi) * kh; a[i] = (lo - hi) * am * o.bed; }
  for (let g = 0; g < o.grains * 3; g++) { const at = Math.floor(Math.random() * a.length), f = rand(...o.pitch), d = R * rand(...o.long) / 1000, amp = Math.pow(Math.random(), 5) * o.hard, w = 6.283 * f / R, p = rand(0, 6); for (let i = 0; i < d * 5 && at + i < a.length; i++) a[at + i] += Math.sin(p + i * w) * Math.exp(-i / d) * amp * (.6 + Math.random() * .4); }
  const b = ctx.createBuffer(1, N, R), c = b.getChannelData(0); let sum = 0; for (let i = 0; i < N; i++) { const k = i < F ? i / F : 1; c[i] = a[i] * Math.sqrt(k) + (i < F ? a[N + i] * Math.sqrt(1 - k) : 0); sum += c[i] * c[i]; }
  const m = .16 / Math.sqrt(sum / N); for (let i = 0; i < N; i++) c[i] = clamp(c[i] * m, -1, 1); return b;
}
const RUB = {   // low/top: the band of the noise, rough/rate: how uneven it is, grains: the small separate ticks
  sand: [{ low: 1800, top: 7000, rough: .5, rate: 26, bed: .5, grains: 2600, pitch: [2600, 8200], long: [.4, 1.6], hard: 1.1 }, { low: 700, top: 3600, rough: .75, rate: 38, bed: .8, grains: 1500, pitch: [1200, 5200], long: [.6, 2.6], hard: 1.3 }, { low: 350, top: 2100, rough: .3, rate: 9, bed: 1, grains: 700, pitch: [900, 3400], long: [.5, 1.6], hard: .5 }],
  brush: [{ low: 420, top: 1700, rough: .35, rate: 16, bed: 1, grains: 0, pitch: [1, 2], long: [1, 2], hard: 0 }, { low: 900, top: 3800, rough: .45, rate: 46, bed: 1, grains: 260, pitch: [1500, 4200], long: [.4, 1.1], hard: .3 }],
  crayon: [{ low: 900, top: 3300, rough: .92, rate: 120, bed: 1, grains: 500, pitch: [1400, 4200], long: [.5, 1.7], hard: .7 }, { low: 2200, top: 6500, rough: .85, rate: 170, bed: 1, grains: 700, pitch: [2600, 6800], long: [.3, .9], hard: .6 }],
};
export function sounds(pick = PICK) {
  const Ctx = window.AudioContext || window.webkitAudioContext; let ctx = null, on = true, lastPop = 0; const beds = {};
  const wake = () => { if (!Ctx || !on) return null; try { ctx ||= new Ctx(); } catch { return null; } if (ctx.state === 'suspended') ctx.resume(); return ctx; };
  const tone = (t, f0, f1, rise, fall, v, type = 'sine') => { const o = ctx.createOscillator(), g = ctx.createGain(); o.type = type; o.frequency.setValueAtTime(f0, t); o.frequency.exponentialRampToValueAtTime(f1, t + rise); g.gain.setValueAtTime(0, t); g.gain.linearRampToValueAtTime(v, t + .003); g.gain.setTargetAtTime(0, t + .004, fall); o.connect(g); g.connect(ctx.destination); o.start(t); o.stop(t + fall * 8 + .05); };
  let hiss = null; const puff = (t, f, q, fall, v) => { if (!hiss) { hiss = ctx.createBuffer(1, ctx.sampleRate * .3, ctx.sampleRate); const d = hiss.getChannelData(0); for (let i = 0; i < d.length; i++) d[i] = Math.random() * 2 - 1; } const s = ctx.createBufferSource(), b = ctx.createBiquadFilter(), g = ctx.createGain(); s.buffer = hiss; b.type = 'bandpass'; b.frequency.value = f; b.Q.value = q; g.gain.setValueAtTime(v, t); g.gain.setTargetAtTime(0, t, fall); s.connect(b); b.connect(g); g.connect(ctx.destination); s.start(t, rand(0, .1), .18); };
  /** a bubble bursts: small ones are higher */
  function pop(r = 50, soft = false, k = pick.bubble) {
    if (!k || !wake()) return; let t = ctx.currentTime + .002; if (t - lastPop < .03) { if (soft) return; t = lastPop + .03; } lastPop = t; const f = 430 * Math.pow(50 / clamp(r, 16, 130), .62) * rand(.95, 1.06), v = pick.vol.bubble / 100 * (soft ? .7 : 1);
    if (k === 1) { tone(t, f * .75, f * 2.3, .05, .022, v); puff(t, 3800, .8, .005, v * .5); }
    if (k === 2) { tone(t, f * 1.15, f * 2.1, .11, .04, v * .9); tone(t + .055, f * 1.7, f * 2.9, .08, .026, v * .35); }
    if (k === 3) { tone(t, f * .8, f * 2, .04, .018, v * .8); const n = any(NOTES) * (r < 40 ? 2 : 1); tone(t + .012, n, n, .1, .2, v * .3); tone(t + .012, n * 2.76, n * 2.76, .1, .07, v * .07); }
    if (k === 4) { puff(t, f * 2.6, 2.2, .011, v * 2.6); tone(t, f * 1.5, f * .55, .05, .015, v * .8); }
  }
  /** the hand moved by d points: louder and brighter when it goes fast, silent as soon as it stops */
  function rub(kind, d, k = pick[kind]) {
    if (!k || !wake()) return; const id = kind + k, now = ctx.currentTime, vol = pick.vol[kind === 'sand' ? 'sand' : 'draw'] / 100; let b = beds[id];
    if (!b) { b = beds[id] = { g: ctx.createGain(), f: ctx.createBiquadFilter(), s: ctx.createBufferSource(), v: 0, at: now }; b.f.type = 'lowpass'; b.f.Q.value = .3; b.f.frequency.value = 3000; b.g.gain.value = 0; b.s.buffer = texture(ctx, RUB[kind][k - 1]); b.s.loop = true; b.s.connect(b.f); b.f.connect(b.g); b.g.connect(ctx.destination); b.s.start(now, rand(0, 2)); }
    const dt = Math.max(.004, now - b.at); if (dt > .25) b.v = 0; b.v += (clamp(d / dt / 900) - b.v) * .3; b.at = now; const q = Math.sqrt(b.v);
    b.g.gain.cancelScheduledValues(now); b.g.gain.setTargetAtTime(vol * (.12 + q * 1.5), now, .03); b.g.gain.setTargetAtTime(0, now + .09, .05); b.f.frequency.setTargetAtTime(1800 + q * 9500, now, .05); b.s.playbackRate.setTargetAtTime(.86 + q * .26, now, .06);
  }
  return { pop, rub, wake, has: k => k === 'bubbles' ? !!pick.bubble : k === 'sand' ? !!pick.sand : k === 'studio' && !!(pick.brush || pick.crayon), get on() { return on; }, set on(v) { on = v; if (!v) ctx?.suspend(); }, get ctx() { return ctx; }, beds };
}
