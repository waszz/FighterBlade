# Íconos de la cacería: las pistas (Fluent Emoji, MIT) achicadas y los tres trofeos dibujados acá.
# Los trofeos (garra, colmillo y piel) ya no son estos: los hizo el usuario y los recorta trofeos.py. Carnada, trampa y pistas: preparativos.py. Si se corre este, volver a correr aquellos
import sys, math
from PIL import Image, ImageDraw, ImageFilter, ImageChops
ent, sal = sys.argv[1:3]
for o,n in (('paw_prints','huellas'),('drop_of_blood','sangre'),('hole','cueva'),('nest_with_eggs','nido'),('mouse_trap','trampa'),('fishing_pole','carnada'),('collision','ruido')):
    im=Image.open(f'{ent}/{o}.png').convert('RGBA')
    if n=='huellas': r,g,b,a=im.split(); im=Image.merge('RGBA',[c.point(lambda v,k=k:min(255,int(v*1.3+k))) for c,k in ((r,120),(g,95),(b,50))]+[a])   # eran casi negras
    im=im.crop(im.getbbox()); im.thumbnail((92,92),Image.LANCZOS)
    c=Image.new('RGBA',(96,96)); c.paste(im,((96-im.width)//2,(96-im.height)//2),im); c.save(f'{sal}/{n}.webp',quality=88)
Z=768
def curva(p0,p1,p2,n=60): return [((1-t)**2*p0[0]+2*(1-t)*t*p1[0]+t*t*p2[0],(1-t)**2*p0[1]+2*(1-t)*t*p1[1]+t*t*p2[1]) for t in [i/n for i in range(n+1)]]
def pinta(lienzo, pol, claro, oscuro, borde=(28,18,14), ang=(-60,-50)):
    m=Image.new('L',(Z,Z)); ImageDraw.Draw(m).polygon(pol,fill=255)
    fuera=m.filter(ImageFilter.MaxFilter(25)); lienzo.paste(Image.new('RGBA',(Z,Z),borde+(255,)),(0,0),fuera)
    xs=[p[0] for p in pol]; ys=[p[1] for p in pol]; g=Image.linear_gradient('L').resize((Z,int(max(ys)-min(ys))+1)); gg=Image.new('L',(Z,Z),255); gg.paste(g,(0,int(min(ys))))
    col=Image.composite(Image.new('RGBA',(Z,Z),oscuro+(255,)),Image.new('RGBA',(Z,Z),claro+(255,)),gg); lienzo.paste(col,(0,0),m)
    # luz arriba a la izquierda y sombra del otro lado
    b=m.filter(ImageFilter.GaussianBlur(16)); luz=ImageChops.subtract(m,ImageChops.offset(b,26,22)); som=ImageChops.subtract(m,ImageChops.offset(b,-26,-18))
    lienzo.paste(Image.new('RGBA',(Z,Z),(255,250,235,255)),(0,0),ImageChops.multiply(luz,m).point(lambda v:int(v*.6)))
    lienzo.paste(Image.new('RGBA',(Z,Z),tuple(v//3 for v in oscuro)+(255,)),(0,0),ImageChops.multiply(som,m).point(lambda v:int(v*.5)))
def nuevo(): return Image.new('RGBA',(Z,Z))
def guarda(l,n): l.resize((96,96),Image.LANCZOS).save(f'{sal}/{n}.webp',quality=90)
# garra: tres uñas curvas saliendo de una pata
l=nuevo()
for dx,dy,e in ((-190,20,.86),(190,20,.86),(0,-10,1)):
    f=lambda x,y:(Z/2+dx+(x-60)*e, 250+dy+y*e)
    pinta(l,curva(f(-80,0),f(-90,250),f(150,440))+curva(f(150,440),f(70,230),f(95,0)),(250,225,170),(150,95,45))
for dx,dy,r in ((-190,30,118),(190,30,118),(0,0,135)):
    x,y=Z/2+dx-20,220+dy; pinta(l,[(x+r*math.cos(a/40*math.tau),y+r*.92*math.sin(a/40*math.tau)) for a in range(40)],(110,140,95),(45,65,45))
guarda(l,'garra')
# colmillo
l=nuevo(); pinta(l,curva((250,110),(200,480),(560,690))+curva((560,690),(500,430),(545,110)),(255,248,225),(205,165,105))
pinta(l,curva((215,130),(390,40),(580,130))+curva((590,250),(390,330),(205,250)),(200,70,75),(110,25,40)); guarda(l,'colmillo')
# piel: un cuero atigrado, abierto, con cuello, cola y cuatro patas
l=nuevo(); izq=[(384,70),(330,75),(318,130),(280,165),(175,120),(120,165),(190,235),(262,262),(248,390),(240,480),(150,535),(125,600),(205,622),(290,575),(352,600),(372,705),(384,712)]
suave=[]
pts=izq+[(Z-x,y) for x,y in izq[::-1]]
for i in range(len(pts)):
    p,q,s_=pts[i-1],pts[i],pts[(i+1)%len(pts)]; suave+=curva(((p[0]+q[0])/2,(p[1]+q[1])/2),q,((q[0]+s_[0])/2,(q[1]+s_[1])/2),12)
pinta(l,suave,(238,165,75),(170,90,35)); d=ImageDraw.Draw(l)
for y,a in ((215,66),(300,74),(385,78),(470,82),(545,70)):
    for m in (-1,1): d.polygon([(384+m*134+m*(8 if y>200 else 0),y-22),(384+m*(134-a*.4),y-4),(384+m*(134-a),y+20),(384+m*(134-a*.45),y+18),(384+m*138,y+14)],fill=(70,32,16,255))
for x,y in ((205,172),(560,172),(195,572),(572,572)): d.ellipse((x-14,y-22,x+14,y+22),fill=(70,32,16,255))
d.line((384,150,384,610),fill=(120,60,25,255),width=10)
guarda(l,'piel')
