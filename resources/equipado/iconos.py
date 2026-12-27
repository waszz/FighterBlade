# Recorta los 6 iconos de un equipamiento (desde la raiz del juego): python resources/equipado/iconos.py glacial <carpeta con la hoja glacial.png>
# La hoja es de 2048x2048, fondo negro, 3 columnas x 2 filas: casco, armadura, arma / guantes, botas, reliquia. El demoniaco ademas arma las ranuras
import sys, numpy as np; from PIL import Image, ImageFilter, ImageDraw, ImageOps, ImageEnhance
EQ=sys.argv[1]
HALO={'demoniaco':(190,20,20),'glacial':(60,170,255),'dragon':(30,150,60),'celestial':(255,215,120),'samurai':(200,30,30),'espectral':(90,220,60),'trueno':(255,200,30),'faraon':(30,170,170)}[EQ]
im=Image.open(sys.argv[2]+f'/{EQ}.png').convert('RGB'); D='public/images/botin/'
C={'casco':(20,350,640,1000),'armadura':(700,350,1350,1010),'arma':(1345,350,2048,1020),'guantes':(20,1040,690,1640),'botas':(760,1020,1260,1680),'reliquia':(1420,1020,2000,1680)}
if EQ!='demoniaco':   # cada dibujo es la mancha mas grande de su celda; lo que se pase de la celda va con ella
    im=im.resize((2048,2048)); e=np.asarray(im).max(2)>(18 if EQ=='samurai' else 40); m=Image.fromarray((e*255).astype('uint8')).resize((512,512),Image.BOX).point(lambda v:255*(v>60)); m=m.filter(ImageFilter.MaxFilter(5)) if EQ=='samurai' else m; P=[]
    a=np.array(m)>0
    for y0,x0 in np.argwhere(a):
        if not a[y0,x0]: continue
        a[y0,x0]=False; pila=[(int(y0),int(x0))]; q=np.zeros(a.shape,bool); n=0
        while pila:
            y,x=pila.pop(); q[y,x]=True; n+=1
            for v in((y+1,x),(y-1,x),(y,x+1),(y,x-1)):
                if 0<=v[0]<512 and 0<=v[1]<512 and a[v]: a[v]=False; pila.append(v)
        if n>60: ys,xs=np.where(q); P.append((min(2,int(xs.mean()/171)),int(ys.mean()>256),xs.min(),ys.min(),xs.max()+1,ys.max()+1,q))
    for n,k in enumerate(C):
        c=[p for p in P if (p[0],p[1])==(n%3,n//3)]; q=np.any([p[6] for p in c],0); C[k]=[max(0,min(p[2] for p in c)*4-10),max(0,min(p[3] for p in c)*4-10),max(p[4] for p in c)*4+10,max(p[5] for p in c)*4+10]
        C[k].append(np.array(Image.fromarray((q*255).astype('uint8')).filter(ImageFilter.MaxFilter(7)).resize((2048,2048),0))>0)
def cortar(b,k):
    if len(b)>4: i=np.array(im); i[~b[4]]=0; c=Image.fromarray(i).crop(b[:4])
    else: c=im.crop(b)
    a=np.asarray(c).max(2)
    m=Image.fromarray(((a>(12 if EQ=='samurai' else 24))*255).astype('uint8')).filter(ImageFilter.MaxFilter(7)).filter(ImageFilter.MinFilter(7))
    if EQ=='samurai': m=m.filter(ImageFilter.MaxFilter(13)).filter(ImageFilter.MinFilter(13))
    p=ImageOps.expand(m,4,0); ImageDraw.floodfill(p,(0,0),128)
    if k=='reliquia' and EQ!='demoniaco':   # el hueco de la cadena tambien es fondo
        h=np.asarray(ImageOps.expand(c.convert('L').filter(ImageFilter.GaussianBlur(3)),4,0))<16
        h=Image.fromarray(((np.asarray(p)!=128)&h).astype('uint8')*255)
        for q in [ImageFilter.MinFilter(5)]*3+[ImageFilter.MaxFilter(5)]*4: h=h.filter(q)
        p=Image.fromarray(np.where(np.asarray(h)>0,128,np.asarray(p)).astype('uint8'))
    al=Image.fromarray(((np.asarray(p)[4:-4,4:-4]!=128)*255).astype('uint8')).filter(ImageFilter.MinFilter(3)).filter(ImageFilter.MedianFilter(5)).filter(ImageFilter.GaussianBlur(1.2))
    o=ImageEnhance.Brightness(c).enhance(1.12).convert('RGBA'); o.putalpha(al); o=o.crop(al.point(lambda v:255*(v>60)).getbbox()); o.thumbnail((226,226),Image.LANCZOS)
    f=Image.new('RGBA',(256,256)); f.paste(o,((256-o.width)//2,(256-o.height)//2)); return f
def halo(f,col):
    g=Image.new('RGBA',f.size,col+(0,)); g.putalpha(f.getchannel('A').filter(ImageFilter.MaxFilter(7)).filter(ImageFilter.GaussianBlur(7)).point(lambda v:int(v*.75))); g.alpha_composite(f); return g
H=[]
for k,b in C.items():
    f=cortar(b,k); g=halo(f,HALO); g.save(D+f'{EQ}-{k}.webp',quality=90); H.append(g)
    if EQ=='demoniaco' and k in('guantes','botas'):
        t={'guantes':(249,140,60),'botas':(45,200,180)}[k]; l=np.asarray(ImageOps.autocontrast(f.convert('L'))).astype(float)/255; l=.2+.8*l**.7
        r=np.dstack([np.clip(l*v,0,255) for v in t]+[np.asarray(f.getchannel('A'))*.62]).astype('uint8'); r=Image.fromarray(r); r.save(D+f'ranura-{k}.webp',quality=90); H.append(r)
o=Image.new('RGB',(150*len(H),150),(20,24,34))
for i,h in enumerate(H): h=h.resize((150,150)); o.paste(h,(i*150,0),h)
o.save(sys.argv[2]+f'/vista-{EQ}.png')
