"""Prepara las skins (App\\Support\\Cosmeticos, tipo "heroe") a partir de los zips de elie automata.

Uso: python -I resources/heroes/instalar.py <carpeta con los zips>

Deja en storage/app/public/heroes, por cada héroe, {clave}.webp (de frente, animado) y {clave}-cara.webp (la foto).
Esa carpeta no va al repo: la licencia deja usar los dibujos dentro del juego terminado pero no repartirlos sueltos, y el
repo es público. En el hosting se sube a mano. Sin los dibujos el juego anda igual: no aparecen.
Licencia: uso comercial permitido, nombrando a "elie automata" (está en el Tutorial).
"""
import glob
import io
import os
import re
import site
import sys
import zipfile

sys.path.append(site.getusersitepackages())
from PIL import Image

SALIDA = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', '..', 'storage', 'app', 'public', 'heroes')
CELDA = (384, 512)  # cada retrato en la hoja de 8
LADO = 192

# clave: (comienzo del zip, centro y lado de la cara en el retrato, color del fondo)
HEROES = {
    'asesino': ('Black-Assassin', (195, 190, 310), '#64748b'),
    'elfa': ('elven-bow-scout', (205, 165, 250), '#22c55e'),
    'valquiria': ('female-hero', (205, 125, 180), '#eab308'),
    'rompehielos': ('glacierbreaker-knight', (197, 190, 200), '#3b82f6'),
    'hachera': ('battle-axemaiden', (195, 235, 230), '#f97316'),
    'callejera': ('cyberpunk-street-assassin', (178, 110, 200), '#db2777'),
    'carmesi': ('crimson-hood-assassin', (193, 155, 250), '#ef4444'),
    'guardiana': ('sanctuary-guardian', (205, 115, 200), '#fbbf24'),
    'escarcha': ('silverveil-frostbow', (195, 130, 210), '#38bdf8'),
    'inquisidor': ('ironclad-inquisitor', (197, 120, 190), '#b45309'),
    'caudillo': ('northern-gothic', (200, 165, 190), '#94a3b8'),
    'hierofante': ('abyssal-hierophant', (195, 115, 190), '#a855f7'),
    'orco': ('orc-warmaster', (195, 135, 210), '#dc2626'),
    'bruto': ('bloodcrest', (195, 130, 260), '#fb923c'),
    'tormenta': ('silverstorm-frost', (190, 150, 190), '#60a5fa'),
    'magister': ('lightning-academy', (190, 85, 165), '#facc15'),
    'neon': ('cyberpunk-sword', (185, 275, 170), '#d946ef'),
    'serafin': ('sanctuary-seraph-COMPLETE', (193, 205, 230), '#fde68a'),
    'demonio': ('demonic-gothic-seraph', (208, 185, 240), '#e11d48'),
}


def fondo(color):
    r, g, b = (int(color[i:i + 2], 16) for i in (1, 3, 5))
    chico = Image.new('RGBA', (32, 32))
    for y in range(32):
        for x in range(32):
            luz = max(.14, .75 - (((x - 16) ** 2 + (y - 12) ** 2) ** .5) / 32)
            chico.putpixel((x, y), (int(r * luz), int(g * luz), int(b * luz), 255))
    return chico.resize((LADO, LADO), Image.BICUBIC)


def preparar(zips, clave):
    comienzo, (cx, cy, lado), color = HEROES[clave]
    encontrados = sorted(glob.glob(os.path.join(zips, comienzo + '*.zip')))
    if not encontrados:
        return print('FALTA', clave, comienzo)
    with zipfile.ZipFile(encontrados[-1]) as z:
        nombres = z.namelist()
        abrir = lambda n: Image.open(io.BytesIO(z.read(n))).convert('RGBA')

        # De frente y quieto, sin la sombra pintada
        cuadros = sorted(n for n in nombres if re.search(r'(^|/)animations/(no-shadow/)?idle/(frames/)?south/[^/]*\d+\.png$', n, re.I))
        cuadros = [abrir(n) for n in cuadros]
        cajas = [c.getchannel('A').point(lambda a: 255 if a > 20 else 0).getbbox() for c in cuadros]
        caja = (min(c[0] for c in cajas), min(c[1] for c in cajas), max(c[2] for c in cajas), max(c[3] for c in cajas))
        recortes = [c.crop(caja) for c in cuadros]
        cada = max(80, min(160, 1600 // len(recortes)))
        recortes[0].save(os.path.join(SALIDA, clave + '.webp'), save_all=True, append_images=recortes[1:], duration=cada, loop=0, lossless=True, method=6)

        # La cara: del primer retrato o, si el paquete no trae, del muñeco agrandado
        retratos = [n for n in nombres if re.search(r'Portraits_8|portraits/01', n)]
        if retratos:
            retrato, filtro = abrir(retratos[0]), Image.LANCZOS
            retrato = retrato.crop((0, 0, *CELDA)) if retrato.width > CELDA[0] else retrato
        else:
            retrato, filtro = cuadros[0].crop((64, 0, 192, 128)).resize((384, 384), Image.NEAREST), Image.NEAREST
        cara = retrato.crop((cx - lado // 2, cy - lado // 2, cx + lado // 2, cy + lado // 2)).resize((LADO, LADO), filtro)
        base = fondo(color)
        base.alpha_composite(cara)
        base.convert('RGB').save(os.path.join(SALIDA, clave + '-cara.webp'), quality=88, method=6)
    print(clave, recortes[0].size, len(recortes), 'cuadros')


if __name__ == '__main__':
    os.makedirs(SALIDA, exist_ok=True)
    for clave in HEROES:
        preparar(sys.argv[1], clave)
