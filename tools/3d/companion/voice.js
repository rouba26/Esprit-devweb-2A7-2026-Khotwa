// The voice of the little light when it is touched, and when a light of the day is chosen: small, with tiny bells, no words
// (tools/music/light_voice.py: "glow", and "moods" with the second version for very hard, the first for the others). Each file is loaded the first time it is needed. Silent once the visitor has turned the sound off with the note in the menu.
const TOUCH = 'assets/music/light-voice.mp3?v=1', MOOD = 'assets/music/light-moods.mp3?v=1', LOUD = .25, SIZE = 2 ** (1 / 12);   // one step smaller than it was made
const TAKES = [[0.0, 1.57], [1.89, 1.57], [3.76, 1.57], [5.63, 1.57]];   // start and length in seconds: three happy answers, then the gentle one for a hard day
const MOODS = [[0.0, 1.92], [2.24, 1.72], [4.26, 1.62], [6.18, 1.72], [8.2, 1.82]];   // very hard, hard, okay, good, great
let ctx = null, asks = 0, now = null, turn = -1; const files = {};
const off = () => { try { return localStorage.getItem('khotwa-music') === 'off'; } catch { return false; } };
const fade = () => { if (now) { now.g.gain.setTargetAtTime(0, ctx.currentTime, .03); now.s.stop(ctx.currentTime + .2); now = null; } };

export const voice = gentle => sing(TOUCH, () => TAKES[gentle ? 3 : turn = (turn + 1) % 3]);
export const moodVoice = mood => sing(MOOD, () => MOODS[mood - 1]);
async function sing(file, take) {
  const Ctx = window.AudioContext || window.webkitAudioContext; if (!Ctx || off()) return;
  try { ctx = ctx || new Ctx(); if (ctx.state !== 'running') ctx.resume().catch(() => {}); } catch { return; }
  const asked = performance.now(), me = ++asks; files[file] = files[file] || fetch(file).then(r => r.ok ? r.arrayBuffer() : Promise.reject()).then(b => ctx.decodeAudioData(b)).catch(() => { delete files[file]; return null; });
  const b = await files[file]; if (!b || me !== asks || off() || performance.now() - asked > 1500) return;   // too late to be an answer, or another one was asked since
  fade(); const s = ctx.createBufferSource(), g = ctx.createGain(); s.buffer = b; s.playbackRate.value = SIZE; g.gain.value = LOUD; s.connect(g); g.connect(ctx.destination);
  s.start(0, ...take()); const mine = now = { s, g }; s.onended = () => { if (now === mine) now = null; };
}
// turning the sound off cuts a voice that is still sounding
addEventListener('click', e => { if (now && e.target.closest?.('[data-music-toggle]')) setTimeout(() => { if (off()) fade(); }); });
