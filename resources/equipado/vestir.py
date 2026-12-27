# Viste a los demas personajes con las piezas que ya se dibujaron para Namor (armar.py), sin dibujar nada nuevo. Desde esta carpeta:
#   python vestir.py partes          las 9 partes sueltas de cada equipamiento -> public/images/equipado/{equipamiento}/partes/{parte}.webp
#   python vestir.py 92 lista.json   ese personaje (id de post; lista.json: [{id, gif}, ...]) -> public/images/equipado/pj/{gif}/
# Para sumar uno: marcar sus articulaciones en personajes.py y anotar en config/equipado.php lo que devuelve. sigue() busca donde esta cada una en los demas cuadros del gif
# De cada personaje sale: cuerpo.webp, tira con sus cuadros; pelo.webp, lo que tapa el casco; piernas, mangas y pecho.webp: las sombras de esas zonas de su
# cuerpo, que recortan y sombrean las piezas (CAPAS; lo que no tapan toma el color TELA, en la web Equipamiento::TODOS); y pose.css, donde va cada parte en cada cuadro (.gif-partes en app.css y x-gif-personaje las superponen)
import json,os,sys,numpy as np; from PIL import Image,ImageDraw,ImageFilter
from personajes import P
R=os.path.join(os.path.dirname(os.path.abspath(__file__)),'../../').replace('\\','/'); K=2
SETS='demoniaco glacial dragon celestial samurai espectral trueno faraon'.split(); G='set-45namor_gif'
PIEZA={'canaL':'botas','canaR':'botas','pieL':'botas','pieR':'botas','falda':'armadura','torso':'armadura','casco':'casco','guanteL':'guantes','guanteR':'guantes'}
N=dict(t=(48,0),c=(54,17),sL=(25,16),sR=(66,18),b=(49,43),bL=(36,43),bR=(60,43),aL=((31,40),(56,22)),aR=((78,42),(98,25)),lL=((27,80),(10,108),(22,124)),lR=((58,81),(52,108),(70,121)),placa=((7,0),(7,30)),greba=((7,0),(7,30)),pecho=((0,0),(0,26)))
# La abertura de cada casco y lo que se colo del cuello: se borra todo, asi por ahi se ve la cara del personaje y nada de Namor
ABRE=dict(
    demoniaco=[[(49.8,9.6),(52,9.2),(55,10),(57.5,11.8),(62,12),(62,18),(52,18),(51,15),(50,12.5)],[(30,14.5),(39,14.5),(39,18),(30,18)]],
    glacial=[[(49.3,6),(51,5.2),(54,6.8),(57,9),(62,9.5),(62,18),(51.3,18),(51.6,11.5),(49.6,10)],[(30,11),(38,11),(41,13.4),(46,15),(49,18),(30,18)]],
    dragon=[[(47.3,6.6),(50,6),(57,6.6),(58,8.2),(62,8.5),(62,18),(50,18),(48.5,13),(47.3,10)],[(30,12.5),(37,12.5),(40.5,18),(30,18)]],
    celestial=[[(49.6,7.2),(52,6.6),(56,7.3),(62,8.6),(62,18),(53,18),(52,15),(52.6,13),(51,11.5),(49.6,10)],[(30,12.6),(41,13),(46,13.2),(49,16.3),(52,18),(30,18)]],
    samurai=[[(49.5,5),(62,5),(62,18),(50,18),(50,14),(49.5,11)],[(30,15.2),(62,15.2),(62,18),(30,18)]],
    espectral=[[(49.4,6.6),(51,5.6),(56.5,6.4),(62,7),(62,18),(53.6,18),(52.8,13),(50.5,11.5),(49.4,10)],[(30,6),(38.5,6),(38.5,18),(30,18)]],
    trueno=[[(49.8,7),(52,6.2),(55,7.4),(57,8.6),(62,8.6),(62,18),(54,18),(52.8,13),(51,11.6),(49.8,9.6)],[(30,8),(39.8,8.3),(40.3,11),(45,12.8),(49,16.5),(50,18),(30,18)]],
    faraon=[[(45,4.6),(62,4.3),(62,18),(45,18)]])
# Los muslos de Namor que asoman entre los paneles de la falda: [x0, y0, x1, y1]
MUSLO=dict(demoniaco=[(35,52,43,62),(60.5,59.5,64.5,65)],glacial=[(26,53,68,70)],dragon=[(34,53,39,60),(61,54,66.5,62)],celestial=[(36,49,43,60),(59,54,68,63),(43,62,48,72),(48,66.5,55,72)],
    samurai=[(35.5,57,41,66),(32.5,61,41,66),(58.5,57,62,66),(61,60,63.5,66)],espectral=[(35,52,41,60),(60.5,55,67,68)],trueno=[(38,61,43,67),(61.5,60,67,66),(24,66,70,80)],faraon=[])
v=lambda p:np.array(p,float); largo=lambda p:float(np.hypot(*p))
def piel(a):
    a=a.astype(float); r,g,b=a[...,0],a[...,1],a[...,2]; q=(r>100)&(g>.55*r)&(g<.84*r)&(b>.33*r)&(b<.7*r)
    f=Image.fromarray((q*255).astype('uint8')).filter(ImageFilter.MedianFilter(5)); return np.array(f.filter(ImageFilter.MinFilter(7)).filter(ImageFilter.MaxFilter(11)))>0
