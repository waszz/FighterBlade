# De un dibujo ya hecho (el Celestial de un personaje) saca otro equipamiento sin IA: cambia los materiales y le pone el casco
# del dibujo de Naruto, cerrado. Uso: python molde.py demoniaco salida.png   (por ahora solo Spider-Man, post 274)
import sys,os,colorsys
import numpy as np
from PIL import Image,ImageDraw,ImageFilter
R=os.path.dirname(os.path.abspath(__file__))+'/dibujos/'; K=4
def rampa(L,c): x=[p for p,_ in c]; return np.stack([np.interp(L,x,[v[i] for _,v in c]) for i in range(3)],-1)
def suave(p,cerrada=True):
    n=len(p); r=[]
    for i in range(n if cerrada else n-1):
        a,b,c,e=[np.array(p[(i+j)%n] if cerrada else p[min(max(i+j,0),n-1)],float) for j in(-1,0,1,2)]
        for t in np.linspace(0,1,12,endpoint=False): r.append(tuple(.5*((2*b)+(-a+c)*t+(2*a-5*b+4*c-e)*t*t+(-a+3*b-3*c+e)*t**3)))
    return r+([] if cerrada else [tuple(p[-1])])
def masc(T,P,b=0):
    m=Image.new('L',(T[0]*K,T[1]*K)); [ImageDraw.Draw(m).polygon([(x*K,y*K) for x,y in p],fill=255) for p in P]
    m=m.reduce(K); return m.filter(ImageFilter.GaussianBlur(b)) if b else m
def color(im,P,c,b=0): im.paste(Image.new('RGBA',im.size,c+(255,)),(0,0),masc(im.size,P,b))
def linea(im,p,w,c,w2=None):      # redonda; de ancho w a w2
    m=Image.new('L',(im.width*K,im.height*K)); d=ImageDraw.Draw(m); n=len(p)-1; w2=w if w2 is None else w2
    for i,(a,b) in enumerate(zip(p,p[1:])):
        for t in np.linspace(0,1,40): u=(i+t)/n; r=(w*(1-u)+w2*u)*K/2; x=(a[0]*(1-t)+b[0]*t)*K; y=(a[1]*(1-t)+b[1]*t)*K; d.ellipse((x-r,y-r,x+r,y+r),fill=255)
    im.paste(Image.new('RGBA',im.size,c+(255,)),(0,0),m.reduce(K))
def grieta(im,p,w=3.4):      # lava que brilla en una rajadura
    A=np.array(im)[...,3]; h=Image.new('RGBA',im.size); linea(h,p,w*3,(255,30,10),w*1.2); h.putalpha(h.getchannel('A').filter(ImageFilter.GaussianBlur(w)).point(lambda v:int(v*.45))); im.alpha_composite(h)
    linea(im,p,w*1.5,(90,4,4),w*.5); linea(im,p,w,(226,26,12),w*.3); linea(im,p[:-1] if len(p)>2 else p,w*.36,(255,170,80),.4); a=np.array(im); a[...,3]=A; im.paste(Image.fromarray(a))
N=(16,6,10)
# donde estan las cosas en el molde
MOLDE=dict(manos=[[(536,150),(670,150),(670,292),(600,286),(580,262),(543,251)],[(757,725),(885,725),(885,860),(757,840)]],
    espalda=[[(420,604),(420,540),(470,470),(560,462),(628,478),(628,596),(560,600)]],
    cabeza=[[(652,384),(664,372),(700,372),(870,430),(870,655),(748,655),(722,614),(706,580),(704,550),(662,520),(655,470)]],
    cuello=[(646,438),(668,456),(700,470),(752,486),(770,540),(744,606),(706,566),(692,556),(664,524),(654,486)])
