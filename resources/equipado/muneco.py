# La armadura entera (los dibujos de Naruto) doblada como un muneco en la postura de otro personaje
import sys,json; sys.path.insert(0,'resources/equipado'); from vestir import *
from espalda import espalda,K as KE,C0,W as WE,H as HE
S=sys.argv[1]; C=R+'public/images/equipado/pj/1791667978_gif/'; Z=3; M=12; O=4      # O: resolucion de salida
F=dict(c=(61,37),sL=(36,40),sR=(69,44),b=(47,64),bL=(39,68),bR=(56,69),aL=((25,48),(22,66)),aR=((71,57),(86,68)),lL=((34,93),(16,109),(20,124)),lR=((80,88),(84,106),(98,119)),cab=(64,30))
CARA=dict(demoniaco=[(65.5,31),(71.5,33),(71.3,39.4),(67,40),(65.6,37)],glacial=[(64.5,26),(71.6,30),(71.4,36),(69,39.6),(66.4,39),(66.8,34),(64.6,30)],dragon=[(62.8,28),(72,30),(71.6,36),(69.6,38.6),(66,36),(63,31.6)],celestial=[(65,28.4),(71.6,31),(71.3,38.6),(68.4,39),(68.6,34.4),(65,31)],samurai=[(63.4,28.6),(71.8,30),(71.4,37),(66.6,38),(64,34.6)],trueno=[(66,27.6),(73,30),(71,37.6),(69,38),(69.6,33.6),(66,31)],faraon=[(58,26),(61.4,26),(63,27.4),(73.2,28),(71.6,31),(71.2,35),(69.4,37.6),(66,38.4),(62,40),(57.4,39.8)],espectral=[(64.6,29),(71,29),(71,37.6),(65.4,38)])
HOM=dict(demoniaco=([(29,44),(28.6,41),(32,30),(36,32),(42.5,29.6),(46.6,36),(46.4,44.4),(40,44)],[(66,47),(68.6,40.6),(71,41),(75.4,42),(74.4,53.6),(66,51)]),
 glacial=([(29.6,43.6),(29.6,38),(32,31),(38,28),(45.4,32),(45.4,39.4),(40,41.4),(33,43.8)],[(66,49),(66,42),(70,39),(75,44),(73.4,51.6)]),dragon=([(28.6,42),(28.6,36),(31,32.4),(36,32),(44.6,33),(49,39.4),(43,40.6),(36,41.6)],[(65.6,51),(65.6,41.5),(69,42),(74.4,43.4),(76,50.4),(70,51)]),
 celestial=([(26,37),(31,33),(40,30.6),(46.8,34),(46.8,41),(44.6,46),(39,46),(30,42)],[(65.6,48),(67.4,39.6),(71,40.6),(75.6,43),(75,53),(68,53)]),samurai=([(28.4,45),(30,37),(34,32.4),(41,31.8),(44.6,35),(39.6,44.4)],[(65.6,43),(68,39.6),(75,49.6),(74,53),(70,52.6)]),
 trueno=([(26,37),(31,33),(36,32.6),(44,31),(47,38),(46.4,44.6),(39,45.8),(31,42)],[(66,47),(67.4,39),(71.4,41),(76,45),(74.6,53),(67.6,52.6)]),faraon=([(29,32),(40,31.6),(46.8,35.6),(45,41),(38,43.8),(31,41.6)],[(65.4,44),(67,40.6),(76.6,42),(74.6,51.6),(67,49.6)]),
 espectral=([(29,41),(29,36),(33,31),(42,31),(42,38),(36,42)],[(67,47),(67,39),(73,39),(73.6,47)]))
TELA3={k:d['tela'] for (_,k),d in __import__('dibujos').D.items() if 'tela' in d}; TELA3['espectral']=((20,17,26),(47,41,60),(98,88,118))
def capsula(a,b,r0,r1,k):      # brazo o muslo liso, con la luz por el medio
    a,b=v(a),v(b); u=((XX-a[0])*(b-a)[0]+(YY-a[1])*(b-a)[1])/((b-a)@(b-a)); w=np.clip(u,0,1); t=((XX-a[0])*-(b-a)[1]+(YY-a[1])*(b-a)[0])/largo(b-a); dd=np.hypot(XX-a[0]-w*(b-a)[0],YY-a[1]-w*(b-a)[1]); r=r0+(r1-r0)*w; o_,m_,l_=(np.array(x,float) for x in TELA3[k])
    q=np.clip(np.abs(t/r+.2),0,1.2)[...,None]; col=np.where(q<.3,l_+(m_-l_)*q/.3,m_+(o_-m_)*(q-.3)/.8); return np.dstack([col.clip(0,255),np.where(dd<r,255,0)]).astype('uint8')
