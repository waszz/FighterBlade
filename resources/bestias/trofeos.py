# Recorta garra y colmillo de la hoja del usuario (la piel sale de piel.py): contorno a mano y ajuste al borde del dibujo
import site,sys,glob; sys.path.append(site.getusersitepackages())
import numpy as np
from PIL import Image,ImageDraw,ImageFilter
hoja,sal=sys.argv[1:3]; ver=sys.argv[3] if len(sys.argv)>3 else None
P={
'colmillo':((115,180),0,[(50,82),(62,64),(95,52),(180,50),(225,53),(275,58),(308,70),(313,95),(314,120),(311,150),(308,180),(285,190),(279,200),(272,280),(275,340),(285,400),(298,460),(290,464),(250,448),(205,415),(160,365),(125,310),(95,245),(78,195),(58,186),(48,165),(48,120)]),
'garra':((495,180),0,[(30,120),(38,98),(70,82),(110,80),(145,90),(158,75),(195,52),(235,45),(270,55),(305,85),(318,95),(345,82),(385,78),(425,90),(450,125),(455,170),(440,210),(420,236),(405,232),(408,290),(413,335),(430,390),(445,440),(430,440),(390,405),(350,350),(318,290),(305,232),(290,225),(283,260),(280,320),(300,390),(323,460),(305,458),(255,415),(205,350),(175,280),(160,232),(147,236),(142,300),(148,330),(165,385),(186,438),(170,436),(125,400),(80,340),(52,270),(42,208),(28,190),(27,150)])}
im=Image.open(hoja).convert('RGB'); F=520/380; V=[]
for n,((x0,y0),claro,pol) in P.items():
    c=im.crop((x0,y0,x0+350,y0+380)).resize((1400,1520),Image.LANCZOS); k=4/F # se trabaja a x4
    m=Image.new('L',c.size); ImageDraw.Draw(m).polygon([(x*k,y*k) for x,y in pol],fill=255)
    chico=m.resize((350,380)); gr=chico.filter(ImageFilter.MaxFilter(11)); er=chico.filter(ImageFilter.MinFilter(9))
    G=np.asarray(gr)>127; E=np.asarray(er)>127; lum=np.asarray(c.resize((350,380),Image.LANCZOS).convert('L')).astype(int)
    pasa=(lum<112) if claro else (lum>44); pasa&=~E
    fuera=~G
    if n=='colmillo': # un adorno del marco pegado a la esquina
        t=Image.new('L',(520,560)); ImageDraw.Draw(t).polygon([(30,30),(100,30),(100,48),(66,60),(51,75),(30,80)],fill=255); fuera|=np.asarray(t.resize((int(520/F),int(560/F))))[:380,:350]>127
    for _ in range(14): # el fondo entra desde afuera hasta el borde del dibujo
        d=fuera.copy(); d[1:]|=fuera[:-1]; d[:-1]|=fuera[1:]; d[:,1:]|=fuera[:,:-1]; d[:,:-1]|=fuera[:,1:]; fuera|=d&pasa
    b=Image.fromarray(((~fuera)*255).astype('uint8')).filter(ImageFilter.MinFilter(7)).filter(ImageFilter.MaxFilter(7)) # saca lo finito suelto
    ImageDraw.floodfill(b,(170,150),128); b=b.point(lambda v:255*(v==128))
    a=b.filter(ImageFilter.MedianFilter(5)).resize(c.size,Image.BICUBIC).filter(ImageFilter.GaussianBlur(3)).point(lambda v:max(0,min(255,int((v-128)*2.2+120))))
    g=c.convert('RGBA'); g.putalpha(a); borde=a.filter(ImageFilter.MaxFilter(17)).filter(ImageFilter.GaussianBlur(2)) # borde oscuro parejo
    fondo=Image.new('RGBA',c.size,(30,18,12,255)); fondo.putalpha(borde); g=Image.alpha_composite(fondo,g); g=g.crop(borde.point(lambda v:255*(v>60)).getbbox()); V.append((n,g))
    q=g.copy(); q.thumbnail((184,184),Image.LANCZOS); o=Image.new('RGBA',(192,192)); o.paste(q,((192-q.width)//2,(192-q.height)//2)); o.save(f'{sal}/{n}.webp',quality=90,method=6)
if ver:
    t=Image.new('RGB',(1500,560),(120,40,130))
    for i,(n,g) in enumerate(V):
        z=g.copy(); z.thumbnail((480,480)); t.paste(z,(i*500+10,5),z); z=g.copy(); z.thumbnail((40,40),Image.LANCZOS); t.paste(z,(i*500+10,510),z)
    t.save(ver)