def limpia(im):       # saca los pedacitos sueltos
    a=np.array(im); q=a[...,3]>60; libre=q.copy(); M=[]
    for y0,x0 in np.argwhere(q):
        if not libre[y0,x0]: continue
        libre[y0,x0]=False; pila=[(int(y0),int(x0))]; m=[]
        while pila:
            y,x=pila.pop(); m.append((y,x))
            for b in range(max(0,y-1),min(q.shape[0],y+2)):
                for c in range(max(0,x-1),min(q.shape[1],x+2)):
                    if libre[b,c]: libre[b,c]=False; pila.append((b,c))
        M.append(m)
    g=max(map(len,M))
    for m in M:
        if len(m)<max(40,g*.1): i=np.array(m); a[i[:,0],i[:,1]]=0
    return Image.fromarray(a)
# De los iconos del inventario (public/images/botin), que tienen las piezas enteras y de frente: la coraza partida al medio [x0, x1, y0, y1]
# y la cana de la bota [x0, x1, y0, y1], de donde salen la greba y, de su tramo liso, la placa del muslo y del brazo de arriba
CORAZA=dict(demoniaco=(.29,.71,.26,.84),glacial=(.31,.69,.26,.82),dragon=(.35,.67,.26,.8),celestial=(.3,.7,.24,.83),samurai=(.33,.67,.2,.57),espectral=(.3,.7,.21,.8),trueno=(.26,.74,.23,.84),faraon=(.27,.73,.2,.83))
CANA=dict(demoniaco=(.2,.46,.08,.7),glacial=(.2,.46,.08,.7),dragon=(.17,.48,.07,.66),celestial=(.19,.46,.08,.7),samurai=(.22,.47,.07,.62),espectral=(.19,.46,.08,.66),trueno=(.19,.5,.13,.64),faraon=(.19,.47,.08,.54))
LISO=dict(demoniaco=(.34,.6),glacial=(.3,.55),dragon=(.34,.6),celestial=(.36,.62),samurai=(.24,.44),espectral=(.36,.6),trueno=(.28,.55),faraon=(.22,.48))
def achica(q,w,h,vivo=1.45):
    q=q.astype(float); l=q[...,:3]@[.3,.59,.11]; n=70+l*.75 if vivo<1 else np.where(l>90,90+(l-90)*.6,l)*1.15        # sin los reflejos blancos del icono y con el color mas vivo, como las demas piezas
    q[...,:3]=np.clip(n[...,None]+(q[...,:3]-l[...,None])*(n/np.maximum(l,1))[...,None]*vivo,0,255); return Image.fromarray(q.astype('uint8')).resize((w,h),Image.LANCZOS)
def recorte(k,t,c): im=Image.open(f'{R}public/images/botin/{k}-{t}.webp').convert('RGBA'); W=im.width; return np.array(im)[int(c[2]*W):int(c[3]*W),int(c[0]*W):int(c[1]*W)]
def derecha(q):       # endereza una pieza de la bota: cada renglon estirado hasta los dos bordes, sin las puas
    b=[np.nonzero(l[:,3]>200)[0] for l in q]; b=np.array([(l[0],l[-1]) if len(l)>4 else (np.nan,)*2 for l in b]); m=np.nanmedian(b,0); f=[]
    for l,(x0,x1) in zip(q,b):
        x0,x1=(m if np.isnan(x0) else (max(x0,m[0]-3),min(x1,m[1]+3))); f.append(l[np.linspace(x0+1,x1-1,84).round().astype(int)])
    f=np.array(f); f[...,3]=255; return f
def gira(q,c,w):      # el dibujo de frente, como se ve en algo redondo girado: el medio del dibujo queda en c (0 a 1) y los costados se comprimen y se oscurecen
    n=q.shape[1]; g0=np.arcsin(2*c-1); x=(np.arange(n)+.5)/n*2-1; g=np.arcsin(x); t=np.clip(.5+(g-g0)/np.pi*w,0,.999); o=q[:,(t*n).astype(int)].astype(float); o[...,:3]*=(.58+.42*np.clip(np.cos((g-.35)*.95),0,1))[None,:,None]; return o
def de_iconos(k):
    vivo=dict(celestial=.95,faraon=1.2,glacial=1.15).get(k,1.45)
    c=recorte(k,'armadura',CORAZA[k]); m=c.shape[1]//2
    if k=='samurai': u=c.astype(float); z=(u[...,0]>120)&(u[...,1]>.42*u[...,0])&(u[...,2]>.4*u[...,0]); c[z,:3]=(u[z,:1]*[.85,.2,.17]).astype('uint8')      # el reflejo blanco de su icono
    c[...,3]=np.where((c[...,3]>150)&((k!='dragon')|(c[...,:3].max(2)>38)),255,0); t=.35*np.arcsin((np.arange(m)+.5)/m)/(np.pi/2)+.65*(np.arange(m)+.5)/m; L=c[:,:m][:,::-1][:,(t*m).astype(int)][:,::-1].astype(float); D=c[:,-m:][:,(t*m).astype(int)].astype(float); u=(np.arange(m)+.5)/m
    L[...,:3]*=(1-.42*u**2)[::-1][None,:,None]; D[...,:3]*=(1-.2*u**3)[None,:,None]; o={'pechoL':(achica(L,32,52,vivo),-16,0),'pechoR':(achica(D,32,52,vivo),0,0)}      # redondeada: la espalda, mas oscura
    x0,x1,y0,y1=CANA[k]; o['greba']=(achica(gira(derecha(recorte(k,'botas',CANA[k])),.74,.9),28,60,vivo),0,0); a,b=LISO[k]; o['placa']=(achica(gira(derecha(recorte(k,'botas',(x0,x1,a,b))),.7,.9),28,60,vivo),0,0); return o
