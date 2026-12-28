"""Los iconos de los equipamientos que vienen con las skins de elie automata: se recortan de su hoja "loot drops".

Uso: python -I resources/equipado/iconos_autor.py [--hojas <carpeta>]

Lee storage/app/heroes-originales/hojas/{skin}.png y deja los iconos en storage/app/public/posts/botin, que no va al repo (es público y la
licencia no deja repartirlos sueltos): en el hosting se suben a mano. Con --hojas arma además, por cada uno, la imagen con sus piezas
para pedir el dibujo puesto en el muñeco (resources/heroes/muneco.py).
"""
import os
import site
import sys

sys.path.append(site.getusersitepackages())
import numpy as np
from PIL import Image, ImageDraw, ImageFilter

RAIZ = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', '..')
ORIGINALES = os.path.join(RAIZ, 'storage', 'app', 'heroes-originales')
SALIDA = os.path.join(RAIZ, 'storage', 'app', 'public', 'posts', 'botin')

# skin: (columnas, filas, {pieza: (columna, fila)}). Las que faltan no vienen en su hoja
HOJAS = {
    'demonio': ([(125, 392), (466, 732), (805, 1072), (1147, 1413)], [(306, 548), (658, 885)],
                dict(casco=(1, 0), armadura=(0, 1), arma=(0, 0), guantes=(1, 1), botas=(3, 1), reliquia=(2, 0))),
    'orco': ([(72, 362), (418, 708), (762, 1055), (1107, 1405)], [(208, 486), (612, 878)],
             dict(casco=(1, 0), armadura=(3, 0), arma=(0, 0), guantes=(0, 1), botas=(3, 1), reliquia=(2, 1))),
    'guardiana': ([(125, 403), (462, 740), (800, 1078), (1137, 1413)], [(238, 500), (610, 884)],
                  dict(casco=(3, 1), armadura=(2, 0), arma=(0, 0), guantes=(3, 0), botas=(2, 1), reliquia=(1, 1))),
    'inquisidor': ([(186, 418), (566, 816), (945, 1220), (1332, 1590)], [(231, 432), (556, 770)],
                   dict(casco=(0, 0), armadura=(2, 0), guantes=(3, 0), botas=(1, 1), reliquia=(2, 1))),
    'bruto': ([(92, 395), (446, 745), (795, 1094), (1147, 1440)], [(278, 512), (640, 876)],
              dict(casco=(1, 0), armadura=(0, 1), guantes=(2, 0), botas=(1, 1), reliquia=(2, 1))),
    'caudillo': ([(84, 366), (450, 732), (814, 1096), (1172, 1456)], [(212, 462), (604, 862)],
                 dict(armadura=(1, 0), arma=(0, 0), guantes=(3, 0), botas=(3, 1), reliquia=(2, 1))),
    'magister': ([(66, 376), (434, 742), (800, 1106), (1162, 1474)], [(206, 476), (594, 860)],
                 dict(armadura=(2, 0), arma=(1, 0), guantes=(3, 0), botas=(3, 1), reliquia=(0, 0))),
    'serafin': ([(38, 336), (368, 646), (680, 942), (988, 1256)], [(276, 562), (676, 988)],
                dict(casco=(1, 0), armadura=(2, 1), arma=(0, 0), guantes=(1, 1), reliquia=(2, 0))),
}

# Los que ya están en el juego (App\Support\Equipamiento): skin => (clave, color del halo, piezas que salen del dibujo puesto en el muñeco
# porque en la hoja no están o son otra cosa)
EQUIPOS = {
    'demonio': ('huesos', (225, 30, 45), ['casco']),
    'orco': ('orco', (210, 90, 30), []),
    'guardiana': ('guardiana', (90, 180, 255), ['casco']),
    'inquisidor': ('inquisidor', (200, 140, 60), ['arma']),
    'bruto': ('bruto', (255, 110, 20), ['casco', 'armadura', 'arma']),
    'caudillo': ('caudillo', (120, 200, 255), ['casco', 'armadura']),
    'magister': ('magister', (255, 190, 40), ['casco', 'armadura']),
    'serafin': ('serafin', (255, 215, 130), ['casco', 'armadura', 'botas']),
}


