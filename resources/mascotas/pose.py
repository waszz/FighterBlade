# python pose.py {carpeta del juego} [ver.png [solo estas...]]: anima las poses de M (un png cada una, mirando a la derecha).
# Quietos en el lugar: respiran, parpadean y mueven la cola. Las medidas son en px de cada pose.
import sys,os; from PIL import Image,ImageFilter; import numpy as np
J=sys.argv[1]+'/public/images/'; AQUI=os.path.dirname(os.path.abspath(__file__)); N=20
suave=lambda v,a,b:(lambda t:t*t*(3-2*t))(np.clip((v-a)/(b-a),0,1))
def cola_tigrillo(X,Y,T):   # larga: ondula desde donde nace, abajo
    v=np.clip((192-Y)/110,0,1); return (X<np.where(Y<115,52,np.where(Y<150,43,37)))*4.6*np.sin(T-2.2*v)*v**1.2
def cola_bulldog(X,Y,T):    # cortita: la menea rápido
    return 2.2*np.sin(3*T)*suave(-X,-68,-52)*suave(-Y,-132,-112)
def cola_lobo(X,Y,T):
    v=np.clip((108-Y)/75,0,1); return (X<np.where(Y<78,88,64))*5*np.sin(T-1.6*v)*v**1.3
def cola_brasas(X,Y,T):     # la cola, y las llamas que además titilan
    v=np.clip((150-Y)/85,0,1); cola=X<np.where(Y<105,74,np.where(Y<135,64,58))
    return cola*(4*np.sin(T-2*v)*v**1.2+1.6*np.sin(3*T-Y/5)*np.clip((62-Y)/30,0,1))+(X>95)*1.8*np.sin(3*T-Y/4)*np.clip((35-Y)/14,0,1)
# Las de mover: devuelven (dx,dy) en vez de solo dx
def alas_halcon(X,Y,T):     # las dos alas apenas suben y bajan
    return 0*X,5*np.sin(T)*(np.clip((86-X)/76,0,1)*(Y<165)+np.clip((X-235)/60,0,1)*(Y<102+(X-240)*.35))
def ala_grifo(X,Y,T):       # el ala y la cola, que casi se tocan, van juntas
    cuerpo=suave(X,58,82)*suave(Y,95,135); return 0*X,6*np.sin(T)*np.clip((150-X)/140,0,1)**1.3*(1-cuerpo)
def colas_kitsune(X,Y,T):   # se abren y se cierran como un abanico
    dx,dy=X-115,Y-125; r=np.hypot(dx,dy)/110; m=np.where(X>103,np.clip((113-Y)/30,0,1),1)*(X<184); g=.055*np.sin(T-1.3*r+.5*np.arctan2(dy,-dx))*suave(r,.15,.7)*m; return -g*dy,g*dx
def cola_encadenado(X,Y,T):
    v=np.clip((82-X)/72,0,1); return 0*X,6*np.sin(T-1.5*v)*v**1.3*np.where(X>45,suave(-Y,-128,-105),1)
def cola_escorpion(X,Y,T):  # el aguijón, arriba, se mece
    v=np.clip((165-Y)/165,0,1); return ((X<120)|(Y<118)|((Y<128)&(X>180)))*6*np.sin(T-1.5*v)*v**1.3
def cola_mecanico(X,Y,T):
    v=np.clip((150-Y)/150,0,1); return ((X<118)|(Y<108))*6*np.sin(T-1.5*v)*v**1.3
def cola_cocodrilo(X,Y,T):
    v=np.clip((88-X)/86,0,1)*((Y>255)&(Y<335)); return 0*X,4.5*np.sin(T-1.3*v)*v**1.2
def cola_centauro(X,Y,T):   # de energía: ondula más
    v=np.clip((58-X)/56,0,1)*((Y>135)&(Y<240)&((X<36)|(Y<185))); return 0*X,6*np.sin(T-1.6*v)*v**1.2
def alas_aguila(X,Y,T):     # como las del halcón: apenas suben y bajan
    return 0*X,5*np.sin(T)*(np.clip((180-X)/175,0,1)**1.2*(Y<205-np.clip(X-35,0,None)*.35)+np.clip((X-292)/68,0,1)**1.2*(Y<240))
def cola_rex(X,Y,T):
    v=np.clip((108-X)/64,0,1)*(Y>122); return 0*X,4.5*np.sin(T-1.3*v)*v**1.3
def cola_gato(X,Y,T):       # la cola se mece y las dos puntas de la bufanda flamean
    arriba=Y<228+np.clip(X-65,0,None)*.6; w=np.clip((150-X)/140,0,1)*(Y>138)*arriba; v=np.clip((305-Y)/72,0,1)*(1-suave(X,92,112))*~arriba
    return 4.5*np.sin(T-1.8*v)*v**1.2,(6*np.sin(T-2.6*w)+1.8*np.sin(2*T-5*w))*w**1.25
