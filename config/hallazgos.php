<?php

// Lo que se puede descubrir en cada zona (App\Support\Exploracion). La clave es nivel-variante de la ciudad y el orden es fijo:
// criatura común, criatura rara, criatura épica, material especial, reliquia y tesoro.
// Cada uno: 'nombre|dibujo|tono'. El dibujo y el tono son para resources/hallazgos/instalar.py, que arma
// public/images/hallazgos/{zona}-{n}.webp (n de 1 a 6). Cambiar el orden o una clave le cambia el descubrimiento a quien ya lo tiene
return [
    'zonas' => [
        '0-0'   => ['Conejo Saltarín|Rabbit', 'Zorro Curioso|Fox', 'Ciervo Blanco|Deer|gris', 'Cuarzo Opaco|Rock', 'Brújula del Viajero|Compass', 'Bolsa del Novato|Money bag'],
        '5-0'   => ['Rata Callejera|Rat', 'Perro Rebelde|Guide dog', 'Gato Negro|Black cat', 'Cadena Retorcida|Chains', 'Megáfono Rebelde|Megaphone', 'Billete Antiguo|Dollar banknote'],
        '5-1'   => ['Ardilla Veloz|Chipmunk', 'Pato Real|Duck', 'Búho Sabio|Owl', 'Ámbar Dulce|Honey pot', 'Cometa Perdida|Kite', 'Moneda de la Fuente|Coin'],
        '10-0'  => ['Cangrejo de Bodega|Crab', 'Loro Pirata|Parrot', 'Pulpo de las Profundidades|Octopus', 'Coral Negro|Coral|oscuro', 'Ancla Maldita|Anchor', 'Bandera del Capitán|Pirate flag'],
        '10-1'  => ['Gaviota Ladrona|Bird|gris', 'Foca Dorada|Seal|40', 'Delfín Guía|Dolphin', 'Perla Rosada|Oyster', 'Anzuelo de Oro|Hook|45', 'Cargamento Secreto|Package'],
        '15-0'  => ['Rana de Lluvia|Frog', 'Caracol de Cristal|Snail|200', 'Mariposa de Tormenta|Butterfly', 'Gota Eterna|Droplet', 'Paraguas Encantado|Umbrella', 'Loto Dorado|Lotus|45'],
        '15-1'  => ['Erizo del Musgo|Hedgehog', 'Lobo Gris|Wolf', 'Oso Ancestral|Bear', 'Savia Petrificada|Wood', 'Máscara del Bosque|Goblin|110', 'Nido Escondido|Nest with eggs'],
        '20-0'  => ['Nutria Juguetona|Otter', 'Castor Constructor|Beaver', 'Cisne de Espuma|Swan', 'Piedra de Río|Rock|210', 'Cántaro Sagrado|Amphora', 'Arcoíris Atrapado|Rainbow'],
        '20-1'  => ['Paloma Mensajera|Dove', 'Gato del Canal|Cat', 'Pez Carnaval|Tropical fish', 'Cristal Soplado|Crystal ball', 'Máscaras del Carnaval|Performing arts', 'Violín del Maestro|Violin'],
        '25-0'  => ['Carpa Koi|Fish|15', 'Panda Errante|Panda', 'Dragón del Puente|Dragon face', 'Jade Bruto|Gem stone|140', 'Farol del Puente|Red paper lantern', 'Sobre de la Fortuna|Red envelope'],
        '25-1'  => ['Mapache Nocturno|Raccoon', 'Alce Otoñal|Moose', 'Zorro Espiritual|Fox|200', 'Hoja de Cobre|Maple leaf', 'Campana del Templo|Bell', 'Rosario de Oro|Prayer beads|45'],
        '30-0'  => ['Escorpión Rojo|Scorpion', 'Camello Salvaje|Camel', 'Serpiente de Arena|Snake|45', 'Fibra de Cactus|Cactus', 'Urna Antigua|Funeral urn', 'Escarabajo Sagrado|Beetle'],
        '30-1'  => ['Cuervo Vigía|Blackbird', 'Murciélago del Granero|Bat', 'Fantasma de la Aldea|Ghost', 'Tuerca Oxidada|Nut and bolt|20', 'Oso de Trapo|Teddy bear', 'Llave de la Casona|Old key'],
        '35-0'  => ['Gallo Bravo|Rooster', 'Burro Cantor|Donkey', 'Jaguar Sagrado|Leopard', 'Chile Volcánico|Hot pepper', 'Piñata Encantada|Piñata', 'Máscara Solar|Sun with face'],
        '35-1'  => ['Bicho Pixel|Alien monster', 'Robot Perdido|Robot', 'Fantasma Arcade|Ghost|300', 'Disco Retro|Floppy disk', 'Joystick de Oro|Joystick|45', 'Ficha Maestra|Slot machine'],
        '40-0'  => ['Cucaracha Blindada|Cockroach', 'Gato de la Barra|Cat|280', 'Toro Furioso|Ox', 'Corcho Añejo|Bottle with popping cork', 'Guitarra Legendaria|Guitar', 'Copa del Dueño|Wine glass'],
        '40-1'  => ['Ratón Goloso|Mouse', 'Lechuza de los Faroles|Owl|280', 'Gato de la Suerte|Cat face|45', 'Especia Rara|Salt', 'Lámpara de Aceite|Diya lamp', 'Caja Misteriosa|Takeout box'],
        '45-0'  => ['Mono Bailarín|Monkey', 'Pavo Real|Peacock', 'Caballo de Feria|Carousel horse', 'Pólvora de Colores|Firecracker', 'Abanico Ceremonial|Folding hand fan', 'Fuego Artificial Eterno|Fireworks'],
        '45-1'  => ['Pollito Perdido|Front-facing baby chick', 'Tejón Astuto|Badger', 'Tigre Blanco|Tiger|gris', 'Raíz de Ginseng|Ginger root', 'Vasija de Barro|Jar', 'Nudo de la Fortuna|Knot|0'],
        '50-0'  => ['Polilla de Tela|Butterfly|30', 'Caracol Pintor|Snail|320', 'Bisonte Cubista|Bison', 'Pigmento Puro|Artist palette', 'Pincel del Maestro|Paintbrush', 'Cuadro Perdido|Framed picture'],
        '50-1'  => ['Perro Callejero|Dog', 'Urraca Neón|Bird|290', 'Dragón Neón|Dragon|190', 'Cable Cargado|Electric plug', 'Auriculares Únicos|Headphone', 'Disco de Platino|Optical disk'],
        '55-0'  => ['Cuervo de la Torre|Blackbird|230', 'Zorro Urbano|Fox|350', 'Unicornio Real|Unicorn', 'Engranaje de Latón|Gear|40', 'Reloj de Chimenea|Mantelpiece clock', 'Corona Perdida|Crown'],
        '55-1'  => ['Koala Dormilón|Koala', 'Perezoso Zen|Sloth', 'Panda Rosado|Panda|330', 'Bambú Dulce|Pine decoration', 'Moño Rosado|Ribbon', 'Osito de Gala|Teddy bear|300'],
        '60-0'  => ['Paloma de Palacio|Dove|45', 'Caballo de Guerra|Horse', 'Águila Imperial|Eagle', 'Pluma de Acero|Feather|210', 'Escudo del Palacio|Shield', 'Medalla del Emperador|Sports medal'],
        '60-1'  => ['Pez Dorado|Fish|45', 'Tortuga Milenaria|Turtle', 'León Guardián|Lion', 'Incienso Sagrado|Candle', 'Pergamino Imperial|Scroll', 'Sello Imperial|Mahjong red dragon'],
        '65-0'  => ['Grillo Cantor|Cricket', 'Mono Sabio|See-no-evil monkey', 'Dragón Celestial|Dragon|220', 'Té de Mil Años|Teacup without handle', 'Campanilla del Viento|Wind chime', 'Yin Yang Eterno|Yin yang'],
        '65-1'  => ['Escarabajo Lunar|Lady beetle|220', 'Conejo Lunar|Rabbit|230', 'Panda de Luna|Panda|230', 'Polvo de Luna|Crescent moon', 'Flauta de Bambú|Flute', 'Pastel de Luna|Moon cake'],
        '70-0'  => ['Araña Tejedora|Spider', 'Murciélago Vampiro|Bat|350', 'Espectro de la Mansión|Ghost|130', 'Telaraña de Plata|Spider web', 'Espejo Embrujado|Mirror', 'Ataúd en Miniatura|Coffin'],
        '70-1'  => ['Caniche Real|Poodle', 'Cisne Negro|Swan|oscuro', 'Corcel Real|Horse|45', 'Hilo de Oro|Thread|45', 'Trompeta Real|Trumpet', 'Anillo de la Reina|Ring'],
        '75-0'  => ['Mono de los Tejados|Monkey|45', 'Serpiente Esmeralda|Snake', 'Dragón de la Bahía|Dragon face|200', 'Seda Roja|Scarf|0', 'Dado Cargado|Game die', 'Velero de Jade|Sailboat|140'],
        '75-1'  => ['Lagarto de Ceniza|Lizard|gris', 'Lobo de Fuego|Wolf|15', 'Fénix Joven|Phoenix bird', 'Ceniza Ardiente|Fire', 'Casco del Héroe|Rescue workers helmet', 'Corazón en Llamas|Heart on fire'],
        '80-0'  => ['Gecko Dorado|Lizard|45', 'Cocodrilo del Templo|Crocodile', 'Elefante Blanco|Elephant', 'Hibisco Real|Hibiscus', 'Mano Protectora|Hamsa', 'Loto de Cristal|Lotus|200'],
        '80-1'  => ['Medusa Brillante|Jellyfish', 'Tiburón de Ruinas|Shark', 'Ballena Fantasma|Whale|gris', 'Caracola Negra|Spiral shell|oscuro', 'Tridente Hundido|Trident emblem', 'Barco del Naufragio|Passenger ship'],
        '85-0'  => ['Mosca Mutante|Fly|110', 'Zorrino Tóxico|Skunk', 'Gorila de Acero|Gorilla|210', 'Chatarra Radiactiva|Radioactive', 'Brazo Mecánico|Mechanical arm', 'Núcleo de Energía|Battery'],
        '85-1'  => ['Gusano Excavador|Worm', 'Rata Gigante|Rat|20', 'Cocodrilo Albino|Crocodile|gris', 'Hongo Luminoso|Mushroom|180', 'Linterna Eterna|Flashlight', 'Locomotora Dorada|Locomotive|45'],
        '90-0'  => ['Carpa Voladora|Carp streamer', 'Tigre de Montaña|Tiger', 'Dragón Imperial|Dragon', 'Porcelana Azul|Teapot|210', 'Daga del General|Dagger', 'Peón de Jade|Chess pawn|140'],
        '90-1'  => ['Salamandra|Lizard|0', 'Halcón de Brasas|Eagle|15', 'Ogro Rojo|Ogre', 'Roca Volcánica|Volcano', 'Kimono del Maestro|Martial arts uniform', 'Espadas Cruzadas|Crossed swords'],
        '95-0'  => ['Dodo|Dodo', 'Cuello Largo|Sauropod', 'Tirano Rey|T-rex', 'Hueso Fósil|Bone', 'Colmillo Gigante|Tooth', 'Huevo Fosilizado|Egg|90'],
        '95-1'  => ['Cangrejo Lunar|Crab|230', 'Marciano Polizón|Alien', 'Ballena Estelar|Spouting whale|270', 'Polvo de Estrellas|Sparkles', 'Telescopio del Capitán|Telescope', 'Planeta en Miniatura|Ringed planet'],
        '100-0' => ['Dragón de Entrenamiento|Dragon face|45', 'León Dorado|Lion|45', 'Dragón Final|Dragon|0', 'Escama de Dragón|Large orange diamond|0', 'Orbe del Dragón|Crystal ball|20', 'Trofeo Final|Trophy'],
        '100-1' => ['Murciélago de Obsidiana|Bat|oscuro', 'Troll del Altar|Troll', 'Dragón Ancestral|Dragon|280', 'Cristal de Sangre|Gem stone|350', 'Cráneo Ritual|Skull', 'Corazón del Dragón|Anatomical heart'],
    ],

    // Los que no son de ninguna zona: public/images/hallazgos/{clave}.webp
    'otros' => [
        'hierbas' => 'Hierbas|Herb', 'piedra' => 'Piedra protectora|Nazar amulet', 'nada' => 'Huellas|Footprints', 'mapa' => 'Descubrimientos|World map',
        'x-1' => 'Estrella Caída|Shooting star', 'x-2' => 'Geoda Gigante|Gem stone|290', 'x-3' => 'Huevo Misterioso|Egg|280', 'x-4' => 'Reliquia Legendaria|Glowing star', 'x-5' => 'Lluvia de Esmeraldas|Gem stone|140',
        // Los peces de los trabajos y los minijuegos (App\Support\Actividades::PECES dice la rareza)
        'p-1' => 'Sardina Plateada|Fish|gris', 'p-2' => 'Mojarra Dorada|Fish|40', 'p-3' => 'Caracola|Spiral shell', 'p-4' => 'Cangrejo Azul|Crab|215',
        'p-5' => 'Pez Payaso|Tropical fish', 'p-6' => 'Medusa Lunar|Jellyfish|260', 'p-7' => 'Ostra con Perla|Oyster', 'p-8' => 'Pulpo de Tinta|Octopus|280',
        'p-9' => 'Tortuga Anciana|Turtle|160', 'p-10' => 'Tiburón Gris|Shark', 'p-11' => 'Delfín de Zafiro|Dolphin|215', 'p-12' => 'Koi Dragón|Carp streamer|0',
    ],
];