def pedazos(m):
    m = m.copy()
    lista = []
    for y, x in np.argwhere(m):
        if not m[y, x]:
            continue
        m[y, x] = False
        pedazo = [(y, x)]
        for v, u in pedazo:
            for q, p in ((v + 1, u), (v - 1, u), (v, u + 1), (v, u - 1)):
                if 0 <= q < m.shape[0] and 0 <= p < m.shape[1] and m[q, p]:
                    m[q, p] = False
                    pedazo.append((q, p))
        lista.append(np.array(pedazo))
    return lista


def cortar(celda, rayos=False):
    """La pieza sin el fondo azul oscuro ni lo que asome del marco."""
    c = np.asarray(celda.convert('RGB')).astype(int)
    alto, ancho = c.shape[:2]
    luz = c.max(2)
    m = (luz > 72) | ((c[..., 0] > c[..., 2] + 6) & (luz > 26)) | ((luz > 44) & (luz - c.min(2) < 16))
    y, x = np.mgrid[:alto, :ancho]
    m &= np.minimum(x, ancho - 1 - x) + np.minimum(y, alto - 1 - y) > 34
    m = np.asarray(Image.fromarray(m).convert('L').filter(ImageFilter.MaxFilter(5)).filter(ImageFilter.MinFilter(5))) > 0
    partes = pedazos(m)
    mayor = max(map(len, partes))
    forma = np.zeros((alto, ancho), bool)
    for p in partes:
        cy, cx = p.mean(0)
        cy, cx = min(cy, alto - cy), min(cx, ancho - cx)
        en_borde = p.min() < 4 or p[:, 0].max() > alto - 5 or p[:, 1].max() > ancho - 5
        if len(p) == mayor or (len(p) > 30 and not en_borde and min(cy, cx) > 16 and max(cy, cx) > 48):  # sin las puntas del marco
            forma[p[:, 0], p[:, 1]] = True
    for p in pedazos(~forma):  # los agujeros chicos son sombras; los grandes, el hueco de un collar
        if len(p) < 500:
            forma[p[:, 0], p[:, 1]] = True
    alfa = Image.fromarray(forma).convert('L').filter(ImageFilter.MaxFilter(3)).filter(ImageFilter.GaussianBlur(.8))
    # Lo que llega al borde (los rayos de luz de atrás) se va apagando
    borde = np.minimum(np.minimum(x, ancho - 1 - x), np.minimum(y, alto - 1 - y))
    alfa = Image.fromarray((np.asarray(alfa) * np.clip((borde - 2) / 14, 0, 1)).astype('uint8')) if rayos else alfa
    pieza = celda.convert('RGBA')
    pieza.putalpha(alfa)
    return pieza.crop(alfa.point(lambda v: 255 * (v > 60)).getbbox())


def a_lo_ancho(pieza, lado):
    escala = lado / max(pieza.size)
    return pieza.resize((round(pieza.width * escala), round(pieza.height * escala)), Image.LANCZOS)


