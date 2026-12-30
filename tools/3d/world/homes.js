// Six homes. Each one stands on y = 0, looks towards +z, about 3 wide. o: { roof, door } colours.
import { T, mix, TAU, R, rnd, pick, put, box, cyl, cone, ball, torus, lathe, turned, tube, extrude, blob, rock, part } from './kit.js';
const WOOD = '#9A6B43', DARK = '#6B4630', GLOW = '#FFD98A', WHITE = '#FAF4E6', STONE = '#B9AE9C';
const PI = Math.PI;

const window_ = (w, h, x, y, z, ry = 0, o = {}) => put([
  box(w, h, .05, o.pane || GLOW, { at: [0, 0, 0], glow: .85, ao: .12, r: .02 }),
  box(w + .12, .06, .1, o.frame || WHITE, { at: [0, h / 2 + .02, .02], r: .015 }), box(w + .16, .07, .16, o.frame || WHITE, { at: [0, -h / 2 - .02, .04], r: .015 }),
  box(.06, h, .1, o.frame || WHITE, { at: [-w / 2 - .02, 0, .02], r: .015 }), box(.06, h, .1, o.frame || WHITE, { at: [w / 2 + .02, 0, .02], r: .015 }),
  box(.03, h, .07, o.frame || WHITE, { at: [0, 0, .02], r: .008 }), box(w, .03, .07, o.frame || WHITE, { at: [0, 0, .02], r: .008 }),
  ...(o.shut ? [-1, 1].map(s => box(w * .42, h + .04, .04, o.shut, { at: [s * (w * .73 + .04), 0, .02], r: .012 })) : []),
  ...(o.flowers ? [box(w + .1, .1, .14, WOOD, { at: [0, -h / 2 - .1, .11], r: .02 }), ...[...Array(7)].map((_, i) => ball(.05, ['#EE6A4C', '#F7C948', '#F2A0B8', '#5E8F45', '#6FA84E'][i % 5], { at: [-w / 2 + i * w / 6, -h / 2 - .02 + (i % 2) * .03, .12], n: 7 }))] : [])], { at: [x, y, z], rot: [0, ry, 0] });
