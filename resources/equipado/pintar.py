# Repinta hojas de equipamientos (1024x1024, 3x2) con otros colores, antes de iconos.py: python resources/equipado/pintar.py <carpeta>
# Lee original-{clave}.png y guarda {clave}.png. Cambia tono y saturacion y deja las luces y sombras del dibujo
import sys, numpy as np; from PIL import Image, ImageDraw, ImageFilter
D=sys.argv[1]+'/'; PIEZAS='casco armadura arma guantes botas reliquia'.split()
s=lambda v,a,b:(lambda t:t*t*(3-2*t))(np.clip((v-a)/(b-a),0,1))
def hsv(a):
    M,m=a.max(2),a.min(2); c=M-m; r,g,b=a[...,0],a[...,1],a[...,2]; q=np.where(c==0,1,c)
    h=np.where(M==r,((g-b)/q)%6,np.where(M==g,(b-r)/q+2,(r-g)/q+4))*60; return h,np.where(M==0,0,c/np.where(M==0,1,M)),M
def rgb(h,sa,v):
    f=lambda n:(lambda k:v-v*sa*np.clip(np.minimum(k,4-k),0,1))((n+h/60)%6); return np.stack([f(5),f(3),f(1)],2)
def tinte(a,m,h,sa,luz=1,gama=1):   # donde m: ese tono; lo muy brillante queda casi blanco
    v=np.clip((a.max(2)**gama)*luz,0,1); return a*(1-m[...,None])+rgb(np.full(v.shape,float(h)),sa*(1-.55*s(v,.72,1)),v)*m[...,None]
borroso=lambda c,r:np.asarray(Image.fromarray((c*255).astype('uint8')).filter(ImageFilter.GaussianBlur(r))).astype(float)/255
suave=lambda m:np.asarray(Image.fromarray((m*255).astype('uint8')).filter(ImageFilter.MedianFilter(5)).filter(ImageFilter.GaussianBlur(1.2)))/255.
for n in('hierro','patriota','garras'):
    a=np.asarray(Image.open(D+f'original-{n}.png').convert('RGB')).astype(float)/255; o=a.copy()
    for i,k in enumerate(PIEZAS):
        z=(slice(512*(i//3),512*(i//3)+512),slice([0,341,682][i%3],[341,682,1024][i%3])); c=a[z]; h,sa,v=hsv(c)
        if n!='garras': h,sa,_=hsv(borroso(c,3))   # el color se decide por zona: un brillo blanco es del metal que lo rodea
        azul=suave(((h>185)&(h<260)&(sa>.28)).astype(float)); calido=suave(((h<52)|(h>345))*s(sa,.3,.42))*(1-azul); gris=(1-azul)*(1-calido)
        yy,xx=np.mgrid[:c.shape[0],:c.shape[1]]
        if n=='hierro':
            luz=np.asarray(Image.fromarray((azul*255).astype('uint8')).filter(ImageFilter.GaussianBlur(9)))/255.; gris=gris*(1-s(luz,.12,.3)); calido=calido*(1-s(luz,.55,.8))
            if k=='arma': gris=gris*(1-s(xx,95,60)*s(yy,235,215))   # el humo
            if k=='reliquia': gris=gris*s(yy,150,120)   # adentro del engranaje, todo azul
            r=tinte(tinte(c,gris,356,.86,1.05,.8),calido,43,.78,1.2,.85)
        elif n=='patriota':
            if k=='arma':     # escudo: aro rojo, aro blanco, centro azul
                w=v>.15; cy,cx=(yy[w].min()+yy[w].max())/2,(xx[w].min()+xx[w].max())/2; R=np.hypot(yy-cy,xx-cx)/((xx[w].max()-xx[w].min())/2)
                fuera=s(R,.79,.81); medio=s(R,.5,.52)*(1-fuera); r=tinte(c,fuera,356,.85,1.1,.8); r=tinte(r,medio*azul,0,.03,1.5,.75); r=tinte(r,medio*gris,356,.85,1.1,.8)
                r=tinte(r,(1-s(R,.5,.52))*s(R,.37,.4),220,.8,1.1,.8)
            elif k in('guantes','botas'): r=tinte(c,gris,356,.82,1.05,.8); r=tinte(r,calido,0,.04,1.5,.8)
            elif k=='casco': r=tinte(c,azul*(xx+yy*0>0)*(1-s(xx,0,1)*0),220,.85,1.05,.9); pl=azul*np.clip(s(yy,250,235)+s(xx,250,262),0,1); r=tinte(r,pl,356,.85,1.15,.8); r=tinte(r,gris,210,.06,1.15,.9)
            elif k=='armadura': r=tinte(c,gris*s(yy,345,360),356,.82,1.05,.8); r=tinte(r,calido,0,.03,1.5,.8)
            else: r=tinte(c,gris*s(v,.02,.1),43,.72,1.15,.85)
        else:
            cuero=suave(((h<48)|(h>350))*s(sa,*((.4,.5) if k=='armadura' else (.5,.62)))); hueso=s(v,.6,.72)*(sa<(.4 if k=='armadura' else .62)); piel=(1-cuero)*(1-hueso)
            if k in('guantes','botas'): r=tinte(c,(1-hueso),219,.78,1.25,.8); r=tinte(r,(1-cuero)*(1-hueso)*(s(yy,280,300) if k=='guantes' else np.clip(s(yy,115,95)+0,0,1)),46,.85,1.6,.75)
            elif k=='reliquia': r=c
            elif k=='casco': r=tinte(tinte(c,cuero*s(yy,270,300),46,.88,1.5,.75),piel*(1-s(yy,300,330)*0),217,.6,1.1,.9)
            elif k=='armadura': r=tinte(tinte(c,cuero,46,.88,1.45,.75),piel,219,.75,1.35,.8)
            else: r=tinte(c,cuero*(1-s(xx,170,190)*s(yy,270,280)),46,.88,1.45,.75)
        o[z]=np.where(v[...,None]<.06,c,r)
    Image.fromarray((o.clip(0,1)*255).astype('uint8')).save(D+n+'.png')
# La capucha del ninja es casi tan oscura como el fondo: se recorta por su contorno
i=Image.open(D+'original-ninja.png').convert('RGB'); m=Image.new('L',i.size,255); d=ImageDraw.Draw(m); d.rectangle((0,0,366,512),fill=0)
d.polygon([(76,150),(92,115),(130,90),(180,82),(230,92),(254,125),(258,205),(285,235),(362,228),(340,252),(360,290),(354,342),(305,300),(262,268),(262,295),(300,325),(340,372),(270,395),(235,400),(200,440),(165,432),(120,458),(100,412),(78,405),(62,372),(45,355),(88,325),(108,300),(86,262),(78,220),(70,180)],fill=255)
i.paste((0,0,0),mask=m.point(lambda v:255-v)); i.save(D+'ninja.png')
