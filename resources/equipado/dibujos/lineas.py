import sys,json; sys.path.insert(0,'resources/equipado'); from vestir import *; import dibujos as D
S=sys.argv[1]; gif={p['id']:p['gif'] for p in json.load(open(S+'/pjs/lista.json',encoding='utf8'))}; E=3
h=lambda s:[tuple(int(c[i:i+2],16) for i in(0,2,4)) for c in s.split()]
# color principal, segundo (bordes) y detalle; cada uno de oscuro a claro
PAL=dict(demoniaco=('0c090b 2a2024 54444a 9a868a','2e0c08 8c2418 d8482c ffb080','3c1400 b04408 ff9820 fff0a0'),
 glacial=('14365a 3a84ba 8ccdf0 f0fcff','28486c 7c9cc4 d4e6f6 ffffff','0c4a78 1c9cd8 6ce0ff ffffff'),
 dragon=('06200f 125428 26903e 80dc80','3a2008 8c5818 d8a038 ffeca0','04140a 0c3418 1c6c30 4cb058'),
 celestial=('6c5c44 bcaa88 f0e6cc ffffff','5c3c08 b88018 f4c43c fff6b8','4c0c20 a81c40 ec4870 ffc0cc'),
 samurai=('2c0406 80100e cc2018 ff7c54','3c2406 a4701a f0bc3c fff4b0','0e0a0a 2a2020 4c3c3a 8c7470'),
 espectral=('0a080e 221c30 40365a 7c6ca0','3c3022 94805c e0cca0 fffae4','06300e 148a28 46e04c d4ffb4'),
 trueno=('14161a 40444c 7e848e dce2ea','2a180a 6c4420 ac7840 e4bc84','5c4204 cc9810 ffdc30 ffffc0'),
 faraon=('4c2c04 ac7410 f0b830 fff2a8','05303c 0a6878 1cb0b8 9cf8f0','4c0c0c a81c1c ec4434 ffb09c'))
RAM={k:np.array([h(c) for c in v_],float) for k,v_ in PAL.items()}
def claro(A,m):     # lo claro de cada pixel contra los de su mismo color: quedan las formas del dibujo y no los colores de la ropa
    c=A[m][:,:3].astype(float); l=c@[.35,.45,.2]; f=l>40; r=np.full(len(c),.03)
    if f.sum()<30: return r,f
    u=np.dstack([c[:,0]-c[:,1],c[:,1]-c[:,2]])[0]/(l[:,None]+30)*100; g=np.column_stack([u,l*.3]); cen=[np.median(g[f],0)]
    for _ in range(3): d=np.min([np.hypot(*(g-q).T) for q in cen],0)*f; cen.append(g[np.argsort(d)[int(len(d)*.97)]])
    for _ in range(12): a=np.argmin([np.hypot(*(g-q).T) for q in cen],0); cen=[g[(a==j)&f].mean(0) if ((a==j)&f).any() else cen[j] for j in range(4)]
    for j in range(4):
        q=(a==j)&f
        if q.any(): lo,hi=np.percentile(l[q],[5,96]); mid=(lo+hi)/2; r[q]=.6+.34*np.clip((l[q]-mid)/max((hi-lo)/2,28),-1.3,1.2)
    return r,f
