"""Las alas y las capas del personaje (App\\Support\\Cosmeticos, tipo "alas").

Uso: python -I resources/alas/instalar.py <Free_Fantasy_2D_Wings_v1.zip> [clave ...]   (con '-' en lugar del zip, solo las de ORIGINALES)

De dónde salen:
- Las de PACK, del zip "Free Fantasy 2D Wings" de Orpheus Lab Studio: ya vienen animadas.
- Las CAPAS, de las hojas de objetos de las skins que tienen una (storage/app/heroes-originales/hojas): están quietas, el vaivén lo arma
  este programa.
- Las demás, de storage/app/alas-originales/{clave}.*: una imagen con el par de alas de frente y quieto, sobre un fondo liso verde o magenta.
  Se usa la mitad derecha, espejada, y el aleteo lo arma este programa. Si el nombre empieza con "capa-", es una capa y se mueve como tela.
Deja en storage/app/public/alas {clave}.webp, {clave}-mini.webp y {clave}-quieta.webp, todas con la espalda en el mismo punto (ESPALDA).
De las capas, además, {clave}-hombros.webp: lo que va por delante, sobre los hombros y debajo de la cabeza (App\\Support\\Muneco::tramos).
Esas carpetas no van al repo: la licencia deja usarlas en el juego pero no repartirlas sueltas, y el repo es público. En el hosting se
suben a mano. Sin los dibujos el juego anda igual: no aparecen.
"""
import glob
import io
import json
import math
import importlib.util
import os
import site
import sys
import zipfile

sys.path.append(site.getusersitepackages())
import numpy as np
from PIL import Image, ImageDraw, ImageFilter

RAIZ = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', '..', 'storage', 'app')
ORIGINALES = os.path.join(RAIZ, 'alas-originales')
SALIDA = os.path.join(RAIZ, 'public', 'alas')
LIENZO = (500, 400)  # en la medida del muñeco (492 x 456). Cambiarlo obliga a cambiar .heroe-alas en app.css
ESPALDA = (250, 210)
ANCHO = 440  # de punta a punta: es lo que entra en el cuadro del inventario
CUADROS = 16

# clave: (carpeta en el zip, cuánto más ancha que ANCHO se dibuja: las que tienen chispas alrededor se miden de más)
PACK = {'cerezo': ('01_SakuraBlossom', 1), 'murcielago': ('10_ShadowBat', 1.22), 'hada': ('14_FairyPrism', 1.16)}
# clave: (skin, su mejor mitad en la hoja de la skin, si es la izquierda). La otra se hace espejando esa
CAPAS = {
    'capa-marfil': ('guardiana', (268, 608, 397, 872), False), 'capa-tormenta': ('magister', (958, 218, 1098, 478), False),
    'capa-serafin': ('serafin', (984, 684, 1150, 996), True), 'capa-norte': ('caudillo', (590, 606, 720, 866), False),
}
CAPA = (356, 230, 168)  # ancho y alto a los que se lleva cada una, y a qué altura del lienzo van los hombros
# Lo que cae sobre los hombros. El contorno en la hoja (lo de adentro del cuello queda afuera), si es del lado izquierdo, qué punto de la hoja
# va a qué punto del muñeco, y cuánto se agranda a lo ancho y a lo alto. El otro lado es el espejo
MUNECO = (492, 456)
HOMBROS = {
    'capa-marfil': ([(284, 600), (330, 606), (375, 660), (375, 706), (350, 706), (328, 698), (306, 688), (296, 687), (284, 685), (268, 689), (268, 668), (282, 668), (279, 656), (282, 642), (296, 634), (299, 624)], False, (268, 672), (246, 236), (1.3, 1.2)),
    'capa-tormenta': ([(990, 225), (1030, 235), (1055, 270), (1055, 312), (1036, 309), (1018, 299), (988, 291), (976, 286), (965, 282), (944, 298), (944, 270), (964, 270), (955, 267), (962, 255), (982, 240)], False, (944, 276), (246, 236), (1.13, 1.15)),
    'capa-serafin': ([(1050, 690), (1096, 685), (1118, 702), (1130, 708), (1142, 716), (1162, 720), (1162, 759), (1150, 755), (1138, 744), (1122, 752), (1106, 744), (1086, 753), (1068, 762), (1050, 750)], True, (1162, 727), (246, 236), (1.1, 1.15)),
    'capa-norte': ([(515, 640), (590, 605), (650, 608), (668, 625), (682, 650), (682, 668), (668, 680), (652, 676), (636, 683), (600, 694), (575, 690), (556, 694), (542, 708), (534, 722), (515, 722)], True, (664, 660), (284, 238), (.56, .8)),
}
# Las de ORIGINALES: a qué altura de las alas va la espalda, si no es la mitad (0 arriba, 1 abajo)
ALTURA = {'marcado': .9}


