# Las reliquias en el muñeco: los collares colgados del cuello, y las demás flotando a su lado (flota): collares.py [clave ...] ; correr con python -I parado en el proyecto.
# La cadena se dibuja acá y el dije sale del ícono, pasado a los píxeles del muñeco (246x228, guardado al doble).
# Quedan en storage/app/public/heroes/muneco/{clave}-reliquia.webp (App\Support\Muneco las pone delante de la armadura y debajo de la cabeza)
# o, si flotan, en {clave}-flota.webp, que se mueve aparte (.muneco-flota en app.css)
import site,sys; sys.path.append(site.getusersitepackages())
import numpy as np
from PIL import Image,ImageDraw,ImageEnhance,ImageFilter
BOTIN='storage/app/public/posts/botin/'; SALE='storage/app/public/heroes/muneco/'
W,H=246,228; CX=122; HOMBRO=106; ABRE=25; BAJA=122; FLOTA=(200,88)  # centro del pecho, dónde sale la cadena, medio ancho y dónde cuelga el dije
# colores de la cadena: luz, medio, sombra
BRONCE=((226,186,122),(150,104,58),(84,52,34)); ORO=((255,226,120),(206,150,44),(112,70,20)); PLATA=((226,232,242),(146,156,174),(74,80,98))
HIERRO=((168,172,184),(100,104,118),(48,50,60)); CUERO=((158,104,66),(104,64,40),(58,34,24)); HIELO=((210,240,255),(124,176,220),(58,92,140)); ROJA=((226,62,58),(166,28,34),(92,14,22))
# recorte: el dije en el ícono de 256, sin su cadena (x0,y0,x1,y1); borrar: rectángulos con restos de cadena. alto: el del dije en píxeles del muñeco.
# come: cuánto se achica el borde, para sacar el resplandor. ancho: es el collar entero, va del cuello para abajo sin otra cadena.
# flota: el color de su resplandor. negro: saca el halo oscuro de alrededor. lugar: el centro, si no va donde las demás. cinta: lisa y ancha
COLLARES={
 'demoniaco':{'recorte':(30,62,226,256),'alto':25,'cadena':BRONCE},
 'arana':{'recorte':(46,84,204,240),'alto':28,'come':1,'cadena':PLATA},
 'celestial':{'recorte':(36,44,216,236),'alto':25,'come':9,'cadena':ORO,'luz':1.0},
 'dragon':{'recorte':(64,64,186,240),'alto':26,'come':5,'cadena':BRONCE},
 'espartano':{'recorte':(50,92,206,244),'alto':22,'come':3,'cadena':ROJA,'cinta':1},
 'espectral':{'recorte':(74,108,186,242),'alto':25,'come':3,'cadena':HIERRO,'luz':1.1},
 'faraon':{'recorte':(90,56,166,242),'alto':29,'come':1,'cadena':ORO},
 'garras':{'recorte':(48,64,206,242),'alto':44,'come':1,'ancho':46},
 'glacial':{'recorte':(50,62,202,242),'borrar':[(0,0,113,106),(141,0,256,106)],'alto':26,'come':3,'cadena':HIELO,'luz':1.1},
 'hierro':{'recorte':(40,42,216,242),'alto':25,'come':3,'cadena':ROJA,'luz':1.25},
 'karateka':{'recorte':(56,50,200,242),'alto':44,'come':3,'ancho':46,'luz':1.7},
 'luna':{'recorte':(76,38,180,242),'alto':28,'come':1,'cadena':PLATA},
 'orco':{'recorte':(20,62,234,242),'alto':43,'come':1,'ancho':50,'luz':1.2},
 'patriota':{'recorte':(80,86,178,242),'alto':26,'come':1,'cadena':ORO,'luz':1.15},
 'sol':{'recorte':(88,84,172,242),'alto':25,'come':3,'cadena':ORO,'luz':1.1},
 'trueno':{'recorte':(66,84,166,242),'borrar':[(0,0,104,104),(122,0,256,104)],'alto':25,'come':3,'cadena':HIERRO},
 'jinete':{'recorte':(36,18,220,240),'alto':27,'come':3,'cadena':HIERRO,'luz':1.0},
 'inquisidor':{'recorte':(30,14,226,242),'alto':28,'cadena':BRONCE,'luz':1.15},
 'samurai':{'recorte':(62,72,152,242),'alto':25,'come':5,'cadena':ROJA},
 'z5':{'icono':'reliquia-5','recorte':(76,62,178,242),'alto':25,'come':3,'cadena':CUERO},
 'z25':{'icono':'reliquia-25','recorte':(12,40,244,236),'alto':44,'come':1,'ancho':52,'luz':1.25},
 'z35':{'icono':'reliquia-35','recorte':(50,14,204,242),'alto':30,'come':1,'cadena':ORO},
 'z60':{'icono':'reliquia-60','recorte':(16,12,238,242),'alto':28,'come':3,'cadena':ORO},
 'z65':{'icono':'reliquia-65','recorte':(22,54,190,242),'borrar':[(0,168,38,256),(0,190,56,256),(0,212,76,256),(150,0,256,82)],'alto':25,'come':3,'cadena':ORO,'luz':1.25},
 'z100':{'icono':'reliquia-100','recorte':(44,74,212,234),'borrar':[(84,0,172,104)],'alto':25,'come':3,'cadena':HIERRO,'luz':1.25},
 'z40':{'icono':'reliquia-40','recorte':(20,10,236,246),'alto':34,'come':3,'flota':(150,60,255),'luz':1.7},
 'z55':{'icono':'reliquia-55','come':1,'flota':(70,190,255),'luz':1.3},
 'z10':{'icono':'reliquia-10','come':1,'flota':(70,210,255),'luz':1.7},
 'z15':{'icono':'reliquia-15','come':3,'flota':(110,255,60)},
 'z20':{'icono':'reliquia-20','come':3,'negro':1,'flota':(80,180,255),'luz':1.2},
 'z30':{'icono':'reliquia-30','come':3,'flota':(255,200,80)},
 'z45':{'icono':'reliquia-45','come':3,'flota':(255,70,70)},
 'z50':{'icono':'reliquia-50','come':3,'flota':(60,200,255),'luz':1.3},
 'z70':{'icono':'reliquia-70','come':1,'flota':(255,40,60),'luz':1.5},
 'z75':{'icono':'reliquia-75','come':3,'flota':(255,110,30),'luz':1.6},
 'z85':{'icono':'reliquia-85','come':1,'flota':(80,255,70),'luz':1.3},
 'z95':{'icono':'reliquia-95','come':1,'flota':(255,190,110)},
 'bruto':{'negro':1,'come':3,'flota':(255,60,40),'luz':1.3},
 'caudillo':{'negro':1,'come':1,'flota':(90,200,255),'luz':1.1},
 'magister':{'negro':1,'recorte':(62,14,184,240),'come':3,'flota':(255,150,30),'luz':1.15},
 'ninja':{'come':3,'recorte':(34,34,184,244),'flota':(255,120,30),'luz':1.6},
 'huesos':{'come':1,'flota':(255,70,110),'luz':1.3},
 'serafin':{'negro':1,'come':1,'flota':(255,225,150),'luz':1.1},
 'dorado':{'recorte':(54,28,202,176),'circulo':1,'come':3,'alto':27,'flota':(255,190,40),'lugar':(191,94),'luz':1.1},
 'elegido':{'come':3,'flota':(255,205,90),'luz':1.15},
 'marcado':{'come':3,'flota':(150,70,255),'luz':1.4},
 'z80':{'icono':'reliquia-80','gira':-35,'alto':23,'come':1,'cadena':PLATA,'luz':1.2},
 'z90':{'icono':'reliquia-90','gira':-15,'alto':23,'come':1,'cadena':ORO,'luz':1.3},
 'guardiana':{'recorte':(10,14,246,240),'alto':42,'come':1,'ancho':46,'luz':1.25},
 'murcielago':{'recorte':(10,74,246,180),'alto':16,'come':1,'ancho':58,'lugar':(CX,150),'luz':1.4},
}
def trozos(s):
    # saca los pedacitos sueltos
    q=s.copy(); L=[]
    for y0,x0 in zip(*np.nonzero(s)):
        if not q[y0,x0]: continue
        q[y0,x0]=False; P=[(y0,x0)]
        for y,x in P:
            for v in(y-1,y,y+1):
                for u in(x-1,x,x+1):
                    if 0<=v<s.shape[0] and 0<=u<s.shape[1] and q[v,u]: q[v,u]=False; P.append((v,u))
        L.append(P)
    m=max(map(len,L)); r=np.zeros_like(s)
    for P in L:
        if len(P)>m*.12:
            for y,x in P: r[y,x]=True
    return r
