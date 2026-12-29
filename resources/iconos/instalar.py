# instala los íconos pintados y arma la fuente de emojis: instalar.py <carpeta de los recortes> ; correr parado en el proyecto
import sys,io,re,os; import numpy as np; from PIL import Image
from fontTools.fontBuilder import FontBuilder
from fontTools.pens.ttGlyphPen import TTGlyphPen
from fontTools.ttLib import newTable
from fontTools.ttLib.tables.sbixStrike import Strike
from fontTools.ttLib.tables.sbixGlyph import Glyph
A=sys.argv[1]+'/'; P='public/images/'
CLARO={'diamante':.6,'caza':.62,'esgrima':.75,'brujula':.9}  # los que quedan oscuros sobre el fondo del juego
def ab(k):
    im=Image.open(k if '/' in k else A+k+'.png').convert('RGBA')
    if k in CLARO: al=im.getchannel('A'); im=im.convert('RGB').point(lambda v:int(255*(v/255)**CLARO[k])).convert('RGBA'); im.putalpha(al)
    return im
def guardar(im,r,t=128): im.resize((t,t),Image.LANCZOS).quantize(256,method=Image.Quantize.FASTOCTREE).save(r,optimize=True)
def tono(im,h,s=1,v=1):
    al=im.getchannel('A'); H=np.asarray(im.convert('RGB').convert('HSV')).astype(float); H[...,0]=h*255; H[...,1]=np.clip(H[...,1]*s,0,255); H[...,2]=np.clip(H[...,2]*v,0,255)
    o=Image.fromarray(H.astype('uint8'),'HSV').convert('RGBA'); o.putalpha(al); return o
oro=ab(P+'oro.png')
for k in 'actividades herrero pescador alquimista comerciante explorador memoria ganzuas reflejos runas profesiones encargo avisos calendario casino caza chat ciudad clan drops entrenar expedicion extra forja galeria gema-accesorio gema-entrenamiento gema-equipo guerra inventario jefe mazmorra mercado misiones pase peleas perfil ranking torneo torre viajar'.split(): guardar(ab(k),f'{P}iconos/{k}.png')
for k,v in {'buff-exp':'buff-exp','buff-combo':'buff-combo','buff-drop':'drops','casino/nada':'nada','casino/premio':'extra','casino/rapida':'rapida','casino/set':'set','casino/vida':'vida'}.items(): guardar(ab(v),f'{P}{k}.png')
v=ab('vida'); guardar(tono(v,.36),P+'casino/vida-comun.png'); guardar(tono(v,.58,.95,1.1),P+'casino/vida-super.png'); guardar(tono(v,.78,.9,1.05),P+'casino/vida-ultra.png'); guardar(tono(oro,.6,.12,1.05),P+'casino/par.png')
J=P+'torre/joya3.png'
E={'⚔':'guerra','🧭':'expedicion','🎯':'caza','📜':'misiones','🗼':'torre','💀':'jefe','🏆':'ranking','🎒':'inventario','📦':'inventario','🎰':'casino','🛒':'mercado','🏋':'entrenar','🌍':'viajar','✈':'viajar','💬':'chat','🔔':'avisos','🧪':'frasco','💰':P+'oro.png','🪙':P+'oro.png','💚':P+'diamante.png','💎':P+'diamante.png','💍':J,'🎁':'drops','🧰':'drops','👑':'corona','⏳':'reloj','⏱':'reloj','🛡':'escudo','⚡':'rayo','❄':'hielo','💫':'remolino','☠':'calavera','🩸':'sangre','🔥':'fuego','❤':'vida','🔒':'candado','✅':'tilde','✔':'tilde','❌':'nada','🚫':'nada','⚠':'aviso','🤝':'manos','🔁':'repetir','🔄':'repetir','🧬':'adn','📷':'camara','➕':'mas','🤺':'esgrima','💥':'explosion','✨':'brillos','⭐':'extra','⏫':'buff-combo','🥇':'torneo','👤':'perfil','🎽':'set','🔨':'forja','🚩':'clan','🟢':'verde','🟠':'naranja','🔴':'rojo','🏦':'banco','🧿':'piedra'}
# el oro y la esmeralda (oro.png y diamante.png) son las imágenes originales del juego: el usuario las prefirió, no se generan acá
# fuente con los dibujos adentro (sbix): 96 px por em, dibujo de 105. El contorno arranca en 0 y lo baja originOffset, así todos los navegadores lo ponen igual
EM,PP,L=1024,96,105; W=1150
def caja():
    p=TTGlyphPen(None); t=round(L*EM/PP); p.moveTo((15,0)); p.lineTo((15,t)); p.lineTo((15+t,t)); p.lineTo((15+t,0)); p.closePath(); return p.glyph()
gl={'.notdef':TTGlyphPen(None).glyph(),'vacio':TTGlyphPen(None).glyph()}; cm={0xFE0F:'vacio'}; st=Strike(ppem=PP,resolution=72); vis={}
for ch,k in E.items():
    if k not in vis:
        n=vis[k]='u%X'%ord(ch); gl[n]=caja(); im=ab(k); im=im.crop(im.getchannel('A').point(lambda v:255*(v>40)).getbbox()); im.thumbnail((L,L),Image.LANCZOS) if max(im.size)>L else None
        c=Image.new('RGBA',(L,L)); c.paste(im,((L-im.width)//2,(L-im.height)//2)); b=io.BytesIO(); c.quantize(256,method=Image.Quantize.FASTOCTREE).save(b,'PNG',optimize=True)
        st.glyphs[n]=Glyph(glyphName=n,graphicType='png ',imageData=b.getvalue(),originOffsetX=0,originOffsetY=-18)
    cm[ord(ch)]=vis[k]
for n in('.notdef','vacio'): st.glyphs[n]=Glyph(glyphName=n)
fb=FontBuilder(EM,isTTF=True); fb.setupGlyphOrder(list(gl)); fb.setupCharacterMap(cm); fb.setupGlyf(gl)
fb.setupHorizontalMetrics({k:((0 if k=='vacio' else W),(15 if k.startswith('u') else 0)) for k in gl}); fb.setupHorizontalHeader(ascent=930,descent=-200)
fb.setupNameTable({'familyName':'IconosJuego','styleName':'Regular'}); fb.setupOS2(sTypoAscender=930,sTypoDescender=-200,usWinAscent=940,usWinDescent=200); fb.setupPost()
s=newTable('sbix'); s.version=1; s.flags=1; s.strikes={PP:st}; fb.font['sbix']=s
fb.font.flavor='woff'; fb.font.save('resources/fonts/iconos-pintados.woff')
print(len(cm),os.path.getsize('resources/fonts/iconos-pintados.woff')); print(','.join(f'U+{c:X}' for c in sorted(cm)))