const roundDoor = (r, x, z, c, y = 0) => put([cyl(r + .09, r + .09, .1, STONE, { at: [0, r + .04, 0], rot: [PI / 2, 0, 0], n: 32 }), cyl(r, r, .14, c, { at: [0, r + .04, .02], rot: [PI / 2, 0, 0], n: 32, ao: .15 }), box(.025, r * 1.9, .02, DARK, { at: [-r * .33, r + .04, .095], r: .004 }), box(.025, r * 1.9, .02, DARK, { at: [r * .33, r + .04, .095], r: .004 }), ball(.035, '#E9B44C', { at: [r * .55, r, .12], n: 10 }), box(r * 2.5, .08, .4, STONE, { at: [0, .03, .18], r: .03 })], { at: [x, y, z] });
const archDoor = (w, h, x, z, c, y = 0) => { const a = (ww, hh, g) => { const p = [[-ww / 2, 0], [ww / 2, 0], [ww / 2, hh - ww / 2]]; for (let i = 0; i <= 12; i++) p.push([Math.cos(i / 12 * PI) * ww / 2, hh - ww / 2 + Math.sin(i / 12 * PI) * ww / 2]); return p; }; const st = []; for (let i = 0; i < 7; i++) for (const s of [-1, 1]) st.push(ball(.013, '#1C2B45', { at: [s * w * .22, .14 + i * h / 9, .115], n: 6 })); return put([extrude(a(w + .22, h + .11), .08, STONE, { b: .01 }), extrude(a(w, h), .1, c, { b: .008, ao: .15 }), box(.012, h - .05, .01, '#1C2B45', { at: [0, h / 2, .115], r: .003 }), ...st, ball(.03, '#E9B44C', { at: [.07, h * .45, .125], n: 8 }), box(w + .4, .08, .36, STONE, { at: [0, .03, .22], r: .03 })], { at: [x, y, z] }); };
const lampW = (x, y, z) => [box(.03, .03, .16, '#2B2F38', { at: [x, y + .14, z - .06], r: .008 }), cyl(.05, .07, .05, '#2B2F38', { at: [x, y + .1, z], n: 8 }), ball(.06, '#FFC868', { at: [x, y + .02, z], glow: 1, n: 10 })];
const chimney = (x, y, z, h = .8) => [box(.34, h, .34, STONE, { at: [x, y + h / 2, z], r: .05 }), box(.42, .1, .42, '#9C907E', { at: [x, y + h, z], r: .03 }), cyl(.07, .08, .14, '#C4623A', { at: [x, y + h + .11, z], n: 12 })];
/** Two slopes of overlapping tiles, along x. w length, d half depth, y0 foot, y1 top */
function gable(w, d, y0, y1, c, o = {}) {
  const p = [], len = Math.hypot(d, y1 - y0), a = Math.atan2(y1 - y0, d), rows = o.rows || 6, n = o.n || 11;
  for (const s of [-1, 1]) for (let r = 0; r < rows; r++) { const t = (r + .5) / rows; for (let i = 0; i < n; i++) { const off = (r % 2) * .5; if (off && i === n - 1) continue; const x = -w / 2 + (i + .5 + off) * w / n; p.push(box(w / n * .97, .055, len / rows * 1.32, c, { at: [x, mix(y0, y1, t) + .03, s * d * (1 - t)], rot: [s * a + s * .06, 0, 0], r: .024, seg: 1, tint: 1.5, ao: .1 })); } }
  p.push(cyl(.06, .06, w + .04, c, { at: [0, y1 + .06, 0], rot: [0, 0, PI / 2], n: 10 })); return p;
}
const tri = (d, y0, y1, th, c, x) => extrude([[-d, y0], [d, y0], [0, y1]], th, c, { rot: [0, PI / 2, 0], at: [x, 0, 0], b: .01, ao: .1 });

