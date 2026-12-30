# Anima las bestias de la Cacería a partir de sus poses recortadas: python anima.py CARPETA_RECORTES CARPETA_SALIDA bestia
# Cada una sale en 5 webp (quieta, ataque, critico, golpe, derrota) mirando a la derecha, y un retrato quieto
import sys, numpy as np
from math import sin, cos, pi, tau
from PIL import Image, ImageFilter, ImageDraw
ent, sal, quien = sys.argv[1:4]
ALTO = 350
# luz: qué píxeles brillan. fx: color del ataque. poses: (ataque 1, ataque 2, golpe). boca: de dónde sale el efecto, en fracción de la pose
D = {
 'kraken': dict(luz='verde', fx=(120,235,220), poses=('a1','a2','golpe'), boca=(.72,.42), onda=1.6, modo='agua'),
 'ojo':    dict(luz='rosa', fx=(255,70,130), poses=('a2','a1','golpe'), boca=(.62,.45), onda=1.5, modo='rayo', vuela=True),
 'hidra':  dict(luz='naranja', fx=(150,235,70), poses=('a2','a1','golpe'), boca=(.93,.42), onda=1.0, modo='veneno'),
 'medusa': dict(luz='verde', fx=(150,255,120), poses=('q2','a1','a2'), boca=(.95,.42), onda=.7, modo='flecha'),
 'golem':  dict(luz='naranja', fx=(255,150,50), poses=('a2','a1','golpe'), boca=(.3,.95), onda=.25, modo='piedra'),
}[quien]
rng = np.random.default_rng(7)
def abre(n): return Image.open(f'{ent}/{quien}-{n}.png').convert('RGBA')
ret, q1 = abre('retrato'), abre('q1')
E = ALTO / q1.height
def prem(im):
    a = np.asarray(im).astype(np.float32)/255; a[...,:3] *= a[...,3:]; return a
def escala(im, f):
    a = prem(im); w,h = round(im.width*f), round(im.height*f)
    can = [np.asarray(Image.fromarray(a[...,i]).resize((w,h), Image.LANCZOS)) for i in range(4)]
    return np.clip(np.dstack(can),0,1)
P = {'retrato': escala(ret, ALTO/ret.height)}
for n in ('q1','q2','a1','a2','golpe','muerta'): P[n] = escala(abre(n), E)
MX, MT, MB = 60, 46, 26            # aire a los costados, arriba y abajo
W = max(p.shape[1] for p in P.values()) + MX*2
H = ALTO + MT + MB + 14
def lienzo(p, dx=0, dy=0, w=W):
    c = np.zeros((H, w, 4), np.float32); h, k = p.shape[:2]
    x, y = (W-k)//2 + round(dx), H - MB - h + round(dy)
    x0, y0, x1, y1 = max(x,0), max(y,0), min(x+k,w), min(y+h,H)
    c[y0:y1, x0:x1] = p[y0-y:y1-y, x0-x:x1-x]; return c
def muestra(c, X, Y):
    h, w = c.shape[:2]; X = np.clip(X,0,w-1.001); Y = np.clip(Y,0,h-1.001)
    x0, y0 = X.astype(int), Y.astype(int); fx, fy = (X-x0)[...,None], (Y-y0)[...,None]
    return (c[y0,x0]*(1-fx)+c[y0,x0+1]*fx)*(1-fy)+(c[y0+1,x0]*(1-fx)+c[y0+1,x0+1]*fx)*fy
def deforma(c, t, fuerza=1, giro=0, estira=0):
    h, w = c.shape[:2]; Y, X = np.mgrid[0:h,0:w].astype(np.float32)
    piso, cx = h-MB, W/2
    alt = np.clip((piso-Y)/ALTO, 0, 1.3); lado = np.clip(np.abs(X-cx)/(W/2), 0, 1)
    o = D['onda']*fuerza
    dx = 4.2*o*alt**1.4*np.sin(t-alt*1.6) + 3.4*o*lado**1.6*np.sin(t+Y/34) + giro*alt**1.3
    dy = 3.6*o*lado**1.8*np.sin(t+X/40)*np.minimum(1,alt*4)
    k = 1 + .013*fuerza*sin(t) + estira
    return muestra(c, X-dx, piso-(piso-Y)/k-dy)