def icono(pieza, color):
    pieza = a_lo_ancho(pieza, 226)
    f = Image.new('RGBA', (256, 256))
    f.paste(pieza, ((256 - pieza.width) // 2, (256 - pieza.height) // 2))
    halo = Image.new('RGBA', f.size, color + (0,))
    halo.putalpha(f.getchannel('A').filter(ImageFilter.MaxFilter(7)).filter(ImageFilter.GaussianBlur(7)).point(lambda v: int(v * .75)))
    halo.alpha_composite(f)
    return halo


def sin_piel(im, equis, ys):
    """Oscurece lo que quedó de la frente en la abertura de un casco."""
    c = np.array(im)
    r, g, b = (c[..., i].astype(int) for i in range(3))
    piel = (r > 110) & (b > 60) & (g - b > 5) & (r - g > 20) & (r - g < 100) & (r - b < 130)
    piel[:ys[0]] = piel[ys[1]:] = piel[:, :equis[0]] = piel[:, equis[1]:] = False
    c[np.asarray(Image.fromarray(piel).convert('L').filter(ImageFilter.MaxFilter(9))) > 0] = (14, 9, 12, 255)
    return Image.fromarray(c)


def puesta(clave, lugar):
    """La pieza como se ve en el muñeco (la capa de muneco.py)."""
    capa = Image.open(os.path.join(RAIZ, 'storage', 'app', 'public', 'heroes', 'muneco', f'{clave}-{lugar}.webp')).convert('RGBA')
    capa = capa.resize((capa.width * 4, capa.height * 4), Image.NEAREST)
    f = Image.new('RGBA', capa.size)
    if lugar == 'arma':  # el mango entero: la punta que asoma del otro lado de la mano se corre hasta tocar lo demás
        c = np.array(capa)
        y, x = np.mgrid[:capa.height, :capa.width]
        x, y = x / 2 + 20, y / 2 + 40
        punta, resto = c.copy(), c
        punta[x < 338] = 0
        resto[(x > 324) | (x - y * 1.2 > -556)] = 0
        f.alpha_composite(Image.fromarray(punta).transform(capa.size, Image.AFFINE, (1, 0, 104, 0, 1, -86)))
        capa = Image.fromarray(resto)
    if lugar == 'botas':  # juntas
        mitad = capa.width // 2
        for i, lado in enumerate((capa.crop((0, 0, mitad, capa.height)), capa.crop((mitad, 0, capa.width, capa.height)))):
            lado = lado.crop(lado.getchannel('A').getbbox())
            f.paste(lado, (i * (lado.width + 12), 0))
        return f.crop(f.getchannel('A').getbbox())
    if lugar == 'casco':  # la abertura, oscura
        ImageDraw.Draw(f).polygon([((x - 20) * 2, (y - 40) * 2) for x, y in [(400, 335), (624, 335), (612, 410), (590, 470), (434, 470), (412, 410)]], fill=(14, 11, 14, 255))
    f.alpha_composite(capa)
    if lugar == 'casco':
        f = sin_piel(f, [(v[0] - 20) * 2 for v in ((400, 0), (624, 0))], [(v - 40) * 2 for v in (340, 484)])
    return f.crop(f.getchannel('A').getbbox())


if __name__ == '__main__':
    for skin, (columnas, filas, piezas) in HOJAS.items():
        hoja = Image.open(os.path.join(ORIGINALES, 'hojas', skin + '.png')).convert('RGBA')
        hoja = Image.alpha_composite(Image.new('RGBA', hoja.size, (2, 10, 20, 255)), hoja)
        cortes = {k: cortar(hoja.crop((columnas[x][0], filas[y][0], columnas[x][1], filas[y][1])), rayos=skin == 'bruto') for k, (x, y) in piezas.items()}
        if '--hojas' in sys.argv:
            guia = Image.new('RGB', (1200, 800), (10, 14, 24))
            for i, k in enumerate(['casco', 'armadura', 'arma', 'guantes', 'botas', 'reliquia']):
                if k in cortes:
                    p = a_lo_ancho(cortes[k], 340)
                    guia.paste(p, (i % 3 * 400 + 200 - p.width // 2, i // 3 * 400 + 200 - p.height // 2), p)
            guia.save(os.path.join(sys.argv[sys.argv.index('--hojas') + 1], skin + '.png'))
        if skin in EQUIPOS:
            clave, color, del_muneco = EQUIPOS[skin]
            cortes |= {k: puesta(clave, k) for k in del_muneco}
            for k, pieza in cortes.items():
                icono(pieza, color).save(os.path.join(SALIDA, f'{clave}-{k}.webp'), quality=90)
        print(skin, len(cortes))
