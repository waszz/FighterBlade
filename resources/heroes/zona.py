"""La cinta del Karateka para el muñeco de muneco.py, que en su dibujo no se veía. Las armas de las zonas, que antes salían de acá, ya están en muneco.py.

Uso: python -I resources/heroes/zona.py

Deja karateka-casco.webp en public/images/muneco, que sí va al repo; la migración lo copia a storage/app/public/heroes/muneco.
"""
import os
import site
import sys
sys.path.append(site.getusersitepackages())
import numpy as np
from PIL import Image, ImageDraw

SALIDA = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', '..', 'public', 'images', 'muneco')
ANCHO, ALTO = 492, 456


def grandes(lleno, minimo=12):
    """Sin los pedacitos sueltos."""
    falta, queda = lleno.copy(), np.zeros_like(lleno)
    for inicio in zip(*np.nonzero(lleno)):
        if not falta[inicio]:
            continue
        falta[inicio] = False
        pedazo = [inicio]
        for y, x in pedazo:
            for v in (y - 1, y, y + 1):
                for u in (x - 1, x, x + 1):
                    if 0 <= v < falta.shape[0] and 0 <= u < falta.shape[1] and falta[v, u]:
                        falta[v, u] = False
                        pedazo.append((v, u))
        if len(pedazo) >= minimo:
            queda[tuple(zip(*pedazo))] = True
    return queda


def contorno(n):
    lleno = grandes(n[..., 3] > 0)
    n = np.dstack([n[..., :3], lleno * 255.])
    p = np.pad(lleno, 1)
    borde = (p[:-2, 1:-1] | p[2:, 1:-1] | p[1:-1, :-2] | p[1:-1, 2:]) & ~lleno
    n = n.copy()
    n[borde] = (16, 11, 15, 255)
    return n


def guardar(n, nombre):
    im = Image.fromarray(np.clip(n, 0, 255).astype('uint8'), 'RGBA')
    im.resize((ANCHO, ALTO), Image.NEAREST).save(os.path.join(SALIDA, nombre + '.webp'), lossless=True, method=6)


def cinta():
    # En su dibujo no se veía
    im = Image.new('RGBA', (ANCHO // 2, ALTO // 2))
    d = ImageDraw.Draw(im)
    for forma, color in (([(158, 66), (166, 74), (176, 78), (180, 88), (172, 87), (163, 82), (157, 72)], (150, 22, 24)), ([(157, 68), (162, 80), (164, 94), (171, 102), (161, 103), (155, 90), (153, 72)], (186, 32, 30))):
        d.polygon(forma, fill=color + (255,))
    for x in range(85, 160):
        y = 69 - round(((x - 122) / 38) ** 2 * 5)
        for k, color in enumerate(((238, 92, 74), (216, 48, 42), (204, 38, 36), (190, 32, 32), (148, 20, 26))):
            im.putpixel((x, y + k), color + (255,))
    d.polygon([(152, 62), (160, 61), (162, 70), (154, 72)], fill=(216, 48, 42, 255))
    d.line([(154, 64), (160, 68)], fill=(148, 20, 26, 255))
    guardar(contorno(np.asarray(im).astype(float)), 'karateka-casco')


if __name__ == '__main__':
    os.makedirs(SALIDA, exist_ok=True)
    cinta()
