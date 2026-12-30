# python companion/sheet.py columns width name... : several pictures of test/out/ on one sheet
import sys
from PIL import Image
c,w=int(sys.argv[1]),int(sys.argv[2]); I=[Image.open(f'test/out/{n}.webp').convert('RGB') for n in sys.argv[3:]]; I=[i.resize((w,round(i.height*w/i.width))) for i in I]; h=max(i.height for i in I)
S=Image.new('RGB',(c*(w+8),-(-len(I)//c)*(h+8)),'#fff'); [S.paste(m,((k%c)*(w+8),(k//c)*(h+8))) for k,m in enumerate(I)]; S.save('test/out/c-sheet.jpg',quality=90)
