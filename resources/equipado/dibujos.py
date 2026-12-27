# Personajes dibujados con el equipamiento puesto (dibujos/{id de post}/{equipamiento}.webp, sin fondo): se corta en las 4 piezas y se mueve con el gif.
#   python dibujos.py 345 lista.json   (lista.json: como en vestir.py) -> public/images/equipado/pj/{gif}/{equipamiento}/{pieza}.webp y las zonas del cuerpo sin vestir
# Se corre despues de vestir.py, que hace pose.css; los equipamientos dibujados se anotan en config/equipado.php (dibujos)
import json,sys; from vestir import *
M=12; Z=3      # margen alrededor del gif (px) y resolucion
# lugar: [ancho, alto, x, y] de un px del gif en el dibujo. Poligonos en px del dibujo (al doble de su tamano); lo que no esta en ninguno es de la armadura
D={(345,'espectral'):dict(lugar=(11.1167,11.1,-72.33,-49.83),
    casco=[[(520,0),(860,0),(860,330),(735,330),(718,395),(690,400),(662,388),(655,415),(640,437),(600,434),(545,408),(490,350),(465,312),(470,285),(495,250)]],
    guantes=[[(90,500),(165,410),(225,395),(262,432),(345,395),(352,438),(300,482),(237,520),(237,730),(90,730)],[(672,492),(700,502),(738,508),(830,590),(940,680),(940,790),(840,790),(690,665),(655,590),(668,520)]],
    botas=[[(0,1451),(0,1000),(200,850),(245,842),(318,792),(310,928),(345,968),(385,902),(418,930),(432,1002),(478,977),(505,962),(530,1037),(556,960),(556,922),(572,937),(618,902),(562,752),(598,712),(1084,800),(1084,1451)]])}