EQ=dict(demoniaco=dict(
    acero=[(0,(6,4,8)),(90,(14,11,16)),(150,(26,23,29)),(200,(40,36,44)),(235,(70,66,76)),(255,(122,118,130))],
    borde=[(0,(22,8,6)),(80,(70,36,10)),(150,(168,112,24)),(205,(226,176,54)),(255,(255,232,140))],
    gema=[(0,(30,0,4)),(70,(130,4,8)),(130,(226,24,16)),(200,(255,110,60)),(255,(255,220,180))],
    casco=[(527,6),(521,40),(516,80),(521,90),(540,75),(580,73),(615,84),(635,106),(634,90),(627,60),(640,20),(648,22),(664,68),(687,128),(686,165),(664,198),(652,208),(640,198),(630,220),(612,244),(594,262),(577,265),(560,258),(520,222),(524,184),(500,172),(474,145),(456,116),(453,90),(470,48),(500,18)],
    tapa=[(12,9,14),(30,27,34),(62,58,68),(104,100,112),(70,36,10),(190,130,32),(250,206,84)], ojo=[(236,24,12),(255,120,60),(255,236,200)],      # la placa de la cara, de oscuro a claro, y su filo
    dibujo=[(0,(30,2,4)),(90,(120,8,6)),(150,(214,26,12)),(205,(255,84,26)),(255,(255,196,110))],      # el de la espalda, alrededor del rubi
    # la falda: las puntas del costado y el medio con la hebilla
    faldas=[([(372,480),(360,505),(340,526),(330,560),(318,580),(302,588),(284,601),(262,602),(236,624),(200,642),(156,657),(150,650),(170,628),(196,603),(178,600),(174,592),(206,566),(240,535),(270,508),(302,480)],(345,512),(436,664),.52,-4),
        ([(418,474),(434,463),(455,461),(476,474),(482,490),(480,512),(498,512),(512,532),(530,550),(541,569),(524,566),(518,590),(521,620),(516,650),(507,658),(498,680),(478,662),(472,688),(462,702),(441,722),(438,710),(441,692),(438,668),(431,672),(430,694),(421,722),(408,700),(402,684),(404,714),(396,712),(376,690),(364,664),(370,634),(341,646),(320,602),(319,588),(334,558),(342,524),(368,508),(386,508),(412,514),(410,492)],(450,492),(505,657),.66,0)],
    # la hombrera del dibujo de Naruto, y donde va cada una: punto del dibujo, punto del molde, tamaño y giro
    hombrera=[(312,167),(319,188),(326,200),(342,197),(347,184),(353,193),(365,189),(389,164),(395,180),(407,202),(419,220),(421,262),(415,293),(408,294),(376,293),(358,283),(330,276),(300,277),(278,285),(273,275),(285,250),(299,228),(301,196)],
    cuerno=[(527,6),(521,40),(516,80),(526,100),(545,114),(559,128),(561,150),(545,172),(520,178),(492,166),(474,145),(456,116),(453,90),(470,48),(500,18)], cuernos=[((530,155),(602,446),.42,-24),((530,155),(626,628),.52,0)],      # el cuerno grande de cada hombrera
    hombreras=[((350,240),(622,446),.74,-20),((350,240),(647,634),.98,6)],
    grietas=[[(280,704),(268,716),(264,730),(250,742),(246,752)],[(566,392),(558,402),(560,414),(550,424),(548,432)],[(504,352),(511,362),(508,376),(515,388),(514,396)],[(640,690),(649,702),(646,716),(654,728),(655,738)],[(540,276),(533,288),(536,302)],[(704,780),(716,788),(722,800)],[(692,506),(684,520),(688,534)]]),
  glacial=dict(
    acero=[(0,(4,8,20)),(60,(10,32,66)),(110,(20,72,126)),(150,(38,112,172)),(190,(72,160,210)),(225,(126,202,234)),(242,(184,232,247)),(255,(240,252,255))],
    borde=[(0,(4,8,20)),(70,(16,58,104)),(105,(48,100,146)),(135,(116,138,162)),(160,(150,160,174)),(205,(204,212,222)),(255,(255,255,255))],
    mano=[(0,(6,10,22)),(70,(52,82,116)),(130,(126,168,200)),(190,(200,226,240)),(250,(255,255,255))],
    gema=[(0,(0,18,50)),(70,(0,104,170)),(130,(16,190,228)),(200,(130,240,250)),(255,(255,255,255))],
    barras=False, gotita=62,
    dibujo=[(0,(2,16,50)),(90,(6,70,140)),(150,(0,150,214)),(205,(60,216,244)),(255,(220,252,255))],
    tapa=[(34,84,134),(120,186,222),(190,228,244),(246,253,255),(44,58,80),(150,160,174),(236,242,248)], ojo=[(0,176,236),(90,236,255),(255,255,255)], ojo_y=-14,
    cara=[(566,163),(569,148),(580,138.5),(592,139),(608,147),(624,163),(640,180),(642,194),(633,215),(618,238),(602,253),(582,263),(581,236),(591,202),(578,188),(568,176)],
    casco=[(569,9),(585,30),(599,50),(603,67),(609,67),(609,56),(620,50),(630,29),(645,60),(655,74),(650,100),(660,108),(685,86),(687,118),(692,120),(691,135),(667,158),(666,177),(648,194),(636,182),(642,196),(633,216),(618,238),(602,254),(580,264),(530,219),(528,180),(505,169),(482,153),(474,140),(459,117),(486,116),(478,90),(468,65),(500,80),(506,82),(502,60),(502,25),(530,44),(545,60),(550,66),(557,66),(553,50)],
    faldas=[([(300,482),(336,496),(353,493),(330,537),(296,581),(272,592),(253,600),(251,588),(243,588),(238,598),(185,615),(209,572),(215,555),(260,519)],(332,500),(432,664),.54,-3),
        ([(409,494),(444,463),(460,467),(485,500),(472,520),(480,526),(486,520),(510,520),(532,545),(557,598),(558,651),(530,624),(522,619),(513,655),(482,632),(477,641),(436,685),(386,641),(391,606),(376,612),(334,629),(319,602),(319,588),(345,530),(361,500),(390,508),(412,518)],(446,498),(505,657),.66,0)],
    hombrera=[(350,156),(366,171),(384,191),(394,187),(407,190),(409,240),(407,263),(398,270),(385,265),(370,262),(350,263),(330,273),(310,292),(291,287),(290,271),(296,269),(281,250),(300,246),(309,243),(308,215),(300,187),(320,196),(336,203),(345,195),(346,170)],
    hombreras=[((350,232),(624,444),.8,-20),((350,232),(646,628),1.08,4)],
    cristal=[(350,156),(366,171),(384,191),(392,204),(380,236),(366,236),(352,224),(345,196),(346,170)], base=(368,236),
    cristales=[((492,306),.42,-62),((486,322),.34,-80),((478,338),.4,-96),((272,706),.52,-34),((254,720),.44,-44),((238,734),.38,-54)]))
