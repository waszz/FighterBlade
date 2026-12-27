# La espalda de cada equipamiento (los dibujos muestran el pecho), para los personajes que estan de espaldas. Unidades: px del gif de Naruto; (0,0) entre los hombros y (0,22.7) el cinturon
import numpy as np; from PIL import Image,ImageDraw,ImageFilter
h=lambda s:np.array([[int(c[i:i+2],16) for i in(0,2,4)] for c in s.split()],float)
# de oscuro a claro: placas, bordes y detalle
PAL={k:[h(c) for c in q] for k,q in dict(demoniaco=('0c090b 241d1f 4a4040 8c7e74','3a2206 8c5c14 e0a430 fff0a0','4a0600 c01408 ff3a18 ffc080'),glacial=('123458 3078b4 78c0e8 e8faff','3c4450 8890a0 d0d6de ffffff','0c5c90 20a8e0 90f0ff ffffff'),
 dragon=('04200e 0e5428 2a9048 90e08c','4a280c 94602a d09850 ffe4a8','6c5c34 c4b078 f4e8bc ffffff'),celestial=('6c5230 bca47c f0e6d0 ffffff','6a4404 c08414 ffcc3c fff8c0','5c0430 c0186c ff58a8 ffd0e8'),
 samurai=('3a0404 90100c d82418 ff8c68','4c3206 a87c1c f4cc44 fff8b8','080608 1e1a1e 443c44 887c88'),espectral=('08060c 1c1826 383050 6c6090','40341f 94805c e4d0a4 fffae6','06300e 149028 4cec50 dcffc0'),
 trueno=('14171a 40464c 80888e e0e8ec','2e1a08 74481c b47c3c f0c488','6c4c04 dca010 ffe034 ffffc8'),faraon=('4a2c04 a47010 ecb42c fff0a4','04343e 0a6c78 20b4ba a4fcf4','4c080c b01820 f44440 ffc0b0')).items()}
