# python armar.py dragon|oso {carpeta del juego}: de tira.png e icono.png a los webp de cada variante de color
import sys,os; from PIL import Image,ImageFilter; import numpy as np
D=os.path.dirname(os.path.abspath(__file__))+'/'; W,H,N=640,520,16
# clave: (tono al que van los rojos, saturación, luz, gamma, color del brillo del ícono, saturación de lo que no es rojo). tono None: como el modelo
COLORES={
 'dragon':{'dragon':(None,1,1,1,(255,60,20),1),'dragon-hielo':(206,.66,1.02,.95,(60,190,255),.45),'dragon-esmeralda':(142,.72,.72,1,(50,255,120),.8),'dragon-sombrio':(268,.5,.58,1.05,(170,70,255),.7)},
 'oso':{'oso-fuego':(None,1,1,1,(255,90,20),1),'oso-pardo':(22,.55,.62,1,(255,170,70),.7),'oso-polar':(212,.13,1.12,.85,(130,215,255),.22)},
}
ANCHO={'dragon':140,'oso':112}; MS={'dragon':65,'oso':115}
def tenir(a,v):
    tono,sat,luz,gam,_,resto=v
    if tono is None: return a
    c=a[...,:3]/255; mx=c.max(-1); mn=c.min(-1); d=mx-mn; k=np.maximum(d,1e-6)
    h=np.where(mx==c[...,0],((c[...,1]-c[...,2])/k)%6,np.where(mx==c[...,1],(c[...,2]-c[...,0])/k+2,(c[...,0]-c[...,1])/k+4))*60; s=d/np.maximum(mx,1e-6)
    lejos=np.abs((h-4+180)%360-180); rojo=np.clip((44-lejos)/26,0,1)*np.clip((s-.25)/.2,0,1)   # la panza, los dientes y las garras quedan
    h2=tono+np.clip((h+180)%360-180,-20,30)*.5; s2=np.clip(s*sat,0,1); v2=np.clip(np.clip(mx,0,1)**gam*luz,0,1)
    f=lambda n:(lambda q:v2-v2*s2*np.clip(np.minimum(q,4-q),0,1))((n+h2/60)%6)
    n=np.stack([f(5),f(3),f(1)],-1)*255; r=a.copy(); gris=a[...,:3].mean(-1,keepdims=True); r[...,:3]=(gris+(a[...,:3]-gris)*resto)*(1-rojo[...,None])+n*rojo[...,None]; return r
def chico(f,t,modo):
    a=np.asarray(f).astype(float); a[...,:3]*=a[...,3:]/255; p=Image.fromarray(a.round().astype('uint8'),'RGBA').resize(t,modo); a=np.asarray(p).astype(float); k=np.maximum(a[...,3:],1)/255; a[...,:3]=np.clip(a[...,:3]/k,0,255); return a
def vivo(a,sat,con,luz): g=a[...,:3].mean(2,keepdims=True); a[...,:3]=np.clip((g+(a[...,:3]-g)*sat-110)*con+luz,0,255); return a
def borde(m): q=np.pad(m,1); return m&~(q[:-2,1:-1]&q[2:,1:-1]&q[1:-1,:-2]&q[1:-1,2:])
def icono(v):
    # Retrato con contraste, foco, contorno oscuro y brillo, para que se lea a 50 px como los demás del botín
    v=(*v[:2],v[2]*(.74 if v[1]<.2 else 1),*v[3:])   # el marco aclara los dibujos: los blancos, más bajos
    a=vivo(tenir(R,v),1.2,1.42,108); w,h=R.shape[1],R.shape[0]; x,y=(256-w)//2,(256-h)//2
    rgb=Image.fromarray(a.astype('uint8'),'RGBA').convert('RGB').filter(ImageFilter.UnsharpMask(1.6,130,2)); al=np.zeros((256,256)); o=np.zeros((256,256,3)); al[y:y+h,x:x+w]=a[...,3]; o[y:y+h,x:x+w]=np.asarray(rgb)
    A=Image.fromarray(al.astype('uint8')); g=np.asarray(A.filter(ImageFilter.MaxFilter(7)).filter(ImageFilter.GaussianBlur(.8))).astype(float)/255
    halo=np.clip(np.asarray(A.filter(ImageFilter.MaxFilter(9)).filter(ImageFilter.GaussianBlur(6))).astype(float)/255*.9,0,1); f=al[...,None]/255
    linea=np.array([18,8,10.]); col=o*f+linea*(1-f); g=g[...,None]; tot=g+halo[...,None]*(1-g); col=(col*g+np.array(v[4],float)*halo[...,None]*(1-g))/np.maximum(tot,1e-6)
    return Image.fromarray(np.dstack([col,tot[...,0]*255]).clip(0,255).astype('uint8'),'RGBA')
modelo,J=sys.argv[1],sys.argv[2]+'/public/images/'
t=Image.open(D+'tira.png').convert('RGBA'); I=Image.open(D+'icono.png').convert('RGBA')
# El retrato: cortado en redondo por abajo y agrandado hasta llenar el ícono
q=np.asarray(I).copy(); y,x=np.mgrid[:I.height,:I.width]/(I.width/2)-1; q[...,3]=(q[...,3]*np.clip((.96-np.hypot(x,y))/.02,0,1)).astype('uint8'); I=Image.fromarray(q,'RGBA'); I=I.crop(I.getbbox()); k=230/max(I.size); R=chico(I,(round(I.width*k),round(I.height*k)),Image.LANCZOS)
F=[t.crop(((i%8)*W,(i//8)*H,(i%8+1)*W,(i//8+1)*H)) for i in range(N)]
bb=[f.getbbox() for f in F]; b=(min(x[0] for x in bb)-4,min(x[1] for x in bb)-4,max(x[2] for x in bb)+4,max(x[3] for x in bb)+4); F=[f.crop(b) for f in F]
A=ANCHO[modelo]; tam=(A,round(F[0].height*A/F[0].width)); S=[chico(f,tam,Image.BOX) for f in F]
ver=Image.new('RGB',(1720,330*len(COLORES[modelo])),(70,62,95))
for n,(clave,v) in enumerate(COLORES[modelo].items()):
    px=[]
    for a in S:
        a=vivo(tenir(a,v),1.35,1.22,112); m=a[...,3]>120; a[borde(m),:3]*=.32; a[...,3]=m*255; px.append(a.astype('uint8'))
    pal=Image.fromarray(np.concatenate([p[p[...,3]>0][:,:3] for p in px])[None],'RGB').quantize(28,dither=0)
    P=[Image.fromarray(np.dstack([np.asarray(Image.fromarray(a[...,:3],'RGB').quantize(palette=pal,dither=0).convert('RGB')),a[...,3]]),'RGBA') for a in px]
    P[0].save(J+f'mascotas/{clave}.webp',save_all=True,append_images=P[1:],duration=MS[modelo],loop=0,lossless=True); P[0].save(J+f'mascotas/{clave}-quieta.webp',lossless=True)
    i=icono(v); i.save(J+f'botin/mascota-{clave}.webp',quality=92); print(clave,P[0].size,os.path.getsize(J+f'mascotas/{clave}.webp'),os.path.getsize(J+f'botin/mascota-{clave}.webp'))
    y=330*n
    for k in range(3): q=P[k*5].resize((A*2,tam[1]*2),0); ver.paste(q,(k*290,y+20),q)
    ver.paste(i,(900,y+30),i)
    for z,s in((1180,64),(1280,84)): q=i.resize((s,s),Image.LANCZOS); ver.paste(q,(z,y+80),q)
ver.save(D+f'ver-{modelo}.png')