export const HOMES = {
  cottage(o) { const p = [], w = 2.5, d = 1.85;
    p.push(box(w + .16, .34, d + .16, STONE, { at: [0, .15, 0], r: .06 })); for (let i = 0; i < 26; i++) { const s = i % 2 ? 1 : -1; p.push(rock(R(.09, .15), pick(['#C9BEAB', '#A89C89', '#B9AE9C']), { at: [R(-w / 2, w / 2), R(.06, .24), s * (d / 2 + .07)], s: [1.3, .8, .4] })); }
    p.push(box(w, 1.25, d, '#FBEBD0', { at: [0, .9, 0], r: .06, ao: .16 }), tri(d / 2 + .02, 1.48, 2.42, .06, '#FBEBD0', w / 2 - .06), tri(d / 2 + .02, 1.48, 2.42, .06, '#FBEBD0', -w / 2));
    for (const x of [-w / 2, w / 2]) for (const z of [-d / 2, d / 2]) p.push(box(.13, 1.3, .13, WOOD, { at: [x, .92, z], r: .02 })); p.push(box(w + .1, .11, .12, WOOD, { at: [0, 1.5, d / 2 + .01], r: .02 }), box(.09, .95, .1, WOOD, { at: [.42, 1, d / 2 + .01], r: .02 }));
    p.push(gable(w + .5, d / 2 + .3, 1.4, 2.6, o.roof)); p.push(roundDoor(.4, -.28, d / 2 + .03, o.door, .28));
    p.push(window_(.5, .52, .84, .98, d / 2 + .02, 0, { flowers: 1, shut: o.door }), window_(.4, .42, -1, 1.05, d / 2 + .02), window_(.5, .5, w / 2 + .02, .98, 0, PI / 2, { flowers: 1 }), window_(.36, .36, w / 2 + .02, 1.82, 0, PI / 2), window_(.5, .5, -w / 2 - .02, .98, .1, -PI / 2, { shut: o.door }));
    p.push(...chimney(.75, 1.95, -.35, 1), ...lampW(.3, 1.3, d / 2 + .14)); p.push(box(1.1, .07, .6, WOOD, { at: [-.28, 1.62, d / 2 + .3], rot: [.35, 0, 0], r: .02 })); for (const x of [-.76, .2]) p.push(tube([[x, 1.52, d / 2 + .5], [x, 1.2, d / 2 + .05]], .025, WOOD));
    return { solid: p, smoke: [.75, 3.15, -.35], top: 2.7 }; },
  dar(o) { const p = [], W = '#FFFBF1', q = (w, h, d, x, y, z, r = .09) => box(w, h, d, W, { at: [x, y + h / 2, z], r, ao: .2, seg: 3 });
    p.push(q(2.3, 1.35, 1.9, -.25, 0, 0), q(1.05, 1.0, 1.5, 1.35, 0, .1), q(1.25, 1.05, 1.35, -.75, 1.3, -.2)); // three white cubes, a dome
    p.push(ball(.62, W, { at: [-.75, 2.32, -.2], s: [1, .85, 1], n: 30, ao: .15 }), cyl(.64, .66, .1, W, { at: [-.75, 2.34, -.2], n: 32 }), ball(.05, '#E9B44C', { at: [-.75, 2.9, -.2], n: 10 }), cyl(.012, .012, .2, '#E9B44C', { at: [-.75, 2.98, -.2], n: 6 }));
    for (const [w, d, x, y, z] of [[2.3, 1.9, -.25, 1.35, 0], [1.05, 1.5, 1.35, 1, .1]]) for (const s of [-1, 1]) p.push(box(w, .16, .09, W, { at: [x, y + .06, z + s * (d / 2 - .045)], r: .03 }), box(.09, .16, d, W, { at: [x + s * (w / 2 - .045), y + .06, z], r: .03 }));
    p.push(archDoor(.62, 1.02, .15, .96, o.door)); const bl = o.door;
    // the wooden bay window
    p.push(box(.62, .66, .26, bl, { at: [-.78, .92, 1.03], r: .02 }), box(.72, .06, .34, bl, { at: [-.78, 1.29, 1.04], r: .015 }), box(.72, .06, .34, bl, { at: [-.78, .56, 1.04], r: .015 })); for (let i = 0; i < 5; i++) p.push(box(.055, .5, .02, GLOW, { at: [-1.0 + i * .11, .92, 1.17], glow: .8, r: .005 })); for (const y of [.78, .92, 1.06]) p.push(box(.58, .018, .03, bl, { at: [-.78, y, 1.175], r: .004 }));
    p.push(window_(.34, .46, 1.35, .55, .87, 0, { frame: bl, shut: bl }), window_(.36, .46, -.75, 1.86, .49, 0, { frame: bl, shut: bl }), window_(.4, .46, 1.9, .55, .1, PI / 2, { frame: bl }), window_(.4, .5, -1.42, .8, 0, -PI / 2, { frame: bl }));
    for (let i = 0; i < 6; i++) p.push(box(.5, .2 + i * .2, .24, W, { at: [.62 + (5 - i) * 0, (.2 + i * .2) / 2, -1.08], r: .02 }).translate(-i * .0, 0, 0)); 
    for (const [x, z] of [[-.02, .78], [.78, .78], [-.02, -.6], [.78, -.6]]) p.push(cyl(.03, .035, .95, WOOD, { at: [x, 1.85, z], n: 8 })); for (let i = 0; i < 6; i++) p.push(box(1.05, .04, .05, WOOD, { at: [.38, 2.33, -.62 + i * .28], r: .01 }));
    for (let i = 0; i < 26; i++) p.push(blob(R(.09, .17), pick(['#D6408A', '#E45FA0', '#C22D74', '#4F8A4B']), { at: [R(.85, 1.5), R(.95, 1.25), R(.62, .9)], d: 1, sway: .3 })); p.push(tube([[1.0, 0, .92], [.95, .5, .94], [1.1, 1, .88]], .03, '#7A5638'));
    p.push(...lampW(.62, 1.2, 1.06)); for (const [x, c] of [[-.32, '#C4623A'], [.66, '#C4623A']]) p.push(turned([[0, 0], [.1, 0], [.15, .22], [.17, .22], [.17, .27], [.12, .27], [0, .25]], c, { at: [x, 0, 1.22] }), blob(.17, '#5E9A55', { at: [x, .4, 1.22], leaf: 1, sway: .4 }));
    return { solid: p, smoke: null, top: 2.9 }; },
  cabin(o) { const p = [], d = 2.3, h = 2.75, w = 1.35;
    p.push(box(2.9, .14, 3.1, WOOD, { at: [0, .2, .15], r: .03 })); for (let i = 0; i < 11; i++) p.push(box(.25, .03, 3.1, i % 2 ? '#A97A50' : '#9A6B43', { at: [-1.3 + i * .26, .28, .15], r: .008 })); for (const x of [-1.3, 1.3]) for (const z of [-1.2, 1.5]) p.push(cyl(.09, .1, .3, DARK, { at: [x, .08, z], n: 10 }));
    const a = Math.atan2(h, w), len = Math.hypot(h, w); for (const s of [-1, 1]) for (let i = 0; i < 9; i++) { const t = (i + .5) / 9; p.push(box(.06, len / 9 * 1.3, d + .3, o.roof, { at: [s * (w * (1 - t) + .05), .3 + h * t, -.1], rot: [0, 0, s * (PI / 2 - a) + s * .05], r: .02, tint: 1.6, ao: .12 })); }
    p.push(extrude([[-w + .08, .3], [w - .08, .3], [0, h + .16]], .06, '#C08A57', { at: [0, 0, -d / 2 - .1], b: .005 }));
    p.push(extrude([[-w + .16, .3], [w - .16, .3], [0, h]], .05, GLOW, { at: [0, 0, d / 2 - .22], b: .004, glow: .8, ao: .3 }));
    for (const x of [-.72, -.24, .24, .72]) p.push(box(.05, (1 - Math.abs(x) / w) * h - .12, .07, DARK, { at: [x, .3 + ((1 - Math.abs(x) / w) * h - .12) / 2, d / 2 - .15], r: .01 })); for (const y of [1.22, 1.95]) { const l = (1 - (y - .3) / h) * w * 2 - .2; p.push(box(l, .05, .07, DARK, { at: [0, y, d / 2 - .15], r: .01 })); }
    for (const s of [-1, 1]) p.push(box(.09, len + .1, .12, DARK, { at: [s * w / 2, .3 + h / 2, d / 2 + .06], rot: [0, 0, s * (PI / 2 - a)], r: .02 })); p.push(cyl(.05, .05, d + .4, DARK, { at: [0, h + .36, -.1], rot: [PI / 2, 0, 0], n: 8 }));
    p.push(box(.44, .9, .05, o.door, { at: [0, .76, d / 2 - .12], r: .02, ao: .1 }), ball(.028, '#E9B44C', { at: [.14, .74, d / 2 - .08], n: 8 })); for (let i = 0; i < 3; i++) p.push(box(.95, .09, .24, WOOD, { at: [0, .2 - i * .08, 1.82 + i * .2], r: .02 }));
    for (const s of [-1, 1]) { p.push(box(.05, .5, .05, DARK, { at: [s * 1.38, .54, 1.62], r: .01 }), box(.05, .5, .05, DARK, { at: [s * .6, .54, 1.62], r: .01 }), box(.84, .05, .07, DARK, { at: [s * .99, .8, 1.62], r: .015 }), box(.8, .03, .03, DARK, { at: [s * .99, .55, 1.62], r: .01 })); }
    p.push(...lampW(-.42, 1.05, d / 2 + .02)); p.push(cyl(.08, .08, .9, '#4A4E57', { at: [.55, 2.45, -.5], n: 14 }), cyl(.13, .13, .05, '#3A3E46', { at: [.55, 2.95, -.5], n: 14 }));
    for (let i = 0; i < 9; i++) p.push(cyl(.075, .075, .5, pick(['#A97A50', '#8E623C']), { at: [1.68 + (i % 3) * .15 - (i > 5 ? -.07 : 0) , .09 + Math.floor(i / 3) * .14, -.3], rot: [PI / 2, 0, 0], n: 10 }));
    return { solid: p, smoke: [.55, 3.05, -.5], top: 3.1 }; },
  treehouse(o) { const p = [], y = 1.45;
    p.push(tube([[0, -.1, -.3], [.08, .7, -.28], [-.05, 1.5, -.32], [.1, 2.6, -.4]], .42, '#7F5B3E', { to: .55, n: 14 })); for (let i = 0; i < 6; i++) { const a = i / 6 * TAU + .3; p.push(tube([[Math.cos(a) * .3, .35, -.3 + Math.sin(a) * .3], [Math.cos(a) * .75, -.05, -.3 + Math.sin(a) * .75]], .14, '#7F5B3E', { to: .4 })); }
    for (const [x, z] of [[-1.15, .6], [1.15, .6], [1.1, -1], [-1.1, -1]]) p.push(tube([[0, .75, -.3], [x * .85, y - .05, z * .85]], .07, DARK)); p.push(cyl(1.5, 1.45, .12, WOOD, { at: [0, y, -.15], n: 40 })); for (let i = 0; i < 10; i++) p.push(box(.27, .025, 2 * Math.sqrt(Math.max(0, 2.1 - (-1.26 + i * .28) ** 2)), i % 2 ? '#B08255' : '#A2734A', { at: [-1.26 + i * .28, y + .07, -.15], r: .006 }));
    p.push(box(1.65, 1.0, 1.25, '#E9D3A8', { at: [.05, y + .56, -.4], r: .05, ao: .18 })); for (let i = 0; i < 6; i++) p.push(box(1.68, .02, .02, '#B8996B', { at: [.05, y + .2 + i * .15, .235], r: .004 })); for (const x of [-.78, .88]) p.push(box(.1, 1.05, .1, WOOD, { at: [x, y + .55, .22], r: .02 }));
    p.push(put(gable(2.1, .95, 0, .85, o.roof, { rows: 5, n: 9 }), { at: [.05, y + .98, -.4] })); for (const x of [-.72, .82]) p.push(tri(.68, y + 1.0, y + 1.72, .05, '#E9D3A8', x).translate(0, 0, -.4));
    p.push(archDoor(.44, .78, -.2, .24, o.door, y + .07), window_(.38, .38, .48, y + .62, .24, 0, { flowers: 1 }), window_(.4, .4, .9, y + .6, -.4, PI / 2), window_(.4, .4, -.8, y + .6, -.4, -PI / 2));
    for (let i = 0; i < 15; i++) { const a = i / 15 * TAU + .1; if (Math.sin(a) > .92) continue; p.push(cyl(.025, .03, .42, DARK, { at: [Math.cos(a) * 1.42, y + .26, -.15 + Math.sin(a) * 1.42], n: 6 })); } p.push(torus(1.42, .028, DARK, { at: [0, y + .46, -.15], rot: [PI / 2, 0, PI / 2 + .42], n: 40, arc: TAU - .84 }));
    for (const s of [-1, 1]) p.push(tube([[s * .19, y + .05, 1.28], [s * .21, 0, 1.75]], .03, DARK)); for (let i = 0; i < 6; i++) p.push(cyl(.02, .02, .4, WOOD, { at: [0, .16 + i * .23, 1.7 - i * .075], rot: [0, 0, PI / 2], n: 6 }));
    for (const [x, yy, z, r] of [[-.2, 3.5, -.5, .85], [.75, 3.2, -.6, .65], [-.95, 3.15, -.55, .66], [.1, 3.2, -1.15, .6], [-1.35, 2.6, -.9, .42], [1.4, 2.7, -.8, .42]]) p.push(blob(r, '#5C9A48', { at: [x, yy, z], top: '#9CC65A', sway: .5, leaf: 1, rough: .2, f: 2.4, ao: .4, tint: 1 }));
    for (const x of [-1.1, 1.15]) p.push(cyl(.008, .008, .3, DARK, { at: [x, y - .2, .75], n: 5 }), ball(.08, '#FFC868', { at: [x, y - .38, .75], glow: 1, n: 10 }));
    return { solid: p, smoke: null, top: 4 }; },
  lighthouse(o) { const p = [], H = 3.1; const r = t => mix(.78, .5, Math.pow(t, .8));
    p.push(cyl(1.02, 1.15, .32, STONE, { at: [0, .12, 0], n: 32 })); for (let i = 0; i < 5; i++) { const a = i / 5, b = (i + 1) / 5; p.push(cyl(r(b), r(a), H / 5, i % 2 ? o.roof : '#FFFAF0', { at: [0, .28 + H * (a + b) / 2, 0], n: 36, ao: .06 })); }
    p.push(cyl(.78, .56, .14, '#EDE4D2', { at: [0, H + .33, 0], n: 32 })); for (let i = 0; i < 14; i++) { const a = i / 14 * TAU; p.push(cyl(.014, .014, .26, '#2B3546', { at: [Math.cos(a) * .72, H + .52, Math.sin(a) * .72], n: 5 })); } p.push(torus(.72, .018, '#2B3546', { at: [0, H + .65, 0], rot: [PI / 2, 0, 0], n: 36 }));
    p.push(cyl(.33, .33, .5, '#FFE2A0', { at: [0, H + .65, 0], n: 20, glow: 1, ao: 0 })); for (let i = 0; i < 8; i++) { const a = i / 8 * TAU; p.push(box(.03, .52, .03, '#2B3546', { at: [Math.cos(a) * .35, H + .65, Math.sin(a) * .35], r: .006 })); } p.push(turned([[0, .42], [.06, .4], [.12, .3], [.44, .04], [.45, 0], [0, 0]], o.roof, { at: [0, H + .9, 0], n: 28 }), ball(.05, '#E9B44C', { at: [0, H + 1.35, 0], n: 10 }));
    p.push(archDoor(.5, .92, 0, .74, o.door, .26)); for (const [y, a] of [[1.55, .1], [2.35, -.25], [1.7, 1.7], [2.5, 2.4]]) p.push(put(window_(.22, .34, 0, 0, r((y - .28) / H) + .005), { at: [0, y, 0], rot: [0, a, 0] }));
    p.push(box(1.35, .95, 1.15, '#FFFAF0', { at: [1.35, .6, -.1], r: .05 }), put(gable(1.5, .75, 0, .62, o.roof, { rows: 4, n: 7 }), { at: [1.38, 1.02, -.1] }), tri(.56, 1.05, 1.55, .05, '#FFFAF0', 1.98).translate(0, 0, -.1), window_(.4, .4, 1.4, .68, .49, 0, { flowers: 1, shut: o.door }), window_(.36, .36, 2.04, .66, -.1, PI / 2), ...lampW(.42, 1.12, .8));
    p.push(torus(.17, .05, '#F2F0EA', { at: [-.62, .85, .5], rot: [0, -.9, 0], n: 20 })); p.push(box(1, .1, .45, STONE, { at: [0, .18, 1.1], r: .03 }), box(1.1, .1, .4, STONE, { at: [0, .06, 1.35], r: .03 }));
    return { solid: p, smoke: null, top: 4.4, beam: [0, H + .65, 0] }; },
  mushroom(o) { const p = [];
    p.push(lathe([[.02, 0], [1.05, 0], [1.12, .25], [.92, .8], [.8, 1.3], [.86, 1.65], [.4, 1.75]], '#FBEFD8', { n: 40, k: 30, ao: .22 }));
    p.push(lathe([[.0, 3.05], [.45, 2.98], [1.05, 2.6], [1.55, 1.95], [1.68, 1.55], [1.5, 1.42], [1.1, 1.5], [.7, 1.58]], o.roof, { n: 48, k: 40, ao: .3 })); for (let i = 0; i < 26; i++) { const a = i / 26 * TAU; p.push(tube([[Math.cos(a) * .8, 1.56, Math.sin(a) * .8], [Math.cos(a) * 1.42, 1.45, Math.sin(a) * 1.42]], .016, '#F3DDB8', { k: 1, n: 5 })); }
    for (const [a, t, r] of [[.9, .5, .25], [2.2, .42, .2], [3.6, .55, .24], [5.1, .45, .22], [1.6, .82, .16], [4.4, .85, .18], [0, .2, .17], [2.9, .16, .15], [5.8, .74, .14]]) { const R0 = mix(1.62, .5, t), y = 1.6 + 1.36 * Math.pow(t, .72); p.push(ball(r, '#FFF6E2', { at: [Math.cos(a) * R0 * .985, y, Math.sin(a) * R0 * .985], s: [1, .62, 1], n: 16, ao: .05 })); }
    p.push(roundDoor(.36, 0, .98, o.door, .06), put(window_(.32, .34, 0, 0, .86, 0, { flowers: 1 }), { at: [0, 1.06, 0], rot: [0, .85, 0] }), put(window_(.32, .34, 0, 0, .86, 0, { flowers: 1 }), { at: [0, 1.06, 0], rot: [0, -.85, 0] }), put(window_(.32, .34, 0, 0, .88, 0), { at: [0, 1, 0], rot: [0, 2, 0] }));
    // a round window in the cap
    p.push(put([cyl(.27, .27, .3, WOOD, { rot: [PI / 2, 0, 0], n: 24 }), cyl(.2, .2, .32, GLOW, { rot: [PI / 2, 0, 0], n: 24, glow: .85, ao: 0 }), box(.4, .03, .34, WOOD, { r: .006 }), box(.03, .4, .34, WOOD, { r: .006 })], { at: [.0, 2.18, 1.25] }));
    p.push(...lampW(.52, .98, 1.02)); p.push(tube([[-.55, 2.6, -.4], [-.62, 3, -.42], [-.5, 3.3, -.42]], .1, STONE, { n: 10 }), cyl(.15, .15, .05, '#9C907E', { at: [-.49, 3.32, -.42], n: 12 }));
    p.push(lathe([[0, 0], [.17, 0], [.13, .3], [.12, .42]], '#FBEFD8', { at: [1.45, 0, .5] }), ball(.34, o.roof, { at: [1.45, .42, .5], s: [1, .62, 1] }), ball(.07, '#FFF6E2', { at: [1.45, .61, .6] }), lathe([[0, 0], [.1, 0], [.08, .2], [.07, .28]], '#FBEFD8', { at: [1.75, 0, .72] }), ball(.2, o.roof, { at: [1.75, .28, .72], s: [1, .62, 1] }));
    return { solid: p, smoke: [-.49, 3.42, -.42], top: 3.1 }; } };
export const ROOFS = { terracotta: '#D2603A', teal: '#1E7F86', navy: '#2C4F7C', honey: '#E3A33C', rose: '#D9798A', moss: '#6E8F4E' };
export const DOORS = { blue: '#1F6FB2', teal: '#0E8C88', orange: '#EE7A2B', red: '#C9402F', yellow: '#F0B53A', plum: '#7B4B86' };