# Los que estan en px del gif: la falda es de la armadura y lo demas de abajo, de las botas; tela: oscuro, medio y claro de lo que se pinta a mano; borra: sobras del dibujo
D.update({(345,k):dict(gif=True,**d) for k,d in dict(
    demoniaco=dict(lugar=(8.297, 8.91, 32, -104.5),ancho=928,tela=((22, 18, 16), (52, 46, 38), (100, 94, 80)),
        casco=[[(48,10),(80,10),(80,32),(75,35.2),(71.2,33.5),(71,39.5),(67.5,40),(65,41),(62,39.5),(59,37),(59.2,31.8),(54.5,29.8),(50,27)]],
        guantes=[[(14,70.5),(14,50),(22,43),(27,40.5),(29.6,43.3),(34,41.8),(38,43),(40,44),(37,47),(35,49.2),(33.5,50.5),(31,52),(31,60),(27.3,65),(26.7,70.5)],[(63,56.5),(65.5,53),(67,51.8),(71,52.6),(73.8,53.6),(76,54.5),(82,60),(92,64),(92,75),(80,72),(66,66),(61,57)]],
        falda=[[(33,60),(60,60),(59,69),(61,74),(64,80),(65.4,84.4),(62,83.4),(58.6,81),(57.4,86),(55.6,87.6),(53.6,85),(53,89),(50,92.6),(49,92.4),(49.4,88),(47.6,92.6),(45.5,92.4),(44.8,90),(44.4,92),(41.5,90),(40,87.4),(40.6,83.4),(37.6,83.8),(34.5,80),(33,77.6),(29,79),(26,79.4),(23,82.5),(14,85.4),(16,81),(17,78),(26,69),(32,64)]],borra=[[(48.4,31.4),(52.5,27.6),(54.6,29.6),(50,32.4)]]),
    glacial=dict(lugar=(8.333, 8.8, 32, -92),ancho=928,tela=((24, 60, 100), (50, 124, 176), (150, 208, 230)),
        casco=[[(50,10),(80,10),(80,30),(74,33),(71.6,33),(71,40),(66,39.8),(60,36.5),(55,34.8),(49.9,30.2),(52,27)]],
        guantes=[[(14,70.5),(14,50),(21,43),(28,39.6),(30.6,41.6),(32,43.6),(36,41.4),(40,40.6),(39.6,44),(37,47),(35,48.6),(30.4,50.6),(30.4,58),(27.4,60),(27.3,65),(26.7,70.5)],[(62.2,56),(65,52.4),(67,49.6),(70,49.8),(72.8,51.2),(75,54),(82,60),(92,64),(92,75),(80,72),(66,66),(61,57)]],
        falda=[[(32,60),(60,60),(59,68),(66,70.6),(72,74.4),(66,74.2),(60.4,72.8),(61.5,76),(63.4,84.6),(60,82),(58.4,79.5),(58.2,84.8),(56,84.4),(53.8,81),(53.4,84.4),(48.6,88.2),(42.4,84),(42.6,80.4),(40.5,79.6),(39,81.5),(36,82),(34,80),(33.6,77),(34.6,73),(31.4,76.6),(26.4,78.8),(26,77),(18,81),(22,73),(31,66)]],borra=[[(27.4,60),(32.6,61),(32.6,63.6),(27.4,62.6)]]),
    dragon=dict(lugar=(8.37, 8.703, 27, -83.5),ancho=928,tela=((6, 40, 24), (20, 88, 52), (74, 160, 104)),
        casco=[[(48,10),(82,10),(82,34),(72,34),(70.5,41.2),(66,41.2),(62,40),(60,41.5),(55,40.4),(51,37),(48,33.5),(47.6,29.6),(50,26)]],
        guantes=[[(14,70.5),(14,50),(21,43),(28.6,40.2),(30.5,41.4),(33.6,40.8),(37,41),(41,42.5),(38.5,45.5),(35,48.2),(30.4,50.4),(31,60),(27.3,65),(26.7,70.5)],[(62.4,55.8),(65.4,51.8),(69,50.2),(72,49.8),(73,52),(76,54),(82,60),(92,64),(92,75),(80,72),(66,66),(61,57)]],
        falda=[[(30,60),(60,60),(59,68),(66,70.6),(72,74.6),(66,73.8),(61,72.8),(61.8,76),(63,78),(60,79.6),(59.4,83.4),(57.4,85.6),(55,83.6),(53.6,87.2),(52,85.6),(48.6,89),(44.6,84.6),(42.4,86.2),(41.6,82.6),(37.4,83),(34.8,80),(35,74.4),(33,72.8),(30,76.4),(24,78),(17.6,80.6),(20,74),(31,66)]],borra=[]),
    celestial=dict(lugar=(10.453, 11.044, 30.792, -125.016),ancho=1143,tela=((110, 80, 44), (214, 198, 166), (250, 246, 234)),
        casco=[[(47,10),(78,10),(78,31),(72,31),(71.2,39),(69,39.6),(67.2,41.6),(59.6,35.6),(55,34.8),(50.7,32.8),(53.2,29.4),(50,26)]],
        guantes=[[(14,70.5),(14,50),(20,43),(27,41),(31,41.6),(32.4,44),(35,43),(36.2,44.6),(38,45),(37,47.3),(35,48.6),(30.4,51),(30.6,58),(27.4,60),(27.3,65),(26.7,70.5)],[(62.2,55.8),(64.6,52.6),(65.6,49),(68,51),(69.8,52.4),(73,53),(75,56),(82,60),(92,64),(92,75),(80,72),(66,66),(61,57)]],
        falda=[[(32,60),(59,60),(58.6,68),(65,70.4),(71.4,74.4),(66,74.4),(60.4,73.4),(62,77),(65,83.6),(61,82),(58.8,79.4),(58.2,84.6),(55.6,84),(53.4,83),(53,84.6),(48.4,87.8),(42.6,83.4),(42.8,79),(40.8,81),(37.6,83.4),(34.6,79.6),(36.4,72),(33.6,74.4),(28,76.8),(15,79),(22,73),(31,66)]],borra=[[(27.6,60),(32.6,61),(32.6,63.6),(27.6,62.6)],[(48,31.6),(51.5,28),(53.6,29.4),(50.4,33)]]),
    samurai=dict(lugar=(8.303, 8.73, 33, -86),ancho=928,tela=((80, 4, 4), (176, 14, 10), (244, 84, 60)),
        casco=[[(43,10),(80,10),(80,31),(71.6,32),(71.2,40.4),(69,39),(66,39.8),(63,38.8),(59.6,36.6),(58,38.2),(54,37),(48,33.6),(43.4,31)]],
        guantes=[[(14,70.5),(14,50),(20,44),(28,39),(29,44.8),(34,44),(38.6,44.2),(36.5,47),(34.6,48.8),(30,50.4),(30,60),(27.3,65),(26.7,70.5)],[(62.4,55.8),(65.2,50.5),(66,46.5),(67.8,47.4),(69.6,50.4),(70.8,52.4),(74.2,53),(76,55),(82,60),(92,64),(92,75),(80,72),(66,66),(61,57)]],
        falda=[[(32,60),(59,60),(58.4,69),(60,73),(62,79),(64.4,87.6),(62,89),(59.6,88.4),(58.6,84),(57,77),(55.6,72),(55.2,84),(54,88.2),(51,88.8),(37,87),(34.6,85.4),(34.8,81),(36.6,76),(36.4,70),(33.4,74),(28.6,80.4),(25.6,84),(14.4,81.4),(15,75),(27,64)]],borra=[]),
    trueno=dict(lugar=(8.28, 8.697, 33.5, -87.5),ancho=928,tela=((60, 44, 8), (150, 112, 16), (250, 220, 50)),
        casco=[[(47,10),(79,10),(79,31),(72.6,31),(70.5,38.6),(69,39),(67.6,41.6),(60,35.4),(58,35),(51,33.6),(51,31.5),(54,29.2),(50,26)]],
        guantes=[[(14,70.5),(14,50),(20,44),(26,41.2),(30,41.2),(33.6,43.8),(36.2,43.4),(37.6,45.6),(36.5,47.4),(34,49),(30.4,50.8),(30.4,60),(27.3,65),(26.7,70.5)],[(62.2,55.8),(65,52.2),(66.4,50),(69,52.6),(72,51.6),(74.4,53),(76,56),(82,60),(92,64),(92,75),(80,72),(66,66),(61,57)]],
        falda=[[(32,60),(60,60),(59,68),(66,70.4),(72,74.6),(66,74.4),(60.4,72.8),(63,77),(65,82.4),(63,83.6),(62.6,85),(59.6,87.4),(55,87.6),(50.4,88.2),(47.4,86),(43.6,87.2),(41,84.6),(36,84),(32.6,80.4),(28.6,80.6),(24,78.8),(18.6,81.4),(16.6,77),(22,73),(31,66)]],borra=[[(48,31.8),(52,27.4),(54,29.2),(50.6,32.6)]]),
    faraon=dict(lugar=(8.333, 8.733, 32, -86.5),ancho=928,tela=((84, 48, 6), (160, 102, 12), (214, 158, 40)),
        casco=[[(42,10),(81,10),(81,22),(76,28),(71.4,30),(71.2,35),(70,41),(67.4,40),(66,39.6),(62,39.6),(57.2,40.2),(56.4,41.8),(54,40.8),(50.5,36.5),(47,33.6),(42.6,30.4)]],
        guantes=[[(14,70.5),(14,50),(20,44),(28,39.5),(31,40.6),(32,42.8),(37,43.8),(41,42.6),(38.8,45.2),(36.4,47.2),(34.8,48.6),(30,50.6),(30.6,60),(27.3,65),(26.7,70.5)],[(62,55.6),(65,52),(66,49),(68,50.6),(73,51.2),(76,54),(82,60),(92,64),(92,75),(80,72),(66,66),(61,57)]],
        falda=[[(32,60),(59,60),(58.8,68.6),(61,72),(62.6,77),(64.8,83.6),(64.4,87.2),(58,83.6),(54,85),(51.4,86.8),(51,94.4),(45.6,98.2),(40.6,94.6),(41.6,85.4),(38,83.4),(36,80.4),(28,81.8),(27.6,87),(18.6,84.4),(20.6,79),(23,75),(31,66)]],borra=[]),
).items()})
# Spider-Man, de espaldas
D[274,'celestial']=dict(gif=True,otro=True,tapa=[[(66.4,66),(70.4,66.4),(70.8,77),(68,77),(67.6,72)]],lugar=(8.41,8.105,11.25,116.676),ancho=1049,tela=((110,80,44),(214,198,166),(250,246,234)),borra=[[(62.8,62.8),(66,62.8),(66,65.2),(63.4,65)]],
    casco=[[(76,31),(100,31),(100,58),(95.6,62),(91,65.4),(89.4,66.4),(87.6,66.4),(82,58.5),(83.4,54),(80,52.5),(77.6,46.5),(76,41),(76,37)]],
    guantes=[[(50,0),(80,0),(80,22),(69,31),(69.8,33),(66.6,36.5),(67.6,38.5),(65.6,41.2),(66,43),(62,43),(50,32)],[(70.4,67.5),(73,71.4),(77.4,74.8),(80,74),(79.4,76.6),(84,79),(88,82.6),(92,80),(92,75),(103,75),(105,91.5),(99,88.6),(89,89.2),(82.6,86.4),(76.4,84.6),(72.4,81),(71,76)]],
    botas=[[(-6,104),(-6,86),(20,76),(30,69.6),(34.6,69),(43,70),(50,68.6),(49,74.5),(50.6,78.2),(50,80),(30,90),(20,104)],[(66,90),(66,79.4),(67.6,77),(70.4,77),(71.6,80),(76,84.8),(83,87),(84,90)],[(82.4,64.2),(93,64),(95,74),(90,79.6),(84.4,79),(80,76.6),(82,71.6),(84.4,69),(82.6,66)]])
