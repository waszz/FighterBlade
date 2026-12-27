# python -I dragoncito.py {carpeta pets-free-sampler} {carpeta del juego} {carpeta de paquetes de python} [ver.png]: el Dragoncito volando.
# De la caminata del paquete se usan solo las alas y la cola de cada cuadro; el cuerpo es siempre el mismo, así no camina.
import sys; sys.path.append(sys.argv[3])
from PIL import Image,ImageFilter; import numpy as np
D,J=sys.argv[1]+'/dragonling/',sys.argv[2]+'/public/images/'; L,QUIETO=88,3
t=Image.open(D+'walk_4dir.png').convert('RGBA'); F=[np.asarray(t.crop((i*L,2*L,(i+1)*L,3*L))) for i in range(12)]   # la fila que mira a la derecha
y,x=np.mgrid[:L,:L]
alas=np.where(y<37,x<33,np.where(y<58,x<40,(x<35)&(y<61)))|((x>64)&(y<54))|((x>61)&(y>46)&(y<54))
tope=lambda a:np.where((a[...,3]>99)&(x>36)&(x<62))[0].min()
def corre(a,dy): return np.roll(a,dy,0)
base=F[QUIETO]; R=[]
for i,a in enumerate(F):
    a=corre(a,tope(base)-tope(a)); c=np.where(alas[...,None],a,base)
    q=np.zeros((L+6,L,4),'uint8'); s=3+round(2*np.cos(2*np.pi*(i-1)/12)); q[s:s+L]=c; R.append(Image.fromarray(q,'RGBA'))      # sube cuando las alas bajan
pie=max(f.getbbox()[3] for f in R); I=[f.crop((0,0,L,pie)).transpose(Image.FLIP_LEFT_RIGHT) for f in R]   # x-mascota los da vuelta
I[0].save(J+'mascotas/dragoncito.webp',save_all=True,append_images=I[1:],duration=75,loop=0,lossless=True); I[0].save(J+'mascotas/dragoncito-quieta.webp',lossless=True)
i=Image.open(D+'still.png').convert('RGBA'); i=i.crop(i.getbbox()); k=232//max(i.size); i=i.resize((i.width*k,i.height*k),0); q=Image.new('RGBA',(256,256)); q.paste(i,((256-i.width)//2,(256-i.height)//2))
h=q.getchannel('A').filter(ImageFilter.MaxFilter(9)).filter(ImageFilter.GaussianBlur(6)).point(lambda v:int(v*.9)); s=Image.new('RGBA',(256,256),(255,80,30,0)); s.putalpha(h); Image.alpha_composite(s,q).save(J+'botin/mascota-dragoncito.webp',lossless=True)
if len(sys.argv)>4:
    o=Image.new('RGB',(1760,1410),(110,150,110))
    for n,f in enumerate(R): f=f.resize((440,470),0); o.paste(f,(n%4*440,n//4*470),f)
    o.save(sys.argv[4])
