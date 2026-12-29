"""Las armas de las zonas que todavía no tienen su equipo dibujado (80 a 100, App\\Support\\Botin::OBJETOS) puestas en el muñeco, y la cinta del
Karateka. Las demás zonas están en muneco.py: al sumar allá una de estas, sacarla de acá.

Uso: python -I resources/heroes/zona.py

Salen de sus íconos (public/images/botin/arma-{nivel}.webp): sin el resplandor, acomodadas al muñeco de muneco.py y en su mismo tamaño de
píxel. Deja z{nivel}-arma.webp en public/images/muneco, que sí va al repo; la migración las copia a storage/app/public/heroes/muneco.
Las medidas son en px de la capa (492 x 456).
"""
import os
import site
import sys
sys.path.append(site.getusersitepackages())
import numpy as np
from PIL import Image, ImageDraw, ImageFilter

RAIZ = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', '..')
ICONOS = os.path.join(RAIZ, 'public', 'images', 'botin')
SALIDA = os.path.join(RAIZ, 'public', 'images', 'muneco')
CAPAS = os.path.join(RAIZ, 'storage', 'app', 'public', 'heroes', 'muneco')
ANCHO, ALTO, FINO = 492, 456, 4  # se dibuja FINO veces más grande que el píxel del muñeco (2 px de la capa) y se achica
MANO = (140, 331)                # por donde pasa el mango

# mango: (x, y) del ícono de 256 que va en la mano. giro: grados, contra el reloj. talla: contra el ícono. voltear: en espejo. corte: lo que se usa del ícono
ARMAS = {
    80: dict(mango=(210, 42), giro=0, talla=.6), 85: dict(mango=(66, 186), giro=180),
    90: dict(mango=(62, 198), giro=180, talla=.6, voltear=True, dos=True, corte=[
        (45, 25), (60, 22), (75, 60), (118, 95), (135, 115), (155, 150), (175, 130), (190, 135), (185, 160), (225, 215), (222, 245), (205, 235), (168, 195), (150, 210),
        (145, 180), (140, 168), (118, 170), (90, 135), (55, 100), (45, 60)]), 95: dict(mango=(54, 200), giro=180), 100: dict(mango=(44, 208), giro=180),
}
# dos: una en cada mano


def icono(lugar, nivel):
    """Sin el resplandor de afuera."""
    im = np.array(Image.open(os.path.join(ICONOS, f'{lugar}-{nivel}.webp')).convert('RGBA'))
    im[..., 3] = np.where(im[..., 3] > (120 if (lugar, nivel) == ('arma', 85) else 215), 255, 0)  # la baba de la maza es medio transparente
    return Image.fromarray(im)


def poner(im, matriz):
    """El ícono en la capa (matriz: de la capa al ícono), en píxeles del muñeco y con su contorno."""
    k = 2 / FINO
    a, b, c, d, e, f = matriz
    grande = im.convert('RGBa').transform((ANCHO // 2 * FINO, ALTO // 2 * FINO), Image.AFFINE, (a * k, b * k, c, d * k, e * k, f), Image.BILINEAR)
    n = np.asarray(grande).astype(float).reshape(ALTO // 2, FINO, ANCHO // 2, FINO, 4).mean((1, 3))
    lleno = n[..., 3] > 120
    color = n[..., :3] / np.maximum(n[..., 3:], 1) * 255
    # Un poco más de contraste: al achicar, lo pintado se apaga
    color = np.clip((color - 96) * 1.18 + 100, 0, 255)
    return np.dstack([color, lleno * 255.])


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


def en_mano(im, mango, giro, talla=.6, mano=MANO):
    t = np.deg2rad(giro)
    c, s = np.cos(t) / talla, np.sin(t) / talla
    return poner(im, (c, -s, mango[0] - c * mano[0] + s * mano[1], s, c, mango[1] - s * mano[0] - c * mano[1]))


def recortar(im, poligono):
    m = Image.new('L', im.size)
    ImageDraw.Draw(m).polygon(poligono, fill=255)
    n = np.array(im)
    n[..., 3] = np.minimum(n[..., 3], np.asarray(m))
    return Image.fromarray(n)


def encima(abajo, arriba):
    return np.where(arriba[..., 3:] > 0, arriba, abajo)


def capa(nombre):
    return np.asarray(Image.open(os.path.join(CAPAS, nombre + '.webp')).convert('RGBA'))[::2, ::2]


def guardar(n, nombre):
    im = Image.fromarray(np.clip(n, 0, 255).astype('uint8'), 'RGBA')
    im.resize((ANCHO, ALTO), Image.NEAREST).save(os.path.join(SALIDA, nombre + '.webp'), lossless=True, method=6)


# Los dedos: donde la mano cerrada de muneco.py tapa el mango
def dedos():
    m = Image.new('L', (1024, 1024))
    ImageDraw.Draw(m).polygon([(238, 640), (330, 640), (350, 676), (322, 716), (286, 700), (262, 722), (238, 716)], fill=255)
    m = np.asarray(m.crop((20, 40, 1004, 952)).resize((ANCHO // 2, ALTO // 2), Image.NEAREST)) > 0
    return m & (capa('mano-agarre')[..., 3] > 0)


def armas():
    tapa = dedos()
    for nivel, d in ARMAS.items():
        im, talla = icono('arma', nivel), d.get('talla', .6)
        if 'corte' in d:
            im = recortar(im, d['corte'])
        if d.get('voltear'):
            im = im.transpose(Image.FLIP_LEFT_RIGHT)
        n = contorno(en_mano(im, d['mango'], d['giro'], talla))
        n[tapa, 3] = 0
        guardar(encima(n, n[:, ::-1]) if d.get('dos') else n, f'z{nivel}-arma')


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
    armas()
    cinta()