def sin_negro(im,al):
    # el halo negro pegado al borde: entra desde afuera mientras siga oscuro
    v=np.asarray(im.convert('RGB')).max(2)<78; fuera=np.asarray(al)<128
    for _ in range(60):
        q=fuera.copy(); q[1:]|=fuera[:-1]; q[:-1]|=fuera[1:]; q[:,1:]|=fuera[:,:-1]; q[:,:-1]|=fuera[:,1:]; q=fuera|(q&v)
        if (q==fuera).all(): break
        fuera=q
    return Image.fromarray(((~fuera)*255).astype('uint8'))
def dije(k,c):
    im=Image.open(f"{BOTIN}{c.get('icono',k+'-reliquia')}.webp").convert('RGBA'); al=im.getchannel('A'); d=ImageDraw.Draw(al)
    for r in c.get('borrar',[]): d.rectangle(r,fill=0)
    # sin el resplandor de alrededor
    al=al.point(lambda v:255*(v>235)).filter(ImageFilter.MedianFilter(5 if c.get('come',7)>3 else 3))
    if 'negro' in c: al=sin_negro(im,al).filter(ImageFilter.MedianFilter(3))
    if 'circulo' in c: m=Image.new('L',al.size); ImageDraw.Draw(m).ellipse(c['recorte'],fill=255); al=m
    if c.get('come',7)>1: al=al.filter(ImageFilter.MinFilter(c.get('come',7))) # con 1 Pillow se cuelga
    im.putalpha(al)
    if 'gira' in c: im=im.rotate(c['gira'],Image.BICUBIC)
    im=im.crop(c.get('recorte',(0,0,256,256))); im=im.crop(im.getchannel('A').getbbox())
    alto=c.get('alto') or min(38,round(34*im.height/im.width)) # las que flotan entran en 34x38
    t=(c.get('ancho') or max(1,round(im.width*alto/im.height)),alto)
    a=np.asarray(im).astype(float); a[...,:3]*=a[...,3:]/255
    a=np.stack([np.asarray(Image.fromarray(a[...,i].astype('float32')).resize(t,Image.BOX)) for i in range(4)],2)
    s=trozos(a[...,3]>(120 if c.get('come',7)>1 else 95)); rgb=np.where(s[...,None],a[...,:3]*255/np.maximum(a[...,3:],1),0).clip(0,255).astype('uint8')
    rgb=ImageEnhance.Color(ImageEnhance.Contrast(ImageEnhance.Brightness(Image.fromarray(rgb)).enhance(c.get('luz',1.45))).enhance(1.2)).enhance(1.2).quantize(24,dither=Image.Dither.NONE).convert('RGB')
    o=rgb.convert('RGBA'); o.putalpha(Image.fromarray((s*255).astype('uint8'))); return o
