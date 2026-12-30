// The song of the dance: a small kalimba over warm low notes. The browser plays it itself, so there is no file to load.
const BEAT = 1 / 2.15;   // one landing of the dance (stage.js)
const hz = n => 440 * 2 ** ((n - 69) / 12);
const TUNE = [[0, 78], [1, 81], [1.5, 78], [2, 76], [3, 74], [4, 74], [5, 78], [5.5, 76], [6, 74], [7, 71], [8, 71], [9, 74], [9.5, 76], [10, 78], [11, 81], [12, 76], [13, 81], [13.5, 78], [14, 76], [15, 69], [16, 74], [16.14, 78], [16.28, 81]];
const CHORDS = [[0, 50, 57, 66], [4, 47, 54, 62], [8, 43, 55, 62], [12, 45, 57, 64], [16, 50, 57, 66]];

export function play() {
  const Ctx = window.AudioContext || window.webkitAudioContext; if (!Ctx) return () => {};
  let c; try { c = new Ctx(); } catch { return () => {}; }
  if (c.state === 'suspended') c.resume().catch(() => {});
  const hush = s => dispatchEvent(new CustomEvent('khotwa:hush', { detail: s })); hush(10);   // the music of the site steps back (js/khotwa-music.js)
  const out = c.createGain(), t0 = c.currentTime + .04; out.gain.value = .75; out.connect(c.destination);
  const echo = c.createDelay(1), back = c.createGain(), dull = c.createBiquadFilter(), wet = c.createGain();   // a little room around the notes
  echo.delayTime.value = BEAT * .75; back.gain.value = .3; dull.type = 'lowpass'; dull.frequency.value = 1700; wet.gain.value = .28;
  echo.connect(dull); dull.connect(back); back.connect(echo); dull.connect(wet); wet.connect(out);
  const tone = (f, t, v, rise, fall, to) => {
    const o = c.createOscillator(), g = c.createGain(); o.frequency.value = f; g.gain.setValueAtTime(0, t); g.gain.linearRampToValueAtTime(v, t + rise); g.gain.exponentialRampToValueAtTime(.0001, t + rise + fall);
    o.connect(g); to.forEach(x => g.connect(x)); o.start(t); o.stop(t + rise + fall + .02);
  };
  TUNE.forEach(([b, n], i) => { const f = hz(n), t = t0 + b * BEAT, v = b % 4 ? .2 : .25; tone(f, t, v, .007, 1.3, [out, echo]); tone(f * 2, t, v * .16, .005, .45, [out]); tone(f * 5.4, t, v * .04, .002, .07, [out]); });
  CHORDS.forEach(([b, ...notes]) => notes.forEach((n, i) => tone(hz(n), t0 + b * BEAT, i ? .05 : .11, .22, b === 16 ? 2.4 : 2.1, [out])));
  let open = true; const close = () => { if (open) { open = false; c.close().catch(() => {}); } }, end = setTimeout(close, 11500);
  return () => { if (!open) return; clearTimeout(end); hush(0); out.gain.setTargetAtTime(0, c.currentTime, .12); setTimeout(close, 700); };   // fades, never cuts
}
