# Dibuja las auras del juego (originales, hechas con código): dos capas animadas por aura, atrás y adelante del personaje.
# Uso: python auras.py carpeta_salida [aura...]
import sys, math, os
import numpy as np
from PIL import Image, ImageDraw, ImageFilter
from multiprocessing import Pool
N=300; SS=2; P=N*SS; F=24; CX=150; PIE=256; ALTO=165
def hexa(c): return np.array([int(c[i:i+2],16) for i in (1,3,5)],float)/255
def ruido(r,w,h,cx,cy):
    a=r.random((cy+1,cx+1)).astype('f4'); return np.asarray(Image.fromarray(a).resize((w,h),Image.BICUBIC))
def paso(x,a,b): 
    t=np.clip((x-a)/(b-a),0,1); return t*t*(3-2*t)
def lengua(r,tipo,n=8):
    """Una pincelada (llama o trazo) en n edades: se deshace en tinta al envejecer. Devuelve [(alfa, tono)]"""
    W,H=(96,150); v=np.linspace(1,0,H)[:,None]; u=np.linspace(-1,1,W)[None,:]
    g=ruido(r,W,H,5,5); b=ruido(r,W,H,18,4); f=ruido(r,W,H,30,40); g2=ruido(r,W,H,7,9); onda=r.uniform(-1,1); d=r.choice([-1,1])
    sale=[]
    for k in range(n):
        e=(k+.5)/n
        if tipo=='llama':
            # panza abajo, punta que se enrosca y una lengüita suelta al costado
            c=d*(.62*v**1.7*np.sin(1.1+2.6*v+onda*.5+e*1.5)-.12)+.42*(g-.5)*v
            an=1.12*np.clip(v,0,1)**.55*(1-v)**.95+.02*(1-v)
            borde=an*(.78+.4*g)-abs(u-c)
            v2=np.clip(v*1.55,0,1); c2=-d*(.18+.62*v2**1.4*np.sin(.7+1.6*v2+e))
            borde=np.maximum(borde,.62*v2**.6*(1-v2)*(.8+.4*g)-abs(u-c2))
        else:
            c=.05*np.sin(5*v+onda); an=.30*np.clip(v*6,0,1)**.6*(1-v)**.8
            borde=an*(.62+.8*b)-abs(u-c)
        al=paso(borde,0,.07)
        cort=(.55*b+.25*f+.2*g) if tipo!='llama' else (.62*g2+.23*f+.15*b); um=-.1+e**1.3*.82
        al=al*paso(cort,um,um+.10)
        tono=np.clip((.62*v+.75*(b-.5) if tipo!='llama' else .45*v+.9*(g2-.5)+.3*(b-.5)+.18)+.5*(1-paso(borde,0,.35))*.6,0,1)
        sale.append((al,tono))
    return sale
def tinte(al,tono,pal,a):
    c=[hexa(x) for x in pal]; t=tono[...,None]*(len(c)-1); o=np.zeros(tono.shape+(3,))
    for i in range(len(c)): o+=np.clip(1-abs(t-i),0,1)*c[i]
    return Image.fromarray((np.dstack([o,al*a])*255).clip(0,255).astype('u1'),'RGBA')
def pegar(capa,im,x,y,w,h,rot=0):
    im=im.resize((max(2,int(w*SS)),max(2,int(h*SS))),Image.BILINEAR)
    if rot: im=im.rotate(rot,Image.BICUBIC,expand=True)
    X,Y=int(x*SS-im.width/2),int(y*SS-im.height/2)
    sx,sy=max(0,-X),max(0,-Y)
    if sx>=im.width or sy>=im.height or X>=P or Y>=P: return
    capa.alpha_composite(im.crop((sx,sy,im.width,im.height)),(max(0,X),max(0,Y)))
def rgba(c,a=1): return tuple(int(x*255) for x in hexa(c))+(int(255*max(0,min(1,a))),)
def poli(capa,pts,c,a=1):
    t=Image.new('RGBA',capa.size); ImageDraw.Draw(t).polygon([(x*SS,y*SS) for x,y in pts],fill=rgba(c,a)); capa.alpha_composite(t)