D[274,'demoniaco']={**D[274,'celestial'],'tapa':[[(66.4,67.9),(72.7,68),(72.7,77.5),(63.8,77.5),(64.6,74),(65.6,71.3),(62,68.6)]],'botas':[[(-6,104),(-6,86),(20,76),(30,69.6),(34.6,69),(43,70),(44,69.7),(39.8,73),(40.9,74.4),(38.6,77.6),(40,77.9),(45,75.6),(48.4,72.6),(48,75),(50.2,79.8),(50,81),(30,90),(20,104)],*D[274,'celestial']['botas'][1:]],'tela':((8,6,10),(46,42,51),(112,108,120)),'casco':[[(79,33),(104,33),(104,56),(100,58),(93.5,62.4),(89.4,65),(86.4,62.4),(83.2,57.4),(83.8,52.6),(80,50),(78.4,46)]],'guantes':[[(50,0),(80,0),(80,22),(69,31),(66.8,33.4),(64.8,35.6),(64.8,43),(62,43),(50,32)],[(69.6,68),(74.8,68.6),(78.6,70.7),(82.4,71.2),(82,76),(84,79),(88,82.6),(92,80),(92,75),(103,75),(105,91.5),(99,88.6),(89,89.2),(82.6,86.4),(76.4,84.6),(72.4,81),(70,76)]]}      # hecho con molde.py
D[274,'glacial']={**D[274,'celestial'],'tela':((12,42,84),(60,144,198),(190,234,248)),'tapa':[[(64.4,67.8),(67.4,67.8),(67.4,70),(70,70.8),(70,77),(67.8,77),(66.6,73)]],      # hecho con molde.py
    'casco':[[(79.5,30),(104,30),(104,54),(97,57),(93.5,62.4),(89,62.6),(84.6,56.4),(84.4,51.8),(81.8,49.2),(79.2,45.4)]],
    'guantes':[[(44,0),(80,0),(80,22),(70,31),(69.6,33.4),(66.4,37.6),(66.6,43),(62,43),(44,32)],[(70.3,70.6),(72.6,68.4),(77.7,67.2),(81,68.7),(82.4,68.2),(82,76),(84,79),(88,82.6),(92,80),(92,75),(103,75),(105,91.5),(99,88.6),(89,89.2),(82.6,86.4),(76.4,84.6),(72.4,81),(70,76)]],
    'botas':[[(-6,104),(-6,86),(17,73),(24,66),(30,65),(34.6,68.6),(43,69.4),(45,69.4),(41.2,73.2),(41,76),(43,75.8),(48.2,73.2),(48.2,76.8),(50.4,78),(50,81),(30,90),(20,104)],D[274,'celestial']['botas'][1],[(83.6,64.2),(93,64),(95,74),(90,79.6),(84.4,79),(80,76.6),(82,71.6),(84.4,69),(83.6,66)]]}
