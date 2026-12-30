"""Recorta la piel de bestia (escamas azules) de su hoja, con el borde seguido a mano.
Uso: python -I resources/bestias/piel.py <hoja> <salida.webp> [muestra.png]
La hoja original queda en storage/app/bestias-originales/trofeos-piel.jpeg (fuera de git).
Garra y colmillo salen de trofeos.py."""
import site, sys
sys.path.append(site.getusersitepackages())
from PIL import Image, ImageDraw, ImageEnhance, ImageFilter

CAJA = (945, 180, 1255, 550)
F = 4  # los puntos están sobre la caja agrandada 4 veces
BORDE = [(500,42),(560,40),(610,30),(660,40),(705,38),(738,62),(748,92),(784,122),(766,128),(808,164),(790,170),(806,198),(850,196),(884,180),(908,154),(904,182),(950,172),(1000,150),(1022,152),(1050,130),(1088,120),(1078,148),(1062,176),(1074,186),(1110,180),(1168,162),(1146,194),(1108,220),(1108,258),(1165,248),(1138,280),(1102,300),(1076,334),(1040,356),(1068,374),(1120,380),(1092,398),(1040,406),(1012,412),(965,440),(938,475),(930,512),(938,545),(954,566),(934,564),(968,598),(945,596),(972,634),(992,690),(960,668),(972,754),(944,728),(942,780),(954,825),(982,858),(958,860),(1012,902),(984,900),(1026,922),(1070,914),(1114,938),(1078,946),(1058,968),(1090,988),(1106,1016),(1134,1036),(1160,1078),(1122,1070),(1112,1088),(1144,1108),(1168,1168),(1118,1136),(1092,1130),(1088,1146),(1114,1172),(1124,1240),(1090,1208),(1062,1190),(1028,1188),(1036,1210),(1030,1252),(1004,1218),(994,1196),(940,1202),(892,1180),(896,1202),(858,1164),(828,1160),(800,1138),(760,1130),(728,1146),(712,1176),(712,1202),(728,1200),(700,1246),(708,1250),(692,1290),(700,1322),(678,1322),(674,1370),(694,1454),(650,1436),(600,1406),(560,1356),(542,1300),(520,1312),(518,1240),(494,1246),(512,1206),(498,1204),(500,1172),(484,1144),(446,1132),(400,1146),(368,1168),(350,1164),(320,1210),(314,1180),(262,1204),(216,1202),(206,1220),(188,1252),(178,1212),(186,1190),(150,1190),(118,1210),(94,1246),(94,1190),(116,1148),(98,1146),(48,1174),(62,1116),(96,1088),(92,1066),(54,1086),(72,1040),(106,1022),(126,994),(158,966),(130,946),(98,938),(140,914),(188,920),(222,902),(196,896),(250,860),(228,860),(262,822),(272,770),(266,724),(246,756),(248,680),(222,694),(232,634),(270,596),(238,598),(276,562),(256,566),(280,530),(280,490),(258,452),(200,414),(150,408),(90,384),(130,374),(164,362),(140,336),(116,300),(80,286),(46,246),(100,254),(114,240),(108,220),(72,198),(48,166),(120,180),(148,184),(152,170),(124,120),(170,132),(200,156),(216,152),(262,162),(310,184),(304,154),(340,186),(384,198),(414,192),(420,172),(398,166),(444,128),(428,124),(464,96),(474,66)]

hoja = Image.open(sys.argv[1]).convert('RGB').crop(CAJA)
hoja = ImageEnhance.Brightness(hoja).enhance(1.22)  # para que se distinga en chiquito
g = hoja.resize((hoja.width * F, hoja.height * F), Image.LANCZOS).convert('RGBA')
m = Image.new('L', g.size, 0)
ImageDraw.Draw(m).polygon(BORDE, fill=255)
# Los cuatro agujeros de las patas quedan oscuros, como en la hoja.
g.putalpha(m.filter(ImageFilter.GaussianBlur(2)))
g = g.crop(g.getbbox())
# Contorno oscuro parejo, para que se lea sobre cualquier fondo.
w, h = g.size
lienzo = Image.new('RGBA', (max(w, h) + 40,) * 2, (30, 18, 12, 0))
lienzo.paste(g, ((lienzo.width - w) // 2, (lienzo.height - h) // 2))
a = lienzo.getchannel('A').filter(ImageFilter.MaxFilter(9)).filter(ImageFilter.GaussianBlur(2))
fondo = Image.new('RGBA', lienzo.size, (30, 18, 12, 255))
fondo.putalpha(a)
fondo.alpha_composite(lienzo)
fondo = fondo.crop(fondo.getbbox())
def chico(im, n):
    im = im.copy()
    im.thumbnail((n - 8, n - 8), Image.LANCZOS)
    c = Image.new('RGBA', (n, n), (30, 18, 12, 0))
    c.paste(im, ((n - im.width) // 2, (n - im.height) // 2))
    return c
chico(fondo, 192).save(sys.argv[2], quality=90)
if len(sys.argv) > 3:
    t = Image.new('RGBA', (1500, 760), (90, 100, 120, 255))
    t.alpha_composite(chico(fondo, 750), (0, 5))
    x = 760
    for n in ('garra', 'colmillo', 'piel'):
        p = sys.argv[2].replace('\\', '/').rsplit('/', 1)[0] + f'/{n}.webp'
        i = Image.open(p).convert('RGBA')
        t.alpha_composite(i, (x, 20)); t.alpha_composite(i.resize((40, 40), Image.LANCZOS), (x + 70, 260)); t.alpha_composite(i.resize((28, 28), Image.LANCZOS), (x + 76, 330)); x += 240
    t.save(sys.argv[3])