HOMBRO=dict(demoniaco=(38,63),glacial=(36,62),dragon=(36,60),celestial=(38,61),samurai=(36,60),espectral=(35,61),trueno=(40,61),faraon=(35.5,62))
def partes(k):    # las 9 partes sueltas de un equipamiento: {parte: (imagen, x, y del recorte en el cuerpo de Namor)}
    a={t:np.array(Image.open(f'{R}public/images/equipado/{k}/{G}/{t}.webp').convert('RGBA').crop((0,0,238,284))) for t in('casco','armadura','guantes','botas')}
    y,x=np.mgrid[0:284,0:238]; x=x/K-8; y=y/K-14
    # el pecho que en Namor tapa el antebrazo: se completa repitiendo en espejo la parte del abdomen que si se ve
    m=Image.new('L',(238,284)); ImageDraw.Draw(m).polygon([((u+8)*K,(w+14)*K) for u,w in [(26,33),(33,25),(46,20),(49,17),(56,18),(61,22),(61,27),(52,30),(45,37),(36,41),(29,40)]],fill=255); hueco=np.array(m.filter(ImageFilter.MaxFilter(5)))>0
    hueco|=(x>46)&(x<62)&(y>16.5)&(y<24); hueco&=(x>31)&(y<41.5); onda=lambda z,n:np.abs((z%(2*n))-n)
    q=a['armadura']; sx=((58-onda(x-31,7)+8)*K).astype(int); sy=((42-onda(41.5-y,10.5)+14-.5)*K).astype(int); rell=q[sy,sx]; luz=np.clip(.72+(x-31)/60,0,1.05)[...,None]; rell=np.dstack([np.clip(rell[...,:3]*luz,0,255).astype('uint8'),rell[...,3]])
    for t in('armadura','guantes','botas'): a[t][...,3][piel(a[t])]=0
    q[hueco]=rell[hueco]
    # lo que queda de los brazos, el cuello y los muslos de Namor en sombra
    def sombra(c): c=c.astype(float); u,g,b=c[...,0],c[...,1],c[...,2]; return (u>45)&(g>.5*u)&(g<.86*u)&(b>.24*u)&(b<.72*u)
    def saca(c,z): c[...,3][z&((sombra(c))|(c[...,:3].max(2)<45))]=0
    q[...,3][((x>61)&(y>31)&(y<43))|((x<30)&(y>31)&(y<43))]=0; saca(q,((x>63)&(y>26)&(y<43))|((x<31)&(y>27)&(y<43))|((y>66)&(y<90)))
    saca(a['botas'],y<(78 if k=='trueno' else 83)); saca(a['guantes'],((x<30)|((x>69)&(x<77)))&(k!='trueno'))
    u,g,b=(q[...,i].astype(float) for i in range(3)); z=(u>95)&(g>.55*u)&(g<.92*u)&(b>.38*u)&(b<.84*u)
    if k=='glacial': z=(u>50)&(b<.8*u)
    if k=='celestial': z=(g>u*1.12)&(g>b*1.25)|z&(x>60)&(y>59.5)|(y>62)&(u<150)&(u>40)&(b<.7*u)&(g<.75*u)
    if k=='trueno': z|=y>66
    w=np.zeros_like(z)
    for x0,y0,x1,y1 in MUSLO[k]: w|=(x>=x0)&(x<x1)&(y>=y0)&(y<y1)
    z=np.array(Image.fromarray(((z&w&(q[...,3]>0))*255).astype('uint8')).filter(ImageFilter.MaxFilter(3)))>0; q[...,3][z&w]=0
    m=Image.new('L',(238,284)); [ImageDraw.Draw(m).polygon([((u+8)*K,(w+14)*K) for u,w in z],fill=255) for z in ABRE[k]]; a['casco'][...,3][np.array(m)>0]=0
    C={'casco':y<17,'torso':y<=45,'falda':y>41,'guanteL':x<69,'guanteR':x>=69,'canaL':(x<38)&(y<110),'canaR':(x>=38)&(y<110),'pieL':(x<38)&(y>105),'pieR':(x>=38)&(y>105)}; o={}
    for n,m in C.items():
        q=a[PIEZA[n]].copy(); q[~m]=0; q=limpia(Image.fromarray(q)); c=q.getbbox(); o[n]=(q.crop(c),c[0]/K-8,c[1]/K-14)
    t,x,y=o['torso']; t=np.array(t); yy,xx=np.mgrid[0:t.shape[0],0:t.shape[1]]; xx=xx/K+x; yy=yy/K+y
    for n,m in(('hombroL',(xx<HOMBRO[k][0])&(yy<29)),('hombroR',(xx>HOMBRO[k][1])&(yy<30))): q=t.copy(); q[~m]=0; q=limpia(Image.fromarray(q)); c=q.getbbox(); o[n]=(q.crop(c),c[0]/K+x,c[1]/K+y)
    o.update(de_iconos(k)); return o