def cierra(c,e):      # la cara, tapada con una placa y con el ojo encendido (en las medidas del dibujo de Naruto)
    P=e.get('cara',[(565,162),(577,157),(592,160),(612,171),(630,182),(643,196),(634,214),(620,234),(602,252),(580,264),(577,240),(577,204),(574,190),(565,180)]); t=e['tapa']; my=e.get('ojo_y',0); O=lambda p:[(x,y+my) for x,y in p]
    linea(c,[(642,196),(634,215),(620,235),(602,253),(580,264)],7,N); color(c,[suave(P)],t[1])
    color(c,[suave([(600,186),(640,194),(630,216),(612,238),(596,250),(604,220)])],t[2],2); color(c,[suave([(620,196),(637,198),(626,216),(610,234),(612,214)])],t[3],1.6); color(c,[suave([(576,200),(590,200),(592,236),(582,262),(576,250)])],t[0],2)
    linea(c,[(641,198),(632,215),(618,234),(600,251),(582,262)],3.4,t[5]); linea(c,[(640,199),(631,215),(617,233),(600,249)],1.6,t[6])
    linea(c,suave([(590,206),(606,212),(610,226),(602,242),(594,252)],False),4.4,t[4]); linea(c,suave([(590,206),(606,212),(610,226),(602,242),(594,252)],False),2.4,t[5])
    color(c,[suave(O([(569,166),(584,166),(604,174),(622,184),(627,191),(610,195),(590,191),(575,181)]))],(4,4,10))
    j=e['ojo']; o=[suave(O([(576,170),(592,174),(610,182),(621,189),(606,190),(589,185)]))]; h=Image.new('RGBA',c.size,j[0]+(0,)); h.putalpha(masc(c.size,[suave(O([(572,166),(594,170),(622,184),(626,194),(604,196),(584,189)]))],5).point(lambda v:int(v*.6))); c.alpha_composite(h)
    color(c,o,j[0]); color(c,[suave(O([(583,175),(596,178),(610,185),(600,187),(588,182)]))],j[1],.8); color(c,[suave(O([(589,178),(598,181),(603,184),(595,184)]))],j[2],.6)
