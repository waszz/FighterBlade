"""Los iconos de Araña salen del mismo dibujo que se ve puesto en el muñeco (resources/heroes/muneco.py), no de una hoja como los demás
(iconos.py). La reliquia no va en el muñeco: conserva el suyo.

Uso, después de muneco.py: python -I resources/equipado/iconos_arana.py
"""
import os
import site
import sys

sys.path.append(site.getusersitepackages())
import numpy as np
from PIL import Image, ImageChops, ImageDraw, ImageEnhance, ImageFilter

RAIZ = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', '..')
CAPAS = os.path.join(RAIZ, 'storage', 'app', 'public', 'heroes', 'muneco')
HALO = (230, 30, 40)
Z = 2048 / 1024
CAJA = [int(v * Z) for v in (20, 40, 1004, 952)]  # la de muneco.py

grande = Image.open(os.path.join(RAIZ, 'storage', 'app', 'heroes-originales', 'arana-grande.png')).convert('RGBA').resize((2048, 2048), Image.LANCZOS)


def pieza(nombre):
    """El dibujo grande, recortado con la forma de la capa del muñeco."""
    capa = Image.open(os.path.join(CAPAS, f'arana-{nombre}.webp')).convert('RGBA').getchannel('A')
    capa = capa.resize((CAJA[2] - CAJA[0], CAJA[3] - CAJA[1]), Image.BICUBIC).filter(ImageFilter.GaussianBlur(5)).point(lambda v: max(0, min(255, (v - 100) * 5)))
    forma = Image.new('L', grande.size)
    forma.paste(capa, CAJA[:2])
    im = grande.copy()
    if nombre == 'guantes':  # la capa refleja el de la derecha
        im = Image.composite(im, im.transpose(Image.FLIP_LEFT_RIGHT), Image.fromarray(np.tile(np.arange(2048) >= 1024, (2048, 1)).astype('uint8') * 255))
    im.putalpha(ImageChops.multiply(im.getchannel('A'), forma))
    return im


def icono(im, nombre):
    im = im.crop(im.getchannel('A').point(lambda v: 255 * (v > 60)).getbbox())
    im = Image.merge('RGBA', (*ImageEnhance.Brightness(im.convert('RGB')).enhance(1.15).split(), im.getchannel('A')))
    escala = 226 / max(im.size)
    im = im.resize((round(im.width * escala), round(im.height * escala)), Image.LANCZOS)
    f = Image.new('RGBA', (256, 256))
    f.paste(im, ((256 - im.width) // 2, (256 - im.height) // 2))
    halo = Image.new('RGBA', f.size, HALO + (0,))
    halo.putalpha(f.getchannel('A').filter(ImageFilter.MaxFilter(7)).filter(ImageFilter.GaussianBlur(7)).point(lambda v: int(v * .75)))
    halo.alpha_composite(f)
    halo.save(os.path.join(RAIZ, 'public', 'images', 'botin', f'arana-{nombre}.webp'), quality=90)


# La abertura del casco se ve oscura, como vacío por dentro
fondo = Image.new('RGBA', grande.size)
ImageDraw.Draw(fondo).polygon([(int(x * Z), int(y * Z)) for x, y in [(398, 325), (626, 325), (626, 375), (592, 410), (584, 470), (512, 490), (440, 470), (432, 410), (398, 375)]], fill=(16, 9, 14, 255))
fondo.alpha_composite(pieza('casco'))
# Sin lo que quedó de la frente y los ojos
ImageDraw.Draw(fondo).polygon([(int(x * Z), int(y * Z)) for x, y in [
    (430, 360), (468, 360), (500, 402), (512, 407), (524, 402), (556, 360), (594, 360), (582, 400), (574, 465), (450, 465), (442, 400)]], fill=(16, 9, 14, 255))
c = np.array(fondo)
r, g, b = (c[..., i].astype(int) for i in range(3))
resto = (r > 60) & (g - b > 8) & (r - g > 10) & (r - g < 110)  # color piel
resto[:int(345 * Z)] = resto[int(485 * Z):] = False
resto[:, :int(425 * Z)] = resto[:, int(600 * Z):] = False
c[np.asarray(Image.fromarray(resto).convert('L').filter(ImageFilter.MaxFilter(5))) > 0, :3] = (16, 9, 14)
icono(Image.fromarray(c), 'casco')
icono(pieza('armadura'), 'armadura')
icono(pieza('botas'), 'botas')

guantes = pieza('guantes')
par = [g.crop(g.getchannel('A').point(lambda v: 255 * (v > 60)).getbbox()) for g in (guantes.crop((0, 0, 1024, 2048)), guantes.crop((1024, 0, 2048, 2048)))]
junto = Image.new('RGBA', (par[0].width + par[1].width + 16, par[0].height))
junto.paste(par[0], (0, 0))
junto.paste(par[1], (par[0].width + 16, 0))
icono(junto, 'guantes')

# Solo el lanzador: el pedacito de mango que asoma del otro lado de la mano queda suelto
arma = pieza('arma')
arma.paste((0, 0, 0, 0), (int(306 * Z), 0, 2048, 2048))
icono(arma, 'arma')
