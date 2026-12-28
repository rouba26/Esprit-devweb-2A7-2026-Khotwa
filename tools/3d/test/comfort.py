"""python comfort.py : packs out/co-*.webp into assets/scenes/comfort/ (after: node test/still.mjs co- comfort)."""
import os
import numpy as np
from PIL import Image, ImageDraw, ImageFilter
here = os.path.dirname(os.path.abspath(__file__)); out = os.path.join(here, 'out', ''); to = os.path.join(here, '../../../assets/scenes/comfort/')
os.makedirs(to, exist_ok=True)
N, COLS = 40, 8
X0, X1, Y1, BOX, WX = -1.3, 1.3, 1.65, (-.7, .94, -.09, 1.06), 1.09  # as in comfort.js
def melt(im):
    '''the strip of wall under the people fades out on both sides and below, the people stay whole'''
    a = np.asarray(im).astype(np.float32).copy(); h, w = a.shape[:2]; k = w / (BOX[1] - BOX[0]); x = BOX[0] + (np.arange(w) + .5) / k; y = BOX[3] - (np.arange(h) + .5) / k
    s = lambda e0, e1, v: (lambda t: t * t * (3 - 2 * t))(np.clip((v - e0) / (e1 - e0), 0, 1))
    side = s(-.7, -.58, x) * s(.885, .82, x); low = s(-.088, -.055, y); top = s(.045, .03, y)[:, None]  # the back edge of the wall is seen at about y = .035
    a[..., 3] *= 1 - top * (1 - side[None, :] * low[:, None]); a[:, x > .885, 3] = 0
    return Image.fromarray(a.astype('uint8'), 'RGBA')
def ground(im):
    '''a soft shadow on the page under the wall'''
    k = im.width / (X1 - X0); s = Image.new('L', im.size, 0); d = ImageDraw.Draw(s); d.rounded_rectangle([(-WX - .02 - X0) * k, (Y1 + .272) * k, (WX + .02 - X0) * k, (Y1 + .298) * k], 8, fill=150)
    b = Image.new('RGBA', im.size, (58, 34, 26, 0)); b.putalpha(s.filter(ImageFilter.GaussianBlur(9))); b.alpha_composite(im); return b
def save(im, n, q): im.save(to + n + '.webp', quality=q, method=6, alpha_quality=90); print(n, im.size, os.path.getsize(to + n + '.webp') // 1024, 'KB')
for k in (0, 1):
    save(Image.open(out + f'co-sky-{k}.webp').convert('RGBA'), f'sky-{k}', 84)
    save(ground(Image.open(out + f'co-set-{k}.webp').convert('RGBA')), f'wall-{k}', 86)
save(melt(Image.open(out + 'co-last-1.webp').convert('RGBA')), 'held', 88)
F = [melt(Image.open(out + f'co-people-{i % 4}-{i}.webp').convert('RGBA')) for i in range(N)]; w, h = F[0].size
S = Image.new('RGBA', (w * COLS, h * (N // COLS)))
for i, f in enumerate(F): S.paste(f, (i % COLS * w, i // COLS * h))
save(S, 'moves', 72); print('frame', w, h)
