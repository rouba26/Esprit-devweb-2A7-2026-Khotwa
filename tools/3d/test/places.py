# Sizes the objects of section 6 of room.js for assets/places/. Run after: node test/still.mjs "plate,cal,bell,pot-,packet-,trowel,lamp,chair-,cork,pin-,badge-,megaphone" room
from PIL import Image
import os
here = os.path.dirname(os.path.abspath(__file__)); src = os.path.join(here, 'out'); dst = os.path.join(here, '../../../assets/places'); os.makedirs(dst, exist_ok=True)
SIZE = {'plate': 640, 'cal': 560, 'bell': 320, 'trowel': 300, 'lamp': 420, 'cork': 700, 'megaphone': 560,
        **{'pot-' + k: 380 for k in ('terra', 'teal', 'cream')}, **{'packet-' + k: 420 for k in ('tabac', 'alcool', 'drogues', 'autre')},
        **{'chair-' + k: 560 for k in ('blue', 'orange', 'teal')}, **{'pin-' + k: 90 for k in 'abcd'}, **{'badge-' + k: 220 for k in ('a', 'b', 'c', 'd', 'e', 'off')}}
t = 0
for n, w in SIZE.items():
    im = Image.open(os.path.join(src, n + '.webp')).convert('RGB' if n == 'cork' else 'RGBA'); im = im.resize((w, round(im.height * w / im.width)), Image.LANCZOS)
    f = os.path.join(dst, n + '.webp'); im.save(f, quality=62 if n == 'cork' else 84, method=6); t += os.path.getsize(f)
print(len(SIZE), 'pictures', t // 1024, 'KB')
