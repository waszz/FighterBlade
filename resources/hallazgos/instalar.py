# Arma los dibujos de los descubrimientos: python -X utf8 resources/hallazgos/instalar.py <carpeta de descarga> ; correr parado en el proyecto.
# Los baja de Fluent Emoji 3D de Microsoft (licencia MIT, LICENCIA.txt) según config/hallazgos.php ('nombre|dibujo|tono').
# tono: grados de color (0 rojo, 45 dorado, 120 verde, 210 azul, 280 violeta), gris u oscuro; sin tono queda como es
import sys,re,os,urllib.request,urllib.parse; from concurrent.futures import ThreadPoolExecutor
import numpy as np; from PIL import Image
D=sys.argv[1]; os.makedirs(D,exist_ok=True); P='public/images/hallazgos/'; os.makedirs(P,exist_ok=True)
t=open('config/hallazgos.php',encoding='utf8').read(); L=[]
for z,fila in re.findall(r"'(\d+-\d)'\s*=> \[(.*)\],",t): L+=[(f'{z}-{i}',d) for i,d in enumerate(re.findall(r"'([^']+)'",fila),1)]
L+=[(k,d) for k,d in re.findall(r"'([\w-]+)' => '([^']+)'",t[t.index("'otros'"):])]
def bajar(n):
    r=f'{D}/{n}.png'
    if not os.path.exists(r):
        a=re.sub(r'[ -]+','_',n.lower()) if n not in('T-rex','Front-facing baby chick','See-no-evil monkey') else n.lower().replace(' ','_')
        b=urllib.request.urlopen('https://raw.githubusercontent.com/microsoft/fluentui-emoji/main/assets/'+urllib.parse.quote(f'{n}/3D/{a}_3d.png'),timeout=30).read(); open(r,'wb').write(b)
def probar(n):
    try: bajar(n)
    except Exception as e: return n,str(e)
L=[(k,d) for k,d in L if k!='piedra' and not re.fullmatch(r'p-\d+',k)]  # la piedra y los peces son pintados (Canva): los peces grandes están en resources/hallazgos/peces
mal=[x for x in ThreadPoolExecutor(8).map(probar,sorted({d.split('|')[1] for _,d in L})) if x]
if mal: sys.exit(f'no se bajaron: {mal}')
for k,d in L:
    _,n,*tono=d.split('|'); im=Image.open(f'{D}/{n}.png').convert('RGBA'); im=im.crop(im.getchannel('A').point(lambda v:255*(v>20)).getbbox()); im.thumbnail((144,144),Image.LANCZOS)
    al=im.getchannel('A'); H=np.asarray(im.convert('RGB').convert('HSV')).astype(float)
    if tono:
        c=tono[0]
        if c=='gris': H[...,1]*=.12; H[...,2]=np.clip(H[...,2]*1.12,0,255)
        elif c=='oscuro': H[...,1]*=.45; H[...,2]*=.42
        else: H[...,0]=int(c)/360*255; H[...,1]=np.clip(H[...,1]*.8+75,0,255)
    v=H[...,2]/255; H[...,2]=255*np.clip(v*.62+.38*v*v*(3-2*v)*1.0,0,1)  # más contraste, para que pegue con los dibujos del juego
    im=Image.fromarray(H.astype('uint8'),'HSV').convert('RGBA'); im.putalpha(al)
    o=Image.new('RGBA',(160,160)); o.paste(im,((160-im.width)//2,(160-im.height)//2)); o.save(f'{P}{k}.webp',quality=84,method=6)
print(len(L),'dibujos')
