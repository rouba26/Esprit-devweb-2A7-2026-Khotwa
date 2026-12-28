# python test/peek.py out.png name name ... : puts pictures side by side on grey
import sys, os
from PIL import Image
here = os.path.dirname(os.path.abspath(__file__)); ims = [Image.open(os.path.join(here, 'out', n + '.webp')).convert('RGBA') for n in sys.argv[2:]]
H = 620; ims = [i.resize((round(i.width * H / i.height), H)) for i in ims]; o = Image.new('RGB', (sum(i.width for i in ims), H), (150, 175, 190)); x = 0
for i in ims: o.paste(i, (x, 0), i); x += i.width
o.save(sys.argv[1])
