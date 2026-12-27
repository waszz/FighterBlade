# python gato.py {carpeta del juego} [ver.png]: anima al Gato Ninja (gato.png, la pose de la hoja que hizo el usuario con IA).
# Está quieto: respira, parpadea y se le mueven la bufanda y la cola. Cada parte es una capa que se ondula desde donde nace.
import sys,os; from PIL import Image,ImageFilter,ImageDraw; import numpy as np
J=sys.argv[1]+'/public/images/'; N,LADO,ESC=20,264,.32
base=np.asarray(Image.open(os.path.dirname(os.path.abspath(__file__))+'/gato.png').convert('RGBA')).astype(float); H,W=base.shape[:2]; Y,X=np.mgrid[:H,:W].astype(float)
r,g,b,al=[base[...,k] for k in range(4)]; vis=al>40; oscuro=np.maximum(np.maximum(r,g),b)<75
def flood(m,p):
    z=np.zeros_like(m); z[p]=m[p]
    while True:
        q=z.copy(); q[1:]|=z[:-1]; q[:-1]|=z[1:]; q[:,1:]|=z[:,:-1]; q[:,:-1]|=z[:,1:]; q&=m
        if (q==z).all(): return z
        z=q
gordo=lambda m,n:np.asarray(Image.fromarray((m*255).astype('uint8')).filter(ImageFilter.MaxFilter(n)))>0
rojo=vis&(r>75)&(r>1.9*g)&(r>1.5*b)&(X<204)&(Y>188)&(Y>188+.55*(X-110)); bufanda=rojo|(gordo(rojo,13)&vis&(oscuro|(al<250))&(X<200)&(Y>186))
claro=vis&~oscuro&(X<206)&(Y>296)&(mx:=np.minimum(np.minimum(r,g),b)>90); cola=flood(claro,(340,75)); cola=(cola|(gordo(cola,13)&vis&(oscuro|(al<250))&(X<200)))&~bufanda
suelto=vis&~bufanda&~cola&~flood(vis&~bufanda&~cola,(170,220)); bajo=(Y>318)|((Y>285)&(X<130)); cola|=suelto&bajo; bufanda|=suelto&~bajo&(Y>200)     # orillas que quedaron solas
capa=lambda m:np.dstack([base[...,:3],al*m]); CUERPO,BUF,COLA=capa(~(bufanda|cola)),capa(bufanda),capa(cola)
def mover(c,dx,dy):   # muestreo bilineal con el alfa premultiplicado
    p=c.copy(); p[...,:3]*=p[...,3:]/255; sx,sy=np.clip(X-dx,0,W-1.001),np.clip(Y-dy,0,H-1.001); i,j=sy.astype(int),sx.astype(int); f,h=(sy-i)[...,None],(sx-j)[...,None]
    return (p[i,j]*(1-h)+p[i,j+1]*h)*(1-f)+(p[i+1,j]*(1-h)+p[i+1,j+1]*h)*f
suave=lambda v,a,b:(lambda t:t*t*(3-2*t))(np.clip((v-a)/(b-a),0,1))
OJOS=((288.5,176,35,38),(362,175,21.5,38))
def ojos(c,cierre):
    if not cierre: return c
    o=c.copy(); azul=(b>1.5*r)&(b>70)&(g<90)
    for cx,cy,rx,ry in OJOS:
        d=((X-cx)/rx)**2+((Y-cy)/ry)**2<1; corte=cy-ry+2*ry*(cierre if cierre<1 else 2); m=d&~(azul&(Y>cy+12))&(Y<corte)
        o[m,:3]=(250,243,241); o[m&(Y>cy+ry*.35),:3]=(226,218,230)
        if cierre<1: lin=d&(abs(Y-corte)<3.2)
        else: lin=(abs(X-cx)<rx*.86)&(abs(Y-(cy+1+13*((X-cx)/(rx*.86))**2))<3.6)     # arquito
        o[lin,:3]=(12,9,20)
    return o
def cuadro(f,cierre):
    T=2*np.pi*f/N; res=.5-.5*np.cos(T); alto=1-suave(Y,300,455); cab=1-suave(Y,215,275)
    dy=-(4.2*alto+2.2*cab)*res; dx=(X-262)*.016*res*suave(Y,255,320)*(1-suave(Y,380,450))
    w=np.clip((204-X)/170,0,1); yb=(14*np.sin(T-2.9*w)+4*np.sin(2*T-5*w))*w**1.25-4.2*res
    v=np.clip((432-Y)/130,0,1)*suave(-X,-205,-150); xc=11*np.sin(T-2.2*v)*v**1.2
    capas=[mover(COLA,xc,0),mover(BUF,0,yb),mover(ojos(CUERPO,cierre),dx,dy)]
    s=np.zeros((H,W,4))
    for c in capas: s=c+s*(1-c[...,3:]/255)
    p=s; t=(round(W*ESC),round(H*ESC))
    p=np.stack([np.asarray(Image.fromarray(p[...,k].astype('float32'),'F').resize(t,Image.LANCZOS)) for k in range(4)],-1); a=p[...,3:].clip(0,255); p[...,:3]=p[...,:3]*255/np.maximum(a,1); p[...,3:]=a
    return Image.fromarray(p.clip(0,255).astype('uint8'),'RGBA')
F=[cuadro(f,{12:.5,13:1,14:1,15:.5}.get(f,0)) for f in range(N)]; pie=max(f.getchannel('A').point(lambda v:255*(v>100)).getbbox()[3] for f in F); bb=F[0].getbbox(); print(F[0].size,bb,pie)
def caja(f): q=Image.new('RGBA',(LADO,pie)); q.paste(f,((LADO-f.width)//2,0)); return q
F=[caja(f) for f in F]; I=[f.transpose(Image.FLIP_LEFT_RIGHT) for f in F]   # x-mascota los da vuelta
I[0].save(J+'mascotas/gato.webp',save_all=True,append_images=I[1:],duration=100,loop=0,quality=80,method=4); I[0].save(J+'mascotas/gato-quieta.webp',quality=92); print(os.path.getsize(J+'mascotas/gato.webp'))
i=Image.fromarray(base.astype('uint8'),'RGBA'); i=i.crop(i.getbbox()); k=240/max(i.size); i=i.resize((round(i.width*k),round(i.height*k)),Image.LANCZOS); q=Image.new('RGBA',(256,256)); q.paste(i,((256-i.width)//2,(256-i.height)//2))
h=q.getchannel('A').filter(ImageFilter.MaxFilter(9)).filter(ImageFilter.GaussianBlur(6)).point(lambda v:int(v*.9)); s=Image.new('RGBA',(256,256),(255,70,80,0)); s.putalpha(h); Image.alpha_composite(s,q).save(J+'botin/mascota-gato.webp',quality=93)
if len(sys.argv)>2:
    o=Image.new('RGB',(1590,960),(120,150,120))
    for n,f in enumerate((0,3,5,8,10,12,13,15,17,19,1,2)): o.paste(F[f],(n%6*264,n//6*240),F[f])
    for n,m in enumerate((COLA,BUF,CUERPO)): c=Image.fromarray(m.astype('uint8'),'RGBA').resize((360,463)); o.paste(c,(n*380,490),c)
    o.save(sys.argv[2])