def collar(k):
    c=COLLARES[k]; d=dije(k,c); im=Image.new('RGBA',(W,H)); p=im.load()
    if 'cadena' in c:
        # un eslabón claro y ancho cada tres, de un hombro al otro
        puntos=[]; y1=BAJA+1; luz,medio,sombra=c['cadena']
        for x in np.linspace(-1,1,400):
            q=(round(CX+x*ABRE),round(y1-(y1-HOMBRO)*abs(x)**1.35))
            if not puntos or q!=puntos[-1]: puntos.append(q)
        for i,(x,y) in enumerate(puntos):
            if c.get('cinta'):
                for n,t in enumerate((luz,medio,medio,sombra)): p[x,y-1+n]=t+(255,)
            else: p[x,y]=(luz if i%3 else sombra)+(255,); p[x,y+1]=(medio if i%3 else sombra)+(255,)
    if 'lugar' in c or 'flota' in c: x,y=c.get('lugar',FLOTA); lugar=(x-d.width//2,y-d.height//2)
    else: lugar=(CX-d.width//2,HOMBRO-2 if 'ancho' in c else BAJA)
    im.alpha_composite(d,lugar)
    # el borde negro de un píxel, como el resto del muñeco
    al=np.asarray(im.getchannel('A'))>0; b=al.copy()
    b[1:]|=al[:-1]; b[:-1]|=al[1:]; b[:,1:]|=al[:,:-1]; b[:,:-1]|=al[:,1:]
    f=np.zeros((H,W,4),'uint8'); f[b]=(14,10,14,255); f=Image.fromarray(f); f.alpha_composite(im)
    f=f.resize((W*2,H*2),Image.NEAREST)
    if 'flota' in c:
        # con su resplandor ya pintado: es más liviano que un filtro
        luz=Image.new('RGBA',f.size,c['flota']+(0,)); luz.putalpha(f.getchannel('A').filter(ImageFilter.GaussianBlur(9)).point(lambda v:int(v*.75))); luz.alpha_composite(f); f=luz
    f.save(f"{SALE}{k}-{'flota' if 'flota' in c else 'reliquia'}.webp",lossless=True,method=6); print(k,d.size,end=' ')
if __name__=='__main__':
    for k in sys.argv[1:] or COLLARES: collar(k)