class Aura:
    def __init__(s,sem): s.r=np.random.default_rng(sem); s.e=[]
    # cada elemento: f(t, atras, adelante)
    def llamas(s,n,pal,alto=(48,92),x=46,sube=58,a=.92,tipo='llama',frente=.38,base=0,vueltas=1):
        L=[lengua(s.r,tipo) for _ in range(7)]
        ps=[((((i*.618)%1)*2-1)*.92+s.r.uniform(-.08,.08),(i*.4142+s.r.uniform(0,.08))%1,s.r.uniform(*alto),L[i%7],s.r.random()<frente,s.r.uniform(.75,1.2),s.r.random()) for i in range(n)]
        def f(t,A,D):
            for x0,fa,h,l,fr,k,q in ps:
                e=(t*vueltas+fa)%1; g=math.sin(min(1,e*2.6)*math.pi/2)
                al,to=l[min(7,int(e*8))]
                hh=h*(.45+.55*g)*k; w=hh*(.80 if tipo=='llama' else .30)
                X=CX+x0*x*(1-.16*e); Y=PIE+4-base-q*(30 if tipo=='llama' else 90)-hh/2-sube*e
                if fr: Y=PIE+9-hh*.31-sube*.35*e; hh*=.62; w*=.7; X=CX+(x0*.55+(.45 if x0>0 else -.45))*x
                pegar(D if fr else A,tinte(al,to,pal,a*(.8 if fr else 1)*min(1,e*7)),X,Y,w,hh,-x0*9)
        s.e.append(f); return s
    def humo(s,n,c,a=.4,x=55,tam=(60,100),sube=90):
        g=ruido(s.r,90,90,6,6); yy,xx=np.mgrid[-1:1:90j,-1:1:90j]; m=paso(1-np.hypot(xx,yy)+.55*(g-.5),.05,.75)
        ps=[(((i*.618+.2)%1)*2-1,(i*.4142)%1,s.r.uniform(*tam),s.r.uniform(0,360),s.r.choice([-1,1])) for i in range(n)]
        def f(t,A,D):
            for x0,fa,k,ro,di in ps:
                e=(t+fa)%1; al=a*math.sin(e*math.pi)
                im=Image.fromarray((np.dstack([np.ones((90,90,3))*hexa(c),m*al])*255).astype('u1'),'RGBA')
                pegar(A,im,CX+x0*x,PIE-15-sube*e,k*(.7+.6*e),k*(.7+.6*e),ro+di*40*e)
        s.e.append(f); return s
    def chispas(s,n,cs,tam=(1.2,2.6),x=75,sube=150,forma='punto'):
        ps=[(s.r.uniform(-1,1),s.r.random(),s.r.uniform(*tam),cs[i%len(cs)],s.r.random()<.4,s.r.random()*6,s.r.uniform(.5,1)) for i in range(n)]
        def f(t,A,D):
            for x0,fa,k,c,fr,w,su in ps:
                e=(t+fa)%1; X=CX+x0*x+7*math.sin(e*7+w); Y=PIE-6-sube*su*e; q=k*math.sin(math.pi*e)**.6
                C=D if fr else A
                if forma=='estrella':
                    q*=3.4*(.55+.45*math.sin(e*2*math.pi*3+w)); z=q*.16
                    poli(C,[(X,Y-q*1.4),(X+z,Y-z),(X+q,Y),(X+z,Y+z),(X,Y+q*1.4),(X-z,Y+z),(X-q,Y),(X-z,Y-z)],c,.95)
                else: poli(C,[(X+q*math.cos(i*math.pi/3),Y+q*1.25*math.sin(i*math.pi/3)) for i in range(6)],c,.95)
        s.e.append(f); return s
    def sello(s,c,modo='rayas',n=8,a=.8,r=88,di=1):
        T=760; im=Image.new('L',(T,T)); d=ImageDraw.Draw(im); m=T/2
        def aro(R,g): d.ellipse([m-R*m,m-R*m,m+R*m,m+R*m],outline=255,width=int(g*m))
        def pp(R,an): return (m+R*m*math.cos(an),m+R*m*math.sin(an))
        aro(.97,.035); 
        for i in range(n):
            q=2*math.pi*i/n; k=2*math.pi/n
            if modo=='rayas':
                for j,R in enumerate((.84,.73,.62)):
                    cor=[(-.3,.3)] if (i+j)%2 else [(-.3,-.05),(.05,.3)]
                    for u,v in cor: d.line([pp(R,q+k*(u+(v-u)*z/8)) for z in range(9)],fill=255,width=24)
            elif modo=='picos':
                d.polygon([pp(.9,q),pp(.55,q+k*.16),pp(.42,q),pp(.55,q-k*.16)],fill=255); d.line([pp(.86,q+k*.5),pp(.62,q+k*.5)],fill=255,width=16)
            elif modo=='estrella':
                d.line([pp(.92,q),pp(.92,q+k*(3 if n>6 else 2))],fill=255,width=15)
            elif modo=='grieta':
                an=q; pts=[pp(.12,an)]
                for z in range(1,7): pts.append(pp(.12+.8*z/6,an+(.16 if z%2 else -.13)))
                for z in range(6): d.line(pts[z:z+2],fill=255,width=30-4*z)
        aro({'rayas':.48,'picos':.34,'estrella':.5,'grieta':.2}[modo],.03)
        # borde de pincel, igual en cada porción para que el giro cierre el ciclo
        yy,xx=np.mgrid[-1:1:T*1j,-1:1:T*1j]; an=(np.arctan2(yy,xx)/(2*math.pi)*n)%1; ra=np.hypot(xx,yy)
        g=ruido(s.r,256,256,20,34); g=g*np.linspace(0,1,256)[None,:]+np.roll(g,128,1)*(1-np.linspace(0,1,256)[None,:]); g[:,:24]=g[:,-1:]*np.linspace(1,0,24)[None,:]+g[:,:24]*np.linspace(0,1,24)[None,:]
        z=g[(ra/1.42*255).astype(int).clip(0,255),(an*255).astype(int)]
        al=np.asarray(im,float)/255*(.35+.65*paso(z,.22,.45))
        base=Image.fromarray((np.dstack([np.ones((T,T,3))*hexa(c),al*a])*255).astype('u1'),'RGBA')
        def f(t,A,D): pegar(A,base.rotate(di*360/n*t,Image.BICUBIC),CX,PIE+2,r*2,r*2*.32)
        s.e.insert(0,f); return s
    def halo(s,c,c2,r=38,puntas=0,a=.95):
        T=360; yy,xx=np.mgrid[-1.25:1.25:T*1j,-1.25:1.25:T*1j]; an=np.arctan2(yy,xx); ra=np.hypot(xx,yy); o=s.r.random(4)*6
        def f(t,A,D):
            q=an+2*math.pi*t/12
            b=.018*np.sin(12*q+o[0])+.012*np.sin(24*q+o[1])+.010*np.sin(60*q+o[2])
            g=.055+.018*np.sin(12*q+o[3]); al=paso(g-abs(ra-.9-b),0,.03)
            if puntas:
                pu=2*math.pi/puntas; w=abs((q+pu/2)%pu-pu/2)*ra; al=np.maximum(al,paso(.055*(1.22-ra)/.28-w,0,.012)*(ra>.93))
            to=(.5+.5*np.sin(12*q+1.5*np.sin(24*q)))[...,None]
            col=hexa(c)*(1-to)+hexa(c2)*to
            im=Image.fromarray((np.dstack([col,al*a])*255).astype('u1'),'RGBA')
            pegar(A,im,CX,PIE-ALTO*.98+2*math.sin(2*math.pi*t),r*2.6,r*2.6)
        s.e.append(f); return s
    def cintas(s,n,cs,r=66,ancho=5,largo=2.3,alto=(35,130),a=.95,seco=True):
        g=[s.r.random(64) for _ in range(n)]
        def f(t,A,D):
            for i in range(n):
                h0=alto[0]+(alto[1]-alto[0])*(i/max(1,n-1)); fa=2*math.pi*(i/n*1.0); di=1
                M=46; pts=[]
                for k in range(M+1):
                    u=k/M; th=fa+di*(2*math.pi*t)+u*largo
                    R=r*(1-.10*i/n)*(1+.06*math.sin(3*u+i)); X=CX+R*math.cos(th); Y=PIE-h0-R*.26*-math.sin(th)*1-u*22*(1 if i%2 else -1)+3*math.sin(2*math.pi*t+i)
                    w=ancho*(math.sin(math.pi*u**.75)**.8)*(.85+.3*g[i][k//4%64]); pts.append((X,Y,w,math.sin(th)))
                for k in range(M):
                    x1,y1,w1,z1=pts[k]; x2,y2,w2,_=pts[k+1]
                    L=math.hypot(x2-x1,y2-y1) or 1; nx,ny=-(y2-y1)/L,(x2-x1)/L; ex=(x2-x1)*.12; ey=(y2-y1)*.12
                    C=D if z1>0 else A
                    ImageDraw.Draw(C).polygon([(p*SS,q*SS) for p,q in [(x1-ex+nx*w1/2,y1-ey+ny*w1/2),(x2+ex+nx*w2/2,y2+ey+ny*w2/2),(x2+ex-nx*w2/2,y2+ey-ny*w2/2),(x1-ex-nx*w1/2,y1-ey-ny*w1/2)]],fill=rgba(cs[i%len(cs)],a))
                    if ancho>3:
                        for o,kk in ((.18,.5),(-.22,.9)):
                            if g[i][int(k/6+o*50)%64]>.35: ImageDraw.Draw(C).line([((x1-ex+nx*w1*o)*SS,(y1-ey+ny*w1*o)*SS),((x2+ex+nx*w2*o)*SS,(y2+ey+ny*w2*o)*SS)],fill=rgba(cs[(i+1)%len(cs)],a*kk),width=max(1,int(w1*.28*SS)))
                    if seco and k<M*.55 and g[i][(k//5)%64]>.45:  # pelos sueltos del pincel
                        q=w1*.9+1.5; ImageDraw.Draw(C).line([((x1+nx*q)*SS,(y1+ny*q)*SS),((x2+nx*q)*SS,(y2+ny*q)*SS)],fill=rgba(cs[i%len(cs)],a*.8),width=2)
        s.e.append(f); return s
    def vuelan(s,n,cs,forma,tam=(7,12),r=(55,85),alto=(10,165),vueltas=1):
        ps=[(s.r.random(),s.r.uniform(*tam),s.r.uniform(*r),cs[i%len(cs)],i/n*2*math.pi,s.r.uniform(0,6),s.r.choice([1,2])) for i in range(n)]
        def f(t,A,D):
            for fa,k,R,c,th0,w,gi in ps:
                e=(t+fa)%1; th=th0+2*math.pi*e*vueltas*.8; X=CX+R*math.cos(th)*(1-.2*e); Y=PIE-alto[0]-(alto[1]-alto[0])*e+R*.26*math.sin(th)
                C=D if math.sin(th)>0 else A; al=min(1,e*6,(1-e)*4); an=w+2*math.pi*e*gi*(.35 if forma=='cristal' else 1)
                q=k*(.8+.2*math.sin(th)); pl=.35+.65*abs(math.cos(w+2*math.pi*e*gi))
                if forma=='cristal': b=[(0,-1.25),(.36,-.45),(.30,.55),(0,1.1),(-.30,.55),(-.36,-.45)]; an=.35*math.sin(an)
                elif forma=='hoja': b=[(0,-1.2),(.34,-.6),(.42,0),(.26,.6),(0,1.0),(-.26,.6),(-.42,0),(-.34,-.6)]
                else: b=[(0,1),(.42,.35),(.5,-.3),(.22,-.8),(0,-.6),(-.22,-.8),(-.5,-.3),(-.42,.35)]
                def g(p,z=1): x,y=p[0]*q*z*(1 if forma=='cristal' else pl),p[1]*q*z; return (X+x*math.cos(an)-y*math.sin(an),Y+x*math.sin(an)+y*math.cos(an))
                poli(C,[g(p,1.22) for p in b],c[2],al*.9); poli(C,[g(p) for p in b],c[0],al)
                poli(C,[g(p) for p in ([b[0],b[1],b[2],b[3]] if forma=='cristal' else b[:len(b)//2+1])],c[1],al)
        s.e.append(f); return s
    def rayos(s,n,c,c2,ancho=2.2):
        se=int(s.r.integers(1e6))
        def f(t,A,D):
            k=int(round(t*F)); 
            for i in range(n):
                r=np.random.default_rng(se+i*997+((k+i)%F)//2*31)
                if r.random()<.42: continue
                th=r.uniform(0,2*math.pi); R=r.uniform(48,72); X=CX+R*math.cos(th); Y=PIE-r.uniform(5,150); dx=r.uniform(-9,9); pts=[(X,Y)]
                for z in range(int(r.integers(4,8))): pts.append((pts[-1][0]+dx+r.uniform(-11,11),pts[-1][1]-r.uniform(5,13)))
                C=D if math.sin(th)>.35 else A; al=1 if (k+i)%2==0 else .7
                q=[(x*SS,y*SS) for x,y in pts]; im=Image.new('RGBA',C.size); d=ImageDraw.Draw(im)
                for z in range(len(q)-1):
                    w=ancho*(1-z/len(q))*SS+1.5; d.line(q[z:z+2],fill=rgba(c,al),width=int(w+5)); 
                for z in range(len(q)-1): d.line(q[z:z+2],fill=rgba(c2,al),width=int(ancho*(1-z/len(q))*SS+1))
                C.alpha_composite(im)
        s.e.append(f); return s
    def tentaculos(s,n,c,c2,largo=48,frente=.4):
        ps=[(2*math.pi*i/n+s.r.uniform(-.3,.3),s.r.random(),s.r.uniform(.7,1.2),s.r.uniform(8,120),s.r.random()<frente) for i in range(n)]
        def f(t,A,D):
            for th,fa,k,h,fr in ps:
                e=(t+fa)%1; cre=math.sin(math.pi*e)**.7; di=1 if math.cos(th)>=0 else -1
                x,y=CX+di*(30+14*abs(math.cos(th))),PIE-h; an=-.35 if di>0 else math.pi+.35; M=26; pts=[]
                for z in range(M+1):
                    u=z/M; pts.append((x,y,6.5*k*(1-u)**.8*cre+.4)); paso_=largo*k*cre/M*1.5
                    an+=-di*(.02+.34*u**1.6)*(.55+.5*cre)+.05*math.sin(6*u+2*math.pi*t+fa*6); x+=paso_*math.cos(an); y+=paso_*math.sin(an)
                C=D if fr else A; d=ImageDraw.Draw(C)
                for ex,co in ((1.5,c2),(0,c)):
                    for x1,y1,w in pts: d.ellipse([(x1-w/2-ex)*SS,(y1-w/2-ex)*SS,(x1+w/2+ex)*SS,(y1+w/2+ex)*SS],fill=rgba(co,1))
        s.e.append(f); return s
    # Lo de las auras que siguen la silueta (las llamas pegadas al cuerpo las hace x-aura-silueta): alrededor queda hueco
    def anillo(s,c,c2,r=80,a=.9):
        yy,xx=np.mgrid[-1.15:1.15:300j,-1.15:1.15:300j]; ra=np.hypot(xx,yy); an=np.arctan2(yy,xx); g=[s.r.uniform(0,6) for _ in range(2)]
        def f(t,A,D):
            b=.62+.38*np.sin(3*an-2*math.pi*t+g[0]); b2=.5+.5*np.sin(5*an+4*math.pi*t+g[1])
            al=paso(.05-abs(ra-.95),0,.04)*(.35+.65*b)+paso(.022-abs(ra-.74),0,.02)*b2*.9+.30*paso(ra,.55,.95)*(ra<.95)*b
            to=np.clip(b*b,0,1)[...,None]; col=hexa(c)*(1-to)+hexa(c2)*to
            pegar(A,Image.fromarray((np.dstack([col,np.clip(al,0,1)*a])*255).astype('u1'),'RGBA'),CX,PIE+2,r*2.3,r*2.3*.32)
        s.e.insert(0,f); return s
    def ramas(s,n,c,c2,ancho=2.6,rx=(58,80),ry=(74,98)):
        se=int(s.r.integers(1e6))
        def f(t,A,D):
            k=int(round(t*F))
            for i in range(n):
                r=np.random.default_rng(se+i*997+((k+i)%F)//3*31); fase=(k+i)%3
                if r.random()<.3: continue
                th=r.uniform(0,2*math.pi); di=r.choice([-1,1]); X,Y=r.uniform(*rx),r.uniform(*ry); C=D if r.random()<.3 else A; al=(1,.85,.4)[fase]
                P0=[]; ramita=[]
                for z in range(int(r.integers(7,12))):
                    a=th+di*z*.13; q=1+r.uniform(-.13,.13); P0.append((CX+X*math.cos(a)*q,PIE-78+Y*math.sin(a)*q))
                    if z>1 and r.random()<.4:
                        x,y=P0[-1]; b=[(x,y)]; an=a+r.uniform(-.9,.9)
                        for _ in range(int(r.integers(2,5))): x+=math.cos(an)*r.uniform(5,10); y+=math.sin(an)*r.uniform(5,10); an+=r.uniform(-.9,.9); b.append((x,y))
                        ramita.append(b)
                im=Image.new('RGBA',C.size); d=ImageDraw.Draw(im)
                for co,ex in ((c,4),(c2,0)):
                    for l,g in [(P0,ancho)]+[(b,ancho*.55) for b in ramita]:
                        for z in range(len(l)-1): d.line([l[z][0]*SS,l[z][1]*SS,l[z+1][0]*SS,l[z+1][1]*SS],fill=rgba(co,al),width=max(1,int(g*(1-.75*z/len(l))*SS+ex)))
                C.alpha_composite(im)
        s.e.append(f); return s
    def destellos(s,n,c,largo=(80,135),a=.5):
        """Rayos de luz que salen de atrás del cuerpo hacia arriba"""
        yy,xx=np.mgrid[0:N,0:N].astype(float); X=xx-CX; Y=PIE-70-yy; ra=np.hypot(X,Y); an=np.arctan2(X,Y)
        ps=[((i+.5)/n*3.5-1.75+s.r.uniform(-.08,.08),s.r.uniform(.035,.085),s.r.uniform(*largo),s.r.uniform(0,6),s.r.choice([1,2])) for i in range(n)]
        def f(t,A,D):
            al=np.zeros((N,N))
            for th,g,l,w,v in ps: al=np.maximum(al,np.exp(-((an-th-.05*math.sin(2*math.pi*t+w))/g)**2)*(1-paso(ra,l*.35,l))*paso(ra,15,45)*(.45+.55*math.sin(2*math.pi*t*v+w)**2))
            pegar(A,Image.fromarray((np.dstack([np.ones((N,N,3))*hexa(c),al*a])*255).astype('u1'),'RGBA'),CX,N/2,N,N)
        s.e.append(f); return s
    def burbujas(s,n,cs,tam=(3,8),x=78,sube=150):
        ps=[(((i*.618)%1)*2-1,s.r.random(),s.r.uniform(*tam),cs[i%len(cs)],s.r.random()<.35,s.r.uniform(0,6),s.r.uniform(.5,1)) for i in range(n)]
        def f(t,A,D):
            for x0,fa,k,(c,c2),fr,w,su in ps:
                e=(t+fa)%1; X=CX+(x0*.6+(.4 if x0>0 else -.4))*x+5*math.sin(e*9+w); Y=PIE-4-sube*su*e; q=k*(.35+.65*min(1,e*3)); d=ImageDraw.Draw(D if fr else A)
                if e>.9:  # revienta
                    for j in range(6): z=q*(1+(e-.9)*8); d.ellipse([(X+z*math.cos(j*1.05)-1)*SS,(Y+z*math.sin(j*1.05)-1)*SS,(X+z*math.cos(j*1.05)+1)*SS,(Y+z*math.sin(j*1.05)+1)*SS],fill=rgba(c2,.9))
                    continue
                d.ellipse([(X-q)*SS,(Y-q)*SS,(X+q)*SS,(Y+q)*SS],fill=rgba(c,.55),outline=rgba(c2,.95),width=2)
                d.ellipse([(X-q*.55)*SS,(Y-q*.6)*SS,(X-q*.1)*SS,(Y-q*.15)*SS],fill=rgba('#ffffff',.9))
        s.e.append(f); return s
def luz(im,c,a,rad):
    al=im.getchannel('A').filter(ImageFilter.GaussianBlur(rad*SS)).point(lambda v:int(min(255,v*a)))
    o=Image.new('RGBA',im.size,rgba(c)); o.putalpha(al); o.alpha_composite(im); return o
A=lambda s:Aura(s)
def recetas(): return {
 'fuego':(lambda:A(1).sello('#ff7a1a','grieta',6,.75).humo(4,'#5a1206',.45).llamas(30,['#a81300','#ff4a0a','#ffb02e','#fff0a0'],(60,112),50,56).chispas(20,['#ffd257','#ff7a1a','#fff3b0']),'#ff5a00',.55),
 'hielo':(lambda:A(2).sello('#a8e6ff','picos',8,.9).humo(8,'#c9efff',.5).llamas(12,['#2b8fd6','#8fdcff','#f2fcff'],(45,85),50,40,.7).vuelan(14,[('#8fdcff','#eafaff','#1c6fb0'),('#c9f1ff','#ffffff','#2b8fd6')],'cristal',(8,15),(52,80),(5,170)).chispas(14,['#ffffff'],(1,1.9),forma='estrella'),'#4cc4ff',.5),
 'electrica':(lambda:A(3).sello('#6d8bff','estrella',7,.8).humo(6,'#3a4bd8',.5).llamas(14,['#2a2f9e','#5b7cff','#c4d4ff'],(50,90),48,50,.7).rayos(9,'#5b7cff','#ffffff',2.6).chispas(16,['#dbe6ff','#8fa8ff']),'#4f6bff',.6),
 'oscura':(lambda:A(4).sello('#a855f7','grieta',8,.8).humo(10,'#3b0a6b',.7,62,(70,115)).llamas(14,['#14041f','#4a1090','#9a4bf0'],(55,95),48,55,.85).tentaculos(9,'#2c0a55','#a855f7',46).chispas(12,['#c98bff']),'#7a22d6',.55),
 'dorada':(lambda:A(5).sello('#f3b52f','rayas',8,.95).halo('#ffe58a','#e29a12').llamas(20,['#b86a00','#f2aa1c','#ffdf6b','#fffbe0'],(52,95),46,50).llamas(6,['#c47a08','#ffe58a'],(60,100),52,60,.8,'trazo',.25).chispas(24,['#fff1ad','#ffd23f']),'#ffb91f',.55),
 'black':(lambda:A(6).sello('#c9c9d2','rayas',6,.65).humo(9,'#000000',.75,60,(70,110)).llamas(26,['#000000','#0c0c10','#33333d','#8c8c99'],(60,110),50,58,.96).cintas(3,['#101015','#3f3f4a'],70,7.5,2.5,(40,135)).chispas(12,['#d6d6e0','#000000']),'#a9a9bb',.38),
 'old':(lambda:A(7).sello('#d9b676','rayas',10,.85).humo(8,'#8a6a3a',.5).llamas(9,['#5a3a14','#b98b46','#efd9a4'],(50,85),48,46,.8).cintas(4,['#c79a55','#f0dcae','#8a6428'],72,6,2.0,(25,145)).chispas(24,['#f3dfae','#c79a55'],(1,2.2),85),'#c79a55',.45),
 'plata':(lambda:A(8).sello('#e8edf5','estrella',8,.8).halo('#ffffff','#97a3b6',38,12).llamas(20,['#6c7889','#c3ccd9','#ffffff'],(60,115),58,78,.85,'trazo',.3).humo(5,'#c3ccd9',.35).chispas(16,['#ffffff'],(1,2),forma='estrella'),'#dfe7f3',.42),
 'zafiro':(lambda:A(9).sello('#5aa2ff','picos',10,.85).humo(6,'#123fae',.5).llamas(20,['#0a2a86','#1f63f0','#7db9ff','#e6f3ff'],(48,88),52,40,.88).cintas(3,['#3f8cff','#c5e2ff','#1b54d6'],72,8.5,2.7,(30,125)).chispas(18,['#d6ebff','#5aa2ff']),'#2d74ff',.55),
 'amatista':(lambda:A(10).sello('#cf9bff','estrella',9,.8).humo(8,'#7c2fe0',.5).llamas(10,['#5b16b8','#a95cff','#ecd6ff'],(45,85),48,48,.75).cintas(2,['#b06bff','#e9d0ff'],70,4,2.6,(50,110)).vuelan(18,[('#c88bff','#efdcff','#6a1fc4'),('#f0a8ff','#ffe3ff','#9b2fc0')],'petalo',(5,9),(50,85)),'#a24bff',.5),
 'ruby':(lambda:A(11).sello('#ff3b5e','grieta',7,.9).humo(5,'#6b0016',.6).llamas(14,['#7a0018','#e01238','#ff6b81'],(50,90),50,45,.9).llamas(13,['#ffc2cb','#d10f33','#4a0010'],(85,140),54,80,.95,'trazo',.3).chispas(18,['#ff3b5e','#ffb3bf']),'#ff1f48',.55),
 'esmeralda':(lambda:A(12).sello('#3fe0a0','rayas',12,.85).humo(6,'#0a7a52',.5).llamas(12,['#04543a','#14b87c','#9bf5cf'],(45,82),48,45,.78).cintas(2,['#1fbf83','#8df0c6'],70,5,2.8,(45,120)).vuelan(20,[('#19b27a','#7ff0be','#04543a'),('#5fe08a','#c8ffd6','#0a7a42')],'hoja',(7,12),(52,86)),'#12c987',.5),
 'diamante':(lambda:A(13).sello('#c8f7ff','estrella',11,.9).halo('#ffffff','#7fe3f7',40,8).humo(6,'#a5f0ff',.42).llamas(9,['#5fd3ec','#d8faff','#ffffff'],(70,120),56,70,.75,'trazo',.25).vuelan(12,[('#a9f0ff','#ffffff','#3fb4d6'),('#f3c9ff','#ffffff','#a97be0'),('#fff0b8','#ffffff','#e0b84a')],'cristal',(8,14),(56,84)).chispas(20,['#ffffff'],(1.2,2.4),forma='estrella'),'#9bf0ff',.5),
 # Estas van junto con x-aura-silueta
 'llama':(lambda:A(21).anillo('#ff4a0a','#ffd257').humo(12,'#5a1206',.3,72,(40,65),110).chispas(34,['#ffd257','#ff7a1a','#fff3b0'],(1.2,3),80,170),'#ff5a00',.6),
 'tormenta':(lambda:A(22).anillo('#3b5bff','#cfe0ff').ramas(12,'#4a6bff','#ffffff').chispas(18,['#dbe6ff','#8fa8ff'],(1,2.2),85),'#4f6bff',.75),
 'escarcha':(lambda:A(23).anillo('#4cc4ff','#ffffff').humo(16,'#dff6ff',.3,80,(45,75),25).vuelan(14,[('#8fdcff','#eafaff','#1c6fb0'),('#c9f1ff','#ffffff','#2b8fd6')],'cristal',(6,13),(66,88),(0,165)).chispas(16,['#ffffff'],(1,1.9),82,forma='estrella'),'#4cc4ff',.5),
 'sombra':(lambda:A(24).anillo('#3b0a6b','#c98bff').humo(20,'#1b0433',.62,76,(45,80),125).humo(8,'#6a1cc4',.3,80,(35,60),130).chispas(24,['#c98bff','#8a2be2'],(1,2.4),80),'#6a1cc4',.5),
 'sagrada':(lambda:A(25).anillo('#ffc83d','#fffbe0').destellos(13,'#fff0b0',(95,150),.85).chispas(26,['#fff6cf','#ffd95e'],(1.2,2.6),80,165).chispas(9,['#ffffff'],(1.4,2.4),82,forma='estrella'),'#ffd24a',.3),
 'veneno':(lambda:A(26).anillo('#3fae1e','#d6ff7a').humo(18,'#2f7d18',.4,76,(40,70),105).burbujas(20,[('#5fd62e','#d6ff7a'),('#9a4be0','#e3b6ff'),('#5fd62e','#d6ff7a')]).chispas(12,['#c9ff6b'],(1,2),80),'#5fd62e',.45),
 'furia':(lambda:A(27).anillo('#ff1f3d','#ffc2cb').humo(18,'#4a0010',.55,76,(42,75),130).ramas(5,'#ff1f3d','#ffd9de',2.2).chispas(30,['#ff3b5e','#ffb3bf','#ff1f3d'],(1,2.6),82,175),'#ff1f3d',.6),
 'prisma':(lambda:A(28).anillo('#ff5ac8','#7ff3ff').chispas(12,['#ff7ab8','#ffe27a','#8affc0','#7fd4ff','#c9a0ff'],(1.6,2.8),84,165,'estrella').vuelan(10,[('#ff9ad6','#ffe6f6','#c43f9a'),('#8ff0ff','#ffffff','#2fa6d0'),('#ffe58a','#ffffff','#d6a21a')],'cristal',(5,10),(66,88),(5,160)),'#c9a0ff',.45),
 'coliseo':(lambda:A(29).anillo('#ffb02e','#fff0a0').humo(16,'#a8743a',.38,80,(40,70),45).destellos(7,'#ffcf6b',(85,130),.45).vuelan(16,[('#e8a51c','#fff0a0','#7a4300'),('#c8202c','#ff8a7a','#4a0008')],'hoja',(7,12),(66,88),(5,165)).chispas(22,['#ffe58a','#ff7a3a'],(1.2,2.6),80,165),'#ffae1f',.5),
}
def lenguas(sal):
    """La máscara de x-aura-silueta: manchas altas que se repiten sin cortes. La unión va por donde hay menos, y ahí queda vacía"""
    r=np.random.default_rng(5); W,H=192,256; o=np.zeros((H,W))
    for k in range(4):
        cx,cy=4<<k,3<<k; a=np.pad(r.random((cy,cx)),3,'wrap').astype('f4')
        m=np.asarray(Image.fromarray(a).resize((a.shape[1]*W//cx,a.shape[0]*H//cy),Image.BICUBIC)); y,x=3*H//cy,3*W//cx; o+=m[y:y+H,x:x+W]*.5**k
    al=paso((o-o.min())/(o.max()-o.min()),.43,.52)
    for eje in (0,1): al=np.roll(al,-int(al.sum(1-eje).argmin()),eje)
    b=lambda n: np.clip(np.minimum(np.arange(n),n-1-np.arange(n))/8,0,1)
    al=al*b(H)[:,None]*b(W)[None,:]
    Image.fromarray((np.dstack([np.ones((H,W,3)),al])*255).astype('u1'),'RGBA').save(f'{sal}/lenguas.webp',lossless=True)
def hacer(a):
    nom,sal=a; fn,c,g=recetas()[nom]; au=fn(); at,ad=[],[]
    for k in range(F):
        X=[Image.new('RGBA',(P,P)) for _ in 'ab']
        for e in au.e: e(k/F,*X)
        for im,l,gg in zip(X,(at,ad),(g,g*.5)): l.append(luz(im,c,gg,5).resize((N,N),Image.LANCZOS))
    r=[]
    for l,z in ((at,'atras'),(ad,'adelante')):
        p=f'{sal}/{nom}-{z}.webp'; l[0].save(p,save_all=True,append_images=l[1:],duration=83,loop=0,quality=62,alpha_quality=70,method=4,minimize_size=False); r.append(os.path.getsize(p)//1024)
        l[7].save(f'{sal}/{nom}-{z}-quieta.webp',quality=70,method=4)  # para quien tiene las animaciones apagadas
        m=[i.resize((168,168),Image.LANCZOS) for i in l]; p=f'{sal}/{nom}-{z}-mini.webp'  # para la tienda
        m[0].save(p,save_all=True,append_images=m[1:],duration=83,loop=0,quality=50,alpha_quality=60,method=4); r.append(os.path.getsize(p)//1024)
    return nom,r
if __name__=='__main__':
    sal=sys.argv[1]; lenguas(sal); q=sys.argv[2:] or list(recetas())
    with Pool(4) as p:
        for x in p.imap_unordered(hacer,[(n,sal) for n in q]): print(*x,flush=True)