K=14; W,H=46,40; C0=(23,13)      # lienzo, con el (0,0) en C0
FORMA=[(0,-10.8),(5,-10.6),(10,-9.4),(15.4,-7.6),(18.2,-3.6),(17.8,2),(15.9,8.8),(14,14.6),(12.8,18.6),(11.6,23),(9,25),(0,25.4)]
YUGO=[(0,-10.8),(5,-10.6),(10,-9.4),(15.4,-7.6),(18,-4),(12,-3.6),(6,-2),(0,.8)]
OMO=[(1.2,.4),(6.5,-2.4),(12.4,-4),(18.1,-4.4),(17.8,2),(16.3,7.6),(10.4,9),(5,7.8),(1.2,5.4)]
LAMAS=[[(1.2,5),(5,7.4),(10.4,8.6),(16.4,7.2),(14.7,12.8),(8,14),(1.2,11.4)],[(1.2,10.6),(8,13.4),(14.9,12.2),(13.5,17.7),(7,18.9),(1.2,16.6)],[(1.2,15.8),(7,18.2),(13.2,17),(11.7,23),(9,25),(1.2,25.4)]]      # cada una por debajo de la de arriba
def espalda(k):
    pl,bo,de=PAL[k]; T=(W*K,H*K); I=np.zeros((T[1],T[0],3)); y,x=np.mgrid[0:T[1],0:T[0]]; X=(x+.5)/K-C0[0]; Y=(y+.5)/K-C0[1]
    def masc(p,espejo=True):
        m=Image.new('L',T); d=ImageDraw.Draw(m)
        for s in((1,-1) if espejo else (1,)): d.polygon([((a*s+C0[0])*K,(b+C0[1])*K) for a,b in p],fill=255)
        return m
    def color(r,l): l=np.clip(l,0,.999)*3; i=l.astype(int); t=(l-i)[...,None]; return r[i]*(1-t)+r[np.minimum(i+1,3)]*t
    todo=np.array(masc(FORMA))>0; giro=1-np.clip(np.abs(X+3)/21,0,1)**1.7      # la luz viene de arriba a la izquierda
    def bisel(m,r,l=.46,g=.8,dib=None):      # una placa: contorno, luz arriba, sombra abajo
        a=np.array(m)>0; B=lambda n:np.array(m.filter(ImageFilter.GaussianBlur(n*K))).astype(float)/255; b=B(g); s=(np.roll(b,-int(.5*K),0)-np.roll(b,int(.5*K),0))*.95+(np.roll(b,-int(.4*K),1)-np.roll(b,int(.4*K),1))*.4
        v_=l*(.42+.9*giro**1.4)+s
        if dib is not None: v_=v_+dib
        z=np.array(m.filter(ImageFilter.MinFilter(int(.44*K)|1)))>0; I[a]=(7,5,10); I[z]=color(r,v_)[z]
    def rayas(p,a,r,l=.6): # borde de otro color siguiendo una linea
        m=Image.new('L',T); d=ImageDraw.Draw(m)
        for s in(1,-1):
            q=[((u*s+C0[0])*K,(w+C0[1])*K) for u,w in p]; d.line(q,fill=255,width=int(a*K),joint='curve'); [d.ellipse((u-a*K/2,w-a*K/2,u+a*K/2,w+a*K/2),fill=255) for u,w in q]
        m=Image.fromarray((np.array(m)*(np.array(masc(FORMA))>0)).astype('uint8')); bisel(m,r,l,.3)
    I[todo]=(7,5,10); dib=None; n=np.sin
    if k=='dragon':
        p=2.5; f=np.floor(Y/(p*.7)); u=((X+(f%2)*p/2)%p)/p*2-1; r=Y-f*p*.7; b=(.45+.55*np.sqrt(np.clip(1-u**2,0,1)))*p*.7; dib=np.where(np.abs(r-b)<.17,-.4,np.where((r<b)&(r>b-.6),.14,np.where(r>b,-.12,0)))
    if k=='glacial': a,b=(X*np.sign(X)+Y*.6)%6.2,(np.abs(X)-Y*.9)%8.4; dib=np.where((a<.16)|(b<.16),.3,((np.abs(X)+Y*.6)//6.2+(np.abs(X)-Y*.9)//8.4)%3*.11-.1)
    if k=='demoniaco':
        c=np.abs(np.abs(X)-3-(Y+4)*.55-1.1*n(Y*1.5)-.5*n(Y*3.7)); c2=np.abs(np.abs(X)-13+(Y-3)*.5-.9*n(Y*1.9+1)); c=np.minimum(c,c2)
    if k=='samurai': r=(Y+np.abs(X)*.12)%2.6; dib=np.where(r<.2,-.42,np.where(r<.65,.14,0))
    if k=='faraon': r=(Y+np.abs(X)*.2)%4.4; 
    if k=='espectral':
        bisel(masc(FORMA),pl,.36,1.4)
        for j in range(7): y0=-6.6+j*4.1; w=[13.6,16,15.8,14.6,13.4,12.4,12][j]; rayas([(1.5,y0-.6),(w*.35,y0-1.5),(w*.7,y0-1),(w*.93,y0+1.1)],1.75,bo,.66)
        rayas([(4,-8.6),(8.4,-7),(9.4,-2),(6,1.4)],.7,de,.62)
    else:
        for p in LAMAS[::-1]+[OMO,YUGO]: bisel(masc(p),pl,.5,.9,dib)
        if k!='samurai':
            rayas([(5,7.6),(10.4,8.8),(16.4,7.5)],.95,bo); rayas([(1.7,5.2),(5,7.6)],.95,bo); rayas([(0,.6),(6,-2),(12,-3.6),(17.8,-4.2)],1.15,bo)
            for q in([(1.7,11.4),(8,14),(14.7,12.8)],[(1.7,16.6),(7,18.9),(13.5,17.7)]): rayas(q,.6,bo,.5)
    pr=(np.array(masc(YUGO))>0)
    if k=='demoniaco':
        q=todo&(c<.62)&(I.sum(2)<420); I[q]=color(de,(.9-c*1.05)*(.7+.3*giro))[q]; hal=np.exp(-(c/1.3)**2)*.55*todo; I[...,0]+=hal*150; I[...,1]+=hal*18
    if k=='faraon':
        q=todo&(r<1.9)&(I.max(2)>30); l=I@np.array([.35,.45,.2])/235; I[q]=color(bo,l*1.05)[q]; q=todo&((r<.2)|(np.abs(r-1.9)<.2)); I[q]=(24,14,8); rayas([(1,-1.2),(5,-4.6),(11,-5.4),(16,-4)],1.5,bo,.62); rayas([(1,1.6),(5,-1.4),(10,-2.4),(15,-1.2)],1.2,pl,.7)
    if k=='samurai':
        for y0 in np.arange(-7,24,2.6):
            for x0 in np.arange(2.4,17,3): bisel(masc([(x0-.35,y0-.5-x0*.12),(x0+.35,y0-.5-x0*.12),(x0+.35,y0+.8-x0*.12),(x0-.35,y0+.8-x0*.12)]),de,.45,.2) if x0<16-max(y0,0)*.14 else 0
        rayas([(0,-10.4),(5,-10.2),(10,-9),(15,-7.2)],1,bo)
        rayas([(4,-9.6),(3.2,-3),(0,2)],1.1,bo,.6)
    if k=='celestial':
        for j,(a,b) in enumerate(((14,-7),(13.4,-4),(11.6,-1.4),(9,1),(6.2,2.8))): rayas([(1.2,3.4-j*.2),(a*.55,b+2.4),(a,b)],1.5,pl,.78)
    if k=='trueno': z=[(1.6,-8.6),(-3.6,-.6),(-.4,-.6),(-2.6,6.6),(3.8,-2.6),(.6,-2.6),(3.4,-8.6)]
    if k in('demoniaco','glacial','dragon','celestial','trueno','espectral','faraon'):      # la columna
        r_={'glacial':de,'dragon':de,'faraon':pl}.get(k,bo); a_=1.7 if k in('espectral','dragon') else 1.35
        for y0 in np.arange(2.2 if k!='espectral' else -8.6,24,3): bisel(masc([(-a_,y0),(0,y0-.9),(a_,y0),(a_*.75,y0+1.7),(0,y0+2.5),(-a_*.75,y0+1.7)],False),r_,.62,.4)
    if k=='trueno': bisel(masc(z,False),de,.72,.5)
    if k in('celestial','faraon','glacial'): p=[(0,-5.4),(2.3,-2.6),(0,.6),(-2.3,-2.6)]; bisel(masc([(a*1.45,(b+2.5)*1.35-2.5) for a,b in p],False),bo if k!='faraon' else pl,.62,.5); bisel(masc(p,False),de,.66,.5)
    o=Image.fromarray(np.dstack([I.clip(0,255),todo*255]).astype('uint8')); return o
if __name__=='__main__':
    import sys; r=Image.new('RGB',(W*7*4,H*7*2),(107,63,48))
    for j,k in enumerate(PAL): o=espalda(k).resize((W*7,H*7),Image.LANCZOS); r.paste(o,(j%4*W*7,j//4*H*7),o)
    r.save(sys.argv[1])