def lleva(src,dst):   # la transformacion que lleva 3 puntos de Namor a los del personaje
    return np.linalg.solve(np.array([[*p,1] for p in src],float),np.array(dst,float)).T
def palo(s,d,e):      # un hueso: a lo largo se estira lo que haga falta, a lo ancho va con el tamano del personaje
    s,d=(v(s[0]),v(s[1])),(v(d[0]),v(d[1])); a,b=s[1]-s[0],d[1]-d[0]; na,nb=v((-a[1],a[0]))/largo(a),v((-b[1],b[0]))/largo(b)
    return lleva([s[0],s[1],s[0]+na*10],[d[0],d[1],d[0]+nb*10*e])
def escala(d): return .5*largo((v(d['sL'])+d['sR'])/2-d['b'])/26.5+.25*sum(largo(v(d[l][0])-d[l][1])/n for l,n in(('lL',32.8),('lR',27.7)))
def calza(s,d,p,q,lo=0,hi=1,lat=None):   # como palo, pero a lo ancho la placa (de p[0] a p[1]) ocupa todo lo que mide el personaje (de q[0] a q[1])
    s,d=(v(s[0]),v(s[1])),(v(d[0]),v(d[1])); a,b=s[1]-s[0],d[1]-d[0]; na,nb=v((-a[1],a[0]))/largo(a),v((-b[1],b[0]))/largo(b); i,f=d[0]+b*lo,d[0]+b*hi
    if lat is not None and abs(lat@nb)>2: nb=lat/(lat@nb); nb=nb if largo(nb)<1.25 else nb/largo(nb)*1.25      # inclinado como el cinturon
    return lleva([s[0]+na*p[0],s[1]+na*p[0],s[0]+na*p[1]],[i+nb*q[0],f+nb*q[0],i+nb*q[1]])
def poses(d,e,anc=None,pl=None):
    m=(v(d['sL'])+d['sR'])/2; baja=v(d['b'])-m; baja/=largo(baja); o={}
    cab=largo(v(d['c'])-d['t'])/18; o['casco']=palo((N['t'],N['c']),(d['t'],d['c']),cab)
    o['torso']=lleva([N['sL'],N['sR'],N['b']],[d['sL'],d['sR'],d['b']]); o['falda']=lleva([N['bL'],N['bR'],(48,66)],[d['bL'],d['bR'],v(d['b'])+baja*22*e])
    for q in 'LR':
        n=30.8 if q=='L' else 26.2; c,f=map(v,d['a'+q]); l=largo(f-c); w=max(l,.8*e*n); o['guante'+q]=palo(N['a'+q],(f-(f-c)/l*w,f),(e+w/n)/2)   # nunca aplastado
        r,t,p=map(v,d['l'+q]); o['cana'+q]=palo(N['l'+q][:2],(r,t),e*1.1); s=1 if p[0]>=t[0] else -1; n=N['l'+q]
        an=max(abs(p[0]-t[0]),9*e); o['pie'+q]=lleva([n[1],n[2],(n[1][0]-7,n[2][1])],[t,(t[0]+s*an,p[1]),(t[0]-s*6*e,p[1])])
    if anc:
        for n in HUESO:
            if n in('placa','greba'): continue
            b=USA.get(n,n); q=anc[n]+np.array([-.8,.8])*e; o[n]=calza(hueso(N,b),hueso(d,n),pl[b],q,*((-.2,1.08) if n[:3]=='bra' else (-.05,1.1) if n[:3]=='mus' else (-.16,1.08) if n[:3]=='can' else (0,1.12)))
        q=anc['pecho'] if anc['pecho'] is not None else np.array([-13.,13.])*e; c=list(medio(d))
        for n,p,z in(('pechoL',16,max(q[1],2)+.8),('pechoR',-16,min(q[0],-2)-.8)): o[n]=calza(N['pecho'],c,(0,p),(0,z),-.04,1.06,v(d['b'+n[-1]])-c[1])
        for q,c in(('L',(30,18)),('R',(66,19))): o['hombro'+q]=lleva([c,(c[0]+10,c[1]),(c[0],c[1]+10)],[v(d['s'+q])+t for t in((0,0),(8*e,0),(0,8*e))])
        for q in 'LR':
            if anc['pie'+q] is None: continue
            t,p=v(d['l'+q][1]),v(d['l'+q][2]); x0,x1,y1=anc['pie'+q]; a,b,c,f=pl['pie'+q]; x0,x1=x0-1,x1+1
            if p[0]<t[0]: x0,x1=x1,x0
            o['pie'+q]=lleva([(a,c),(b,c),(a,f)],[(t[0]+x0,t[1]-3*e),(t[0]+x1,t[1]-3*e),(t[0]+x0,t[1]+y1+.5)])
    return o