ZONA=dict(casco=0,botas=1,guantes=2,armadura=3); NOM={0:'cabeza',1:'piernas',2:'mangas',3:'pecho'}
# Lo que le tapan a una pieza las otras, pintado a mano sobre el dibujo (px del gif): fondo, contornos y tiras de hueso (x, y, ancho; ...). Y el cuerpo sin vestir, por donde se separa
A_MANO={(345,'espectral'):dict(
    botas=[dict(fondo=[(30.2,57),(34,59),(38,62),(44,65),(51,66),(51,73),(50,78),(47.5,81),(45,86),(43.4,91),(41,93.4),(37,94.4),(33.6,92.8),(33,90),(30,90),(27.6,88),(28,79),(29.3,72)],contorno=[[(30.3,59),(29.4,72),(28.2,79),(27.2,88)],[(50,78),(47.5,81),(45,86),(43.4,92)]],
            tiras=[[(33.2,60,1.2),(32.6,66,1.2),(31.4,75,1.6),(30.2,89,1.5)],[(38.6,64,1.6),(37.6,69.6,1.6),(36,80,2),(34.6,94,1.7)],[(44.6,66,1.6),(43.6,72.4,1.6),(42,82,2),(39.7,95,1.6)]]),
        dict(fondo=[(51,66),(56,65),(58.5,69.6),(61.6,70),(62.4,72.6),(67,78.4),(68,82),(65.5,85),(66.5,90),(63,90.2),(57,87),(51,84),(47.5,81),(50,78)],contorno=[[(51,68),(51,73),(50,78),(47.5,81),(52,84.3),(58,87),(63,90)],[(57,69.6),(60,69.8),(63,70)]],
            tiras=[[(54,68.6,1.3),(56.8,72,1.3),(64.2,79.6,2),(69,85,2)],[(52,75,1.3),(52.8,75.8,1.4),(58,80.8,2),(66.5,87.6,1.7)]])],
    guantes=[dict(fondo=[(36.3,32),(33,33.6),(28,37.6),(25.5,40.6),(27.5,42),(29,44.5),(31,45),(36,41.5),(37.2,42.8),(34,46),(30,49),(33,48.6),(36,47),(38.5,43),(36.6,38)],contorno=[[(36.3,32.3),(33,33.8),(28,37.8),(25,41.4)],[(36.4,32.5),(36.8,38),(38.6,43),(36,47),(32.5,49),(29,50.6)]],
            tiras=[[(35.6,38,1.2),(28,43.6,1.3)],[(37.4,41,1),(34,43.3,1.1)]],verde=[[(33.5,35.8,.8),(27.5,40.8,.8)]]),
        dict(fondo=[(67.4,43.2),(69.4,42.2),(71.4,43),(72.9,46),(72.6,51),(67.6,51.6),(66.6,58.4),(63,56.6),(59.6,53.6),(59.4,51.6),(64,50),(66.5,47.6)],contorno=[[(67.4,43.2),(69.4,42.2),(71.4,43),(72.9,46),(72.7,51)],[(67.4,43.2),(66.5,47.6),(64,50),(59.4,51.6),(59.6,53.6),(63,56.6),(66,58.4)]],
            tiras=[[(68.8,45,.8),(68.4,49,1),(68.8,53,1)],[(71,45.4,.8),(71,49,1),(72,53,1)]])])}
CUERPO={345:dict(borde=(31,60,59,75),piernas=[[(28.5,62),(31,63.4),(33,65.2),(36,67.8),(40,70),(45,72),(46,73),(53,73),(56.5,69.5),(60,68),(64,67),(75,74),(105,80),(105,128),(0,128),(0,73),(28.5,73)]],
    mangas=[[(0,28),(36,31.5),(36.2,38),(38.3,43),(36,47),(33,49),(30,50),(29.5,62),(28.5,73),(0,73)],[(68,42),(66.5,47.6),(64,50),(59.4,51.6),(59.6,58),(62,64),(64,69),(75,74),(105,80),(105,40),(71,40)]])}
CUERPO[274]=dict(cabeza=[[(77.6,44),(98,44),(98,64),(80,64),(77.6,60)]],piernas=[[(-2,70),(30,63),(43,61),(45,65),(51,69.6),(57,70.6),(58,66),(62,64),(76,62.6),(130,62.6),(130,120),(-20,120),(-20,70)]],
    mangas=[[(40,-20),(130,-20),(130,30),(73,33),(77,36),(79,41.4),(66,43.4),(62,41.4),(56,41),(50,25)],[(63.6,61.6),(76.6,61.6),(77,68),(79.6,79.4),(88,81.4),(90,74),(130,74),(130,100),(88,91),(68,88),(65,79),(63.6,70)]])