def brillo(c, f):
    a = np.maximum(c[...,3:],1e-4); r,g,b = np.moveaxis(c[...,:3]/a,2,0)
    m = {'verde': (g>.55)&(g>r*1.12)&(g>b*1.12), 'rosa': (r>.62)&(r>g*1.55)&(r>b*1.1), 'naranja': (r>.72)&(r>g*1.22)&(g>b*1.3)}[D['luz']]
    m = m.astype(np.float32)*c[...,3]
    luz = c[...,:3]*m[...,None]
    hal = np.dstack([np.asarray(Image.fromarray((np.clip(luz[...,i],0,1)*255).astype(np.uint8)).filter(ImageFilter.GaussianBlur(7))) for i in range(3)])/255
    out = c.copy(); suma = luz*.35*f + hal*1.5*f
    out[...,:3] = np.clip(out[...,:3]+suma,0,1); out[...,3] = np.maximum(out[...,3], np.clip(suma.max(2),0,1)); return out
def encima(a, b): return b + a*(1-b[...,3:])
def capa(w=W): im = Image.new('RGBA',(w,H),(0,0,0,0)); return im, ImageDraw.Draw(im)
def suma(c, im, difu=6):
    # luz del efecto: halo difuso más el trazo nítido
    h = prem(im.filter(ImageFilter.GaussianBlur(difu))); n = prem(im)
    out = c.copy()
    for k, f in ((h,1.5),(n,1)):
        out[...,:3] = np.clip(out[...,:3]+k[...,:3]*f,0,1); out[...,3] = np.clip(np.maximum(out[...,3], k[...,3]*f),0,1)
    return out
def sombra(c, dx=0, f=1, w=W):
    if quien == 'kraken': return c
    im, d = capa(w); a = P['q1'].shape[1]*(.30 if D.get('vuela') else .42)*f
    d.ellipse((W/2+dx-a, H-MB-9, W/2+dx+a, H-MB+13), fill=(8,6,18,135))
    return encima(prem(im.filter(ImageFilter.GaussianBlur(4))), c)
def fin(cs, nombre, ms, vueltas=0):
    ims = []
    for c in cs:
        a = np.maximum(c[...,3:],1e-4); ims.append(Image.fromarray((np.clip(np.dstack([c[...,:3]/a, c[...,3]]),0,1)*255).astype(np.uint8)))
    ims[0].save(f'{sal}/{quien}-{nombre}.webp', save_all=True, append_images=ims[1:], duration=ms, loop=vueltas, quality=72, alpha_quality=80, method=4)
    return ims
