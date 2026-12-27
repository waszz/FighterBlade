import sys; sys.path.insert(0,'C:/Users/TERA/Desktop/juego/resources/equipado')
from vestir import *; S=sys.argv[1]; g=cuadros(R+'storage/app/public/posts/1791667978_gif.gif')[0][0]; al=np.array(g)[...,3]>128; ys,xs=np.nonzero(al[60:]); ys+=60   # piernas: igual silueta
print(g.size); hojas=[]
for k in sys.argv[2].split(','):
    D=Image.open(f'{S}/gem/{k}'+('_o.png' if k=='celestial' else '.jpg')).convert('RGB'); a=np.array(D).astype(int); H,W=a.shape[:2]; q=np.minimum(a[...,0],a[...,2])-a[...,1]; fg=q<(70 if k!='celestial' else 90)
    fg=np.array(Image.fromarray((fg*255).astype('uint8')).filter(ImageFilter.MinFilter(3)))>0
    # el borde rosado que deja el jpg toma el color de adentro
    b=a.copy(); m=fg&(q>25)&~(np.array(Image.fromarray((fg*255).astype('uint8')).filter(ImageFilter.MinFilter(9)))>0); b[m]=b[m]*[.25,1,.25]+[4,0,6]
    o=limpia(Image.fromarray(np.dstack([b,fg*255]).astype('uint8')))
    F=np.array(o)[...,3]>0; f0=W/928; best=(9,); C_=np.array(Image.open(f'{R}resources/equipado/dibujos/345/para-ia/{k}.png').convert('RGB').resize((266,320),0)).astype(int); A3=(np.minimum(C_[...,0],C_[...,2])-C_[...,1]<200); yy,xx=np.mgrid[0:320,0:266]; yy=(yy+.5)/2-22.5; xx=(xx+.5)/2-14.5; A2=A3; c=(8.7*f0,8.8*f0,5*f0,-60*f0)
    if k=='celestial':
        G_=np.array(o); h_=np.array(Image.open(f'{S}/gem/celestial_o.png').convert('RGB'))
        for x0,y0,x1,y1 in((785,125,832,195),(460,240,520,305),(540,335,640,415),(722,325,760,370),(238,445,278,482),(520,585,585,650),(335,920,410,985),(860,840,935,900)): z=G_[y0:y1,x0:x1]; m=h_[y0:y1,x0:x1]; dif=np.abs(m.astype(int)-np.array([251,0,247])).sum(2)>60; z[dif]=np.dstack([m,np.full(m.shape[:2],255)])[dif]
        o=limpia(Image.fromarray(G_)); F=np.array(o)[...,3]>0
    for r in((.5,.6,30,40),(.1,.1,6,6),(.03,.03,2,2)):
        for sx in np.linspace(c[0]-r[0]*f0,c[0]+r[0]*f0,7):
            for sy in np.linspace(c[1]-r[1]*f0,c[1]+r[1]*f0,7):
                for tx in np.linspace(c[2]-r[2]*f0,c[2]+r[2]*f0,9):
                    for ty in np.linspace(c[3]-r[3]*f0,c[3]+r[3]*f0,9):
                        u=((xx+.5)*sx+tx).astype(int); w=((yy+.5)*sy+ty).astype(int); r_=(F[w.clip(0,H-1),u.clip(0,W-1)]!=A2).mean()
                        if r_<best[0]: best=(r_,sx,sy,tx,ty)
        c=best[1:]
    print(k,[round(float(t),3) for t in best]); o.save(f'{S}/gem/{k}.png')
    Z=8; sx,sy,tx,ty=best[1:]; v_=Image.new('RGB',(W,H),(255,0,255)); v_.paste(o,(0,0),o); x0,y0,x1,y1=-6,-22,111,130
    v_=v_.transform(((x1-x0)*Z,(y1-y0)*Z),Image.AFFINE,(sx/Z,0,tx+x0*sx,0,sy/Z,ty+y0*sy),Image.BILINEAR); E_=np.pad(al,((22,2),(6,6))); E_=np.kron(E_,np.ones((Z,Z)))>0; E_=E_[:v_.height,:v_.width]; ed=E_&~(np.roll(E_,1,0)&np.roll(E_,-1,0)&np.roll(E_,1,1)&np.roll(E_,-1,1)); n=np.array(v_); n[ed]=(255,255,255); v_=Image.fromarray(n); d=ImageDraw.Draw(v_)
    for x in range(0,x1,10): d.line([((x-x0)*Z,0),((x-x0)*Z,v_.height)],fill=(0,255,255)); d.text(((x-x0)*Z+2,1),str(x),fill='white')
    for y in range(-20,y1,10): d.line([(0,(y-y0)*Z),(v_.width,(y-y0)*Z)],fill=(0,255,255)); d.text((1,(y-y0)*Z+1),str(y),fill='white')
    v_.save(f'{S}/gem/reja_{k}.png')
