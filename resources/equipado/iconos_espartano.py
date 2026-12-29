"""Los iconos de Espartano salen del mismo dibujo que se ve puesto en el muñeco (resources/heroes/muneco.py), como los de Araña.
La reliquia es la hebilla del cinturón, con una cinta.

Uso, después de muneco.py: python -I resources/equipado/iconos_espartano.py
"""
import os
import site
import sys

sys.path.append(site.getusersitepackages())
import numpy as np
from PIL import Image, ImageChops, ImageDraw, ImageEnhance, ImageFilter

RAIZ = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', '..')
CAPAS = os.path.join(RAIZ, 'storage', 'app', 'public', 'heroes', 'muneco')
HALO = (235, 70, 30)
OSCURO = (16, 9, 12, 255)
CAJA = (40, 80, 2008, 1904)  # la de muneco.py, al doble

grande = Image.open(os.path.join(RAIZ, 'storage', 'app', 'heroes-originales', 'espartano-grande.png')).convert('RGBA')


def ajustada(im):
    return im.crop(im.getchannel('A').point(lambda v: 255 * (v > 60)).getbbox())


def pieza(nombre):
    """El dibujo grande, recortado con la forma de la capa del muñeco."""
    capa = Image.open(os.path.join(CAPAS, f'espartano-{nombre}.webp')).convert('RGBA').getchannel('A')
    capa = capa.resize((CAJA[2] - CAJA[0], CAJA[3] - CAJA[1]), Image.BICUBIC).filter(ImageFilter.GaussianBlur(5)).point(lambda v: max(0, min(255, (v - 100) * 5)))
    forma = Image.new('L', grande.size)
    forma.paste(capa, CAJA[:2])
    im = grande.copy()
    if nombre == 'guantes':  # la capa refleja el de la derecha
        im = Image.composite(im, im.transpose(Image.FLIP_LEFT_RIGHT), Image.fromarray(np.tile(np.arange(2048) >= 1024, (2048, 1)).astype('uint8') * 255))
    c = np.asarray(im).astype(int)
    magenta = np.minimum(c[..., 0], c[..., 2]) - c[..., 1] > 70
    im.putalpha(ImageChops.multiply(forma, Image.fromarray(~magenta).convert('L').filter(ImageFilter.MinFilter(3)).filter(ImageFilter.GaussianBlur(1))))
    return im


def sin_piel(im, caja, tono=None):
    """Saca los restos de piel que hay en la caja (en píxeles de 1024); con tono, los pinta de ese color."""
    c = np.array(im)
    r, g, b = (c[..., i].astype(int) for i in range(3))
    piel = (r > 95) & (r - g > 24) & (r - g < 105) & (b > 50) & (g - b > 5) & (g - b < 62)
    piel &= (b > 78) | (tono is not None)  # el bronce tiene menos azul que la piel
    adentro = np.zeros(piel.shape, bool)
    x0, y0, x1, y1 = (v * 2 for v in caja)
    adentro[y0:y1, x0:x1] = True
    piel = np.asarray(Image.fromarray(piel & adentro).convert('L').filter(ImageFilter.MaxFilter(9))) > 0
    if tono:
        c[piel] = tono
    else:
        c[piel, 3] = 0
        a = Image.fromarray(c[..., 3])  # y las hilachas que queden sueltas
        c[..., 3] = np.minimum(c[..., 3], np.asarray(a.filter(ImageFilter.MinFilter(9)).filter(ImageFilter.MaxFilter(11))))
    return Image.fromarray(c)