VU = 30 if D.get('vuela') else 0
def flota(t): return -VU*.75 - VU*.3*sin(t) if VU else 0
# --- quieta
N = 14
fin([sombra(brillo(deforma(lienzo(P['retrato'],0,flota(tau*i/N)), tau*i/N), .55+.45*sin(tau*i/N)), 0, 1+.07*sin(tau*i/N)) for i in range(N)], 'quieta', 95)
# --- ataques
r0 = rng.random((150,4))
def efecto(c, k, fuerte, w, pose, dx):
    h, a = P[pose].shape[:2]; bx = (W-a)//2 + dx + a*D['boca'][0]; by = H-MB-h+flota(0) + h*D['boca'][1]
    im, d = capa(w); col = D['fx']; cla = tuple(min(255,v+90) for v in col); r = np.random.default_rng(int(k*100)+3); m = D['modo']; n = 34 if fuerte else 16
    if m == 'rayo' and fuerte:
        g = 20*sin(pi*min(1,k*1.05)); x = bx+(w-bx)*min(1,k*2.6)
        for gr,co in ((g*1.7,col+(120,)),(g,col+(230,)),(g*.45,(255,245,250,255))): d.line((bx,by,x,by),fill=co,width=max(1,int(gr)))
        d.ellipse((bx-g*1.7,by-g*1.7,bx+g*1.7,by+g*1.7),fill=(255,220,235,240))
    elif m == 'flecha':
        x = bx + (w-bx)*k*1.25
        d.line((x-90,by,x-30,by),fill=col+(110,),width=9 if fuerte else 5); d.line((x-60,by,x,by),fill=cla+(255,),width=4)
        d.polygon([(x+20,by),(x-3,by-9),(x-3,by+9)],fill=(240,255,225,255))
    if m == 'veneno' or (m == 'agua' and fuerte):      # chorro que sale de la boca y cae
        if m == 'agua': bx = (W-a)//2 + dx + a*.60; by = H-MB-h*.62; col, cla = (150,225,70), (225,255,150)
        for j in range(150 if fuerte else 80):
            nace = r0[j,0]*.55; edad = (k-nace)/.45
            if not 0 <= edad <= 1: continue
            v = .55+.45*r0[j,1]; ang = (r0[j,2]-.5)*.62; dist = v*edad*(260 if fuerte else 190)
            x = bx+cos(ang)*dist; y = by+sin(ang)*dist+46*edad*edad; t = (3+9*r0[j,3])*(.5+.9*edad)*(1.2 if fuerte else .9)
            d.ellipse((x-t,y-t,x+t,y+t),fill=(cla if r0[j,2]*7%1<.35 else col)+(int(215*(1-edad**2)),))
        h1 = prem(im.filter(ImageFilter.GaussianBlur(9))); return encima(encima(c,h1*.8),prem(im))
    if m in ('rayo','agua'):
        if m == 'agua': bx, by = W/2+dx, H-MB-18
        for _ in range(n):
            v = r.uniform(.3,1); ang = r.uniform(-.5,.32) if m != 'agua' else r.uniform(-2.7,-.45)
            dist = v*k*(230 if m != 'agua' else 190); x = bx+cos(ang)*dist; y = by+sin(ang)*dist + (170*k*k*v if m == 'agua' else 30*k*k)
            t = r.uniform(3,11 if m == 'veneno' else 7)*(1-.55*k)*(1.35 if fuerte else 1); d.ellipse((x-t,y-t,x+t,y+t),fill=(col if r.random()<.6 else cla)+(int(235*(1-k*.75)),))
    if m == 'piedra':
        R = 40+230*k; d.ellipse((bx-R,H-MB-R*.16,bx+R,H-MB+R*.16),outline=col+(int(230*(1-k)),),width=7 if fuerte else 4)
        for _ in range(n):
            v = r.uniform(.4,1); ang = r.uniform(-2.8,-.35); dist = v*k*210; x = bx+cos(ang)*dist; y = H-MB-6+sin(ang)*dist+200*k*k*v; t = r.uniform(3,9)
            d.regular_polygon((x,y,t),5,rotation=int(r.uniform(0,72)),fill=(150,120,90,int(255*(1-k*.6))) if r.random()<.6 else col+(230,))
    return suma(c, im, 9 if fuerte else 6)
def ataque(nombre, pose, fuerte):
    w = W + (110 if fuerte else 60); cs = []; ms = []
    av = 46 if fuerte else 34
    for i in range(4):          # toma impulso
        k = (i+1)/4; cs.append(sombra(brillo(deforma(lienzo(P['q1'],-22*k,flota(0),w),i*.5,.6,-14*k,-.03*k),.6+1.1*k*(1.6 if fuerte else 1)),-22*k,1,w)); ms.append(70)
    n = 9
    for i in range(n):          # golpea
        k = i/(n-1); emp = min(1,(i+1)/2)*(1 if k<.6 else 1-(k-.6)/.4*.7); dx = -22+(av+22)*emp
        tem = (5 if fuerte else 2)*(1-k)*(1 if i%2 else -1)
        c = brillo(deforma(lienzo(P[pose],dx+tem,flota(0),w),i*.6,.6,10*emp,.03*emp*(1-k)),1.3-k*.6)
        if i < 2:
            for j,al in ((2,.22),(1,.38)): g = lienzo(P[pose],dx-j*30,flota(0),w)*al; c = encima(g,c)
        cs.append(efecto(sombra(c,dx,1,w),k,fuerte,w,pose,dx)); ms.append(65)
    for i in range(3):          # vuelve
        k = 1-(i+1)/3; cs.append(sombra(brillo(deforma(lienzo(P['q1'],16*k,flota(0),w),i*.5,.7),.6),16*k,1,w)); ms.append(80)
    ms[-1] = 380; fin(cs,nombre,ms)
