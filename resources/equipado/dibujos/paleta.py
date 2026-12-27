import sys,json; sys.path.insert(0,'resources/equipado'); from vestir import *
S=sys.argv[1]; gif={p['id']:p['gif'] for p in json.load(open(S+'/pjs/lista.json',encoding='utf8'))}
# oscuro, medio, claro, brillo: color principal, segundo y detalle
h=lambda s:[tuple(int(c[i:i+2],16) for i in(0,2,4)) for c in s.split()]
PAL=dict(demoniaco=('1a1012 4a2226 8c2a2a e06a4a','140f12 2e282c 57505a 948c98','3a1400 a83c08 f08a20 ffe08a'),
 glacial=('10304c 2f78ac 7cc4ea e8fbff','1c3656 4a6e9c a4c0dc ffffff','0c4a66 18a0cc 7cecff ffffff'),
 dragon=('08261a 14603a 2ea45c 9cf0a0','2c1c0a 7a5418 cc9a30 ffe690','06180f 123c26 28704a 6cc48c'),
 celestial=('6a5430 c4a868 f2e2b4 fffdf0','5a4010 b88420 f0c040 fff4b0','243c68 4c80c8 9cd0ff ffffff'),
 samurai=('2a0608 7c1214 c82a22 ff8a60','14100f 332a28 5c4e48 a08c78','4a2c08 a8741c ecb83c fff0a0'),
 espectral=('100c1a 2c2240 584880 a48cd8','3a3020 8c7858 d8c49c fff6dc','06300e 148a28 46e04c d0ffb0'),
 trueno=('16181e 484c58 8c929e e4eaf4','2c1a0c 6c4420 a87440 dcb47c','5a4004 c89810 ffd830 ffffb0'),
 faraon=('4a2c04 a87410 eab42c fff0a0','06283c 0c6484 1ca8b8 90f4ec','1c1430 3c2c6c 6854ac b4a0f0'))
def rampa(l,p): p=np.array(h(p),float); q=np.clip(l,0,1)*3; i=np.minimum(q.astype(int),2); t=(q-i)[:,None]; return p[i]*(1-t)+p[i+1]*t
def tine(A,Z,k,sin=()):
    o=A.astype(float).copy()
    for z in(1,2,3):
        m=(Z==z)&(A[...,3]>128)
        c=A[m][:,:3].astype(float); l=c@[.35,.45,.2]; f=l>38
        if f.sum()<20: continue
        u=np.dstack([c[:,0]-c[:,1],c[:,1]-c[:,2]])[0]/(l[:,None]+30)*100; g=np.column_stack([u,l*.35])
        cen=[np.median(g[f],0)]
        for _ in range(2): d=np.min([np.hypot(*(g-q).T) for q in cen],0)*f; cen.append(g[np.argsort(d)[int(len(d)*.97)]])
        cen=np.array(cen)
        for _ in range(12):
            a=np.argmin([np.hypot(*(g-q).T) for q in cen],0); cen=np.array([g[(a==j)&f].mean(0) if ((a==j)&f).any() else cen[j] for j in range(3)])
        orden=np.argsort([-((a==j)&f).sum() for j in range(3)]); r=np.zeros_like(c)
        for n,j in enumerate(orden):
            q=a==j
            if not q.any(): continue
            lo,hi=np.percentile(l[q&f],[4,97]) if (q&f).any() else (40,200); lo=min(lo,hi-45); r[q]=rampa(.18+.74*(l[q]-lo)/(hi-lo),PAL[k][n])
        r[~f]=c[~f]*.6; o[m,:3]=r
    return np.clip(o,0,255).astype('uint8')
def muestra(i,k,E=3,M=(34,30)):
    d=P[i]; g=cuadros(R+'storage/app/public/'+gif[i])[0][0]; e=escala(d); G=np.array(g); Z=zonas(d,e,g.size)
    if i==345:
        sys.path.insert(0,'resources/equipado'); import dibujos as D
        Z[(Z==1)|(Z==2)]=3
        for n,nm in((1,'piernas'),(2,'mangas')):
            m=Image.new('L',g.size); [ImageDraw.Draw(m).polygon([tuple(p) for p in q],fill=1) for q in D.CUERPO[345][nm]]; Z[(np.array(m)>0)&(Z!=0)]=n
    from dibujos import grande
    if k: G=tine(G,Z,k); G[...,3][np.array(pelo(d,g.size,k=1))>0]=0
    tam=((g.width+2*M[0])*E,(g.height+M[1]+8)*E); o=Image.new('RGBA',tam); o.paste(Image.fromarray(grande(G)),(M[0]*E,M[1]*E))
    if k:
        T=poses(d,e,anchos(g,d,e),PLA)
        for n in('falda','casco'):
            im,x,y=PP[k][n]; t=np.vstack([T[n],[0,0,1]]); f=np.array([[E,0,M[0]*E],[0,E,M[1]*E],[0,0,1]])@t@np.array([[1/K,0,x],[0,1/K,y],[0,0,1]]); q=np.linalg.inv(f); o.alpha_composite(im.transform(tam,Image.AFFINE,tuple(q[:2].ravel()),Image.BICUBIC))
    return o
ids=[int(x) for x in sys.argv[2].split(',')]; sets=sys.argv[3].split(',') ; PP={k:partes(k) for k in sets}; PLA=placas()
F=[[muestra(i,k) for k in [None]+sets] for i in ids]; w=max(a.width for f in F for a in f); hs=[max(a.height for a in f) for f in F]; r=Image.new('RGBA',(w*len(F[0]),sum(hs)),(107,63,48,255))
if len(F)==1: F=[F[0][:5],F[0][5:]]; hs*=2; r=Image.new('RGBA',(w*5,sum(hs)),(107,63,48,255))
y=0
for f,hh in zip(F,hs): [r.alpha_composite(a,(j*w+(w-a.width)//2,y+hh-a.height)) for j,a in enumerate(f)]; y+=hh
r.convert('RGB').save(sys.argv[4]); print(r.size)
