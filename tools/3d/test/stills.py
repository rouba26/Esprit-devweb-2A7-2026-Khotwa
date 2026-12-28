# Trims and sizes the pictures from test/out for assets/world/. Run after: npm run stills
from PIL import Image
import os
import numpy as np
here = os.path.dirname(os.path.abspath(__file__)); src = os.path.join(here, 'out'); dst = os.path.join(here, '../../../assets/world'); os.makedirs(dst, exist_ok=True)
o = lambda n: Image.open(os.path.join(src, n + '.webp'))
def put(im, n, q): im.save(os.path.join(dst, n + '.webp'), quality=q, method=6); print(n, im.size, os.path.getsize(os.path.join(dst, n + '.webp')) // 1024, 'KB')
def leaves(im):  # greens a little deeper and quieter, wood untouched
    a = np.asarray(im.convert('RGBA')).astype(float); c = a[..., :3]; sat = (c.max(2) - c.min(2)) / np.maximum(c.max(2), 1); k = np.clip((sat - .35) / .3, 0, 1)[..., None]
    g = c @ np.array([.3, .6, .1]); t = (c * .74 + g[..., None] * .26) * np.array([.70, .74, .72]); a[..., :3] = c * (1 - k) + t * k; return Image.fromarray(a.clip(0, 255).astype('uint8'))
for n in ('shore', 'path', 'circle', 'first', 'company', 'sunny', 'dusk'):
    put(o(n).convert('RGB'), n, 76); put(o(n + '-tall').convert('RGB').resize((800, 1200), Image.LANCZOS), n + '-tall', 72)
for i in (1, 2, 3):
    im = o('stone-%d' % i).convert('RGBA'); im = im.crop(im.getbbox()); put(im.resize((620, round(620 * im.height / im.width)), Image.LANCZOS), 'stone-%d' % i, 82)
box = o('tree-3').convert('RGBA').getbbox()  # the three ages share one frame, so they line up
for i in (1, 2, 3):
    im = leaves(o('tree-%d' % i)).crop(box); put(im.resize((800, round(800 * im.height / im.width)), Image.LANCZOS), 'tree-%d' % i, 70)
for n in ('bank-1', 'bank-2'): put(o(n).convert('RGBA'), n, 76)
put(leaves(o('branch')), 'branch', 74)
im = o('awake-tall').convert('RGB'); w, h = im.size; im = im.crop((int(w * .1), int(h * .08), int(w * .9), int(h * .88))).resize((760, 1140), Image.LANCZOS); put(im, 'awake', 76)
a = np.asarray(im).astype(float); g = (a @ np.array([.3, .55, .15]))[..., None]  # the same meadow before the light comes: moonlight only
put(Image.fromarray(((g * .86 + a * .14) * np.array([.24, .46, .56]) + np.array([2, 9, 15])).clip(0, 255).astype('uint8')), 'asleep', 76)
