import sys, numpy as np; from PIL import Image, ImageFilter, ImageDraw, ImageOps, ImageEnhance
im=Image.open(sys.argv[1]+'/iconos.png').convert('RGB'); D='public/images/botin/'
C={'casco':(20,350,640,1000),'armadura':(700,350,1350,1010),'arma':(1345,350,2048,1020),'guantes':(20,1040,690,1640),'botas':(760,1020,1260,1680),'reliquia':(1420,1020,2000,1680)}
def cortar(b):
    c=im.crop(b); a=np.asarray(c).max(2)
    m=Image.fromarray(((a>24)*255).astype('uint8')).filter(ImageFilter.MaxFilter(7)).filter(ImageFilter.MinFilter(7))
    p=ImageOps.expand(m,4,0); ImageDraw.floodfill(p,(0,0),128); al=Image.fromarray(((np.asarray(p)[4:-4,4:-4]!=128)*255).astype('uint8')).filter(ImageFilter.MinFilter(3)).filter(ImageFilter.MedianFilter(5)).filter(ImageFilter.GaussianBlur(1.2))
    o=ImageEnhance.Brightness(c).enhance(1.12).convert('RGBA'); o.putalpha(al); o=o.crop(al.point(lambda v:255*(v>60)).getbbox()); o.thumbnail((226,226),Image.LANCZOS)
    f=Image.new('RGBA',(256,256)); f.paste(o,((256-o.width)//2,(256-o.height)//2)); return f
def halo(f,col):
    g=Image.new('RGBA',f.size,col+(0,)); g.putalpha(f.getchannel('A').filter(ImageFilter.MaxFilter(7)).filter(ImageFilter.GaussianBlur(7)).point(lambda v:int(v*.75))); g.alpha_composite(f); return g
H=[]
for k,b in C.items():
    f=cortar(b); g=halo(f,(190,20,20)); g.save(D+f'demoniaco-{k}.webp',quality=90); H.append(g)
    if k in('guantes','botas'):
        t={'guantes':(249,140,60),'botas':(45,200,180)}[k]; l=np.asarray(ImageOps.autocontrast(f.convert('L'))).astype(float)/255; l=.2+.8*l**.7
        r=np.dstack([np.clip(l*v,0,255) for v in t]+[np.asarray(f.getchannel('A'))*.62]).astype('uint8'); r=Image.fromarray(r); r.save(D+f'ranura-{k}.webp',quality=90); H.append(r)
for k in('arma','casco'): H.append(Image.open(D+f'ranura-{k}.webp').convert('RGBA')); 
o=Image.new('RGB',(150*len(H),150),(20,24,34))
for i,h in enumerate(H): h=h.resize((150,150)); o.paste(h,(i*150,0),h)
o.save(sys.argv[1]+'/ic2.png')
