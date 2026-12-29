"""El muñeco de cada jugador (App\\Support\\Muneco): el cuerpo, con el pelo, los ojos y la ropa en cada color, y las piezas de los
equipamientos para ponerle encima.

Uso: python -I resources/heroes/muneco.py [equipamiento ...]   (sin nombres, hace todo)

Lee storage/app/heroes-originales: base.jpeg (el muñeco sin nada) y {equipamiento}.jpeg. Son imágenes de IA de 1024 x 1024 del mismo muñeco,
en la misma pose, tamaño y lugar, sobre magenta y con el equipamiento completo; de ahí se recorta cada pieza. El arma va en la mano de
la izquierda, y los dos guantes salen del de la derecha; en {equipamiento}-puno, la mano de la izquierda es la que agarra el arma, y en {equipamiento}-agarre,
la misma para cualquier otra arma (mano-agarre, sin guantes). Deja una imagen por capa en storage/app/public/heroes/muneco.
Ni las originales ni las capas van al repo (ver instalar.py).
"""
import glob
import os
import site
from collections import deque
from concurrent.futures import ProcessPoolExecutor

import sys
sys.path.append(site.getusersitepackages())
import numpy as np
from PIL import Image, ImageDraw, ImageFilter

RAIZ = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', '..')
ORIGINALES = os.path.join(RAIZ, 'storage', 'app', 'heroes-originales')
SALIDA = os.path.join(RAIZ, 'storage', 'app', 'public', 'heroes', 'muneco')
CAJA = (20, 40, 1004, 952)
PIXEL = 4  # cada píxel del dibujo ocupa 4 x 4 en la imagen: se guarda uno por uno (al doble), así queda nítido

# Los mismos nombres que en App\Support\Muneco. (sombra, medio, luz)
PELO = {
    'negro': ('#17151c', '#36323d', '#6b6675'), 'castano': ('#2e1a10', '#6b4226', '#b07a48'), 'rubio': ('#7a4d12', '#dba63a', '#ffe58a'),
    'pelirrojo': ('#5a1608', '#c2441a', '#ff9350'), 'blanco': ('#6b7284', '#c3cad8', '#ffffff'), 'azul': ('#101f5c', '#2f62d6', '#86b8ff'),
    'verde': ('#0c3a20', '#2a9150', '#8fe39a'), 'rosa': ('#6e1a4c', '#e0609f', '#ffb9d8'), 'violeta': ('#2c1257', '#7a3cc4', '#c79bff'),
    'rojo': ('#4c0713', '#bd1a2c', '#ff6a6a'),
}
OJOS = {
    'marron': '#8a4f24', 'azul': '#2f7df0', 'celeste': '#45d0f5', 'verde': '#2fb457', 'dorado': '#f0b41e', 'rojo': '#ea2b2b', 'violeta': '#a045ee', 'rosa': '#f25ba6',
}
ROPA = {
    'blanca': ('#85827c', '#d8d4ca', '#ffffff'), 'negra': ('#121216', '#34343e', '#666674'), 'gris': ('#3d434e', '#838b99', '#c3cad6'),
    'roja': ('#4a0a10', '#b8242c', '#f0605a'), 'azul': ('#122458', '#2f59b8', '#74a2f2'), 'celeste': ('#17505f', '#3aa9c4', '#96e6f5'),
    'verde': ('#12381d', '#2f8344', '#7cc97f'), 'amarilla': ('#7a5410', '#dba52a', '#ffe07a'), 'naranja': ('#6e2a08', '#d8691c', '#ffad62'),
    'violeta': ('#2b1550', '#6f3cb0', '#b487ea'), 'rosa': ('#6b2148', '#d65f97', '#ffb0d0'), 'marron': ('#33200f', '#75502e', '#b4875a'),
}
PIEL = ('#8a4a2c', '#e8a878', '#ffd2a8')
CINTO = ('#2a170c', '#5f3a1f', '#96643a')


def espejo(poligono):
    return [(1024 - x, y) for x, y in poligono]