def zonas(d,e,tam):   # que parte del cuerpo del personaje es cada pixel de su gif (la del hueso mas cercano): 1 piernas, 2 brazos, 3 torso, 0 lo demas
    y,x=np.mgrid[0:tam[1],0:tam[0]].astype(float); q=np.dstack([x,y])
    def seg(a,b): a,b=v(a),v(b); u=np.clip(((q-a)@(b-a))/max((b-a)@(b-a),1e-6),0,1)[...,None]; return np.hypot(*np.moveaxis(q-a-u*(b-a),2,0))
    piernas=np.minimum.reduce([seg(*t) for l,b in(('lL','bL'),('lR','bR')) for t in((d[b],d[l][0]),d[l][:2],d[l][1:])])-7*e
    brazos=np.minimum.reduce([seg(*t) for l,b in(('aL','sL'),('aR','sR')) for t in((d[b],d[l][0]),d[l])])-5.5*e
    c=[d[k] for k in('sL','sR','bR','bL')]; m=Image.new('L',tam); ImageDraw.Draw(m).polygon([tuple(p) for p in c],fill=1); torso=np.where(np.array(m)>0,0,np.minimum.reduce([seg(c[i],c[(i+1)%4]) for i in range(4)]))-2*e
    h=v(d['c'])-d['t']; cabeza=seg(d['t'],d['c'])-.42*largo(h); cabeza+=3*np.clip((q-d['c'])@(h/largo(h)),0,None)      # el cuello de la ropa ya es torso
    if 'pelo' in d: cabeza[np.array(pelo(d,tam,k=1))>0]=-99
    a=np.dstack([cabeza,piernas,brazos,torso]); z=a.argmin(2); z[a.min(2)>d.get('ancha',9*e)]=0
    if 'capa' in d: z[(z==1)&(np.minimum.reduce([seg(*t)+(0 if n==0 else .2*d['capa']) for l,b in(('lL','bL'),('lR','bR')) for n,t in enumerate(((d[b],d[l][0]),d[l][:2],d[l][1:]))])>d['capa'])]=0      # la capa no es pierna
    if 'cuello' in d: m=Image.new('L',tam); ImageDraw.Draw(m).polygon([tuple(t) for t in d['cuello']],fill=1); z[(np.array(m)>0)&(z!=2)]=3       # el cuello de su ropa, que si no quedaria como cara
    # del cinturon para abajo es pantalon, y para arriba no; tambien lo que hay entre los dos muslos
    i,f=(v(d['bL']),v(d['bR'])) if d['bL'][0]<d['bR'][0] else (v(d['bR']),v(d['bL'])); u=(f-i)/largo(f-i); abajo=(q-i)@np.array([-u[1],u[0]])>1.5*e
    m=Image.new('L',tam); ImageDraw.Draw(m).polygon([tuple(d['bL']),tuple(d['bR']),tuple(d['lR'][0]),tuple(d['lL'][0])],fill=1); z[(np.array(m)>0)&(z==0)&('capa' not in d)]=1
    z[(z==3)&abajo]=1; z[(z==1)&~abajo&(y<max(i[1],f[1])+4*e)]=3; return z
HUESO=dict(canaL=('lL',0,1),canaR=('lR',0,1),musloL=('bL','lL'),musloR=('bR','lR'),brazoL=('sL','aL'),brazoR=('sR','aR'),guanteL=('aL',0,1),guanteR=('aR',0,1),placa=('placa',0,1),greba=('greba',0,1))
def hueso(d,n): h=HUESO[n]; return (v(d[h[0]][0]),v(d[h[0]][1])) if len(h)==3 else (v(d[h[0]]),v(d[h[1]][0]))
def lados(x,y,a,b,c):    # entre donde y donde llega de ancho lo que rodea a un hueso
    l=largo(b-a); u=(b-a)/l; w=(x-a[0])*u[0]+(y-a[1])*u[1]; t=(x-a[0])*-u[1]+(y-a[1])*u[0]; t=t[(w>.12*l)&(w<.88*l)]; return np.percentile(t,[c,100-c]) if len(t)>8 else None
def placas():            # el ancho de cada placa dibujada (el promedio de todos los equipamientos)
    o={}; C=cajas()
    for n in('canaL','canaR','guanteL','guanteR','pieL','pieR'):
        q=[]
        for k in SETS:
            a=np.array(Image.open(f'{R}public/images/equipado/{k}/partes/{n}.webp').convert('RGBA'))[...,3]>128; y,x=np.nonzero(a); x=x/K+C[n][0]; y=y/K+C[n][1]
            q.append(lados(x,y,*hueso(N,n),7) if n[:3]!='pie' else (*np.percentile(x,[2,98]),*np.percentile(y,[2,99])))
        o[n]=np.mean(q,0)
    o['placa']=o['greba']=np.array([-7.,7.]); return o