# visor: (x0,y0,x1,y1) que late, para los robots. flota: px que sube y baja entero
# alto: tamaño final. cuerpo: de dónde a dónde baja la respiración. cab: hasta dónde llega la cabeza. ojos: (cx,cy,rx,ry). halo: el del ícono
M={'gato':dict(nitidez=1.4,alto=152,cuerpo=(190,335),cab=(190,235),ojos=((229,132,21.5,21),(288,128,13,22)),parpado=(226,220,226),linea=(24,18,30),halo=(255,70,80),cola=cola_gato),
   'tigrillo':dict(alto=140,cuerpo=(110,205),cab=(100,140),ojos=((117,71,14.5,12),(160,70,11,11.5)),parpado=(243,160,62),linea=(74,32,20),halo=(255,170,60),cola=cola_tigrillo),
   'bulldog':dict(alto=140,cuerpo=(150,262),cab=(165,215),ojos=((205,92.5,10.5,8),(266,91.5,8,8)),parpado=(150,148,150),linea=(34,30,36),halo=(255,80,80),cola=cola_bulldog),
   'sapo':dict(alto=150,cuerpo=(95,170),cab=(66,90),ojos=((102,46,10,6.5),(133,45,4.5,6.5)),parpado=(98,122,34),linea=(26,32,12),halo=(140,220,90),cola=lambda X,Y,T:0*X),
   'lobo':dict(alto=142,cuerpo=(95,165),cab=(70,100),ojos=((139.5,53,5,4.5),(154,52,3.5,4)),parpado=(72,70,80),linea=(20,18,26),halo=(90,220,230),cola=cola_lobo),
   'brasas':dict(alto=150,cuerpo=(95,170),cab=(85,105),ojos=((130,73.5,9.5,9),(152,72,5.5,9)),parpado=(48,42,46),linea=(255,150,40),halo=(255,120,30),cola=cola_brasas),
   'centella':dict(nitidez=1.4,alto=160,cuerpo=(125,285),cab=(75,105),visor=(130,56,162,78),halo=(90,180,255)),
   'coloso':dict(nitidez=1.4,alto=152,cuerpo=(125,265),cab=(60,85),visor=(136,42,172,56),halo=(255,190,50)),
   'halcon':dict(nitidez=1.4,alto=145,cuerpo=(900,901),cab=(900,901),visor=(174,44,206,66),flota=3.5,respira=0,halo=(255,80,80),cola=alas_halcon),
   'grifo':dict(nitidez=1.4,alto=142,cuerpo=(120,212),cab=(95,135),ojos=((224,49,7,5),),parpado=(196,178,158),linea=(70,42,26),halo=(255,205,90),cola=ala_grifo),
   'kitsune':dict(nitidez=1.4,alto=142,cuerpo=(125,215),cab=(100,135),ojos=((223,78,10.5,6),(249,80.5,4,5.5)),parpado=(241,229,207),linea=(120,40,36),halo=(255,120,100),cola=colas_kitsune),
   'encadenado':dict(nitidez=1.4,alto=124,cuerpo=(95,185),cab=(90,125),ojos=((253,60,6.5,4.5),(278.5,60,4,4.5)),parpado=(58,58,64),linea=(18,17,22),halo=(150,170,255),cola=cola_encadenado),
   'escorpion':dict(nitidez=1.4,alto=148,cuerpo=(180,300),cab=(170,290),visor=(205,232,266,258),halo=(90,190,255),cola=cola_escorpion),
   'mecanico':dict(nitidez=1.4,alto=144,cuerpo=(180,300),cab=(170,290),visor=(203,212,256,237),halo=(150,190,230),cola=cola_mecanico),
   'cocodrilo':dict(nitidez=1.4,alto=164,cuerpo=(200,340),cab=(95,150),ojos=((184,63,6,5),),parpado=(108,110,48),linea=(30,34,16),halo=(90,220,190),cola=cola_cocodrilo),
   'centauro':dict(nitidez=1.4,alto=168,cuerpo=(200,330),cab=(85,130),visor=(210,65,231,91),halo=(60,230,230),cola=cola_centauro),
   'aguila':dict(nitidez=1.4,alto=150,cuerpo=(170,270),cab=(80,130),ojos=((265,34,6.5,5),),parpado=(224,219,211),linea=(60,50,50),halo=(90,230,130),cola=alas_aguila),
   'gorila':dict(nitidez=1.4,alto=150,cuerpo=(170,340),cab=(110,160),visor=(205,64,260,82),halo=(140,220,255)),
   'titan':dict(nitidez=1.4,alto=150,cuerpo=(170,330),cab=(110,160),visor=(199,54,254,74),halo=(255,160,60)),
   'rex':dict(nitidez=1.4,alto=146,cuerpo=(105,185),cab=(55,90),ojos=((219.5,21,8,6.5),),parpado=(176,84,46),linea=(62,24,20),halo=(110,200,255),cola=cola_rex)}
