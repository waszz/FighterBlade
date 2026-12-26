# corta las hojas 4x4 de íconos: cortar.py <carpeta hojas> <salida>
import sys,os; import numpy as np; from PIL import Image,ImageFilter,ImageDraw,ImageOps,ImageEnhance
H={'A':'ciudad inventario pase mercado forja viajar clan ranking casino extra galeria peleas drops calendario torneo caza',
'B':'expedicion misiones torre mazmorra jefe guerra entrenar chat avisos perfil gema-equipo gema-entrenamiento gema-accesorio diamante brujula diana',
'C':'candado tilde nada aviso reloj corona escudo rayo hielo remolino calavera sangre fuego vida manos repetir',
'D':'adn camara mas esgrima explosion brillos buff-exp buff-combo set verde naranja rojo frasco banco par rapida'}
HUECOS=set((sys.argv[3] if len(sys.argv)>3 else '').split(','))
def partes(m):
    m=m.copy(); L=[]
    for y0,x0 in zip(*np.nonzero(m)):
        if not m[y0,x0]: continue
        m[y0,x0]=False; P=[(y0,x0)]
        for y,x in P:
            for v,u in((y+1,x),(y-1,x),(y,x+1),(y,x-1)):
                if 0<=v<m.shape[0] and 0<=u<m.shape[1] and m[v,u]: m[v,u]=False; P.append((v,u))
        L.append(np.array(P))
    return L
n=4; z=512; w=z/n; NS=[k for v in H.values() for k in v.split()]
if len(sys.argv)>4: H={sys.argv[4]:H[sys.argv[4]]}
for h,ks in H.items():
    ks=ks.split(); im=Image.open(f'{sys.argv[1]}/{h}.png').convert('RGB')
    ch=np.asarray(im.resize((z,z),Image.BOX)).max(2)>26; L=[p for p in partes(ch) if len(p)>3]; G=[p for p in L if len(p)>.03*w*w]
    due=[int(min(n-1,p[:,0].mean()//w)*n+min(n-1,p[:,1].mean()//w)) for p in G]; print(h,sorted(due))
    ma=np.full((z,z),-1); ig={id(p) for p in G}
    for p,d in zip(G,due): ma[p[:,0],p[:,1]]=d
    for p in L:
        if id(p) in ig: continue
        c0=p.mean(0); d=min(range(len(G)),key=lambda t:((G[t]-c0)**2).sum(1).min()); ma[p[:,0],p[:,1]]=due[d]
    for i,k in enumerate(ks):
        mi=ma==i; ys,xs=np.nonzero(mi); y0,y1,x0,x1=ys.min()-4,ys.max()+5,xs.min()-4,xs.max()+5; t=max(y1-y0,x1-x0); cy,cx=(y0+y1)//2,(x0+x1)//2; b=(cx-t//2,cy-t//2,cx-t//2+t,cy-t//2+t)
        c=im.crop(tuple(v*4 for v in b)).resize((512,512),Image.LANCZOS); mm=Image.fromarray((mi*255).astype('uint8')).crop(b).resize((512,512),Image.BILINEAR).filter(ImageFilter.MaxFilter(9)); a=np.asarray(c).max(2)*(np.asarray(mm)>90)
        m=Image.fromarray(((a>20)*255).astype('uint8')).filter(ImageFilter.MaxFilter(7)).filter(ImageFilter.MinFilter(7)); p=ImageOps.expand(m,2,0); ImageDraw.floodfill(p,(0,0),128); fuera=np.asarray(p)[2:-2,2:-2]==128
        hu=(np.asarray(m)==0)&~fuera
        if hu.sum()>600: print('  hueco',k,int(hu.sum()))
        if k in HUECOS:
            for q in partes(hu):
                if len(q)>500: fuera[q[:,0],q[:,1]]=True
        al=Image.fromarray(((~fuera)*255).astype('uint8')).filter(ImageFilter.MinFilter(3)).filter(ImageFilter.GaussianBlur(1.1))
        o=ImageEnhance.Brightness(c).enhance(1.12).convert('RGBA'); o.putalpha(al); o=o.crop(al.point(lambda v:255*(v>60)).getbbox()); o.thumbnail((184,184),Image.LANCZOS)
        f=Image.new('RGBA',(192,192)); f.paste(o,((192-o.width)//2,(192-o.height)//2)); q=f.getchannel('A')
        g=Image.new('RGBA',(192,192),(8,7,12,0)); g.putalpha(q.filter(ImageFilter.MaxFilter(5)).filter(ImageFilter.GaussianBlur(.8))); g.alpha_composite(f); g.save(f'{sys.argv[2]}/{k}.png')
if len(sys.argv)>4: sys.exit()
N=NS; W=16; s=Image.new('RGB',(W*90,4*170),(52,60,78))
for i,k in enumerate(N):
    v=Image.open(f'{sys.argv[2]}/{k}.png'); X,Y=i%W*90,i//W*170
    for t,dx,dy in((80,5,4),(32,3,92),(24,38,96),(16,66,100)): r=v.resize((t,t),Image.LANCZOS); s.paste(r,(X+dx,Y+dy),r)
    ImageDraw.Draw(s).text((X+4,Y+135),k[:14],fill='white')
s.save(f'{sys.argv[2]}/../hoja.png')