def dientes(x,p): return np.abs(x/p-np.floor(x/p+.5))*2      # 0 a 1 a 0
def motivo(k,z,a,L,t,w,e):  # z: muslo, cana, pie, brazo, guante, pecho. a: a lo largo (px), L: largo, t: a lo ancho (-1 a 1), w: medio ancho (px) -> (que color, cuanto mas claro)
    i=np.zeros(a.shape,int); l=np.zeros(a.shape); x=t*w; cur=a+(1-np.clip(np.abs(t),0,1)**2)*2.2*e     # las bandas se curvan, como en algo redondo
    def raya(d,g=.55): q=np.abs(d)<g; l[q]=-.62; b=(d>=g)&(d<g+.75); l[b&~q]=np.maximum(l[b&~q],.2)      # linea oscura con su luz al lado
    def banda(d0,g,c=1): q=(d0>0)&(d0<g); i[q]=c; l[q]=np.where(d0[q]<g*.45,.16,-.06); raya(d0,.45); raya(d0-g,.45)
    if z=='pecho':
        for s0 in(0,): pass
        pec=.36*L+1.6*e*np.cos(np.clip(np.abs(t),0,1)*np.pi*1.1); raya_pec=a-pec
        if k=='espectral':
            q=(a>.16*L)&(a<.95*L); f=(a-.16*L)+np.abs(t)**1.5*3.2*e; p=4.6*e; r=f%p; hue=q&(r<p*.56)&(np.abs(t)<.93); i[hue]=1; l[hue]=np.where(r[hue]<p*.26,.16,-.12); l[q&~hue]=-.42; b=q&((np.abs(r-p*.56)<.5)|(r<.5)); l[b]=-.7
            c=np.abs(x)<1.7*e; c&=q; i[c]=1; l[c]=np.where((a[c]%(3.2*e))<.8,-.7,.05); l[q&(np.abs(np.abs(x)-1.7*e)<.45)]=-.7; return i,l
        if k=='dragon': escamas(i,l,x,a,e)
        elif k=='samurai':
            r=(cur%(3.9*e)); l[r<.6]=-.62; l[(r>=.6)&(r<1.4)]=.2; q=(r>1.6)&(dientes(x,4.4*e)>.72); i[q]=1
        elif k=='faraon':
            r=cur%(6*e); i[r<2.2*e]=1; l[(r<.5)|(np.abs(r-2.2*e)<.5)]=-.6; q=(r>=2.4*e)&(dientes(x,3.4*e)<.16); l[q]=-.5
        else:
            raya(raya_pec); raya(x,.45)
            for n in(.58,.78): q=np.abs(t)<.72; d=np.where(q,cur-n*L-2*e,9); raya(d)
            d=np.where(a>.42*L,np.abs(t)-.72,9)*w; raya(d,.45)
            if k=='demoniaco': q=(np.abs(np.abs(x)-(a-.05*L)*.55)<.9*e)&(a<.36*L); i[q]=2; l[q]=.2
            if k=='trueno': rayo(i,l,x,a-.52*L,e*1.25)
            if k=='glacial': facetas(i,l,x,a,e)
            if k=='celestial': q=(x/(3.1*e))**2+((a-.2*L-1*e)/(3.1*e))**2; i[q<1.9]=1; i[q<.8]=2; l[np.abs(q-1.9)<.3]=-.6; l[np.abs(q-.8)<.2]=-.6
        banda(cur-.02*L,2.3*e); return i,l
    if z=='pie':
        r=a%(3.4*e); l[r<.6]=-.6; l[(r>=.6)&(r<1.3)]=.16; i[(r>1.9*e)]=1 if k in('espectral','faraon') else 0; q=a>L-2.6*e; i[q]=1; return i,l
    if k=='dragon': escamas(i,l,x,a,e)
    elif k=='samurai': r=cur%(3.6*e); l[r<.55]=-.6; l[(r>=.55)&(r<1.3)]=.2
    elif k=='faraon': r=cur%(5.2*e); i[r<1.9*e]=1; l[(r<.5)|(np.abs(r-1.9*e)<.5)]=-.6
    elif k=='glacial': facetas(i,l,x,a,e)
    elif k=='espectral':
        n=.36 if z in('muslo','brazo') else .0; g=.17 if n else .3
        for c in((-n,n) if n else (0,)): d=np.abs(t-c); q=(d<g)&(a>.1*L)&(a<.93*L); i[q]=1; l[q]=np.where((t-c)[q]<0,.16,-.12); l[(np.abs(d-g)*w<.5)&(a>.08*L)&(a<.95*L)]=-.65
        if z in('cana','guante'): q=(np.abs(x-(dientes(a,4.5*e)-.5)*2.2*e)<.6*e)&(a>.25*L)&(a<.8*L); i[q]=2; l[q]=.2
    else:
        for n in((.3,.62) if z in('muslo','brazo') else (.5,)): raya(cur-n*L)
        if z in('cana','guante'): raya(np.where(cur<.5*L,x,9),.45)
        if k=='demoniaco': q=(np.abs(x-(dientes(a,7*e)-.5)*4*e)<.5*e); i[q]=2; l[q]=.15
        if k=='trueno' and z in('cana','guante'): rayo(i,l,x,a-.5*L,e*.9)
    if z in('cana','guante'): banda(cur-.1*L,2.3*e); banda(cur-.86*L-1*e,2*e)
    if z=='brazo': banda(cur-.72*L,1.9*e)
    if z=='muslo': banda(cur-.74*L,2*e)
    return i,l
def escamas(i,l,x,a,e):
    p=3.7*e; f=np.floor(a/(p*.72)); u=((x+(f%2)*p/2)%p)/p*2-1; r=a-f*p*.72; b=(.5+.5*np.sqrt(np.clip(1-u**2,0,1)))*p*.72; l[np.abs(r-b)<.5]=-.55; l[(r<b-.5)&(r>b-1.4)]=.2; l[r>b+.4]=-.2
