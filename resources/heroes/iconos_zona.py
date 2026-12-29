"""Los iconos de los guantes y las botas de cada zona (App\\Support\\Botin), y de las armaduras que antes eran otra cosa: salen del mismo dibujo
que se ve puesto en el muneco. El brillo de atras es del color del casco de esa zona.

Uso, despues de muneco.py: python -I resources/heroes/iconos_zona.py 5 10 ...
"""
import os
import site
import sys

sys.path.append(site.getusersitepackages())
import numpy as np
from PIL import Image, ImageEnhance, ImageFilter

RAIZ = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', '..')
CAPAS = os.path.join(RAIZ, 'storage', 'app', 'public', 'heroes', 'muneco')
ICONOS = os.path.join(RAIZ, 'public', 'images', 'botin')
ARMADURAS = (55, 70, 75, 90)


def capa(nivel, pieza):
    im = Image.open(os.path.join(CAPAS, f'z{nivel}-{pieza}.webp')).convert('RGBA')
    return im.resize((im.width * 2, im.height * 2), Image.NEAREST)


def sin_piel(im, hasta):
    """Sin la piel que asoma arriba del guante o en el cuello."""
    c = np.array(im)
    r, g, b = (c[..., i].astype(int) for i in range(3))
    piel = (r > 120) & (r - g > 24) & (r - g < 110) & (b > 60) & (g - b > 5) & (g - b < 70) & (r - b > 45)
    piel[hasta:] = False
    piel = np.asarray(Image.fromarray(piel).convert('L').filter(ImageFilter.MaxFilter(5))) > 0
    c[piel & (c[..., :3].max(-1) < 256), 3] = 0
    # y las rayitas del contorno que quedan sueltas
    a = Image.fromarray(c[..., 3]).filter(ImageFilter.MinFilter(9)).filter(ImageFilter.MaxFilter(13))
    c[:hasta + 8, :, 3] = np.minimum(c[..., 3], np.asarray(a))[:hasta + 8]
    return Image.fromarray(c)


def ajustada(im):
    return im.crop(im.getchannel('A').getbbox())


def juntas(im, separacion=16):
    """Los dos de un par, uno al lado del otro."""
    medio = 492  # el eje del muneco: 512 en la imagen de 1024, menos los 20 del recorte
    a, b = ajustada(im.crop((0, 0, medio, im.height))), ajustada(im.crop((medio, 0, im.width, im.height)))
    f = Image.new('RGBA', (a.width + b.width + separacion, max(a.height, b.height)))
    f.paste(a, (0, 0))
    f.paste(b, (a.width + separacion, 0))
    return f


def halo(nivel):
    """El color del brillo del casco de esa zona: lo que se ve a medias alrededor."""
    c = np.asarray(Image.open(os.path.join(ICONOS, f'casco-{nivel}.webp')).convert('RGBA')).astype(float)
    borde = (c[..., 3] > 40) & (c[..., 3] < 170)
    return tuple(int(v) for v in np.median(c[borde][:, :3], 0))


def icono(im, nivel, pieza):
    im = ajustada(im)
    im = Image.merge('RGBA', (*ImageEnhance.Brightness(im.convert('RGB')).enhance(1.15).split(), im.getchannel('A')))
    escala = 222 / max(im.size)
    im = im.resize((round(im.width * escala), round(im.height * escala)), Image.LANCZOS)
    f = Image.new('RGBA', (256, 256))
    f.paste(im, ((256 - im.width) // 2, (256 - im.height) // 2))
    fondo = Image.new('RGBA', f.size, halo(nivel) + (0,))
    fondo.putalpha(f.getchannel('A').filter(ImageFilter.MaxFilter(7)).filter(ImageFilter.GaussianBlur(7)).point(lambda v: int(v * .75)))
    fondo.alpha_composite(f)
    fondo.save(os.path.join(ICONOS, f'{pieza}-{nivel}.webp'), quality=90)


for nivel in map(int, sys.argv[1:]):
    icono(juntas(sin_piel(capa(nivel, 'guantes'), 562)), nivel, 'guantes')
    icono(juntas(capa(nivel, 'botas')), nivel, 'botas')
    if nivel in ARMADURAS:
        icono(sin_piel(capa(nivel, 'armadura'), 480), nivel, 'armadura')
