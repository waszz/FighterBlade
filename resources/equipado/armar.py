# Viste a Namor con el equipamiento demoniaco: python armar.py 2 ../../public/images/equipado/demoniaco/set-45namor_gif (desde esta carpeta)
# namor/vestido.png: su primer cuadro (128x128 ampliado, con OX,OY de margen, fondo azul) redibujado con la armadura por la IA de Canva.
# M: cuanto se mueve cada parte del cuerpo en cada cuadro del gif. Para otro personaje cambian el dibujo, los poligonos, zona() y M
import sys, numpy as np; from PIL import Image, ImageDraw, ImageFilter
K=int(sys.argv[1])                      # 1 = pixeles del juego, 2 = doble detalle
OX,OY=12,1; MX,MT,MB=6,10,2            # margenes: izq, arriba (espada), abajo
W,H=115*K,(MT+126+MB)*K                 # lienzo de salida
DUR=[250,160,250,170]
def clave(im):                          # saca el fondo azul
    a=np.array(im.convert('RGB')).astype(float); d=a[...,2]-np.maximum(a[...,0],a[...,1])
    al=np.clip(1-(d-25)/60,0,1); a[...,2]=np.minimum(a[...,2],np.maximum(a[...,0],a[...,1])+12)
    return a,al
def chico(a,al,n,m):                    # promedio por bloques, borde duro
    h,w=al.shape; q=lambda z:np.array(Image.fromarray(z.astype('float32')).resize((n,m),Image.BOX))
    A=q(al); C=np.stack([q(a[...,c]*al)/np.maximum(A,1e-3) for c in range(3)],-1)
    r=np.dstack([np.clip(C,0,255),(A>.5)*255]).astype('uint8'); return r
arm=chico(*clave(Image.open('namor/vestido.png')),128*K,128*K)
rgb=Image.fromarray(arm[...,:3]).filter(ImageFilter.UnsharpMask(1,70,0)); arm[...,:3]=np.array(rgb)
_g=Image.open('../../storage/app/public/posts/set-45namor_gif.gif')
def _c(i): _g.seek(i); return _g.convert('RGBA')
base=[np.array(_c(i).resize((103*K,126*K),0)) for i in range(4)]
# --- capas en coords del sprite (x,y) -> armado
antebrazo=Image.new('L',(128*K,128*K)); d=ImageDraw.Draw(antebrazo)
d.polygon([((x+OX)*K,(y+OY)*K) for x,y in [(26,33),(33,25),(46,20),(49,17),(56,18),(61,22),(61,27),(52,30),(45,37),(36,41),(29,40)]],fill=255); AB=np.array(antebrazo)>0
_a=Image.new('L',(128*K,128*K)); ImageDraw.Draw(_a).polygon([((x+OX)*K,(y+OY)*K) for x,y in [(27,33),(34,27),(38,23),(45,21),(48,17),(53,15),(60,16),(63,20),(62,26),(54,29),(48,30),(43,37),(35,41),(27,41)]],fill=255); AN=np.array(_a)>0
M={0:dict(b=(0,0),c=(0,0),p=(0,0),h=0,e=(0,0)),1:dict(b=(0,1),c=(1,0),p=(-1,-1),h=3,e=(-1,1)),2:dict(b=(0,2),c=(2,1),p=(-1,-1),h=5,e=(-2,2))}; M[3]=M[1]
yy,xx=np.mgrid[0:H,0:W]; X=(xx+.5)/K-MX; Y=(yy+.5)/K-MT          # coords sprite de cada pixel de salida
def campo(m):
    bx,by=m['b']; t=[58,68,78,86]; 
    dx=np.interp(X,t,[bx,m['c'][0],m['c'][0],m['p'][0]]); dy=np.interp(X,t,[by,m['c'][1],m['c'][1],m['p'][1]])
    q=np.clip((50-Y)/4,0,1); return bx+(dx-bx)*q, by+(dy-by)*q
def toma(img,x,y):
    i=np.floor((x+OX)*K+1e-6).astype(int); j=np.floor((y+OY)*K+1e-6).astype(int); ok=(i>=0)&(j>=0)&(i<img.shape[1])&(j<img.shape[0])
    r=np.zeros(x.shape+img.shape[2:],img.dtype); r[ok]=img[j[ok],i[ok]]; return r
