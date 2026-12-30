// The voices of the island: an animal answers when it is touched, and the sea splashes. Each voice is its own small file (tools/music/pets.py, and puppy.py for the real puppy),
// loaded the first time it is needed. Silent once the visitor has turned the sound off with the note in the menu.
const LOUD = .2, DIR = 'assets/music/island/';
// start and length of the three takes in each file, in seconds
const TAKES = {
  cat: [[0, 0.89], [1.19, 1.02], [2.54, 0.67]],
  rabbit: [[0, 0.95], [1.4, 1.03], [2.9, 0.78]],
  dog: [[0.0, 1.06], [1.34, 0.57], [2.17, 1.03]],
  fennec: [[0, 0.64], [1.27, 0.81], [2.52, 0.45]],
  owl: [[0, 2.02], [2.37, 1.97], [4.72, 1.97]],
  turtle: [[0, 1.77], [2.17, 1.77], [4.32, 1.82]],
  hedgehog: [[0, 0.99], [1.38, 1.15], [2.94, 0.84]],
  deer: [[0, 0.72], [0.97, 0.67], [1.92, 0.67]],
  moss: [[0, 0.8], [1.37, 0.75], [2.72, 0.93]],
  nour: [[0, 2.17], [2.42, 2.12], [4.82, 2.12]],
  robin: [[0, 1.22], [1.62, 1.62], [3.68, 1.03]],
  ducks: [[0, 1.3], [1.87, 1.01], [3.72, 1.49]],
  stork: [[0, 1.27], [1.63, 1.43], [3.44, 1.06]],
  snail: [[0, 0.75], [1.27, 0.7], [2.52, 0.7]],
  butterflies: [[0, 2.06], [2.32, 2.01], [4.62, 2.01]],
  balloon: [[0, 1.67], [1.92, 1.32], [3.52, 1.91]],
  whale: [[0, 4.57], [4.82, 4.52], [9.62, 4.52]],
  splash: [[0, 0.87], [1.22, 0.82], [2.42, 0.82]]
};
let ctx = null, now = null, wet = 0; const files = {}, turn = {};
const off = () => { try { return localStorage.getItem('khotwa-music') === 'off'; } catch { return false; } };
const load = k => files[k] = files[k] || fetch(DIR + 'pet-' + k + '.mp3?v=1').then(r => r.ok ? r.arrayBuffer() : Promise.reject()).then(b => ctx.decodeAudioData(b)).catch(() => { delete files[k]; return null; });

export async function voice(k) {
  if (!TAKES[k] || off()) return; const A = window.AudioContext || window.webkitAudioContext; if (!A) return;
  const sea = k === 'splash'; if (sea) { if (performance.now() - wet < 450) return; wet = performance.now(); }
  try { ctx = ctx || new A(); if (ctx.state !== 'running') ctx.resume().catch(() => {}); } catch { return; }
  const asked = performance.now(), b = await load(k); if (!b || off() || performance.now() - asked > 1500) return;   // too late to be an answer
  if (now && !sea) { now.g.gain.setTargetAtTime(0, ctx.currentTime, .03); now.s.stop(ctx.currentTime + .2); }
  const i = turn[k] = ((turn[k] ?? Math.floor(Math.random() * 3) - 1) + 1) % 3, s = ctx.createBufferSource(), g = ctx.createGain(); s.buffer = b; g.gain.value = LOUD * (sea ? .7 : 1); s.connect(g); g.connect(ctx.destination); s.start(0, ...TAKES[k][i]);
  if (!sea) { now = { s, g }; s.onended = () => { if (now && now.s === s) now = null; }; }
}
// turning the sound off cuts a voice that is still sounding
addEventListener('click', e => { if (now && e.target.closest?.('[data-music-toggle]')) setTimeout(() => { if (now && off()) now.g.gain.setTargetAtTime(0, ctx.currentTime, .03); }); });