def pol(g): m=Image.new('L',(387,456)); ImageDraw.Draw(m).polygon([((x+M)*Z,(y+M)*Z) for x,y in g],fill=1); return np.array(m)>0
OJO=dict(demoniaco=(255,60,20),glacial=(150,240,255),dragon=(255,190,40),celestial=(255,235,150),samurai=(255,80,40),trueno=(255,235,60),faraon=(90,255,230),espectral=(90,255,80))
def lee(k,n): return np.array(Image.open(f'{C}{k}/{n}.webp').convert('RGBA').crop((0,0,387,456)))
YY,XX=np.mgrid[0:456,0:387]; XX=(XX+.5)/Z-M; YY=(YY+.5)/Z-M
def dist(a,b): a,b=v(a),v(b); u=np.clip(((XX-a[0])*(b-a)[0]+(YY-a[1])*(b-a)[1])/((b-a)@(b-a)),0,1); return np.hypot(XX-a[0]-u*(b-a)[0],YY-a[1]-u*(b-a)[1])
def partes_(k):
    o={}; g=lee(k,'guantes-sola'); b=lee(k,'botas-sola'); a=lee(k,'armadura'); h=lee(k,'casco')
    for q in 'LR':
        lado=XX<48 if q=='L' else XX>=48; s,(e_,m)=F['s'+q],F['a'+q]; d1,d2=dist(s,e_),dist(e_,m); r=5
        for n,c in(('brazo',(d1<d2)|(np.hypot(XX-e_[0],YY-e_[1])<r)),('ante',(d2<=d1)|(np.hypot(XX-e_[0],YY-e_[1])<r))): 
            x=g.copy(); x[~(c&lado)]=0
            if n=='brazo': x=capsula(s,e_,5.6,4.6,k)
            o[n+q]=x
        otro='R' if q=='L' else 'L'; h_,(r_,t,p)=F['b'+q],F['l'+q]; D={n:dist(*z) for n,z in(('muslo',(h_,r_)),('cana',(r_,t)),('pie',(t,p)))}; mi=np.minimum.reduce(list(D.values())); h2,(r2,t2,p2)=F['b'+otro],F['l'+otro]; ot=np.minimum.reduce([dist(h2,r2),dist(r2,t2),dist(t2,p2)])
        for n,j,ra in(('muslo',(r_,),7),('cana',(r_,t),7),('pie',(t,),5)):
            c=(D[n]<=mi+1e-6); 
            for z,w in zip(j,(ra,5)): c|=np.hypot(XX-z[0],YY-z[1])<w
            x=b.copy(); x[~(c&(mi<=ot+1.5))]=0
            if n=='muslo': y_=capsula(h_,r_,8,6.6,k); a_,b_=v(h_),v(r_); u=((XX-a_[0])*(b_-a_)[0]+(YY-a_[1])*(b_-a_)[1])/((b_-a_)@(b_-a_)); z=(u>.62)&(x[...,3]>0); y_[z]=x[z]; x=y_
            o[n+q]=x
    t=a.copy(); t[(YY>66+(XX-47)*.12)]=0
    for q,g_ in zip('LR',HOM[k]): z=pol(g_); x=a.copy(); x[~z]=0; o['hombro'+q]=x; t[z&((XX<41)|(XX>67))]=0
    cint=61.5+(XX-35)*.14; f=a.copy(); f[YY<cint-(1.5 if k=='faraon' else 0)]=0; o['torso']=t; o['falda']=f
    e_=np.zeros_like(a); q=np.array(espalda(k).resize((WE*Z,HE*Z),Image.LANCZOS)); x0,y0=(50+M-C0[0])*Z,(42+M-C0[1])*Z; e_[y0:y0+HE*Z,x0:x0+WE*Z]=q; o['espalda']=e_
    f=o['falda'].copy(); z=(np.abs(XX-50)<5.8)&(YY<(72.4 if k in('demoniaco','glacial') else 70.6)); ys,xs=np.nonzero(z); f[ys,xs]=o['falda'][np.clip(ys-4,0,455),xs-34]; o['faldaE']=f      # sin la hebilla
    for n in list(o):
        if (o[n][...,3]>0).sum()>50: o[n]=np.array(limpia(Image.fromarray(o[n])))
    m=Image.new('L',(387,456)); ImageDraw.Draw(m).polygon([((x+M)*Z,(y+M)*Z) for x,y in CARA[k]],fill=1); m=np.array(m)>0; r,gg,bb=(h[...,i].astype(int) for i in range(3)); piel=((r>125)&(r-bb>25)&(gg>.5*r)&(gg<.86*r))|((bb>r+12)&(k not in('glacial',)))|(np.maximum(r,gg)<75)|(k in('glacial','celestial','trueno','demoniaco','samurai','faraon'))
    h[m&piel&(h[...,3]>0),:3]=(12,9,14)
    for x,y,w in((67.8,31.8,1.25),(70.6,32.3,.8)):      # los ojos encendidos
        d=((XX-x)/w)**2+((YY-y-(XX-x)*.25)/.75)**2; col=np.array(OJO[k]); al=np.clip(1.25-d*.5,0,1)[...,None]*(m&(h[...,3]>0))[...,None]; h[...,:3]=h[...,:3]*(1-al)+col*al; z=(d<.2)&m; h[z,:3]=(255,255,240)
    o['casco']=h; return o