PIERNA=dict(fondo=[(51,66),(56,65),(58.5,69),(66,72.2),(72.4,75.8),(72,78),(67.6,80),(67,85),(66,88.4),(58,85.2),(52,82.8),(47.5,81),(50,78)],contorno=[[(51,68),(51,73),(50,78),(47.5,81),(52,82.8),(58,85.2),(65,88.2)],[(57,68.4),(60,69.4),(66,72.2),(72.2,75.6)]])
BRAZO=dict(fondo=[(67.4,43.2),(69.2,42.4),(70.8,43.2),(71.8,46),(71.6,49),(72,52.4),(67.6,52.6),(66.4,58.4),(63,56.6),(59.6,53.6),(59.4,51.6),(64,50),(66.5,47.6)],contorno=[[(67.4,43.2),(69.2,42.4),(70.8,43.2),(71.8,46),(71.6,49),(72,52)],[(67.4,43.2),(66.5,47.6),(64,50),(59.4,51.6),(59.6,53.6),(63,56.6),(66.2,58.2)]])
for (i_,k_),d_ in D.items():      # los demas: casi las mismas formas, lisas, con la luz por el medio y unos pliegues
    if 'gif' not in d_ or i_!=345: continue
    a_=A_MANO[i_,'espectral']; A_MANO[i_,k_]={n:[dict(fondo=f['fondo'],contorno=f['contorno'],tela=d_['tela'],luz=z,pliegues=p) for f,z,p in u] for n,u in dict(
        botas=[(a_['botas'][0],[(41,64,2.4),(38.4,78,3.2),(36,94,3)],[[(35,66,.9),(33,78,1.1),(31.6,88,.6)],[(46,72,.5),(43.6,80,1),(40.4,91,.5)]]),(PIERNA,[(54,70,1.8),(62,76,3),(71,84,3)],[[(53,76,.5),(59,81,1),(66,85.4,.5)],[(61,71.6,.4),(67,75.6,.8),(71,78,.4)]])],
        guantes=[(a_['guantes'][0],[(35,36.6,1.4),(29,41,1.9),(24,47,2)],[[(37,41.6,.4),(33,44.4,.8),(29,47.4,.4)]]),(BRAZO,[(69.6,44,1.1),(69.8,48,1.6),(70.4,54,1.6)],[[(67.4,48,.4),(66,52,.8),(66.6,56,.4)]])]).items()}
ESPALDA=dict(      # lo que en Spider-Man tapan la falda y las hombreras; sirve para sus 8 equipamientos
    botas=[([(38,68.6),(44,65.6),(52,64),(64,64.6),(74,65),(84,65.4),(84,77),(72,77.4),(60,77.8),(50,78.6),(47.6,77),(46,73.6),(42,71)],[[(38,68.6),(44,65.6),(52,64)],[(72,64.8),(84,65.4)],[(50,78.4),(60,77.7),(72,77.4),(84,77)]],[(45,69,1.6),(54,69,2.4),(70,69.4,2.2),(82,69.6,1.6)],[[(50,75,.5),(58,74.6,1),(70,74.4,.5)]])],
    guantes=[([(63,43.6),(64.6,38),(68,34),(72,33.4),(76,36),(78.4,41),(77.6,45.6),(68,45.6)],[[(68,34),(72,33.4),(76,36),(78.4,41),(77.6,45.6)],[(62.6,43)]],[(69,37.6,1.6),(74,40.6,2.2)],[]),([(64.4,60),(69,57.6),(74.6,57.6),(77,61),(77.6,68),(79.4,75),(75,78),(72.6,80),(68,80),(65.6,74)],[[(74.6,57.6),(77,61),(77.6,68),(79.4,75)],[(68,57.8),(64.4,60),(65.6,74),(68,80),(72.6,80.6)]],[(70.6,61,1.8),(71.4,68,2.4),(74,75,1.8)],[[(66.6,70,.4),(69,72.6,.8),(72,73.6,.4)]])])
for (i_,k_),d_ in D.items():
    if i_==274: A_MANO[i_,k_]={n:[dict(fondo=a[:-3]+[(46,79.2),(41.6,78.6),(40,75.4),(40.4,71)] if n=='botas' and k_!='celestial' else a,contorno=b,luz=l,pliegues=p,tela=d_['tela']) for a,b,l,p in u] for n,u in ESPALDA.items()}      # sin la falda del molde queda mas muslo a la vista