def medio(d): return map(v,d['med']) if 'med' in d else ((v(d['sL'])+d['sR'])/2,v(d['b']))     # la linea del medio del pecho, del cuello al cinturon
def anchos(g,d,e):       # el ancho de cada brazo, pierna y pie del personaje en el primer cuadro, para que la placa lo tape entero
    A=np.array(g)[...,3]>128; z=zonas(d,e,g.size); o={}
    for n in HUESO:
        if n in('placa','greba'): continue
        a,b=hueso(d,n); y,x=np.nonzero(A&(z==(2 if n[0] in 'bg' else 1))); u=(b-a)/largo(b-a); t=np.abs((x-a[0])*-u[1]+(y-a[1])*u[0])<(11*e if n[0] in 'bg' else max(15*e,d.get('ancha',0))); o[n]=lados(x[t],y[t],a,b,3)
        if o[n] is None: o[n]=np.array([-6.,6.])*e
    y,x=np.nonzero(A&(z==3)); o['pecho']=lados(x,y,*medio(d),1)
    for q in 'LR':
        t,p=v(d['l'+q][1]),v(d['l'+q][2]); y,x=np.nonzero(A&(z==1)); m=(y>t[1]+1)&(np.abs(x-(t[0]+p[0])/2)<16*e)&(y<p[1]+6*e)
        o['pie'+q]=(*np.percentile(x[m]-t[0],[1,99]),np.percentile(y[m]-t[1],99)) if m.sum()>8 else None
    return o
TELA=dict(demoniaco=(58,50,52),glacial=(150,205,235),dragon=(34,104,52),celestial=(226,204,160),samurai=(150,26,24),espectral=(66,50,96),trueno=(96,98,104),faraon=(200,146,40))
def sombra(A):        # las luces y sombras del cuerpo del personaje, sin el color de su ropa: cada pixel contra lo claro que es su alrededor
    q=A[...,3]>128; l=np.where(q,A[...,:3].astype(float)@[.35,.45,.2],0)+8; H,W=l.shape; r=4; p=np.pad(np.where(q,l,np.nan),r,constant_values=np.nan)
    w=np.lib.stride_tricks.sliding_window_view(p,(2*r+1,2*r+1)).reshape(H,W,-1); c=np.nanpercentile(np.where(np.isnan(w),np.nan,w),70,axis=2); s=np.clip(l/np.nan_to_num(c,nan=1),0,1)
    b=np.pad(q,1); b=q&~(b[:-2,1:-1]&b[2:,1:-1]&b[1:-1,:-2]&b[1:-1,2:]); s=.56+.44*np.clip((s-.25)/.65,0,1); s[b]=np.minimum(s[b],.34); return (255*s)
def pelo(d,tam,M=(0,0),k=K):
    m=Image.new('L',tam)
    if 'pelo' in d:
        D=ImageDraw.Draw(m); D.polygon([((x+M[0])*k,(y+M[1])*k) for x,y in d['pelo']],fill=255)
        t,c=v(d['t']),v(d['c']); h=c-t; o=t+h*.58; r=largo(h)*.42; o=(o+M)*k; r*=k; D.ellipse((o[0]-r,o[1]-r,o[0]+r,o[1]+r),fill=0)
    return m
# de atras para adelante: (zona del cuerpo que las recorta, pieza, partes)
CAPAS=[('piernas','botas',['musloL','canaL','pieL','musloR','canaR','pieR']),('pecho','armadura',['pechoL','pechoR']),(None,'armadura',['falda']),('mangas','guantes',['brazoL','guanteL','brazoR','guanteR']),(None,'armadura',['hombroL','hombroR']),(None,'casco',['casco'])]
USA=dict(canaL='greba',canaR='greba',musloL='placa',musloR='placa',brazoL='placa',brazoR='placa')     # partes que usan el dibujo de otra
ROPA=dict(piernas=1,mangas=2,pecho=3)
def dibuja(g,d,e,pp,M=(30,25),k='samurai',anc=None,lleva_=('botas','armadura','guantes','casco')):      # como lo muestra la web, para revisar
    tam=((g.width+2*M[0])*K,(g.height+M[1]+10)*K); T=poses(d,e,*anc); G=np.array(g); grande=lambda a:np.pad(np.kron(a,np.ones((K,K))),((M[1]*K,10*K),(M[0]*K,M[0]*K)))
    o=G.copy(); o[...,3][(np.array(pelo(d,g.size,k=1))>0)&('casco' in lleva_)]=0; b=Image.new('RGBA',tam); b.paste(Image.fromarray(o).resize((g.width*K,g.height*K),0),(M[0]*K,M[1]*K)); o=b; Z=zonas(d,e,g.size); s=sombra(G)
    def pon(c,n):
        im,x,y=pp[USA.get(n,n)]; t=np.vstack([T[n],[0,0,1]]); f=np.array([[K,0,M[0]*K],[0,K,M[1]*K],[0,0,1]])@t@np.array([[1/K,0,x],[0,1/K,y],[0,0,1]]); i=np.linalg.inv(f); c.alpha_composite(im.transform(tam,Image.AFFINE,tuple(i[:2].ravel()),Image.BILINEAR))
    for z,lugar,ns in CAPAS:
        if lugar not in lleva_: continue
        c=Image.new('RGBA',tam,(*TELA[k],255) if z else (0,0,0,0)); [pon(c,n) for n in ns]
        if z: q=np.array(c).astype(float); q[...,:3]*=grande(s)[...,None]/255; q[...,3]=grande(np.where(Z==ROPA[z],G[...,3],0)); c=Image.fromarray(q.astype('uint8'))
        o.alpha_composite(c)
    return o