def ang(a): return np.arctan2(a[1],a[0])
def une(s0,s1,d0,d1,ancho,espejo=1):      # lleva el hueso s0-s1 al d0-d1; ancho: escala a lo ancho
    s0,s1,d0,d1=map(v,(s0,s1,d0,d1)); a,b=s1-s0,d1-d0; na,nb=v((-a[1],a[0]))/largo(a),v((-b[1],b[0]))/max(largo(b),1e-6); return lleva([s0,s1,s0+na*10],[d0,d1,d0+nb*10*ancho*espejo])
def gira(c,d,esc,g): co,si=np.cos(g)*esc,np.sin(g)*esc; A=np.array([[co,-si],[si,co]]); t=v(d)-A@v(c); return np.column_stack([A,t])
def arma(d,e,espalda=False,gordo=1,cab=1,brazo=1,pierna=1):
    m0=(v(F['sL'])+F['sR'])/2; m1=(v(d['sL'])+d['sR'])/2; et=largo(m1-d['b'])/largo(m0-F['b']); et=np.clip(et,.8*e,1.35*e); T={}
    g=ang(v(d['b'])-m1)-ang(v(F['b'])-m0); g=(g+np.pi)%(2*np.pi)-np.pi; T['torso']=une(m0,F['b'],m1,d['b'],e*gordo); T['espalda']=une((50,42),(50,64.7),m1,d['b'],e*gordo); T['atras']=espalda
    T['falda']=gira(F['b'],d['b'],e*(1+(gordo-1)*.6)*(1.12 if espalda else 1),g*(.95 if espalda else .7))
    ca=(v(d['t'])+d['c'])/2; T['casco']=gira(F['cab'],ca,e*cab,np.clip(d.get('mira',0),-1,1))
    A=T['torso']; hs={q:A[:,:2]@v(F['s'+q])+A[:,2] for q in 'LR'}
    for q in 'LR':
        s=v(d['s'+q])*.75+hs[q]*.25; T['brazo'+q]=une(F['s'+q],F['a'+q][0],s,d['a'+q][0],e*brazo); T['ante'+q]=une(*F['a'+q],*d['a'+q],e*brazo)
        T['muslo'+q]=une(F['b'+q],F['l'+q][0],d['b'+q],d['l'+q][0],e*pierna); T['cana'+q]=une(*F['l'+q][:2],*d['l'+q][:2],e*pierna)
        T['hombro'+q]=gira(F['s'+q],s,e*(1+(gordo-1)*.7),g*.8); h=v(d['b'+q])*.65+v(d['b'])*.35; h=h+(v(d['l'+q][0])-h)*(.3 if espalda and q=='L' else 0); T['muslo'+q]=une(F['b'+q],F['l'+q][0],h,d['l'+q][0],e*pierna)
        # el pie: el de costado, para el lado que apunta el suyo; el de frente solo si apunta para abajo
        t1,p1=map(v,d['l'+q][1:]); u=p1-t1; lado=1 if u[0]>=0 else -1; fr=q=='L' and u[1]>1.6*abs(u[0]); t0,p0=map(v,F['l'+('L' if fr else 'R')][1:]); w=v((u[0]*lado,u[1])); gi=((ang(w)-ang(p0-t0)+np.pi)%(2*np.pi)-np.pi); gi=np.sign(gi)*max(0,abs(gi)-.5); es=np.clip(largo(u)/largo(p0-t0),.75*e,1.05*e*pierna)
        A_=gira(t0,(0,0),es,gi); 
        if not fr: A_=np.diag([lado,1])@A_
        A_[:,2]+=t1; T['pie'+q]=A_; T['cual'+q]='pieL' if fr else 'pieR'
    return T