ataque('ataque', D['poses'][0], False); ataque('critico', D['poses'][1], True)
# --- golpe recibido
cs = []; ms = []
for i in range(10):
    k = i/9; dx = -26*sin(pi*min(1,k*1.3)) + (6*(1-k) if i%2 else -6*(1-k)); c = deforma(lienzo(P[D['poses'][2]],dx,flota(0)),i*.6,.8,-16*sin(pi*k))
    f = max(0,1-k*3)*.75; c[...,:3] = c[...,:3]*(1-f)+c[...,3:]*f*np.array([1,.86,.82]); cs.append(sombra(c,dx)); ms.append(70)
ms[-1] = 320; fin(cs,'golpe',ms)
# --- derrota: cae una sola vez y queda en el piso
cs = []; ms = []
for i in range(5):
    k = i/4; cs.append(sombra(deforma(lienzo(P['golpe'],-8*k+(4 if i%2 else -4),flota(0)*(1-k)+12*k),i*.7,1,-20*k,-.10*k)*(1-.12*k))); ms.append(90)
for i in range(7):
    k = i/6; r = 1-(1-k)**2; c = lienzo(P['muerta'],0,-14*(1-r)*cos(k*5)); im, d = capa(); g = np.random.default_rng(5)
    for _ in range(26):
        x = W/2+g.uniform(-1,1)*(90+150*k); y = H-MB-g.uniform(0,1)*(12+60*k); t = g.uniform(6,17)*(1-k*.5); d.ellipse((x-t,y-t,x+t,y+t),fill=(150,140,160,int(120*(1-k))))
    c = encima(deforma(c,0,0,0,.09*(1-r)),prem(im.filter(ImageFilter.GaussianBlur(5)))); cs.append(sombra(c,0,1.12) if quien!='kraken' else c); ms.append(85)
ms[-1] = 4000; fin(cs,'derrota',ms,1)
# --- retrato quieto, sin aire
p = P['retrato']; a = np.maximum(p[...,3:],1e-4)
Image.fromarray((np.dstack([p[...,:3]/a,p[...,3]])*255).clip(0,255).astype(np.uint8)).save(f'{sal}/{quien}.webp', quality=86)
print(quien, W, H)
# --- la mascota: el ojo, chiquito y con otros colores. La sombra la pone app.css
if quien == 'ojo':
    raiz = sal.replace('\\','/').rsplit('/',1)[0]; fs = []
    for i in range(20):
        t = tau*i/20; c = brillo(deforma(lienzo(P['retrato'],0,-6-7*sin(t)),t),.5+.5*sin(t)); a = np.maximum(c[...,3:],1e-4)
        im = Image.fromarray((np.dstack([c[...,:3]/a,c[...,3]])*255).clip(0,255).astype(np.uint8)); h,s,v = im.convert('RGB').convert('HSV').split()
        rgb = Image.merge('HSV',(h.point(lambda x:(x-52)%256),s.point(lambda x:min(255,int(x*1.15))),v.point(lambda x:min(255,int(x*1.12))))).convert('RGB'); rgb.putalpha(im.getchannel('A'))
        fs.append(rgb.crop((46,24,W-46,H-24)).resize((230,round(230*(H-48)/(W-92))),Image.LANCZOS))
    fs[0].save(f'{raiz}/mascotas/ojito.webp',save_all=True,append_images=fs[1:],duration=85,loop=0,quality=80,method=4); fs[0].save(f'{raiz}/mascotas/ojito-quieta.webp',quality=88)
    q = rgb.crop(rgb.getbbox()); q.thumbnail((226,226),Image.LANCZOS); ic = Image.new('RGBA',(256,256)); ic.paste(q,((256-q.width)//2,(256-q.height)//2),q)
    hal = Image.new('RGBA',(256,256),(120,200,255,0)); hal.putalpha(ic.getchannel('A').filter(ImageFilter.GaussianBlur(9)).point(lambda x:int(x*.8))); hal.alpha_composite(ic); hal.save(f'{raiz}/botin/mascota-ojito.webp',quality=90)