TINTA=(8,6,12)
def pinta(c,partes):     # pinta esas partes sobre la pieza, a 4 veces su resolucion
    k=4*Z; g=lambda p:((p[0]+M)*k,(p[1]+M)*k); T=(c.shape[1]*4,c.shape[0]*4)
    for t in partes:
        L=Image.new('RGBA',T); m=Image.new('L',T); ImageDraw.Draw(m).polygon([g(p) for p in t['fondo']],fill=255); d=ImageDraw.Draw(L); d.rectangle((0,0)+T,fill=t['tela'][1] if 'tela' in t else (47,41,60))
        def linea(p,w,col):
            q=[]      # con el ancho que va cambiando
            for a,b in zip(p,p[1:]): q+=[tuple(np.array(a)*(1-u)+np.array(b)*u) for u in np.linspace(0,1,60)]
            for x,y,*r in q: r=w(r[0] if r else 0)*k/2; X,Y=g((x,y)); d.ellipse((X-r,Y-r,X+r,Y+r),fill=col)
        if 'tela' in t:
            [linea(l,lambda _:4.4,t['tela'][0]) for l in t['contorno']]; linea(t['luz'],lambda r:r,t['tela'][2]); L=L.filter(ImageFilter.GaussianBlur(.9*k)); d=ImageDraw.Draw(L); [linea(l,lambda r:r,tuple((np.array(t['tela'][0])*.6+np.array(t['tela'][1])*.4).astype(int))) for l in t['pliegues']]; linea([(x+.5,y-.6,r) for x,y,r in t['luz']],lambda r:r*.3,tuple((np.array(t['tela'][2])*.7+76).astype(int))); L=L.filter(ImageFilter.GaussianBlur(.32*k)); d=ImageDraw.Draw(L)
        else:
          for w,col in((4.6,(36,31,44)),(2.6,(24,21,30))): [linea(l,lambda _,w=w:w,col) for l in t['contorno']]
        for n,(o,l) in(('tiras',((122,92,72),(206,170,132))),('verde',((16,84,30),(62,190,58)))):
            for h in t.get(n,[]):
                linea(h,lambda r:r+.75,TINTA); a,b=h[0],h[-1]; linea([*h[:-1],b],lambda r:r,o); s_=.16; linea([(x-s_,y-s_*.4,r) for x,y,r in h],lambda r:max(r-.3,.4),l)
                if n=='tiras': linea([(x-.3,y-.1,r) for x,y,r in h],lambda r:r*.28,(238,212,172))
        [linea(l,lambda _:.75,TINTA) for l in t['contorno']]
        L=np.array(L).astype(float); m=np.array(m).astype(float)/255
        for l in t['contorno']:      # el contorno sale un poco del fondo
            q=Image.new('L',T); e=ImageDraw.Draw(q); e.line([g(p) for p in l],fill=255,width=int(.66*k)); m=np.maximum(m,np.array(q)/255.)
        L[...,3]=m*255; r=np.array(Image.fromarray(L.astype('uint8')).reduce(4)); z=r[...,3]>127
        if 'tela' in t:      # se funde con lo dibujado
            q=np.array(Image.fromarray((z*255).astype('uint8')).filter(ImageFilter.GaussianBlur(1.1*Z))).astype(float)/255; q=np.clip(q*2-1,0,1); q[(c[...,3]==0)|(r[...,:3].max(2)<30)]=1; c[z,:3]=(c[z,:3]*(1-q[z,None])+r[z,:3]*q[z,None])
        else: c[z]=r[z]
        c[z,3]=255
    return c
def grande(a):     # el cuerpo al triple, con los bordes en diagonal en vez de escalones (scale3x)
    n=np.where(a[...,3:]>127,a,0); n[...,3]=np.where(n[...,3]>127,255,0); q=np.pad(n,((1,1),(1,1),(0,0)),'edge').astype(int); q=q[...,0]*16777216+q[...,1]*65536+q[...,2]*256+q[...,3]
    A,B,C,D_,E,F_,G,H_,I=[q[1+y:q.shape[0]-1+y,1+x:q.shape[1]-1+x] for y in(-1,0,1) for x in(-1,0,1)]; ok=(B!=H_)&(D_!=F_); db,bf,dh,hf=D_==B,B==F_,D_==H_,H_==F_
    o=[[np.where(ok&db,D_,E),np.where(ok&((db&(E!=C))|(bf&(E!=A))),B,E),np.where(ok&bf,F_,E)],[np.where(ok&((db&(E!=G))|(dh&(E!=A))),D_,E),E,np.where(ok&((bf&(E!=I))|(hf&(E!=C))),F_,E)],[np.where(ok&dh,D_,E),np.where(ok&((dh&(E!=I))|(hf&(E!=G))),H_,E),np.where(ok&hf,F_,E)]]
    ruido=sum((np.abs(np.roll(n[...,:3].astype(int),(y,x),(0,1))-n[...,:3]).sum(2)>90) for y in(-1,0,1) for x in(-1,0,1))>5; o=[[np.where(ruido,E,v_) for v_ in l] for l in o]      # donde es puro puntito (la cara) queda como esta
    r=np.zeros((a.shape[0]*3,a.shape[1]*3),'int64')
    for y in range(3):
        for x in range(3): r[y::3,x::3]=o[y][x]
    return np.stack([r>>24&255,r>>16&255,r>>8&255,r&255],-1).astype('uint8')
