# python film/sheet.py cols width out.png in1.png in2.png ...
import sys
from PIL import Image
c,w,o,*f=sys.argv[1:]; c,w=int(c),int(w); im=[Image.open(x).convert("RGB") for x in f]
h=round(w*im[0].height/im[0].width); s=Image.new("RGB",(c*w,-(-len(im)//c)*h))
for i,x in enumerate(im): s.paste(x.resize((w,h)),(i%c*w,i//c*h))
s.save(o)