# Cortes, en píxeles de la imagen de 1024
CABEZA = [(320, 160), (710, 160), (710, 360), (672, 430), (628, 443), (592, 468), (573, 494), (453, 494), (432, 468), (396, 443), (355, 430), (320, 360)]
ABERTURA = [(405, 300), (620, 300), (620, 440), (585, 489), (440, 489), (405, 440)]  # lo que se ve de la cabeza con un casco puesto
GUANTE = [(630, 590), (650, 575), (735, 560), (735, 535), (810, 535), (810, 770), (668, 770), (655, 700), (646, 650)]
BOTAS = [[(320, 1000), (320, 772), (500, 772), (500, 1000)], [(704, 1000), (704, 772), (524, 772), (524, 1000)]]
MENTON = [(657, 415), (645, 442), (612, 482), (585, 502), (573, 502), (560, 486), (468, 486), (450, 502), (432, 502), (400, 470), (375, 442), (365, 415)]
CASCO = [(262, 30), (762, 30), (762, 335), (700, 385)] + MENTON + [(325, 385), (262, 335)]
PUNO = [(262, 722), (285, 700), (318, 712), (318, 745)]
POMO = [(330, 690), (348, 650), (372, 626), (400, 628), (396, 665), (350, 712)]

# Por dónde pasa el mango en casi todos los dibujos, y la mano que lo agarra en el del orco: sirve de molde, en otro color, para la mano sin
# guantes y para los guantes que en su dibujo no agarran un mango
MANGO = [(262, 722), (285, 700), (335, 658), (352, 676), (318, 712), (286, 742)]
MANO = [(238, 661), (300, 661), (314, 652), (332, 654), (352, 680), (352, 752), (238, 752)]
PALMA = [(284, 752), (284, 744), (322, 706), (322, 752)]
PUNO_ENTERO = [(236, 640), (360, 640), (356, 728), (330, 750), (262, 750), (236, 722)]
SIN_MANGO = ['garras', 'hierro', 'karateka', 'patriota', 'sol', 'espectral', 'huesos', 'demoniaco', 'murcielago', 'ninja']