# pecho sin antebrazo: se rellena con lo de al lado para cuando el brazo se corre
fondo=arm.copy(); hueco=AB.copy(); piel=(arm[...,0]>150)&(arm[...,1]>105)&(arm[...,2]>70)&~AB
_y,_x=np.mgrid[0:128*K,0:128*K]; cuello=hueco&(_y<(OY+22)*K)&(_x>(OX+46)*K)&(_x<(OX+66)*K); fondo[cuello]=[34,30,34,255]; fondo[cuello&(((_x+_y)//K)%5==0)]=[52,46,50,255]; hueco&=~cuello
while hueco.any():
    n=hueco.copy()
    for j,i in zip(*np.where(hueco)):
        v=[(j+b,i+a) for a,b in((1,0),(0,1),(-1,0),(0,-1)) if not hueco[j+b,i+a] and not piel[j+b,i+a]]
        if v: fondo[j,i]=fondo[v[0]]; n[j,i]=False
    if (n==hueco).all(): piel[:]=False   # rodeado de piel: usa lo que haya
    hueco=n
def zona(x,y):  # 1 casco 2 armadura 3 guantes 4 botas 0 cuerpo
    z=np.full(x.shape,2); z[(y<17)&(x>37)&(x<63)&~((y>14)&(x>56))]=1
    z[(x>72)&(y<50)&~((x<83)&(y<31))]=3; z[y>72]=4; return z
def cuadro(i,piezas):
    o=np.zeros((H,W,4),'uint8'); bh,bw=base[i].shape[:2]; o[MT*K:MT*K+bh,MX*K:MX*K+bw]=base[i]
    m=M[i]; dx,dy=campo(m); x,y=X-dx,Y-dy; z=zona(x,y); A=toma(fondo,x,y)
    for n,k in(('casco',1),('armadura',2),('guantes',3),('botas',4)):
        if n in piezas: q=z==k; o[q]=A[q]
    if 'armadura' in piezas or 'guantes' in piezas:
        ax=m['e'][0]*np.clip((58-X)/30,0,1); ay=np.interp(X,[28,56],[m['e'][1],m['h']])
        c=toma(arm,X-ax,Y-ay); q=toma(AB,X-ax,Y-ay)&(c[...,3]>0)
        if 'guantes' not in piezas:   # su propio brazo, del gif original, adelante de la armadura
            c=np.zeros_like(o); c[MT*K:MT*K+bh,MX*K:MX*K+bw]=base[i]; q=toma(AN,X-ax,Y-ay)&(c[...,3]>0)

        o[q]=c[q]
    if 'casco' in piezas:
        f=(MT-OY+m['b'][1])*K; c0=MX*K-OX*K
        for n in range(1,5*K+1):
            fila=o[f+(0 if n==1 else 1-n)].copy(); xs=np.where(arm[0,:,3]>0)[0]+c0
            for lado_ in (xs[xs<(MX+50)*K],xs[xs>=(MX+50)*K]):
                if len(lado_)==0: continue
                an=len(lado_)*(1-n/(5*K+1)); dirr=-1 if lado_[0]>(MX+50)*K else 1
                cen=lado_.mean()+dirr*n*.35; a0=int(round(cen-an/2)); a1=max(a0+1,int(round(cen+an/2)))
                for q_ in range(a0,a1):
                    t_=(q_-a0+.5)/(a1-a0); o[f-n,q_]=arm[0,lado_[min(len(lado_)-1,int(t_*len(lado_)))]-c0]
    im=Image.fromarray(o)
    return im
def gif(nom,piezas):
    F=[cuadro(i,piezas) for i in range(4)]
    tira=Image.new('RGB',(W*4,H)); [tira.paste(f.convert('RGB'),(W*i,0)) for i,f in enumerate(F)]
    pal=tira.quantize(255,dither=0); G=[]
    for f in F:
        p=f.convert('RGB').quantize(palette=pal,dither=0); a=np.array(p); a[np.array(f)[...,3]==0]=255; g=Image.fromarray(a,'P'); g.putpalette((pal.getpalette()+[0]*768)[:765]+[0,0,0]); G.append(g)
    G[0].save(nom,save_all=True,append_images=G[1:],duration=DUR,loop=0,transparency=255,disposal=2,optimize=False); return F

import itertools
D=sys.argv[2]; T=['casco','armadura','guantes','botas']
for n in range(1,5):
    for p in itertools.combinations(T,n): gif(f"{D}/{''.join(t[0] for t in p)}.gif",list(p))
# silueta de cada pieza para el reflejo: lo que es de la pieza (sin piel) en los 4 cuadros
hoja=Image.new('RGB',(W*4,H),(40,40,60))
for k,t in enumerate(T):
    m=None
    for i in range(4):
        b=np.array(cuadro(i,[])).astype(int); c=np.array(cuadro(i,[t])).astype(int)
        q=(c[...,3]>0)&((np.abs(c-b).sum(-1))>0)&~((c[...,0]>140)&(c[...,1]>95)&(c[...,2]>65)); m=q if m is None else m&q
    M_=Image.fromarray((m*255).astype('uint8')).filter(ImageFilter.MedianFilter(3)).filter(ImageFilter.GaussianBlur(.7))
    o=Image.new('RGBA',(W,H),(255,255,255,0)); o.putalpha(M_); o.save(f'{D}/brillo-{t}.webp',lossless=True); hoja.paste(o,(k*W,0),o)
# armadura con guantes: el antebrazo tapa otra parte del pecho, asi que lleva su propia silueta (lo que no es del guante)
n=0
for i in range(4):
    b=np.array(cuadro(i,[])).astype(int); c=np.array(cuadro(i,['armadura','guantes'])).astype(int)
    n=n+((c[...,3]>0)&(np.abs(c-b).sum(-1)>0)&~((c[...,0]>140)&(c[...,1]>95)&(c[...,2]>65)))
guante=np.array(Image.open(f'{D}/brillo-guantes.webp'))[...,3]>127
M_=Image.fromarray((((n>=2)&~guante&(X<72))*255).astype('uint8')).filter(ImageFilter.MedianFilter(3)).filter(ImageFilter.GaussianBlur(.7))
o=Image.new('RGBA',(W,H),(255,255,255,0)); o.putalpha(M_); o.save(f'{D}/brillo-armadura-guantes.webp',lossless=True)
print(W,H)