def pega(o,h,ex,ey,dx,dy,z,gr,f=3):      # h, con su punto (ex,ey) en (dx,dy), a z de tamaño y girado
    g=np.radians(gr); co,si=np.cos(g)/z,np.sin(g)/z
    o.alpha_composite(h.transform((o.width*f,o.height*f),Image.AFFINE,(co/f,si/f,ex-co*dx-si*dy,-si/f,co/f,ey+si*dx-co*dy),Image.BICUBIC).reduce(f))
def recorta(n,P): h=n.copy(); h.putalpha(Image.fromarray(np.minimum(np.array(masc(n.size,[P])),np.array(n)[...,3]))); return h
def hace(k):
    e=EQ[k]; b=Image.open(R+'274/celestial.webp').convert('RGBA'); a=np.array(b).astype(float); T=b.size; A=a[...,3].copy(); r,g,bl=a[...,0],a[...,1],a[...,2]
    mx=a[...,:3].max(2); mn=a[...,:3].min(2); L=.35*r+.5*g+.15*bl; s=(mx-mn)/np.maximum(mx,1)
    m=lambda P:np.array(masc(T,P))>127
    gema=(r>g*1.5)&(bl>g*1.15)&(mx>95); F=Image.fromarray((gema*255).astype('uint8')).filter(ImageFilter.MedianFilter(5))
    for t in(ImageFilter.MaxFilter,ImageFilter.MinFilter): F=F.filter(t(13))      # con su brillo, que es casi blanco
    gema=np.array(F)>0
    tono=60*(g-bl)/np.maximum(mx-mn,1)*(r>=bl)      # el dorado, y no las sombras marrones del blanco: mas saturado, o amarillo claro
    oro=np.maximum(np.clip((s-.68)/.1,0,1),np.clip((tono-43)/4,0,1)*np.clip((s-.3)/.08,0,1)*(mx>190))*np.clip((mx-90)/50,0,1); oro=np.array(Image.fromarray((oro*255).astype('uint8')).filter(ImageFilter.MedianFilter(5))).astype(float)/255; oro=np.array(Image.fromarray((oro*255).astype('uint8')).filter(ImageFilter.MedianFilter(3))).astype(float)/255; mano=m(MOLDE['manos'])
    c=rampa(L,e['acero']); d=rampa(L,e['borde']); d=np.where(m(MOLDE['espalda'])[...,None],rampa(L,e.get('dibujo',e['borde'])),d); c=c*(1-oro[...,None])+d*oro[...,None]
    c=np.where(gema[...,None],rampa(np.where(gema,mx*.5+mn*.5,0),e['gema']),c); c=np.where(mano[...,None],rampa(np.clip((L-20)*1.12,0,250),e.get('mano',e['acero'])),c)
    o=Image.fromarray(np.dstack([c,A]).clip(0,255).astype('uint8')); q=np.array(o); q[m(MOLDE['cabeza']),3]=0; o=Image.fromarray(q)
    tn=lambda v:tuple(int(x) for x in rampa(v,e['acero'])); tb=lambda v:tuple(int(x) for x in rampa(v,e['borde']))
    # el cuello, que en el molde lo tapaba el ala
    p=suave(MOLDE['cuello']); linea(o,p+p[:1],5,N); color(o,[p],tn(130)); color(o,[suave([(662,462),(690,474),(722,484),(716,500),(692,496),(668,484)])],tn(206),2.5); color(o,[suave([(668,466),(690,476),(710,482),(692,484),(674,476)])],tn(240),1.6)
    if not e.get('barras',True): color(o,[suave([(676,500),(706,512),(724,540),(716,566),(694,548),(682,524)])],tn(110),3); color(o,[suave([(688,486),(716,492),(730,512),(712,508)])],tn(214),2)
    for q_,w in() if not e.get('barras',True) else (([(700,472),(712,496),(716,524),(712,556)],7),([(684,466),(698,494),(702,520),(698,548)],5)): v_=suave(q_,False); linea(o,v_,w+3.6,N); linea(o,v_,w,tb(115)); linea(o,[(x+w*.2,y-w*.1) for x,y in v_],w*.42,tb(215))
    n=Image.open(R+f'345/{k}.webp').convert('RGBA')
    color(o,[suave([(544,629),(556,628),(562,636),(556,643),(545,641)])],tn(e.get('gotita',90)),1)      # una gotita de gema que habia quedado
    if 'faldas' in e:      # las tres tiras del molde se van y abajo quedan los muslos
        q=np.array(o); q[m([[(418,752),(470,742),(500,737),(609,737),(609,780),(418,780)]]),3]=0; o=Image.fromarray(q)
        color(o,[[(424,672),(440,664),(480,664),(570,662),(600,668),(608,690),(612,737),(500,738),(420,750),(424,710)]],tn(130)); color(o,[suave([(536,676),(580,674),(598,686),(594,700),(560,704),(536,696)])],tn(212),1.6); linea(o,[(422,749),(470,741),(500,737.5),(611,737)],4,N)
        for P_,(x,y),(u,w),z,g in e['faldas']:
            h=np.array(recorta(n,P_)); r_=h[...,:3].astype(int); h[(r_[...,2]>r_[...,1]+40)&(r_[...,0]>70)&(r_[...,0]>r_[...,1])]=(16,6,10,255); h[np.array(masc(n.size,[P_]))<128,3]=0; pega(o,Image.fromarray(h),x,y,u,w,z,g)
    if 'hombrera' in e:      # las hombreras de plumas se borran, y abajo sigue el brazo
        q=np.array(o); q[m([[(584,374),(660,374),(664,440),(640,432),(618,420),(600,406),(590,392)]]),3]=0; o=Image.fromarray(q)
        p=suave([(572,404),(590,396),(612,410),(640,428),(658,446),(654,486),(610,490),(580,478),(566,440)]); linea(o,p[:60],5,N); color(o,[p],tn(150)); color(o,[suave([(576,412),(592,406),(598,430),(590,460),(576,446)])],tn(220),1.6)
        p=suave([(604,600),(690,596),(706,640),(700,676),(692,712),(688,742),(664,752),(634,744),(614,722),(606,690),(592,650)]); color(o,[p],tn(145)); color(o,[suave([(668,672),(690,668),(690,700),(682,734),(674,720),(676,694)])],tn(90),1); color(o,[suave([(616,680),(634,676),(642,706),(640,738),(622,722)])],tn(228),1.6); color(o,[suave([(648,684),(664,688),(668,716),(660,742),(650,726)])],tn(206),1.6); linea(o,suave([(607,668),(606,692),(615,722),(626,738)],False),4,N); linea(o,suave([(696,676),(692,712),(688,740)],False),4,N)
        h=recorta(n,e['hombrera']); [pega(o,h,*x,*y,z,g) for x,y,z,g in e['hombreras']]
        if 'cuerno' in e: h=recorta(n,e['cuerno']); [pega(o,h,*x,*y,z,g) for x,y,z,g in e['cuernos']]
    if 'cristal' in e:      # puntas que asoman por detras
        h=recorta(n,e['cristal']); t=Image.new('RGBA',o.size); [pega(t,h,*e['base'],*y,z,g) for y,z,g in e['cristales']]; t.alpha_composite(o); o=t
    if 'grietas' in e: [grieta(o,g_,3) for g_ in e['grietas']]
    h=recorta(n,e['casco']); cierra(h,e); pega(o,h,600,180,784,549,.8,9)      # el casco, al tamaño de la cabeza y un poco inclinado
    return o
if __name__=='__main__': hace(sys.argv[1]).save(sys.argv[2],**({'quality':95,'alpha_quality':100,'method':6} if sys.argv[2].endswith('webp') else {}))