def icono(im, nombre):
    im = ajustada(im)
    im = Image.merge('RGBA', (*ImageEnhance.Brightness(im.convert('RGB')).enhance(1.15).split(), im.getchannel('A')))
    escala = 226 / max(im.size)
    im = im.resize((round(im.width * escala), round(im.height * escala)), Image.LANCZOS)
    f = Image.new('RGBA', (256, 256))
    f.paste(im, ((256 - im.width) // 2, (256 - im.height) // 2))
    halo = Image.new('RGBA', f.size, HALO + (0,))
    halo.putalpha(f.getchannel('A').filter(ImageFilter.MaxFilter(7)).filter(ImageFilter.GaussianBlur(7)).point(lambda v: int(v * .75)))
    halo.alpha_composite(f)
    halo.save(os.path.join(RAIZ, 'public', 'images', 'botin', f'espartano-{nombre}.webp'), quality=90)


def juntas(im, separacion=16):
    a, b = (ajustada(im.crop(c)) for c in ((0, 0, 1024, 2048), (1024, 0, 2048, 2048)))
    f = Image.new('RGBA', (a.width + b.width + separacion, max(a.height, b.height)))
    f.paste(a, (0, 0))
    f.paste(b, (a.width + separacion, 0))
    return f


# La abertura del casco se ve oscura, como vacío por dentro
casco = Image.new('RGBA', grande.size)
ImageDraw.Draw(casco).polygon([(x * 2, y * 2) for x, y in [(405, 330), (619, 330), (612, 400), (590, 480), (560, 492), (464, 492), (434, 480), (412, 400)]], fill=OSCURO)
casco.alpha_composite(pieza('casco'))
icono(sin_piel(casco, (430, 352, 594, 400), OSCURO), 'casco')
icono(juntas(sin_piel(pieza('botas'), (320, 740, 704, 764))), 'botas')
icono(juntas(sin_piel(sin_piel(pieza('guantes'), (328, 535, 400, 612)), (624, 535, 696, 612))), 'guantes')

# La armadura, sin la piel: solo el arnés, las hombreras y la falda
armadura = np.array(pieza('armadura'))
r, g, b = (armadura[..., i].astype(int) for i in range(3))
piel = (r > 120) & (r - g > 28) & (r - g < 105) & (b > 62) & (g - b > 5) & (g - b < 62)
piel[:, 590:820] &= np.arange(2048)[:, None] > 1075  # las hombreras de bronce no son piel
piel[:, 1228:1460] &= np.arange(2048)[:, None] > 1075
piel[1195:] = False
piel = np.asarray(Image.fromarray(piel).convert('L').filter(ImageFilter.MaxFilter(11)).filter(ImageFilter.MinFilter(5))) > 0
armadura[piel, :3] = armadura[piel, :3] * .16
icono(Image.fromarray(armadura), 'armadura')

# La espada, con el mango entero: el pomo y su cadena se corren hasta tocar lo que asoma del otro lado de la mano
arma = np.array(pieza('arma'))
x = np.arange(2048)[None, :]
hoja, pomo = arma.copy(), arma.copy()
hoja[..., 3] = np.where(x < 640, hoja[..., 3], 0)
pomo[..., 3] = np.where(x >= 640, pomo[..., 3], 0)
junta = Image.fromarray(hoja)
corrido = Image.new('RGBA', junta.size)
corrido.paste(Image.fromarray(pomo), (-50, 60))
corrido.alpha_composite(junta)
icono(corrido, 'arma')

# El medallón
lado, cx, cy = 156, 1024, 1272
medalla = grande.crop((cx - lado // 2, cy - lado // 2, cx + lado // 2, cy + lado // 2)).resize((624, 624), Image.LANCZOS)
borde = Image.new('L', (1248, 1248))
ImageDraw.Draw(borde).ellipse((14, 14, 1234, 1234), fill=255)
medalla.putalpha(borde.resize((624, 624), Image.LANCZOS))
f = Image.new('RGBA', (700, 960))
d = ImageDraw.Draw(f)
for lados in ([(60, 20), (190, 20), (400, 400), (300, 400)], [(640, 20), (510, 20), (300, 400), (400, 400)]):
    d.polygon(lados, fill=(140, 22, 26, 255))
    d.line(lados + lados[:1], fill=OSCURO, width=16, joint='curve')
    (a, _), (e, _), (p, _), (q, _) = lados
    d.line([((a + e) // 2, 28), ((p + q) // 2, 392)], fill=(196, 48, 44, 255), width=26)
f.alpha_composite(medalla, (38, 316))
icono(f, 'reliquia')
