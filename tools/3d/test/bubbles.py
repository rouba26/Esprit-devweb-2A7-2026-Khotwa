"""python bubbles.py : packs out/bu-*.webp into assets/scenes/bubbles/ (after: node test/still.mjs bu- bubbles)."""
import os
from PIL import Image, ImageFilter, ImageChops
here = os.path.dirname(os.path.abspath(__file__)); out = os.path.join(here, 'out', ''); to = os.path.join(here, '../../../assets/scenes/bubbles/'); os.makedirs(to, exist_ok=True)
def save(im, n, q=88): im.save(to + n + '.webp', quality=q, method=6, alpha_quality=92); print(n, im.size, os.path.getsize(to + n + '.webp') // 1024, 'KB')
for n in ('big', 'small'): im = Image.open(out + f'bu-{n}.webp').convert('RGBA'); save(im.resize((im.width * 3 // 4, im.height * 3 // 4), Image.LANCZOS), n)
# the dot keeps a small shadow under it, so it sits on the bubble
d = Image.open(out + 'bu-dot.webp').convert('RGBA'); s = Image.new('RGBA', d.size, (3, 40, 44, 0)); s.putalpha(ImageChops.offset(d.getchannel('A'), 5, 9).filter(ImageFilter.GaussianBlur(5)).point(lambda v: int(v * .55))); s.alpha_composite(d); save(s, 'dot')
