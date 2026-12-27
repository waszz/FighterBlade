# Dibuja a Namor con un equipamiento, por capas (desde esta carpeta): python armar.py glacial
# namor/{equipamiento}: su primer cuadro ampliado sobre fondo azul (OX,OY: margen en px, N: lado) redibujado con la armadura por la IA
# de Canva. Salida en public/images/equipado/{equipamiento}/{gif}: {pieza}.webp, tira con los 4 cuadros de esa pieza, y brillo-{pieza}.webp,
# su silueta. "python armar.py base" hace las mismas tiras con el cuerpo original, para los lugares sin pieza. Como todas parten el cuerpo
# por los mismos lugares, se pueden mezclar piezas de distintos equipamientos (.gif-puesto en app.css las superpone).
# M: cuanto se mueve cada parte del cuerpo en cada cuadro del gif. Para otro personaje cambian el dibujo, los poligonos, zona() y M
import os, sys, numpy as np; from PIL import Image, ImageDraw, ImageFilter
EQ=sys.argv[1]; D=sys.argv[2] if len(sys.argv)>2 else f'../../public/images/equipado/{EQ}/set-45namor_gif'; os.makedirs(D,exist_ok=True); VIEJO=EQ=='demoniaco'; K=2                      # 1 = pixeles del juego, 2 = doble detalle
OX,OY,N=(12,1,128) if VIEJO else (20,16,144); MX,MT,MB=8,14,2            # margenes: izq, arriba (espada), abajo
W,H=(103+2*MX)*K,(MT+126+MB)*K                 # lienzo de salida
def clave(im):                          # saca el fondo azul
    a=np.array(im.convert('RGB')).astype(float); d=a[...,2]-np.maximum(a[...,0],a[...,1])
    if VIEJO: al=np.clip(1-(d-25)/60,0,1); borde=np.ones(d.shape,bool)
    else:     # hay armaduras celestes: solo es fondo el azul puro, y el azul se limpia nada mas que en el borde
        al=np.clip(1-(d-95)/70,0,1); borde=np.array(Image.fromarray(((al>.5)*255).astype('uint8')).resize((512,512),0).filter(ImageFilter.MinFilter(7)).resize(d.shape[::-1],0))<128
    a[...,2]=np.where(borde,np.minimum(a[...,2],np.maximum(a[...,0],a[...,1])+12),a[...,2])
    return a,al
def chico(a,al,n,m):                    # promedio por bloques, borde duro
    h,w=al.shape; q=lambda z:np.array(Image.fromarray(z.astype('float32')).resize((n,m),Image.BOX))
    A=q(al); C=np.stack([q(a[...,c]*al)/np.maximum(A,1e-3) for c in range(3)],-1)
    r=np.dstack([np.clip(C,0,255),(A>.5)*255]).astype('uint8'); return r