ORDEN='pieR,canaR,musloR pieL,canaL,musloL brazoR,anteR hombroR torso falda casco brazoL,anteL hombroL'.split()
def pinta_(pp,T,tam,mar,orden=None):
    o=Image.new('RGBA',((tam[0]+2*mar)*O,(tam[1]+2*mar)*O))
    for gr in orden or ORDEN:
        G_=Image.new('RGBA',o.size)
        for n in gr.split(','):
            f=np.array([[O,0,mar*O],[0,O,mar*O],[0,0,1]])@np.vstack([T['espalda' if n=='torso' and T['atras'] else n],[0,0,1]])@np.array([[1/Z,0,-M],[0,1/Z,-M],[0,0,1]]); i=np.linalg.inv(f); p=pp[T['cual'+n[-1]] if n[:3]=='pie' else dict(torso='espalda',falda='faldaE').get(n,n) if T['atras'] else n].astype(float); p[...,:3]*=p[...,3:]/255; q=Image.fromarray(p.astype('uint8')).transform((o.width*2,o.height*2),Image.AFFINE,tuple((i@np.diag([.5,.5,1]))[:2].ravel()),Image.BICUBIC).reduce(2); q=np.array(q).astype(float); al=q[...,3:]; q[...,:3]=np.where(al>0,q[...,:3]*255/np.maximum(al,1),0); q[...,3]=np.where(al[...,0]>120,255,0); G_.alpha_composite(Image.fromarray(q.clip(0,255).astype('uint8')))
        b=Image.new('RGBA',o.size,(8,6,12,255)); b.putalpha(G_.getchannel('A').filter(ImageFilter.MaxFilter(5))); o.alpha_composite(b); o.alpha_composite(G_)
    return o
PJ={274:dict(gif='posts/inicial-spiderman_gif.gif',d=P[274],o=dict(espalda=True)),
 154:dict(gif='posts/set-75hulk_gif.gif',d=dict(t=(113,13),c=(110,33),sL=(72,28),sR=(100,40),b=(47,64),bL=(43,68),bR=(62,74),aL=((47,50),(98,68)),aR=((103,60),(122,70)),lL=((38,92),(36,109),(55,126)),lR=((90,88),(82,104),(114,113))),e=1.35,o=dict(gordo=1.3,brazo=1.45,pierna=1.4,cab=1.0)),
 277:dict(gif='posts/inicial-goku_gif.gif',d=P[277],o={}),1:dict(gif='posts/1789938084_gif.gif',d=P[1],o=dict(brazo=1.15,gordo=1.1))}
PJ[346]=dict(gif='posts/'+[p['gif'] for p in json.load(open(S+'/pjs/lista.json',encoding='utf8')) if p['id']==346][0].split('/')[-1],d=P[346],o={})
def sobre(o,l): o.paste(l,(0,0),l); return o
if __name__=='__main__':
    if len(sys.argv)>5: PJ={i:PJ[i] for i in map(int,sys.argv[5].split(','))}
    ks=sys.argv[2].split(','); PP={k:partes_(k) for k in ks}; mar=20
    if len(sys.argv)>4 and sys.argv[4]=='anima':
        t=0; L=[]
        for i,p in PJ.items():
            Q=cuadros(R+'storage/app/public/'+p['gif']); e0=escala(p['d']); q=sigue(Q,p['d'],e0); L.append((p,Q,q,p.get('e',e0/escala(P[345]))))
        W=max((Q[0][0].width+2*mar)*2*2 for _,Q,_,_ in L); H=max((Q[0][0].height+2*mar)*2 for _,Q,_,_ in L); N=16; out=[]
        for n in range(N):
            r=Image.new('RGB',(W*len(L),H),(107,63,48))
            for j,(p,Q,q,e) in enumerate(L):
                u=n%len(Q); g=Q[u][0]; k=ks[j%len(ks)]; a=Image.new('RGBA',((g.width+2*mar)*2,(g.height+2*mar)*2)); a.paste(g.resize((g.width*2,g.height*2),0),(mar*2,mar*2)); r.paste(a,(j*W,H-a.height),a); b=pinta_(PP[k],arma(q[u],e,**p['o']),g.size,mar).resize(a.size,Image.LANCZOS); r.paste(b,(j*W+W//2,H-a.height),b)
            out.append(r)
        out[0].save(sys.argv[3],save_all=True,append_images=out[1:],duration=100,loop=0); print(out[0].size,len(out)); sys.exit()
    fil=[]
    for i,p in PJ.items():
        g=cuadros(R+'storage/app/public/'+p['gif'])[0][0]; e=p.get('e',escala(p['d'])/escala(P[345])); l=[]
        a=Image.new('RGBA',((g.width+2*mar)*O,(g.height+2*mar)*O)); a.paste(g.resize((g.width*O,g.height*O),0),(mar*O,mar*O)); l.append(a)
        for k in ks: l.append(pinta_(PP[k],arma(p['d'],e,**p['o']),g.size,mar))
        fil.append(l)
    w=max(a.width for l in fil for a in l); r=Image.new('RGB',(w*len(fil[0]),sum(l[0].height for l in fil)),(107,63,48)); y=0
    for l in fil: [r.paste(a,(j*w,y),a) for j,a in enumerate(l)]; y+=l[0].height
    r=r if len(fil)==1 else r.resize((r.width//2,r.height//2),Image.LANCZOS); r.save(sys.argv[3]); print(r.size)