def hacer(k,m):
    g=m.get('nitidez',1); LADO=round(264*g)   # las que se ven grandes llevan más resolución
    base=np.asarray(Image.open(f'{AQUI}/{k}.png').convert('RGBA')).astype(float); base=np.pad(base,((10,4),(10,10),(0,0))); H,W=base.shape[:2]; Y,X=np.mgrid[:H,:W].astype(float); X-=10; Y-=10; esc=g*m['alto']/(np.ptp(np.nonzero(base[...,3])[0])+1)
    def cuadro(f,cierre):
        c=base.copy()
        T=2*np.pi*f/N
        if 'visor' in m: x0,y0,x1,y1=m['visor']; z=(X>=x0)&(X<x1)&(Y>=y0)&(Y<y1)&(c[...,:3].max(-1)>150); c[z,:3]=(c[z,:3]*(1+.22*np.sin(2*T))).clip(0,255)
        if cierre:
            for cx,cy,rx,ry in m.get('ojos',()):
                d=((X-cx)/rx)**2+((Y-cy)/ry)**2<1; corte=cy-ry+ry*2*(cierre if cierre<1 else 2); c[d&(Y<corte),:3]=m['parpado']
                lin=d&(abs(Y-corte)<1.3) if cierre<1 else (abs(X-cx)<rx*.85)&(abs(Y-(cy+4-4*((X-cx)/rx)**2))<1.5); c[lin,:3]=m['linea']
        res=.5-.5*np.cos(T); cab=.5-.5*np.cos(T-.6)
        v=m.get('respira',1); dy=-2.6*v*res*(1-suave(Y,*m['cuerpo']))-1.4*v*cab*(1-suave(Y,*m['cab']))+m.get('flota',0)*np.sin(T+1); dx=m['cola'](X,Y,T) if 'cola' in m else 0
        if isinstance(dx,tuple): dx,mas=dx; dy=dy+mas
        c[...,:3]*=c[...,3:]/255; sx,sy=np.clip(X+10-dx,0,W-1.001),np.clip(Y+10-dy,0,H-1.001); i,j=sy.astype(int),sx.astype(int); p,q=(sy-i)[...,None],(sx-j)[...,None]
        c=(c[i,j]*(1-q)+c[i,j+1]*q)*(1-p)+(c[i+1,j]*(1-q)+c[i+1,j+1]*q)*p
        c=np.stack([np.asarray(Image.fromarray(c[...,n].astype('float32')).resize((round(W*esc),round(H*esc)),Image.LANCZOS)) for n in range(4)],-1); a=c[...,3:].clip(0,255)
        return Image.fromarray(np.dstack([c[...,:3]*255/np.maximum(a,1),a]).clip(0,255).astype('uint8'),'RGBA')
    F=[cuadro(f,{12:.5,13:1,14:1,15:.5}.get(f,0)) for f in range(N)]; pie=max(f.getchannel('A').point(lambda v:255*(v>100)).getbbox()[3] for f in F)
    def caja(f): q=Image.new('RGBA',(LADO,pie)); q.paste(f,((LADO-f.width)//2,0)); return q
    F=[caja(f) for f in F]; I=[f.transpose(Image.FLIP_LEFT_RIGHT) for f in F]   # x-mascota los da vuelta
    I[0].save(J+f'mascotas/{k}.webp',save_all=True,append_images=I[1:],duration=100,loop=0,quality=62,method=6); I[0].save(J+f'mascotas/{k}-quieta.webp',quality=92); print(k,F[0].size,F[0].getbbox(),os.path.getsize(J+f'mascotas/{k}.webp'))
    i=Image.fromarray(base.astype('uint8'),'RGBA'); i=i.crop(i.getbbox()); z=236/max(i.size); i=i.resize((round(i.width*z),round(i.height*z)),Image.LANCZOS); q=Image.new('RGBA',(256,256)); q.paste(i,((256-i.width)//2,(256-i.height)//2))
    h=q.getchannel('A').filter(ImageFilter.MaxFilter(9)).filter(ImageFilter.GaussianBlur(6)).point(lambda v:int(v*.9)); s=Image.new('RGBA',(256,256),m['halo']+(0,)); s.putalpha(h); Image.alpha_composite(s,q).save(J+f'botin/mascota-{k}.webp',quality=93)
    return F
T=[hacer(k,m) for k,m in M.items() if k in sys.argv[3:] or not sys.argv[3:]]
if len(sys.argv)>2:
    o=Image.new('RGB',(1584,330*len(T)),(120,150,120))
    for y,F in enumerate(T):
        for n,f in enumerate((0,3,5,7,9,10,12,13,15,16,18,19)): q=F[f].resize((264,round(F[f].height*264/F[f].width))); o.paste(q,(n%6*264,y*330+n//6*165),q)
    o.save(sys.argv[2])
