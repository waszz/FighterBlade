"""Recorta la medalla de la Arena de la hoja de Canva (página 25 del diseño DAHe3ZTrUEY; fondo verde, mitad izquierda).
Uso: python -I resources/bestias/medalla.py <hoja> <salida.webp>"""
import site, sys
sys.path.append(site.getusersitepackages())
import numpy as np
from PIL import Image

LADO = 128
hoja = Image.open(sys.argv[1]).convert('RGB')
c = np.asarray(hoja.crop((0, 0, hoja.width // 2, hoja.height))).astype(float)
r, g, b = c[..., 0], c[..., 1], c[..., 2]
mayor = np.maximum(r, b)
verde = g - mayor
a = np.clip((150 - verde) / 110, 0, 1)
g = np.where(verde > 0, mayor, g)
luz = 1.15
i = Image.fromarray(np.dstack([r * luz, g * luz, b * luz, a * 255]).clip(0, 255).astype('uint8'), 'RGBA')
i = i.crop(i.getchannel('A').point(lambda v: 255 * (v > 60)).getbbox())
i.thumbnail((LADO - 4, LADO - 4), Image.LANCZOS)
s = Image.new('RGBA', (LADO, LADO), (30, 18, 12, 0))
s.paste(i, ((LADO - i.width) // 2, (LADO - i.height) // 2))
s.save(sys.argv[2], quality=90)