def cuadros(ruta):   # [(imagen, ms)] del gif; el navegador muestra a 100 ms los cuadros de 10 ms o menos
    g=Image.open(ruta); o=[]
    for i in range(getattr(g,'n_frames',1)): g.seek(i); t=g.info.get('duration',100); o.append((g.convert('RGBA'),t if t>10 else 100))
    return o
def plano(d): return [(k,None) for k in('t','c','sL','sR','b','bL','bR')]+[(k,i) for k in('aL','aR') for i in(0,1)]+[(k,i) for k in('lL','lR') for i in(0,1,2)]
def sigue(F,d,e):    # las articulaciones en cada cuadro: busca en cada uno el pedacito de dibujo que las rodea en el primero
    B=26; r=max(7,int(round(9*e))); A=[]
    for f,_ in F:
        a=np.asarray(f).astype(np.float32); al=a[...,3:]/255; a=np.dstack([a[...,:3]*al,al[...,0]*200]); A.append(np.pad(a,((B+r,B+r),(B+r,B+r),(0,0))))
    L=plano(d); p0=np.array([d[k] if i is None else d[k][i] for k,i in L],float); O=[p0]
    gy,gx=np.mgrid[-r:r+1,-r:r+1]; w=np.exp(-(gx**2+gy**2)/(2*(r*.6)**2)).astype(np.float32)[...,None]
    T=[A[0][int(y)+B:int(y)+B+2*r+1,int(x)+B:int(x)+B+2*r+1] for x,y in p0]; R=7
    for n in range(1,len(F)):
        prev=O[-1]; act=[]; C=[]
        for j,(x,y) in enumerate(prev):
            x,y=int(round(x)),int(round(y)); m=np.full((2*R+1,2*R+1),1e9)
            for b in range(-R,R+1):
                for c in range(-R,R+1):
                    v0,u0=y+b+B,x+c+B
                    if v0<0 or u0<0: continue
                    q=A[n][v0:v0+2*r+1,u0:u0+2*r+1]
                    if q.shape==T[j].shape: m[b+R,c+R]=float((((q-T[j])**2)*w).sum())/float(w.sum())/4
            C.append((x,y,m))
        by,bx=np.mgrid[-R:R+1,-R:R+1]
        # dos pasadas: cada una suelta, y despues tirando hacia lo que hicieron las demas del cuerpo (media por cercania)
        mov=[]
        for x,y,m in C: z=m+18*(bx**2+by**2)**.5+6*((x+bx-p0[len(mov)][0])**2+(y+by-p0[len(mov)][1])**2)**.5; k=np.unravel_index(z.argmin(),z.shape); mov.append((x+k[1]-R-p0[len(mov)][0],y+k[0]-R-p0[len(mov)][1]))
        mov=np.array(mov)
        for j,(x,y,m) in enumerate(C):
            dist=np.hypot(*(p0-p0[j]).T); pe=np.exp(-(dist/(22*e))**2); pe[j]=0; med=(mov*pe[:,None]).sum(0)/max(pe.sum(),1e-6)
            z=m+12*(bx**2+by**2)**.5+40*((x+bx-p0[j][0]-med[0])**2+(y+by-p0[j][1]-med[1])**2)**.5; k=np.unravel_index(z.argmin(),z.shape); act.append((x+k[1]-R,y+k[0]-R))
        O.append(np.array(act,float))
    O=np.array(O); s=[]
    for o in O:
        q=o[1]-p0[1] if 'cabeza' in d else (o[0]-p0[0]+o[1]-p0[1])/2; o[0],o[1]=p0[0]+q,p0[1]+q      # la cabeza no cambia de tamano
        q=(o[5]+o[6]-p0[5]-p0[6]+o[4]-p0[4])/3; o[4],o[5],o[6]=p0[4]+q,p0[5]+q,p0[6]+q     # ni el cinturon, y los hombros casi nada
        q,u=o[2]-p0[2],o[3]-p0[3]; m=(q+u)/2; o[2],o[3]=p0[2]+m+.35*(q-m),p0[3]+m+.35*(u-m)
        x={k:[None]*3 if k[0]=='l' else [None]*2 for k in('aL','aR','lL','lR')}
        for (k,i),p in zip(L,o):
            if i is None: x[k]=tuple(p)
            else: x[k][i]=tuple(p)
        x.update({k:d[k] for k in('capa','ancha') if k in d})
        if 'med' in d: x['med']=(tuple(v(d['med'][0])+(o[2]+o[3]-p0[2]-p0[3])/2),tuple(v(d['med'][1])+o[4]-p0[4]))
        if 'cuello' in d: q=(o[2]+o[3]-p0[2]-p0[3])/2; x['cuello']=[(a+q[0],b+q[1]) for a,b in d['cuello']]
        if 'pelo' in d: q=(o[0]-p0[0]+o[1]-p0[1])/2; x['pelo']=[(a+q[0],b+q[1]) for a,b in d['pelo']]
        s.append(x)
    return s

def cajas():         # el mismo recorte de cada parte para todos los equipamientos: [x, y, ancho, alto] en el cuerpo de Namor
    f=R+'resources/equipado/partes.json'; return json.load(open(f))
