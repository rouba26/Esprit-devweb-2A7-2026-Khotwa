// Mirrors every stylesheet for Arabic: css/x.css -> css/rtl/x.css. Run it again after changing a file in css/.
//   npm i rtlcss --prefix <any folder>   then   node tools/rtl.mjs <that folder>
// KEEP: rules left as they are, because a script writes their position from the left edge.
import fs from 'fs';
import path from 'path';
import { createRequire } from 'module';
import { fileURLToPath } from 'url';

const root = path.join(path.dirname(fileURLToPath(import.meta.url)), '..');
const rtl = createRequire(path.resolve(process.argv[2] || root, 'x.js'))('rtlcss');
const from = path.join(root, 'css'), to = path.join(from, 'rtl');
const KEEP = /\.kh-ember|\.kw-signs>i|\.ko-seen|\.kh-lantern|\.kr-flag|\.xp-circle::after|\.is-compare|\.jw-says|\.jw-guide-card|\.sup-air|\.l-free|\.kt-spot|\.kt-card/;

// "inset: top right bottom left" (rtlcss leaves it alone)
function parts(v) {
  const out = []; let depth = 0, cur = '';
  for (const c of v.trim()) { if (c === '(') depth++; if (c === ')') depth--; if (c === ' ' && !depth) { if (cur) out.push(cur); cur = ''; } else cur += c; }
  if (cur) out.push(cur); return out;
}
// "translate: x y" and "rotate: a" written on their own (rtlcss only knows them inside transform)
const neg = v => /^0[a-z%]*$|^none$/.test(v) ? v : /^-?[\d.]+[a-z%]*$/.test(v) ? (v[0] === '-' ? v.slice(1) : '-' + v) : `calc(-1*(${v}))`;
const swap = v => { const p = parts(v); return p.length === 4 ? [p[0], p[3], p[2], p[1]].join(' ') : v; };
// "radial-gradient(circle at 0 50%": the centre moves to the other side
const at = b => b.replace(/( at )(-?[\d.]+)(%|px)?(?=[ ,)])/g, (m, a, v, u) => a + (u === 'px' ? `calc(100% - ${v}px)` : +(100 - v).toFixed(2) + '%'));
function body(b) {
  return at(b).replace(/(^|[;{\s])inset:([^;}]+)/g, (m, a, v) => a + 'inset:' + swap(v))
    .replace(/(^|[;{\s])translate:([^;}!]+)/g, (m, a, v) => { const p = parts(v); return a + 'translate:' + [neg(p[0]), ...p.slice(1)].join(' '); })
    .replace(/(^|[;{\s])rotate:([^;}!]+)/g, (m, a, v) => a + 'rotate:' + neg(v.trim()))
    .replace(/clip-path:inset\(((?:[^()]|\([^()]*\))*)\)/g, (m, v) => 'clip-path:inset(' + swap(v) + ')');
}

let n = 0;
for (const f of fs.readdirSync(from).filter(x => x.endsWith('.css') && x !== 'ar.css')) {
  const src = fs.readFileSync(path.join(from, f), 'utf8').replace(/([^{}]+)(\{[^{}]*\})/g, (m, sel, b) => {
    if (KEEP.test(sel.replace(/\/\*[\s\S]*?\*\//g, ''))) return sel.replace(/(\s*)([^\s*/@][^{}*/]*)$/, '$1/*rtl:ignore*/$2') + b;
    return sel + body(b);
  });
  const css = rtl.process(src).replace(/url\((["']?)\.\.\//g, 'url($1../../');
  fs.writeFileSync(path.join(to, f), '/* made by tools/rtl.mjs from css/' + f + ', do not edit */\n' + css);
  n++;
}
console.log(n + ' stylesheets mirrored');