# casco: el corte, si no es el común. tope: desde qué altura puede haber pelo o cara en la abertura. abierto: se ve toda la cabeza.
# vincha: del corte queda solo lo que no es pelo. metal: hasta qué luz es sombra de adentro del casco, si el casco es gris. rodilla: dónde empiezan las botas, con sus rodilleras (si no, 772).
# correr: cuánto se mueve cada parte del arma con otra mano, si en su dibujo la agarra en otro lugar (en -suelta).
# falda: lo que cuelga de la armadura por delante de las botas.
# simetrico: la abertura es igual de los dos lados. pie: hasta dónde llega el pie para afuera (si no, 320)
EQUIPOS = {
    'glacial': {'rodilla': 754, 'tope': 335, 'arma': [
        [(20, 1010), (20, 930), (190, 735), (222, 745), (215, 670), (245, 670), (262, 700), (285, 705), (310, 725), (342, 765), (342, 795), (300, 790), (250, 815), (80, 1010)],
        [(308, 690), (322, 655), (340, 630), (376, 630), (376, 668), (352, 690), (330, 705)]]},
    'celestial': {'rodilla': 756, 'tope': 335, 'arma': [
        [(20, 960), (20, 890), (145, 790), (135, 720), (195, 705), (215, 755), (262, 705), (285, 730), (250, 770), (310, 800), (310, 845), (230, 865), (60, 960)],
        [(318, 665), (392, 588), (404, 598), (400, 622), (335, 690)]]},
    'garras': {'rodilla': 746, 'tope': 335, 'casco': [(310, 30), (715, 30), (715, 395), (690, 405)] + MENTON + [(335, 405), (310, 395)], 'arma': [
        [(150, 900), (150, 780), (200, 650), (235, 600), (255, 560), (300, 545), (385, 600), (383, 650), (345, 690), (345, 745), (320, 765), (290, 890)]]},
    'demoniaco': {'rodilla': 756, 'tope': 345, 'casco': [(262, 30), (762, 30), (762, 335), (690, 340), (682, 400)] + MENTON + [(342, 400), (334, 340), (262, 335)], 'arma': [
        [(20, 960), (20, 900), (190, 740), (190, 680), (240, 675), (262, 700), (285, 712), (318, 745), (320, 815), (285, 825), (230, 835), (60, 960)],
        [(320, 690), (330, 650), (366, 648), (368, 676), (345, 692)]]},
    'dragon': {'rodilla': 756, 'tope': 355, 'arma': [
        [(30, 960), (30, 690), (220, 685), (225, 760), (262, 712), (290, 735), (240, 780), (315, 790), (315, 870), (200, 965)],
        [(318, 680), (345, 630), (385, 608), (396, 628), (370, 662), (340, 700)]]},
    'karateka': {'rodilla': 760, 'casco': None, 'arma': [[(165, 580), (230, 550), (290, 575), (345, 580), (366, 660), (352, 745), (300, 770), (165, 745)]]},
    'espectral': {'rodilla': 756, 'tope': 365, 'arma': [
        [(20, 880), (20, 540), (80, 470), (235, 465), (235, 560), (290, 672), (262, 692), (190, 600), (150, 625), (110, 880)], [(305, 742), (335, 728), (362, 770), (362, 822), (340, 812)]]},
    'faraon': {'rodilla': 752, 'tope': 312, 'casco': [
        (270, 30), (755, 30), (755, 420), (700, 440), (668, 470), (664, 560), (595, 560), (597, 500), (560, 487), (465, 487), (427, 500), (429, 560), (360, 560), (355, 470), (325, 440), (270, 420)], 'arma': [
        [(20, 920), (20, 840), (200, 760), (240, 685), (262, 712), (300, 735), (322, 755), (322, 785), (270, 795), (180, 910)], [(318, 690), (335, 660), (366, 638), (386, 650), (350, 702)]]},
    'hierro': {'rodilla': 744, 'tope': 335, 'casco': [(300, 30), (735, 30), (735, 300), (715, 420), (690, 442)] + MENTON[1:-1] + [(335, 442), (312, 420), (300, 300)], 'arma': [
        [(80, 890), (80, 790), (170, 700), (205, 635), (242, 635), (262, 672), (350, 675), (360, 730), (300, 765), (230, 835), (140, 890)]]},
    'luna': {'tope': 335, 'casco': [
        (262, 30), (762, 30), (762, 480), (735, 518), (700, 505), (690, 440), (655, 440), (640, 492), (612, 482), (585, 489), (470, 486), (440, 489), (425, 502), (395, 492), (372, 440), (335, 440), (330, 515), (295, 518), (262, 480)], 'arma': [
        [(30, 935), (30, 885), (230, 720), (230, 690), (262, 692), (285, 712), (315, 740), (315, 770), (290, 770), (180, 880), (80, 935)], [(318, 690), (352, 640), (378, 636), (382, 655), (340, 706)]]},
    'ninja': {'abierto': True, 'casco': [
        (330, 30), (690, 30), (690, 325), (800, 330), (800, 395), (765, 492), (725, 484), (668, 400), (655, 352), (640, 338), (560, 326), (500, 322), (440, 326), (370, 342), (330, 352)], 'arma': [
        [(55, 885), (55, 830), (130, 740), (95, 625), (230, 690), (255, 715), (290, 720), (345, 655), (378, 648), (372, 676), (330, 732), (300, 760), (340, 885), (330, 895), (215, 820)]]},
    'murcielago': {'rodilla': 750, 'tope': 378, 'arma': [
        [(95, 905), (95, 770), (160, 735), (215, 700), (240, 680), (262, 705), (290, 735), (290, 840), (180, 855), (115, 905)], [(326, 668), (345, 648), (397, 664), (397, 686), (350, 700)]]},
    'patriota': {'rodilla': 756, 'tope': 352, 'reflejar': True, 'casco': [(330, 30), (775, 30), (775, 390), (700, 390)] + MENTON + [(345, 385), (330, 335)], 'arma': [
        [(135, 660), (165, 555), (265, 488), (365, 525), (412, 640), (402, 745), (335, 822), (250, 835), (165, 775)]]},
    'arana': {'tope': 335, 'simetrico': True, 'rodilla': 752, 'casco': [
        (262, 30), (762, 30), (762, 408), (668, 408), (652, 430), (628, 462), (590, 494), (578, 494), (566, 486), (462, 486), (446, 494), (434, 494), (396, 462), (372, 430), (356, 408), (262, 408)], 'arma': [
        [(90, 880), (90, 780), (135, 755), (240, 700), (285, 690), (300, 715), (200, 835), (170, 880)], [(322, 690), (335, 650), (360, 625), (378, 632), (374, 660), (345, 705)]]},
    'huesos': {'correr': [(20, 4), (0, 8)], 'rodilla': 720, 'tope': 338, 'simetrico': True, 'pie': 306, 'casco': [(262, 30), (762, 30), (762, 335), (700, 385)] + espejo([
        (372, 408), (396, 412), (408, 436), (424, 466), (430, 486), (446, 494), (458, 492), (466, 482)]) + [
        (466, 482), (458, 492), (446, 494), (430, 486), (424, 466), (408, 436), (396, 412), (372, 408), (325, 385), (262, 335)], 'arma': [
        [(20, 975), (20, 925), (110, 780), (170, 735), (180, 675), (228, 672), (232, 692), (262, 703), (283, 692), (286, 712), (274, 733), (308, 756), (308, 780), (275, 800), (245, 830), (60, 975)],
        [(306, 676), (335, 652), (352, 640), (352, 621), (390, 619), (390, 654), (362, 662), (318, 690)]]},
    # Los de las skins: todos empuñan igual, el arma va hasta el PUNO y asoma por POMO
    'guardiana': {'rodilla': 748, 'tope': 335, 'arma': [[(85, 920), (85, 830), (130, 775), (190, 770)] + PUNO + [(240, 812), (232, 890), (165, 915)], POMO]},
    'inquisidor': {'rodilla': 752, 'tope': 335, 'arma': [[(95, 910), (95, 740), (205, 745)] + PUNO + [(265, 790), (268, 905)], POMO]},
    'bruto': {'rodilla': 760, 'tope': 335, 'arma': [[(70, 945), (70, 725), (175, 720), (212, 765)] + PUNO + [(240, 800), (295, 835), (295, 935)], POMO]},
    'caudillo': {'rodilla': 754, 'tope': 335, 'metal': 52, 'casco': [(262, 30), (762, 30), (762, 335), (700, 385), (657, 415), (632, 446), (612, 470)] + MENTON[3:-3] + [(412, 470), (392, 446), (365, 415), (325, 385), (262, 335)],
        'arma': [[(85, 955), (85, 735), (205, 730), (212, 765)] + PUNO + [(262, 790), (300, 775), (320, 785), (318, 860), (250, 950)], POMO]},
    'magister': {'rodilla': 746, 'tope': 335, 'arma': [[(70, 945), (70, 720), (175, 715), (215, 735)] + PUNO + [(290, 765), (300, 850), (295, 945)], POMO]},
    'serafin': {'rodilla': 748, 'tope': 335, 'casco': [(240, 30), (784, 30), (784, 412), (645, 412), (632, 440), (606, 482)] + MENTON[3:-3] + [(418, 482), (392, 440), (379, 412), (240, 412)],
        'arma': [[(60, 945), (60, 725), (175, 715), (215, 735)] + PUNO + [(280, 775), (285, 835), (270, 945)], POMO]},
    'orco': {'rodilla': 748, 'tope': 335, 'arma': [[(90, 950), (90, 735), (205, 735), (212, 765)] + PUNO + [(262, 790), (300, 780), (318, 785), (318, 860), (250, 950)], POMO]},
    'dorado': {'rodilla': 764, 'abierto': True, 'vincha': True, 'casco': [(338, 220), (690, 220), (690, 300), (640, 318), (512, 372), (384, 318), (338, 300)], 'arma': [
        [(80, 930), (80, 880), (190, 780), (262, 720), (285, 695), (318, 695), (318, 722), (235, 800), (235, 830), (130, 930)], [(335, 690), (340, 660), (395, 600), (408, 610), (404, 645), (355, 690)]]},
    'samurai': {'rodilla': 768, 'tope': 355, 'casco': [
        (262, 30), (762, 30), (762, 465), (680, 465), (640, 435), (625, 455), (585, 489), (560, 497), (465, 497), (440, 489), (400, 455), (385, 435), (345, 465), (262, 465)], 'arma': [
        [(45, 920), (45, 870), (190, 780), (245, 740), (240, 700), (255, 690), (285, 695), (322, 735), (322, 760), (290, 775), (180, 875), (110, 915)], [(328, 700), (335, 665), (365, 628), (392, 628), (392, 655), (355, 712)]]},
    'espartano': {'rodilla': 742, 'tope': 335, 'simetrico': True, 'falda': [(447, 730), (577, 730), (577, 778), (550, 795), (512, 825), (474, 795), (447, 778)],
        'casco': [(262, 30), (762, 30), (762, 300), (657, 390), (645, 432), (624, 464), (602, 500), (586, 514), (572, 512), (568, 494), (560, 486)] + espejo([
            (560, 486), (568, 494), (572, 512), (586, 514), (602, 500), (624, 464), (645, 432), (657, 390), (762, 300)]),
        'arma': [[(20, 965), (20, 900), (90, 830), (200, 745), (212, 712), (240, 712)] + PUNO + [(290, 770), (290, 795), (200, 880), (80, 965)],
                 [(330, 690), (338, 650), (372, 646), (374, 670), (358, 700), (364, 780), (322, 784), (322, 745), (334, 735), (334, 712)]]},
    'sol': {'tope': 335, 'rodilla': 738, 'casco': [(262, 30), (762, 30), (762, 335), (680, 385), (678, 446), (640, 470)] + MENTON[2:-3] + [(384, 470), (346, 446), (344, 385), (262, 335)], 'arma': [[(165, 565), (240, 560), (290, 575), (345, 600), (366, 660), (350, 740), (300, 765), (165, 760)]]},
    'trueno': {'tope': 345, 'metal': 52, 'rodilla': 752, 'casco': [
        (262, 30), (762, 30), (762, 335), (690, 385), (690, 432), (645, 448), (622, 478), (590, 514), (570, 512), (562, 486), (466, 486), (455, 512), (436, 514), (402, 478), (378, 448), (334, 432), (334, 385), (262, 335)], 'arma': [
        [(60, 945), (60, 740), (130, 715), (180, 725), (212, 765), (262, 722), (285, 700), (318, 712), (318, 745), (245, 812), (290, 850), (290, 935)], [(330, 690), (348, 650), (372, 630), (398, 640), (395, 665), (350, 712)]]},
}


