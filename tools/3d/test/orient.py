# Sizes the Smart Orientation pictures of room.js for assets/orient/. Run after: node test/still.mjs "sign,book,compass,needle,key,cup,desk,shelf" room
from PIL import Image
import os
here = os.path.dirname(os.path.abspath(__file__)); src = os.path.join(here, 'out'); dst = os.path.join(here, '../../../assets/orient'); os.makedirs(dst, exist_ok=True)
SIZE = {'sign-post': 260, 'sign-a': 760, 'sign-b': 760, 'sign-c': 760, 'book-alcool': 440, 'book-drogues': 440, 'book-general': 440, 'book-complet': 440, 'compass': 760, 'needle': 100, 'key': 320, 'cup': 380, 'desk': 1700, 'shelf': 1600}
for n, w in SIZE.items():
    im = Image.open(os.path.join(src, n + '.webp')).convert('RGB' if n == 'desk' else 'RGBA'); im = im.resize((w, round(im.height * w / im.width)), Image.LANCZOS)
    f = os.path.join(dst, n + '.webp'); im.save(f, quality=72 if n == 'desk' else 84, method=6); print(n, im.size, os.path.getsize(f) // 1024, 'KB')