def ancho(cuadros):
    cajas = [c.getchannel('A').point(lambda v: 255 * (v > 120)).getbbox() for c in cuadros]
    return max(c[2] for c in cajas) - min(c[0] for c in cajas)


def en_lienzo(im, escala, punto):
    """La imagen a esa escala, con el punto sobre ESPALDA."""
    k = 1 / escala
    chica = im.convert('RGBa').resize((max(1, round(im.width * escala)), max(1, round(im.height * escala))), Image.LANCZOS).convert('RGBA')
    lienzo = Image.new('RGBA', LIENZO)
    lienzo.paste(chica, (round(ESPALDA[0] - punto[0] / k), round(ESPALDA[1] - punto[1] / k)))
    return lienzo


def del_pack(z, clave):
    carpeta, mas = PACK[clave]
    datos = next(a for a in json.loads(z.read(next(n for n in z.namelist() if n.endswith('wings.json'))))['wings'] if a['folder'] == carpeta)
    nombres = sorted(n for n in z.namelist() if f'Pairs/Frames/{carpeta}/Idle/Large/' in n and n.endswith('.png'))
    cuadros = [Image.open(io.BytesIO(z.read(n))).convert('RGBA') for n in nombres]
    escala = ANCHO * mas / ancho(cuadros)
    return [en_lienzo(c, escala, datos['sizes']['Pairs']['Large']['attach_point']) for c in cuadros], 70


def sin_fondo(archivo):
    im = Image.open(archivo).convert('RGB')
    im.thumbnail((1200, 1200), Image.LANCZOS)
    c = np.asarray(im).astype(float)
    r, g, b = c[..., 0], c[..., 1], c[..., 2]
    fondo = np.median(np.concatenate([c[:12, :12].reshape(-1, 3), c[:12, -12:].reshape(-1, 3)]), 0)
    verde = fondo[1] > max(fondo[0], fondo[2])
    # Cuánto tiene del color del fondo, y se lo saca también al borde
    tiene = g - np.maximum(r, b) if verde else np.minimum(r, b) - g
    lleno = fondo[1] - max(fondo[0], fondo[2]) if verde else min(fondo[0], fondo[2]) - fondo[1]
    alfa = np.clip(1 - (tiene - 14) / (lleno * .75), 0, 1)
    limpio = np.clip((c - (1 - alfa)[..., None] * fondo) / np.maximum(alfa, .05)[..., None], 0, 255)
    if verde:
        limpio[..., 1] = np.where(alfa < 1, np.minimum(limpio[..., 1], np.maximum(limpio[..., 0], limpio[..., 2])), limpio[..., 1])
    return Image.fromarray(np.dstack([limpio, alfa * 255]).astype('uint8'), 'RGBA')


