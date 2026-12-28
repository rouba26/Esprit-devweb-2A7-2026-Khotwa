import sys
from PIL import Image
L=sys.argv[2:]; w,h=1000,567
W=Image.new('RGB',(2000,h*((len(L)+1)//2)))
for i,c in enumerate(L): W.paste(Image.open(f'../test/out/w-{c}.jpg').resize((w,h)),((i%2)*w,i//2*h))
W.save('../test/out/w-'+sys.argv[1]+'.jpg',quality=86)