def exporta_partes():
    T={k:partes(k) for k in SETS}; C={}
    for n in T[SETS[0]]:
        q=[T[k][n] for k in SETS]; x0,y0=min(a[1] for a in q),min(a[2] for a in q); x1=max(a[1]+a[0].width/K for a in q); y1=max(a[2]+a[0].height/K for a in q); C[n]=[x0,y0,x1-x0,y1-y0]
        for k in SETS:
            im,x,y=T[k][n]; o=Image.new('RGBA',(round((x1-x0)*K),round((y1-y0)*K))); o.paste(im,(round((x-x0)*K),round((y-y0)*K))); os.makedirs(f'{R}public/images/equipado/{k}/partes',exist_ok=True); o.save(f'{R}public/images/equipado/{k}/partes/{n}.webp',lossless=True,method=6)
    json.dump(C,open(R+'resources/equipado/partes.json','w'))
def nombre(gif): return os.path.splitext(os.path.basename(gif))[0]
def exporta(i,gif):
    d,C,nom=P[i],cajas(),nombre(gif); F=cuadros(R+'storage/app/public/'+gif); W,H=F[0][0].size; e=escala(d); poses_=sigue(F,d,e); D=f'{R}public/images/equipado/pj/{nom}'; os.makedirs(D,exist_ok=True)
    tiras={'cuerpo':[],'pelo':[]}; tiras.update({n:[] for n in ROPA})
    for (f,_),q in zip(F,poses_):
        A=np.array(f); pe=np.array(pelo(q,(W,H),k=1)) if 'pelo' in d else np.zeros((H,W),'uint8')
        for n,m in(('cuerpo',pe==0),('pelo',pe>0)): c=A.copy(); c[~m]=0; tiras[n].append(c)
        z=zonas(q,e,(W,H)); u=sombra(A).astype('uint8')
        for n,m in ROPA.items(): c=np.dstack([u,u,u,A[...,3]]); c[(z!=m)|(A[...,3]==0)]=0; tiras[n].append(c)
    # los cuadros repetidos se guardan una vez. Una fila por cada COL cuadros: webp no admite mas de 16383 px
    clav=[b''.join(tiras[n][j].tobytes() for n in tiras) for j in range(len(F))]; uni=list(dict.fromkeys(clav)); pos=[uni.index(c) for c in clav]; pr=[clav.index(u) for u in uni]; COL=min(len(uni),12000//(W+4)); ps={}
    for n in tiras:
        if n=='pelo' and 'pelo' not in d: continue
        o=Image.new('RGBA',(COL*(W+4),-(-len(uni)//COL)*(H+4)))
        for u,j in enumerate(pr): o.paste(Image.fromarray(tiras[n][j]),(u%COL*(W+4)+2,u//COL*(H+4)+2))
        o.save(f'{D}/{n}.webp',lossless=True,method=6)
    tot=sum(t for _,t in F); ini=np.cumsum([0]+[t for _,t in F])[:-1]/tot*100; s=f'.pj-{nom}'; css=[f'/* {i}: hecho por resources/equipado/vestir.py */']; num=lambda z:f'{z:.3f}'.rstrip('0').rstrip('.').replace('-0.','-.') or '0'
    def anima(sel,extra,vals,prop):
        kf=[]; ult=None
        for t,x in zip(ini,vals):
            if x!=ult: kf.append(f'{num(t)}%{{{prop}:{x}}}'); ult=x
        k=f'pj{i}-{sel}'; css.append(f'{s} .{sel}{{{extra}{prop}:{vals[0]};animation:{k} {num(tot/1000)}s step-end infinite}}'); css.append(f'@keyframes {k}{{{"".join(kf)}}}')
    lugar=[f'{-(q%COL*(W+4)+2)}px {-(q//COL*(H+4)+2)}px' for q in pos]
    anima('ropa',f'visibility:visible;width:{W}px;height:{H}px;',[f'{x};-webkit-mask-position:{x}' for x in lugar],'background-position')
    anima('tira',f'visibility:visible;width:{W}px;height:{H}px;',lugar,'background-position')
    ajuste=(anchos(F[0][0],d,e),placas()); TT=[poses(q,e,*ajuste) for q in poses_]
    for n,(x,y,w,h) in {n:C[USA.get(n,n)] for _,_,l in CAPAS for n in l}.items():
        v_=[]
        for t in TT: a=t[n]; g=a[:,:2]@np.array([x,y])+a[:,2]; v_.append('matrix('+','.join(num(z) for z in(a[0,0],a[1,0],a[0,1],a[1,1],g[0],g[1]))+')')
        anima('p-'+n,f'visibility:visible;width:{num(w)}px;height:{num(h)}px;',v_,'transform')
    open(f'{D}/pose.css','w',encoding='utf8',newline='').write('\n'.join(css)+'\n'); return nom,W,H,'pelo' in d
if __name__=='__main__':
    if sys.argv[1]=='partes': exporta_partes(); sys.exit()
    J=json.load(open(sys.argv[2],encoding='utf8')); gifs={p['id']:p['gif'] for p in J}; i=int(sys.argv[1]); print(json.dumps([i,*exporta(i,gifs[i])]))
