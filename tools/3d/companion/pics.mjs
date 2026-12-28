// node companion/pics.mjs '[{"n":"a","m":1}]' : pictures in test/out/
import fs from 'node:fs'; import { spawnSync } from 'node:child_process';
const f = new URL('./test.js', import.meta.url), tmp = new URL('./_run.js', import.meta.url); fs.writeFileSync(tmp, fs.readFileSync(f, 'utf8').replace('__JOBS__', process.argv[2])); const r = spawnSync('node', ['test/still.mjs', 'x', '../companion/_run'], { encoding: 'utf8' }); console.log((r.stdout + r.stderr).slice(0, 3000)); fs.unlinkSync(tmp);