def exporta_dibujos(i,gif,solo=()):     # solo: rehacer nada mas que las piezas de esos equipamientos
    d=P[i]; F=cuadros(R+'storage/app/public/'+gif); W,H=F[0][0].size; e=escala(d); q=sigue(F,d,e); nom=nombre(gif); carp=f'{R}public/images/equipado/pj/{nom}'; tam=((W+2*M)*Z,(H+2*M)*Z)
    # cuanto se corre cada punto en cada cuadro: el promedio de los huesos que tiene cerca
    def puntos(p): return np.array([v(a)*(1-t)+v(b)*t for a,b in [(p['t'],p['c']),(p['c'],(v(p['sL'])+p['sR'])/2),(p['sL'],p['sR']),((v(p['sL'])+p['sR'])/2,p['b']),(p['bL'],p['bR']),(p['sL'],p['aL'][0]),p['aL'],(p['sR'],p['aR'][0]),p['aR'],(p['bL'],p['lL'][0]),p['lL'][:2],p['lL'][1:],(p['bR'],p['lR'][0]),p['lR'][:2],p['lR'][1:]] for t in np.linspace(0,1,6)])
    y,x=np.mgrid[0:tam[1],0:tam[0]]; X=(x+.5)/Z-M; Y=(y+.5)/Z-M; p0=puntos(q[0]); w=np.exp(-((X[...,None]-p0[:,0])**2+(Y[...,None]-p0[:,1])**2)/(2*(8*e)**2))+1e-9; w/=w.sum(2,keepdims=True)
    mov=[w@(puntos(p)-p0) for p in q]; clav=[puntos(p).tobytes() for p in q]; uni=list(dict.fromkeys(clav)); pos=[uni.index(c) for c in clav]; pr=[clav.index(u) for u in uni]
    # el cuerpo sin vestir, separado por zonas: la que cubre una pieza dibujada no se muestra
    G=np.array(F[0][0]); z0=zonas(d,e,(W,H)); s0=sombra(G); todas={n:[] for n in NOM.values()}
    def mueve(g,j): g=np.array(g,float); u=np.exp(-((g[:,None]-p0)**2).sum(2)/(2*(8*e)**2))+1e-9; return g+(u/u.sum(1,keepdims=True))@(puntos(q[j])-p0)
    torso=[]
    for j,(f,p) in enumerate(zip(F,q)):
        A=grande(np.array(f[0])); z=np.kron(zonas(p,e,(W,H)),np.ones((3,3),int)); pe=np.kron(np.array(pelo(p,(W,H),k=1))>0,np.ones((3,3)))>0 if 'pelo' in d else np.zeros(z.shape,bool)
        if i in CUERPO:
            z[(z==1)|(z==2)]=3
            for n in(1,2)+((0,) if 'cabeza' in CUERPO[i] else ()):
                m=Image.new('L',(W*3,H*3)); [ImageDraw.Draw(m).polygon([tuple(v*3 for v in t) for t in mueve(g,j)],fill=1) for g in CUERPO[i][NOM[n]]]; z[(np.array(m)>0)&((z!=0)|(i==274))]=n
            if 'borde' in CUERPO[i]:      # del borde de abajo de la ropa para abajo son las piernas, aunque se mueva
                x0,y0,x1,y1=CUERPO[i]['borde']; a=np.array(f[0]).astype(int); az=(a[...,2]>a[...,0]+8)&(a[...,3]>127)
                h=[]
                for x_ in range(x0,x1):
                    h=[y_ for y_ in range(y0,y1) if az[y_,x_]] or h      # si ahi no se ve, a la altura del de al lado
                    if h: b=z[(h[-1]+1)*3:(h[-1]+8)*3,x_*3:x_*3+3]; b[b==3]=1; b=z[y0*3:(h[-1]+1)*3,x_*3:x_*3+3]; b[b==1]=3
        torso.append((z==3)|((z==2)&(i==274)))
        for n,m in NOM.items():
            for r,con in((m,False),(m+'-pelo',True),(m+'-bajo',None)):
                if con and(n or 'pelo' not in d) or con is None and n!=1: continue
                c=A.copy(); si=(z==n)|pe if con else (z==n)&~pe; si&=(np.arange(H*3)[:,None]>(v(p['b'])[1]-1)*3)|(con is not None); c[np.array(Image.fromarray((si*255).astype('uint8')).filter(ImageFilter.MaxFilter(3)))==0]=0;      # un poco de mas, para que no se vea la union
                todas.setdefault(r,[]).append(c)
    C=len(uni)
    for m,l in todas.items() if not solo else ():
        o=Image.new('RGBA',(len(l)*W*3,H*3)); [o.paste(Image.fromarray(c),(j*W*3,0)) for j,c in enumerate(l)]; o.save(f'{carp}/{m}-color.webp',lossless=True,method=6)
    hechos=[]; ropa=[np.pad(grande(np.array(F[j][0]))[...,3]>0,M*Z)&np.pad(torso[j],M*Z) for j in pr]
    for (a,k),t in D.items():
        if a!=i or solo and k not in solo: continue
        im=Image.open(f'{R}resources/equipado/dibujos/{i}/{k}.webp').convert('RGBA'); sx,sy,tx,ty=t['lugar']; h=im.width/t.get('ancho',1084); gx=(lambda u,r:(u,r)) if 'gif' in t else (lambda u,r:((u-tx)/sx,(r-ty)/sy)); B=np.array(im.transform((tam[0]*2,tam[1]*2),Image.AFFINE,(sx*h/Z/2,0,(tx-M*sx)*h,0,sy*h/Z/2,(ty-M*sy)*h),Image.BICUBIC).reduce(2)); B[...,3]=np.where(B[...,3]>120,255,0)
        pieza=np.full(tam[::-1],'armadura',dtype=object)
        def dentro(P_): m=Image.new('L',tam); [ImageDraw.Draw(m).polygon([((a_+M)*Z,(b_+M)*Z) for a_,b_ in (gx(*p) for p in g)],fill=1) for g in P_]; return np.array(m)>0
        if 'falda' in t: pieza[(Y>68)&~dentro(t['falda'])]='botas'; B[dentro(t['borra'])]=0
        for n in('botas','guantes','casco'):
            if n in t: pieza[dentro(t[n])]=n
        borde=np.array(Image.fromarray(((pieza=='armadura')*255).astype('uint8')).filter(ImageFilter.MaxFilter(9)))>0; filo=borde&(pieza=='botas')&('gif' not in t); pieza[filo]='armadura'      # el filo de la falda no queda en las botas
        os.makedirs(f'{carp}/{k}',exist_ok=True); gr=lambda a:np.pad(np.kron(a,np.ones((Z,Z))),M*Z); zz=np.pad(np.kron(z0+1,np.ones((Z,Z),int)),M*Z)-1; al=gr(G[...,3])>128; so=gr(s0)
        # de cada pieza salen dos: con la coraza (o las botas) del mismo equipamiento, y "-sola", que completa lo que le taparian las otras
        for n,sola in((n,z) for n in ZONA for z in((False,True) if n!='casco' else (False,))):
            c=B.copy(); c[pieza!=n]=0; zn=ZONA[n]; r=(zz==zn)&al&(pieza!=n)&(B[...,3]>0) if n!='casco' else np.zeros_like(al)
            if n=='armadura' and sola and 'tapa' in t: c[dentro(t['tapa'])]=0      # la sombra entre la falda y el brazo, que es de las piernas
            if n=='armadura' and sola: c[filo]=0; r&=~filo&(Y<v(d['b'])[1])
            mano=A_MANO.get((a,k),{}).get(n) if sola else None
            if mano or 'otro' in t: r[:]=False      # otro: el dibujo no calca el cuerpo, no se rellena nada
            c[r,:3]=so[r][:,None]/255*np.array((t['tela'][0] if 'tela' in t else (86,46,132)) if n=='armadura' else (t['tela'][1] if 'tela' in t else (44,38,54))); c[r,3]=255
            if mano:
                m=Image.new('L',tam); [ImageDraw.Draw(m).polygon([((x_+M)*Z,(y_+M)*Z) for x_,y_ in g],fill=1) for g in CUERPO.get(i,{}).get(NOM[zn],[])]; c[(np.array(m)==0)&('gif' not in t)]=0; c=pinta(c,mano)
            c=np.array(limpia(Image.fromarray(c))); o=Image.new('RGBA',(tam[0]*C,tam[1]))
            for u,j in enumerate(pr): # cada cuadro: de donde sale cada punto (el movimiento es chico y suave)
                mv=mov[j] if n!='casco' or 'otro' not in t else np.broadcast_to(v(q[j]['c'])-v(q[0]['c']),mov[j].shape)      # el casco va entero con la cabeza
                yy=np.clip((y-mv[...,1]*Z).round().astype(int),0,tam[1]-1); xx=np.clip((x-mv[...,0]*Z).round().astype(int),0,tam[0]-1); h=c[yy,xx]; o.paste(Image.fromarray(np.where(ropa[u][...,None],0,h).astype('uint8') if mano and n=='botas' else h),(u*tam[0],0))      # la ropa cae sobre las piernas
            o.save(f'{carp}/{k}/{n}{"-sola" if sola else ""}.webp',quality=90,alpha_quality=100,method=6)
        hechos.append(k)
    if solo: return hechos
    tot=sum(t for _,t in F); ini=np.cumsum([0]+[t for _,t in F])[:-1]/tot*100; cc=W+2*M; ch=H+2*M
    kf=lambda P_:''.join(f'{a:.3f}%{{background-position:{b};-webkit-mask-position:{b}}}' for a,b in zip(ini,P_)); css=open(f'{carp}/pose.css',encoding='utf8').read().split('/* dibujos */')[0]
    css+=f'''/* dibujos */
.pj-{nom} .dibujo{{visibility:visible;left:-{M}px;top:-{M}px;width:{cc}px;height:{ch}px;background-size:{cc*C}px {ch}px;-webkit-mask-size:{cc*C}px {ch}px;animation:pj{i}-dibujo {tot/1000:g}s step-end infinite}}
@keyframes pj{i}-dibujo{{{kf([f'{-c*cc}px 0' for c in pos])}}}
.pj-{nom} .color{{visibility:visible;width:{W}px;height:{H}px;background-size:{len(F)*W}px {H}px;animation:pj{i}-color {tot/1000:g}s step-end infinite}}
@keyframes pj{i}-color{{{kf([f'{-j*W}px 0' for j in range(len(F))])}}}
'''
    open(f'{carp}/pose.css','w',encoding='utf8',newline='').write(css); return hechos
if __name__=='__main__':
    i=int(sys.argv[1]); print(json.dumps([i,exporta_dibujos(i,{p['id']:p['gif'] for p in json.load(open(sys.argv[2],encoding='utf8'))}[i],sys.argv[3:])]))