arm=chico(*clave(Image.open(f'namor/{EQ if EQ!="base" else "glacial"}.'+('png' if VIEJO else 'webp')).resize((2048,2048),Image.BICUBIC)),N*K,N*K)
rgb=Image.fromarray(arm[...,:3]).filter(ImageFilter.UnsharpMask(1,70,0)); arm[...,:3]=np.array(rgb)
_g=Image.open('../../storage/app/public/posts/set-45namor_gif.gif')
def _c(i): _g.seek(i); return _g.convert('RGBA')
base=[np.array(_c(i).resize((103*K,126*K),0)) for i in range(4)]
# --- capas en coords del sprite (x,y) -> armado
antebrazo=Image.new('L',(N*K,N*K)); d=ImageDraw.Draw(antebrazo)
d.polygon([((x+OX)*K,(y+OY)*K) for x,y in [(26,33),(33,25),(46,20),(49,17),(56,18),(61,22),(61,27),(52,30),(45,37),(36,41),(29,40)]],fill=255); AB=np.array(antebrazo)>0
_a=Image.new('L',(N*K,N*K)); ImageDraw.Draw(_a).polygon([((x+OX)*K,(y+OY)*K) for x,y in [(27,33),(34,27),(38,23),(45,21),(48,17),(53,15),(60,16),(63,20),(62,26),(54,29),(48,30),(43,37),(35,41),(27,41)]],fill=255); AN=np.array(_a)>0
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
_y,_x=np.mgrid[0:N*K,0:N*K]; cuello=hueco&(_y<(OY+22)*K)&(_x>(OX+46)*K)&(_x<(OX+66)*K); fondo[cuello]=[34,30,34,255] if VIEJO else [176,118,76,255]   # sombra / piel del cuello 
if VIEJO: fondo[cuello&(((_x+_y)//K)%5==0)]=[52,46,50,255]; hueco&=~cuello
while hueco.any():
    n=hueco.copy()
    for j,i in zip(*np.where(hueco)):
        v=[(j+b,i+a) for a,b in((1,0),(0,1),(-1,0),(0,-1)) if not hueco[j+b,i+a] and not piel[j+b,i+a]]
        if v: fondo[j,i]=fondo[v[0]]; n[j,i]=False
    if (n==hueco).all(): piel[:]=False   # rodeado de piel: usa lo que haya
    hueco=n
_s=AB&~cuello
if not VIEJO: fondo[_s,:3]=(fondo[_s,:3]*.62).astype('uint8')   # sombra del brazo
def zona(x,y):  # 1 casco 2 armadura 3 guantes 4 botas 0 cuerpo
    z=np.full(x.shape,2); z[(y<17)&(x>37)&(x<63)&~((y>14)&(x>56))]=1
    if not VIEJO: z[(y<5)&(x>30)&(x<70)]=1; z[(y<11)&(x>33)&(x<70)]=1; z[(y>11)&(y<17)&((x>57)|((x<42)&(EQ=='trueno')))]=2
    z[(x>72)&(y<50)&~((x<83)&(y<31))]=3; z[y>72]=4
    if not VIEJO: z[(y>72)&(y<82)&(x>44)&(x<53)]=2   # la punta del faldon
    return z
def espiel(c):
    R,G,B=c[...,0],c[...,1],c[...,2]
    if VIEJO: return (R>140)&(G>95)&(B>65)
    q=(R>130)&(G>.58*R)&(G<.82*R)&(B>.36*R)&(B<.68*R)   # y sin motas: el dorado y el hueso tienen puntos color piel
    f=Image.fromarray((q*255).astype('uint8')).filter(ImageFilter.MedianFilter(5)); return np.array(f.filter(ImageFilter.MinFilter(9)).filter(ImageFilter.MaxFilter(13)))*q>0
T=['casco','armadura','guantes','botas']; ORDEN=['botas','casco','armadura','guantes']   # de atras para adelante
def cuerpo(i): o=np.zeros((H,W,4),'uint8'); bh,bw=base[i].shape[:2]; o[MT*K:MT*K+bh,MX*K:MX*K+bw]=base[i]; return o
def capa(i,t,propio=False):   # lo que se ve de esa pieza en ese cuadro; propio: el cuerpo original en ese lugar
    m=M[i]; dx,dy=campo(m); x,y=X-dx,Y-dy; z=zona(x,y); B=cuerpo(i); A=B if propio else toma(fondo,x,y); o=np.zeros_like(B)
    cabeza=(y<17)&(x>37)&(x<63); codo=(z==2)&(x>72)&(y>25)&(y<=72)
    mia,resto={'casco':(z==1,cabeza),'armadura':((z==2)&~(codo&(not VIEJO)),None),'guantes':((z==3)|(codo&(not VIEJO)),codo),'botas':(z==4,y>72)}[t]
    if resto is not None: q=resto&~mia; o[q]=B[q]   # el borde que esta pieza no dibuja: cuerpo, por si la de al lado es de otro equipamiento
    o[mia]=A[mia]
    if t!='guantes':   # un pixel mas por debajo de la capa de adelante: si no, al agrandarlo se ve una linea en la union
        q=(np.array(Image.fromarray((mia*255).astype('uint8')).filter(ImageFilter.MaxFilter(3)))>0)&~mia&(o[...,3]==0); o[q]=A[q]
    if t=='guantes':
        ax=m['e'][0]*np.clip((58-X)/30,0,1); ay=np.interp(X,[28,56],[m['e'][1],m['h']])   # el antebrazo de adelante
        c=B if propio else toma(arm,X-ax,Y-ay); q=toma(AN if propio else AB,X-ax,Y-ay)&(c[...,3]>0); o[q]=c[q]
    if VIEJO and t=='casco':
        f=(MT-OY+m['b'][1])*K; c0=MX*K-OX*K
        for n in range(1,5*K+1):
            fila=o[f+(0 if n==1 else 1-n)].copy(); xs=np.where(arm[0,:,3]>0)[0]+c0
            for lado_ in (xs[xs<(MX+50)*K],xs[xs>=(MX+50)*K]):
                if len(lado_)==0: continue
                an=len(lado_)*(1-n/(5*K+1)); dirr=-1 if lado_[0]>(MX+50)*K else 1
                cen=lado_.mean()+dirr*n*.35; a0=int(round(cen-an/2)); a1=max(a0+1,int(round(cen+an/2)))
                for q_ in range(a0,a1):
                    t_=(q_-a0+.5)/(a1-a0); o[f-n,q_]=arm[0,lado_[min(len(lado_)-1,int(t_*len(lado_)))]-c0]
    return o
def cuadro(i,piezas):
    o=np.zeros((H,W,4),'uint8')
    for t in ORDEN: c=capa(i,t,t not in piezas); q=c[...,3]>0; o[q]=c[q]
    return Image.fromarray(o)
for t in T:
    tira=Image.new('RGBA',(W*4,H)); [tira.paste(Image.fromarray(capa(i,t,EQ=='base')),(W*i,0)) for i in range(4)]
    tira.save(f'{D}/{t}.webp',lossless=True,method=6)
if EQ=='base': sys.exit()
# silueta de cada pieza para el reflejo: lo que es de la pieza (sin piel) en los 4 cuadros
for k,t in enumerate(T):
    m=None
    for i in range(4):
        b=np.array(cuadro(i,[])).astype(int); c=np.array(cuadro(i,[t])).astype(int)
        q=(c[...,3]>0)&((np.abs(c-b).sum(-1))>0)&~espiel(c); m=q if m is None else m&q
    M_=Image.fromarray((m*255).astype('uint8')).filter(ImageFilter.MedianFilter(3)).filter(ImageFilter.GaussianBlur(.7))
    o=Image.new('RGBA',(W,H),(255,255,255,0)); o.putalpha(M_); o.save(f'{D}/brillo-{t}.webp',lossless=True)
# armadura con guantes: el antebrazo tapa otra parte del pecho, asi que lleva su propia silueta (lo que no es del guante)
n=0
for i in range(4):
    b=np.array(cuadro(i,[])).astype(int); c=np.array(cuadro(i,['armadura','guantes'])).astype(int)
    n=n+((c[...,3]>0)&(np.abs(c-b).sum(-1)>0)&~espiel(c))
guante=np.array(Image.open(f'{D}/brillo-guantes.webp'))[...,3]>127
M_=Image.fromarray((((n>=2)&~guante&(X<72))*255).astype('uint8')).filter(ImageFilter.MedianFilter(3)).filter(ImageFilter.GaussianBlur(.7))
o=Image.new('RGBA',(W,H),(255,255,255,0)); o.putalpha(M_); o.save(f'{D}/brillo-armadura-guantes.webp',lossless=True)
print(W,H)