def aleteo(clave, archivo):
    im = sin_fondo(archivo)
    im = im.crop(im.getchannel('A').point(lambda v: 255 * (v > 120)).getbbox())
    ala = im.crop((im.width // 2, 0, im.width, im.height))
    escala = ANCHO / im.width
    margen = 60  # lugar para que suba la punta
    cuadros = []
    for n in range(CUADROS):
        fase = math.cos(2 * math.pi * n / CUADROS)
        angosta = .93 + .07 * fase  # se cierra apenas
        sube = .05 * fase  # y la punta baja
        # Afín inversa: de cada punto del cuadro, de dónde sale en el ala
        quieta = Image.new('RGBA', (ala.width, ala.height + 2 * margen))
        quieta.paste(ala, (0, margen))
        movida = quieta.convert('RGBa').transform(quieta.size, Image.AFFINE, (1 / angosta, 0, 0, sube, 1, 0), Image.BICUBIC).convert('RGBA')
        par = Image.new('RGBA', (movida.width * 2, movida.height))
        par.paste(movida, (movida.width, 0))
        par.paste(movida.transpose(Image.FLIP_LEFT_RIGHT), (0, 0))
        cuadros.append(en_lienzo(par, escala, (movida.width, margen + ala.height * ALTURA.get(clave, .5))))
    return cuadros, 100


def capa_de_hoja(clave, autor):
    skin, caja, izquierda = CAPAS[clave]
    hoja = Image.open(os.path.join(autor.ORIGINALES, 'hojas', skin + '.png')).convert('RGBA')
    hoja = Image.alpha_composite(Image.new('RGBA', hoja.size, (2, 10, 20, 255)), hoja)
    hombros(clave, hoja, autor)
    media = Image.new('RGBA', (caja[2] - caja[0] + 120, caja[3] - caja[1] + 120), (2, 10, 20, 255))
    media.paste(hoja.crop(caja), (60, 60))
    media = np.array(autor.cortar(media))
    entera = max(autor.pedazos(media[..., 3] > 0), key=len)  # solo la tela, sin las puntas del marco
    sola = np.zeros_like(media)
    sola[entera[:, 0], entera[:, 1]] = media[entera[:, 0], entera[:, 1]]
    media = Image.fromarray(sola)
    media = media.crop(media.getbbox())
    return vaiven(media.transpose(Image.FLIP_LEFT_RIGHT) if izquierda else media, .7)


def con_contorno(im):
    """En píxeles de 2 x 2 y con borde negro, como el muñeco."""
    chica = im.convert('RGBa').resize((im.width // 2, im.height // 2), Image.BOX).convert('RGBA')
    alfa = chica.getchannel('A').point(lambda v: 255 * (v > 110))
    chica.putalpha(alfa)
    f = Image.new('RGBA', chica.size, (12, 9, 14, 0))
    f.putalpha(alfa.filter(ImageFilter.MaxFilter(3)))
    f.alpha_composite(chica)
    return f.resize((f.width * 2, f.height * 2), Image.NEAREST)


def hombros(clave, hoja, autor):
    contorno, izquierda, (de_x, de_y), (a_x, a_y), (kx, ky) = HOMBROS[clave]
    forma = Image.new('L', hoja.size)
    ImageDraw.Draw(forma).polygon(contorno, fill=255)
    c = np.array(hoja)
    luz = c[..., :3].max(2)
    c[..., 3] = np.asarray(forma) * (luz > 44)
    dibujo = np.zeros_like(c)  # sin motitas del fondo
    partes = autor.pedazos(c[..., 3] > 0)
    for p in partes:
        if len(p) > 60:
            dibujo[p[:, 0], p[:, 1]] = c[p[:, 0], p[:, 1]]
    for p in autor.pedazos((np.asarray(forma) > 0) & (dibujo[..., 3] == 0)):  # y con las sombras de los pliegues
        if len(p) < 40:
            dibujo[p[:, 0], p[:, 1]] = np.dstack([c[..., :3], np.full(luz.shape, 255, 'uint8')])[p[:, 0], p[:, 1]]
    lado = -1 if izquierda else 1
    # Afín inversa: de cada punto del muñeco, de dónde sale en la hoja
    mitad = Image.fromarray(dibujo).convert('RGBa').transform(MUNECO, Image.AFFINE, (lado / kx, 0, de_x - lado * a_x / kx, 0, 1 / ky, de_y - a_y / ky), Image.BICUBIC).convert('RGBA')
    f = mitad.transpose(Image.FLIP_LEFT_RIGHT)
    f.alpha_composite(mitad)
    os.makedirs(SALIDA, exist_ok=True)
    con_contorno(f).save(os.path.join(SALIDA, clave + '-hombros.webp'), lossless=True, method=6)


def capa_de_imagen(archivo):
    im = sin_fondo(archivo)
    im = im.crop(im.getchannel('A').point(lambda v: 255 * (v > 120)).getbbox())
    return vaiven(im.crop((im.width // 2, 0, im.width, im.height)))


def vaiven(media, arriba=1):
    """La capa entera a partir de su mitad derecha, moviéndose. arriba: cuánto se angosta en los hombros, para que la tape lo de adelante."""
    tela = Image.new('RGBA', (media.width * 2, media.height))
    tela.paste(media, (media.width, 0))
    tela.paste(media.transpose(Image.FLIP_LEFT_RIGHT), (0, 0))
    ancho_capa, alto, hombros = CAPA
    tela = tela.convert('RGBa').resize((ancho_capa - 4, alto - 4), Image.LANCZOS).convert('RGBA')
    con_borde = Image.new('RGBA', (ancho_capa, alto))
    con_borde.paste(tela, (2, 2))
    tela = np.asarray(con_contorno(con_borde).convert('RGBa'))
    margen = (LIENZO[0] - ancho_capa) // 2
    base = np.pad(tela, ((0, 0), (margen, LIENZO[0] - ancho_capa - margen), (0, 0))).astype(float)
    y, x = np.mgrid[:alto, :LIENZO[0]]
    caida = (y / alto) ** 1.6  # arriba está sujeta, abajo vuela
    angosta = arriba + (1 - arriba) * np.clip(y / alto / .4, 0, 1) ** .8
    cuadros = []
    for n in range(CUADROS):
        fase = 2 * math.pi * n / CUADROS
        # Una onda que baja por la tela y se abre y cierra apenas
        de = LIENZO[0] / 2 + (x - LIENZO[0] / 2) / angosta - caida * (5 * np.sin(fase - y / alto * 3.2) + (x - LIENZO[0] / 2) * .045 * math.cos(fase))
        a = np.clip(np.floor(de).astype(int), 0, LIENZO[0] - 2)
        resto = np.clip(de - a, 0, 1)[..., None]
        fila_ = np.arange(alto)[:, None]
        lienzo = np.zeros((LIENZO[1], LIENZO[0], 4), 'uint8')
        lienzo[hombros:hombros + alto] = base[fila_, a] * (1 - resto) + base[fila_, a + 1] * resto
        cuadros.append(Image.fromarray(lienzo, 'RGBa').convert('RGBA'))
    return cuadros, 100


def guardar(clave, cuadros, ms):
    os.makedirs(SALIDA, exist_ok=True)
    ruta = os.path.join(SALIDA, clave)
    cuadros[len(cuadros) // 4].save(ruta + '-quieta.webp', quality=88, method=6)
    for fin, lista, calidad in (('', cuadros, 60), ('-mini', [c.convert('RGBa').resize((LIENZO[0] // 2, LIENZO[1] // 2), Image.LANCZOS).convert('RGBA') for c in cuadros], 55)):
        lista[0].save(f'{ruta}{fin}.webp', save_all=True, append_images=lista[1:], duration=ms, loop=0, quality=calidad, alpha_quality=70, method=6)
    print(clave, os.path.getsize(ruta + '.webp') // 1024, 'KB')


if __name__ == '__main__':
    if len(sys.argv) < 2:
        sys.exit(__doc__)
    pedidas = sys.argv[2:]
    if sys.argv[1] != '-':
        with zipfile.ZipFile(sys.argv[1]) as z:
            for clave in PACK:
                if clave in (pedidas or PACK):
                    guardar(clave, *del_pack(z, clave))
    ruta = importlib.util.spec_from_file_location('autor', os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'equipado', 'iconos_autor.py'))
    autor = importlib.util.module_from_spec(ruta)
    ruta.loader.exec_module(autor)
    for clave in CAPAS:
        if clave in (pedidas or CAPAS):
            guardar(clave, *capa_de_hoja(clave, autor))
    for archivo in sorted(glob.glob(os.path.join(ORIGINALES, '*.*'))):
        clave = os.path.splitext(os.path.basename(archivo))[0]
        if clave in (pedidas or [clave]):
            guardar(clave, *(capa_de_imagen(archivo) if clave.startswith('capa-') else aleteo(clave, archivo)))