def facetas(i,l,x,a,e):
    p=6.5*e; u=(x+a*.55)%p; w_=(x-a*.8)%(p*1.35); l[np.abs(u-w_*.0)<.5]=-.38; l[w_<.5]=-.38; q=(u>.5)&(u<1.5); l[q]=.3; s=((x+a*.55)//p+(x-a*.8)//(p*1.35))%3; l+=np.where(s==0,.14,np.where(s==1,-.1,0))
def rayo(i,l,x,a,e):
    c=np.where(a<0,-a*.45-1.1*e*(a>-99),0); d=np.where(a<0,x-(-a*.5-1.4*e),x-(-a*.5+1.4*e)); q=(np.abs(d)<1.25*e*(1-np.abs(a)/(7*e)*.6))&(np.abs(a)<6*e); b=np.array(Image.fromarray((q*255).astype('uint8')).filter(ImageFilter.MaxFilter(3)))>0 if q.ndim==2 else q; l[b&~q]=-.65; i[q]=2; l[q]=.22
def viste(G,Z,d,e,k,anc):
    A=D.grande(G); H,W=A.shape[:2]; Y,X=np.mgrid[0:H,0:W]; X=(X+.5)/E-.5; Y=(Y+.5)/E-.5; q=np.dstack([X,Y]); z3=np.kron(Z,np.ones((E,E),int)); o=A.copy(); R_=RAM[k]
    def campo(a,b,lad):
        a,b=v(a),v(b); L=largo(b-a); u=(b-a)/L; al=(q-a)@u; la=(q-a)@np.array([-u[1],u[0]]); lo,hi=lad if lad is not None else (-6*e,6*e); return al,L,(la-(lo+hi)/2)/((hi-lo)/2),(hi-lo)/2,np.hypot(np.maximum(np.maximum(-al,al-L),0),np.maximum(np.maximum(lo-la,la-hi),0)+np.abs(la-(lo+hi)/2)*.15)
    B={1:[],2:[],3:[]}
    for s in 'LR':
        B[1]+=[('muslo',campo(d['b'+s],d['l'+s][0],anc['musloL' if s=='L' else 'musloR'])),('cana',campo(*d['l'+s][:2],anc['cana'+s])),('pie',campo(*d['l'+s][1:],None))]
        B[2]+=[('brazo',campo(d['s'+s],d['a'+s][0],anc['brazo'+s])),('guante',campo(*d['a'+s],anc['guante'+s]))]
    c,b=medio(d); B[3]=[('pecho',campo(c,b,anc['pecho']))]
    for z,F in B.items():
        m=(z3==z)&(A[...,3]>0)
        if m.sum()<60: continue
        cual=np.argmin([f[1][4] for f in F],0); I=np.zeros((H,W),int); LL=np.zeros((H,W))
        for n,(nom,(al,L,t,w,_)) in enumerate(F):
            i,l=motivo(k,nom,al,L,t,w,e); s=cual==n; I[s]=i[s]; LL[s]=l[s]
            if nom=='cana':     # rodillera
                r=np.hypot(al/(4.1*e),t*w/(4.3*e)); s=(r<1.15)&m; I[s]=1; LL[s]=np.where(r[s]<.5,.24,0); LL[s&(r>.95)]=-.65; cual[s]=99
        for n,(nom,_) in enumerate(F): pass
        r,f=claro(A,m); val=np.clip(r+LL[m]*np.where(f,1,0),0.02,1)*3; j=np.minimum(val.astype(int),2); p=R_[I[m]]; g=np.arange(len(j)); t=(val-j)[:,None]; col=p[g,j]*(1-t)+p[g,j+1]*t; col[~f]=A[m][~f][:,:3]*.5; o[m,:3]=np.clip(col,0,255)
    return o
def zonas2(i,d,e,size):
    Z=zonas(d,e,size)
    if i in D.CUERPO:
        Z[(Z==1)|(Z==2)]=3
        for n,nm in((1,'piernas'),(2,'mangas')): m=Image.new('L',size); [ImageDraw.Draw(m).polygon([tuple(p) for p in q],fill=1) for q in D.CUERPO[i][nm]]; Z[(np.array(m)>0)&(Z!=0)]=n
    return Z
def muestra(i,k,M=(24,30)):
    d=P[i]; g=cuadros(R+'storage/app/public/'+gif[i])[0][0]; e=escala(d); G=np.array(g); anc=anchos(g,d,e)
    tam=((g.width+2*M[0])*E,(g.height+M[1]+8)*E); o=Image.new('RGBA',tam)
    if k: G[...,3][np.array(pelo(d,g.size,k=1))>0]=0
    o.paste(Image.fromarray(viste(G,zonas2(i,d,e,g.size),d,e,k,anc) if k else D.grande(G)),(M[0]*E,M[1]*E))
    if k:
        T=poses(d,e,anc,PLA)
        for n in('falda','casco'):
            im,x,y=PP[k][n]; f=np.array([[E,0,M[0]*E],[0,E,M[1]*E],[0,0,1]])@np.vstack([T[n],[0,0,1]])@np.array([[1/K,0,x],[0,1/K,y],[0,0,1]]); q=np.linalg.inv(f); o.alpha_composite(im.transform(tam,Image.AFFINE,tuple(q[:2].ravel()),Image.BICUBIC))
    return o
if __name__=='__main__':
    ids=[int(x) for x in sys.argv[2].split(',')]; sets=sys.argv[3].split(','); PP={k:partes(k) for k in sets}; PLA=placas()
    F=[[muestra(i,k) for k in [None]+sets] for i in ids]
    if len(F)==1: F=[F[0][:3],F[0][3:6],F[0][6:]]
    w=max(a.width for f in F for a in f); hs=[max(a.height for a in f) for f in F]; r=Image.new('RGBA',(w*len(F[0]),sum(hs)),(107,63,48,255)); y=0
    for f,hh in zip(F,hs): [r.alpha_composite(a,(j*w+(w-a.width)//2,y+hh-a.height)) for j,a in enumerate(f)]; y+=hh
    r.convert('RGB').save(sys.argv[4]); print(r.size)
