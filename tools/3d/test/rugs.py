# Sizes the circles for assets/rugs/ and writes where each layer goes. Run after: node test/still.mjs "ci-alcool-,ci-rechute-" room (then the other two). The family circle has its own scene: comfort.js
from PIL import Image
import numpy as np, os, math
here = os.path.dirname(os.path.abspath(__file__)); src = os.path.join(here, 'out'); root = os.path.join(here, '../../..'); dst = os.path.join(root, 'assets/rugs'); os.makedirs(dst, exist_ok=True)
W, Y0, Y1, K = 1450, 50, 930, .72; H = Y1 - Y0
Z = {'alcool': dict(s0=-.88, s1=-.86, s2=.1, s3=.02, mid=.1, free=.92), 'rechute': dict(s0=-.72, s1=-.72, s2=.36, mid=-.98, free=.5),
     'drogues': dict(s0=-.62, s1=-1.02, s2=-.6, s3=.3, mid=.12, free=.82), 'general': dict(s0=-.92, s1=0, s2=-.42, mid=.05, tree=.051, free=.74)}
DEPTH = {'alcool': (1.375, 0), 'general': (1.3, 0), 'rechute': (1.82 * .8, 1), 'drogues': (1.75 * .82, 1)}
def proj(z):  # the camera of section 10: where the floor at depth z is on the picture, and how big things are there
    p, l = np.array([4.3, 7.4]), np.array([.24, .02]); f = (l - p) / np.linalg.norm(l - p); v = np.array([0, z]) - p; d = v @ f; up = np.array([-f[1], f[0]]) ; up = up if up[0] > 0 else -up
    return ((.5 - (v @ up) / d / math.tan(math.radians(11.5)) / 2) * 1000 - Y0) / H, 1 / d
def one(k):
    z, total, row = Z[k], 0, []
    for n in ['rug', 'roll'] + sorted(z, key=z.get):
        a = np.asarray(Image.open(os.path.join(src, f'ci-{k}-{n}.webp')).convert('RGBA')).astype(np.float32)[Y0:Y1].copy(); t = 26  # drops the faint haze of the sky light
        a[..., 3] = np.clip((a[..., 3] - t) * 255 / (255 - t), 0, 255); m = a[..., 3] > 5; ys = np.where(m.sum(1) > 2)[0]; xs = np.where(m.sum(0) > 2)[0]; x0, x1, y0, y1 = xs[0], xs[-1] + 1, ys[0], ys[-1] + 1
        im = Image.fromarray(a[y0:y1, x0:x1].astype('uint8'), 'RGBA'); w, h = round(im.width * K), round(im.height * K); f = os.path.join(dst, f'{k}-{n}.webp')
        im.resize((w, h), Image.LANCZOS).save(f, quality=80, method=4); total += os.path.getsize(f)
        row.append(f"'{n}' => [{x0 / W * 100:.2f}, {y0 / H * 100:.2f}, {(x1 - x0) / W * 100:.2f}, {w}, {h}]")
    d, r = DEPTH[k]; (a0, s0), (a1, s1), (am, sm) = proj(-d), proj(d), proj(0)
    return total, f"  '{k}' => ['round' => {r}, 'way' => [{a0:.4f}, {a1:.4f}, {am:.4f}, {s0 / sm:.3f}, {s1 / sm:.3f}],\n    'layers' => [" + ', '.join(row) + ']],'
if __name__ == '__main__':
    from multiprocessing import Pool
    with Pool(3) as p: R = p.map(one, Z)
    head = "<?php\n// Written by tools/3d/test/rugs.py: each layer of a circle => [left %, top %, width %, pixels wide, pixels high], back to front\nreturn ["
    open(os.path.join(root, 'views/frontoffice/support/_rugs.php'), 'w', newline='\n').write('\n'.join([head] + [r[1] for r in R] + ['];\n'])); print(sum(r[0] for r in R) // 1024, 'KB')