def espejo_de(poligono):
    return mascara(espejo(poligono))


def mascara(*poligonos):
    m = Image.new('L', (1024, 1024))
    for poligono in poligonos:
        ImageDraw.Draw(m).polygon(poligono, fill=255)
    return np.asarray(m) > 0


def abrir(archivo):
    """Sin el magenta, y sin el que se le mezcló al borde."""
    c = np.asarray(Image.open(archivo).convert('RGB').resize((1024, 1024), Image.LANCZOS)).astype(float)
    alfa = np.clip(1 - (np.minimum(c[..., 0], c[..., 2]) - c[..., 1] - 12) / 150, 0, 1)
    limpio = (c - (1 - alfa)[..., None] * np.array([255, 0, 255])) / np.maximum(alfa, .05)[..., None]
    return np.dstack([np.clip(limpio, 0, 255), alfa * 255])


def con(im, m):
    im = im.copy()
    im[..., 3] *= m
    return im


def achicar(im):
    x0, y0, x1, y1 = CAJA
    c = im[y0:y1, x0:x1]
    # De cada cuadradito, el promedio del centro: en los bordes el jpeg lo mezcla con los de al lado
    c = c.reshape((y1 - y0) // PIXEL, PIXEL, (x1 - x0) // PIXEL, PIXEL, 4)[:, 1:3, :, 1:3]
    a = c[..., 3:] / 255
    peso = a.sum((1, 3))
    color = (c[..., :3] * a).sum((1, 3)) / np.maximum(peso, .01)
    return Image.fromarray(np.dstack([np.clip(color, 0, 255), (peso > 2) * 255]).astype('uint8'), 'RGBA')


def sin_manchas(im):
    """Borra los pedacitos sueltos que quedaron de lo que estaba al lado."""
    c = np.array(im)
    falta = c[..., 3] > 0
    pedazos = []
    alto, ancho = falta.shape
    for y, x in zip(*np.nonzero(falta)):
        if not falta[y, x]:
            continue
        falta[y, x] = False
        pedazo = [(y, x)]
        for v, u in pedazo:
            for q, p in ((v + 1, u), (v - 1, u), (v, u + 1), (v, u - 1)):
                if 0 <= q < alto and 0 <= p < ancho and falta[q, p]:
                    falta[q, p] = False
                    pedazo.append((q, p))
        pedazos.append(pedazo)
    minimo = max(map(len, pedazos), default=0) * .04
    for pedazo in pedazos:
        if len(pedazo) < minimo:
            for v, u in pedazo:
                c[v, u, 3] = 0
    return Image.fromarray(c, 'RGBA')


def guardar(im, nombre, limpio=False):
    im = achicar(im)
    im = sin_manchas(im) if limpio else im
    im.resize((im.width * 2, im.height * 2), Image.NEAREST).save(os.path.join(SALIDA, nombre + '.webp'), lossless=True, method=6)


def rgb(color):
    return np.array([int(color[i:i + 2], 16) for i in (1, 3, 5)], float)


def tenir(im, colores, desde, hasta):
    """El mismo dibujo en otro color: de lo oscuro a lo claro, según las luces que tenía."""
    luz = np.clip((im[..., :3] @ np.array([.3, .59, .11]) - desde) / (hasta - desde), 0, 1)[..., None]
    sombra, medio, claro = (rgb(c) for c in colores)
    im = im.copy()
    im[..., :3] = np.where(luz < .5, sombra + (medio - sombra) * luz * 2, medio + (claro - medio) * (luz * 2 - 1))
    return im


def seguidos(semillas, permitido):
    """Lo permitido que toca a las semillas."""
    hecho = semillas.copy()
    cola = deque(zip(*np.nonzero(semillas)))
    while cola:
        y, x = cola.popleft()
        for v, u in ((y + 1, x), (y - 1, x), (y, x + 1), (y, x - 1)):
            if 0 <= v < 1024 and 0 <= u < 1024 and permitido[v, u] and not hecho[v, u]:
                hecho[v, u] = True
                cola.append((v, u))
    return hecho


def partes(im):
    r, g, b = im[..., 0], im[..., 1], im[..., 2]
    luz = im[..., :3] @ np.array([.3, .59, .11])
    saturacion = im[..., :3].max(-1) - im[..., :3].min(-1)
    piel = (r > 165) & (r - g > 32) & (r - g < 100) & (b > 85) & (r - b > 62)
    return luz, saturacion, piel


def agarre(im, tonos):
    """El brazo de la izquierda de im, con la mano cerrada sobre un mango."""
    molde = abrir(os.path.join(ORIGINALES, 'orco.jpeg'))
    contorno = partes(molde)[0] < 24
    molde = np.where(contorno[..., None], molde, tenir(molde, tonos, 24, 88))
    molde = con(molde, ~mascara(*EQUIPOS['orco']['arma']) | mascara(PALMA))
    return con_mango(np.where(mascara(MANO)[..., None], molde, con(im, mascara(espejo(GUANTE)))))


def con_mango(im):
    """Con un pedazo de mango (el del orco) en lo que quedó vacío por donde pasa: ahí va el arma, que no siempre lo tapa entero."""
    lleno = im[..., 3] >= 128
    vacio = mascara(MANGO) & ~lleno
    adentro = np.asarray(Image.fromarray(vacio | lleno).convert('L').filter(ImageFilter.MinFilter(2 * PIXEL + 1))) > 0
    im = np.where(vacio[..., None], np.array([18, 12, 14, 255.]), im)
    im[vacio & adentro] = abrir(os.path.join(ORIGINALES, 'orco.jpeg'))[vacio & adentro]
    return im


def base():
    im = abrir(os.path.join(ORIGINALES, 'base.jpeg'))
    luz, saturacion, piel = partes(im)
    r, g, b = im[..., 0], im[..., 1], im[..., 2]
    fila = np.arange(1024)[:, None]

    # Guante y cinturón rojos: la mano pasa a color piel y el cinturón a cuero
    rojo = (r - g > 45) & (r - b > 40) & ~piel & (luz > 22)
    mano = mascara(GUANTE)
    im = np.where((rojo & mano)[..., None], tenir(im, PIEL, 25, 120), im)
    cinto = rojo & mascara([(330, 600), (690, 600), (690, 775), (330, 775)]) & ~mano
    im = np.where(cinto[..., None], tenir(im, CINTO, 25, 120), im)
    # El otro brazo es el espejo de este: el original tiene una bola de energía en la mano
    brazo = mascara([(0, 555), (398, 555), (384, 640), (372, 700), (352, 770), (0, 770)])
    im = np.where(brazo[..., None], im[:, ::-1], im)

    guardar(agarre(im, PIEL), 'mano-agarre', limpio=True)
    luz, saturacion, piel = partes(im)
    cabeza = mascara(CABEZA)
    ojos = mascara([(436, 386), (492, 386), (492, 436), (436, 436)], [(532, 386), (588, 386), (588, 436), (532, 436)]) & (luz < 75) & (fila > 398)
    pelo = cabeza & (saturacion < 48) & (luz > 33) & ~piel & ~ojos & (fila < 440)
    ropa = ~cabeza & (saturacion < 75) & (luz > 62) & ~piel & (fila < 755) & ~mascara(GUANTE, espejo(GUANTE)) & ~cinto
    iris = ojos & (fila > 410)

    piernas = (fila >= 740) & mascara([(328, 0), (696, 0), (696, 1023), (328, 1023)])
    sin_vendas = (fila < 756) | ~piernas
    cuerpo = ~cabeza
    capas = {'piernas': con(im, piernas & cuerpo), 'cuerpo': con(im, cuerpo & (fila <= 765) & sin_vendas), 'cabeza': con(im, cabeza)}
    abertura = mascara(ABERTURA)
    for nombre, capa in capas.items():
        guardar(capa, nombre)
    # Con una armadura puesta, sin las puntas de la túnica que le asomarían a los costados de la cadera
    puntas = [(394, 585), (410, 585), (410, 790), (346, 790), (352, 742), (368, 700), (382, 640)]
    sin_puntas = ~mascara(puntas, espejo(puntas))
    guardar(con(capas['cuerpo'], sin_puntas), 'cuerpo-armadura', limpio=True)
    # Y sin la mano que agarra el arma, para cuando va la del guante (-puno), que es más chica
    sin_mano = np.asarray(Image.fromarray(mascara(espejo(GUANTE))).convert('L').filter(ImageFilter.MinFilter(4 * PIXEL + 1))) == 0
    guardar(con(capas['cuerpo'], sin_mano), 'cuerpo-puno')
    guardar(con(capas['cuerpo'], sin_puntas & sin_mano), 'cuerpo-armadura-puno', limpio=True)
    guardar(con(tenir(im, ROPA['negra'], 70, 225), ropa & sin_puntas), 'ropa-armadura', limpio=True)
    guardar(con(im, cabeza & abertura), 'cabeza-casco')
    for color, tonos in PELO.items():
        tenido = con(tenir(im, tonos, 34, 92), pelo)
        guardar(tenido, f'pelo-{color}')
        guardar(con(tenido, abertura), f'pelo-{color}-casco')
    for color, tono in OJOS.items():
        ojo = con(im, iris)
        ojo[..., :3] = np.where((fila > 422)[..., None], rgb(tono) * .6 + 102, rgb(tono))
        guardar(ojo, f'ojos-{color}')
    for color, tonos in ROPA.items():
        tenida = con(tenir(im, tonos, 70, 225), ropa)
        guardar(tenida, f'ropa-{color}')


def equipo(nombre):
    datos = EQUIPOS[nombre]
    im = abrir(os.path.join(ORIGINALES, nombre + '.jpeg'))
    luz, saturacion, piel = partes(im)
    fila = np.arange(1024)[:, None]
    corte = datos.get('casco', CASCO)
    casco = mascara(corte) if corte else mascara(CABEZA)
    arma, guante, botas = mascara(*datos['arma']), mascara(GUANTE), mascara(*BOTAS)
    if 'rodilla' in datos:
        pie = datos.get('pie', 320)
        botas = mascara(*([({320: pie, 704: 1024 - pie}.get(x, x), datos['rodilla'] if y == 772 else y) for x, y in bota] for bota in BOTAS))
    otra_mano = mascara(espejo(GUANTE)) | mascara([(0, 585), (300, 585), (300, 1000), (0, 1000)])

    if corte:
        # La abertura del casco queda transparente: ahí se ve la cara del muñeco, con su pelo y sus ojos
        if not datos.get('abierto'):
            cara = seguidos(mascara([(490, 440), (535, 440), (535, 470), (490, 470)]) & piel, piel & mascara(ABERTURA))
            columnas = np.nonzero(cara.any(0))[0]
            hueco = np.zeros((1024, 1024), bool)
            for x in columnas:
                ys = np.nonzero(cara[:, x])[0]
                hueco[ys.min():ys.max() + 1, x] = True
            oscuro = (saturacion < 45) & (luz < datos.get('metal', 105)) & (luz > 26) & mascara(ABERTURA) & (fila > datos['tope'])
            ojos = mascara([(436, 386), (588, 386), (588, 436), (436, 436)]) & (saturacion < 60) & (luz < 90)
            hueco |= seguidos(hueco, oscuro | ojos)
            if datos.get('simetrico'):
                hueco |= hueco[:, ::-1]
            casco &= ~hueco
        if datos.get('vincha'):
            oro = casco & (saturacion > 45)
            borde = np.asarray(Image.fromarray(oro).convert('L').filter(ImageFilter.MaxFilter(11))) > 0
            casco &= oro | (borde & (luz < 33))
        guardar(con(im, casco), f'{nombre}-casco', limpio=True)
    guardar(con(im, arma), f'{nombre}-arma', limpio=True)
    if 'correr' in datos:
        # Para otra mano: cada parte corrida hasta el lugar donde agarran las demás
        suelta = np.zeros_like(im)
        for parte, corrida in zip(datos['arma'], datos['correr']):
            parte = np.roll(con(im, mascara(parte)), corrida[::-1], (0, 1))
            parte[:732, 316:332, 3] = 0  # el pulgar
            suelta = np.where((parte[..., 3] > 0)[..., None], parte, suelta)
        guardar(suelta, f'{nombre}-suelta', limpio=True)
    mano = con(im, guante)
    guardar(np.where((mano[..., 3] > 0)[..., None], mano, mano[:, ::-1]), f'{nombre}-guantes', limpio=True)
    # Sigue un poco por debajo del arma, que va encima
    debajo = np.asarray(Image.fromarray(arma).convert('L').filter(ImageFilter.MinFilter(4 * PIXEL + 1))) > 0
    guardar(con(im, guante | (otra_mano & ~debajo)), f'{nombre}-puno', limpio=True)
    # Los colores de su propia mano: los de las sombras, los del medio y los de las luces
    abajo = mano[espejo_de(MANO) & (mano[..., 3] > 200) & (luz > 22)]
    abajo = abajo[np.argsort(abajo[:, :3] @ np.array([.3, .59, .11])), :3]
    tonos = ['#%02x%02x%02x' % tuple(int(v) for v in np.median(parte, 0)) for parte in (abajo[:len(abajo) // 5], abajo[len(abajo) * 2 // 5:len(abajo) * 3 // 5], abajo[-len(abajo) // 12:])]
    if nombre in SIN_MANGO:
        izquierda = agarre(mano[:, ::-1], tonos)
    else:
        palma = mascara(PALMA) & (set(PUNO) <= set(datos['arma'][0]))  # en estos se la llevó el corte del arma
        izquierda = con_mango(con(im, mascara(espejo(GUANTE)) & (~debajo | palma) & ((fila < 650) | mascara(PUNO_ENTERO))))
    guardar(np.where((mano[..., 3] > 0)[..., None], mano, izquierda), f'{nombre}-agarre', limpio=True)
    # Lo del medio, hasta donde empiezan casi todas las botas, es el faldón de la armadura
    botas &= ~(mascara([(478, 0), (546, 0), (546, 1023), (478, 1023)]) & (fila < 772))
    falda = mascara(datos['falda']) if 'falda' in datos else np.zeros((1024, 1024), bool)
    botas &= ~arma & ~guante & ~otra_mano & ~falda
    guardar(con(im, botas), f'{nombre}-botas', limpio=True)
    # Y la armadura sigue un píxel por debajo de los guantes, que van encima
    guante, otra_mano = (np.asarray(Image.fromarray(m).convert('L').filter(ImageFilter.MinFilter(4 * PIXEL + 1))) > 0 for m in (guante, otra_mano))
    armadura = con(im, ~(mascara(corte) if corte else casco) & ~arma & ~guante & ~otra_mano & (fila > 390) & ((fila < 795) | falda) & ~botas)
    if datos.get('reflejar'):
        armadura = np.where(mascara([(0, 390), (420, 390), (400, 1000), (0, 1000)])[..., None], armadura[:, ::-1], armadura)
    guardar(armadura, f'{nombre}-armadura', limpio=True)
    print(nombre)


if __name__ == '__main__':
    os.makedirs(SALIDA, exist_ok=True)
    for vieja in glob.glob(os.path.join(SALIDA, 'caras', '*.webp')):  # las arma el juego con estos dibujos
        os.remove(vieja)
    nombres = [os.path.splitext(os.path.basename(f))[0] for f in sorted(glob.glob(os.path.join(ORIGINALES, '*.*')))]
    with ProcessPoolExecutor(4) as grupo:
        pedidos = sys.argv[1:]
        tareas = ([] if pedidos else [grupo.submit(base)]) + [grupo.submit(equipo, n) for n in nombres if n in (pedidos or EQUIPOS)]
        for tarea in tareas:
            tarea.result()
