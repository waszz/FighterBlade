"""Recorta la hoja de Canva de la cacería (4x2 sobre verde): preparativos y pistas.
Uso: python -I resources/bestias/preparativos.py <hoja> <carpeta salida> <nombre> [<nombre>...]
La hoja está en storage/app/bestias-originales/caza-canva.png y en la página 25 del diseño DAHe3ZTrUEY."""
import site, sys
sys.path.append(site.getusersitepackages())
import numpy as np
from PIL import Image

NOMBRES = ['carnada', 'trampa', 'huellas', 'sangre', 'cueva', 'nido', 'ruido', 'lazo']
LADO = 192
CLARO = {'trampa': 1.75, 'huellas': 1.5, 'sangre': 1.5, 'cueva': 1.25, 'nido': 1.15, 'ruido': 1.3}   # se perdían sobre el panel oscuro

hoja = Image.open(sys.argv[1]).convert('RGB')
w, h = hoja.width // 4, hoja.height // 2
for n in sys.argv[3:]:
    k = NOMBRES.index(n)
    c = np.asarray(hoja.crop((k % 4 * w, k // 4 * h, k % 4 * w + w, k // 4 * h + h))).astype(float)
    r, g, b = c[..., 0], c[..., 1], c[..., 2]
    mayor = np.maximum(r, b)
    verde = g - mayor                                   # cuánto fondo hay en cada punto
    a = np.clip((190 - verde) / 130, 0, 1)
    g = np.where(verde > 25, mayor + 12, g)             # sin reflejo verde en los bordes; el musgo queda
    luz = CLARO.get(n, 1)
    i = Image.fromarray(np.dstack([r * luz, g * luz, b * luz, a * 255]).clip(0, 255).astype('uint8'), 'RGBA')
    i = i.crop(i.getchannel('A').point(lambda v: 255 * (v > 60)).getbbox())
    i.thumbnail((LADO - 6, LADO - 6), Image.LANCZOS)
    s = Image.new('RGBA', (LADO, LADO), (30, 18, 12, 0))
    s.paste(i, ((LADO - i.width) // 2, (LADO - i.height) // 2))
    s.save(f'{sys.argv[2]}/{n}.webp', quality=90)
