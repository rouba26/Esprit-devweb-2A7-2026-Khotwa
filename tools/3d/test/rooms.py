# Trims and sizes the pictures of room.js for assets/world/. Run after: node test/still.mjs "" room
from PIL import Image, ImageDraw
import os
here = os.path.dirname(os.path.abspath(__file__)); src = os.path.join(here, 'out'); dst = os.path.join(here, '../../../assets/world')
o = lambda n: Image.open(os.path.join(src, n + '.webp')).convert('RGBA')
def put(im, n, q): im.save(os.path.join(dst, n + '.webp'), quality=q, method=6); print(n, im.size, os.path.getsize(os.path.join(dst, n + '.webp')) // 1024, 'KB')
W, H = 1400, 1440; X = lambda x: (x + 1.75) / 3.5 * W; Y = lambda y: (3.1 - y) / 3.6 * H
for n in ('orient', 'medical', 'recovery', 'support', 'learn', 'community'):
    im = o('door-%s-open' % n).convert('RGB'); put(im.resize((1000, 1029), Image.LANCZOS), 'door-' + n, 80)
    b = tuple(round(v) for v in (X(-.68), Y(2.30), X(.68), Y(0))); leaf = o('door-%s-shut' % n).crop(b); w, h = leaf.size; k = 4
    m = Image.new('L', (w * k, h * k), 0); d = ImageDraw.Draw(m); d.ellipse((0, 0, w * k - 1, w * k - 1), fill=255); d.rectangle((0, w * k // 2, w * k, h * k), fill=255); leaf.putalpha(m.resize((w, h), Image.LANCZOS)); put(leaf, 'leaf-' + n, 80)
print('wall', o('door-orient-open').getpixel((8, 700)), o('door-orient-open').getpixel((8, 40)), 'pavement', o('door-orient-open').getpixel((8, 1330)), o('door-orient-open').getpixel((8, 1430)))
for i in range(3):
    put(o('circle-%d' % i).convert('RGB'), 'room-%d' % i, 78); put(o('circle-%d-tall' % i).convert('RGB'), 'room-%d-tall' % i, 76)
w = o('window'); put(w, 'window', 84); print('room wall', w.getpixel((6, 500)), w.getpixel((6, 1100)), w.getpixel((1270, 60)))
for n, z in (('pen', 420), ('seal', 260)): im = o(n); im = im.crop(im.getbbox()); im.thumbnail((z, z), Image.LANCZOS); put(im, n, 88)
