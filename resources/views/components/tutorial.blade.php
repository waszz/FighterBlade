{{-- Tutorial del juego: se abre con el botón "?" (evento 'abrir-tutorial') y solo la primera vez a los personajes nuevos.
     Los números salen del código (Explorar, Viajar, Caza, RecompensasTorre, Mercado): si cambian allá, actualizarlos acá. --}}
@props(['personaje'])
@php
    $nivelMaxNovato = \App\Livewire\Explorar::NIVEL_MAX_ENEMIGO_ESPECIAL;
    $costoTeleport = \App\Livewire\Viajar::COSTO_TELEPORT;

    $topeContra = \App\Livewire\Explorar::CONTRA_TOPE;
    $topeRebote = \App\Livewire\Explorar::REBOTE_TOPE;
    // Poder de Batalla (ver App\Support\PoderBatalla)
    $poderInicial = \App\Support\PoderBatalla::BASE;
    $poderPorNivel = \App\Support\PoderBatalla::POR_NIVEL;
    $costoEntrenar1 = \App\Support\PoderBatalla::costoEntrenar(0);
    $costoEntrenar2 = \App\Support\PoderBatalla::costoEntrenar(1);

    // [título, ícono, [párrafos o listas]]. Un string es un párrafo; un array es una lista de puntos
    $temas = [
        ['¡Bienvenido!', '⚔️', [
            'FighterBlade es un juego de peleas por turnos: salís de expedición por las zonas, peleás contra enemigos y otros jugadores, juntás las partes de los sets de personajes y subís de nivel hasta el 100.',
            'El recorrido básico es:',
            ['Salís de expedición por una zona y te aparece un enemigo.', 'Peleás: si ganás, cobrás experiencia y oro, y a veces te cae una parte de su set.', 'Juntás las 3 partes de un set y peleás como ese personaje.', 'Subís de nivel, aumenta tu Poder de Batalla y viajás a zonas más difíciles.'],
            'Podés volver a este tutorial cuando quieras con el botón "?" de arriba.',
        ]],
        ['Primeros pasos', '⭐', [
            'Al empezar tenés un regalo y una ayuda:',
            ['En tu inventario hay un Cofre de Bienvenida: abrilo gratis y te da un set completo de nivel 5.', 'Arrancás con 100 esmeraldas. Cada 24 horas, si tenés menos de 100, al entrar al juego se te completan hasta 100 (con 90 recibís 10).', "Hasta el nivel " . ($nivelMaxNovato + 1) . " te enfrentás a Wolverine en la Ciudad: cada victoria te sube un nivel entero. Aparece solo, no hace falta salir de expedición.", "Mientras seas nivel 1 o 2 estás protegido: nadie te puede atacar (y vos tampoco podés atacar a otros jugadores)."],
        ]],
        ['Tu panel', '👤', [
            'A la izquierda (en el celular, con el botón de perfil) está tu personaje:',
            ['Nivel, oro y esmeraldas. Tocando el oro abrís el Banco de Oro.', 'Si estás de expedición o recuperándote, la cuenta regresiva.', 'Tu Poder de Batalla y de dónde sale.', 'La barra de experiencia: pasando el mouse ves cuánto te falta para subir.', 'Tu tipo de daño, tus poderes y tu joya: tocalos para leer qué hacen.'],
            'Al lado de tu nombre está la cara de tu muñeco: se ve entero en tu inventario y en tu ficha. En los rankings y en el chat va la cara del set que tenés equipado. No da poder ni pelea, pero se le ven puestos los equipamientos y las piezas sueltas que lleves: desde +25, cada pieza brilla con el color de su forja. Tocándola le cambiás el color del pelo, de los ojos y de la ropa por ' . \App\Support\Muneco::ORO_CAMBIAR . ' de oro (la primera vez es gratis).',
            'En Extras, en Cosméticos, hay ' . count(\App\Support\Cosmeticos::delTipo('heroe')) . ' skins para usar otro personaje: se desbloquean completando zonas, subiendo la Torre, venciendo al jefe de la semana, subiendo de nivel o con esmeraldas. Con una skin puesta no se ve tu armadura: el ojo de tu inventario la oculta para todos, y el de la ficha de otro jugador te deja mirar la suya. Los dibujos son de elie automata y tres pares de alas, de Orpheus Lab Studio.',
        ]],
        ['Poder de Batalla y niveles', '⏫', [
            'Tu fuerza en la pelea se resume en un solo número: el Poder de Batalla. Cuanto más alto, más pegás y más aguantás.',
            [
                "Arrancás con {$poderInicial} y cada nivel te suma {$poderPorNivel} solo: no hay que repartir nada.",
                "Con el botón \"Entrenar +1\" de tu panel sumás poder pagando oro. Cada punto sale más caro que el anterior ({$costoEntrenar1}, {$costoEntrenar2}...) y podés entrenar hasta 1 punto por nivel.",
                'Tus partes, tus anillos, tu poción y algunos poderes también suman. En tu panel ves cuánto aporta cada cosa.',
                'Algunos estados (Aturdido, Congelado...) te bajan el poder mientras duran: aparece en rojo.',
                'Tocando a tu rival antes de pelear ves su Poder de Batalla, para compararlo con el tuyo.',
                'El poder de los rivales del juego depende de su nivel y de un + al azar, como el de tus partes en la Herrería: cada + les suma 3 de poder. Pueden salir hasta con su nivel (uno de nivel 40, hasta +40) y los más altos son más raros. Si les ganás, cada + te da ' . str_replace('.', ',', (string) \App\Support\PoderRival::PREMIO_POR_FORJA) . '% más de oro y experiencia. Recién desde el nivel ' . \App\Support\PoderRival::PODERES_DESDE . ' pelean con poderes.',
            ],
            'Cada victoria te da un porcentaje de la experiencia que pide tu nivel: 3% hasta el nivel 25 y 2% después (1% en los niveles 50 y 75). Las expediciones dan 25% más. Las misiones y la Torre dan 50% más si el rival es de tu nivel o más alto; contra rivales de menor nivel dan menos (10% menos por cada nivel que les llevás), igual que ir de expedición a una zona baja.',
        ]],
        ['Expedición', '🧭', [
            'En la Ciudad elegís cuánto dura la expedición. Al terminar te aparece un enemigo de la zona.',
            ['5 minutos: podés conseguir el Equipo del enemigo.', '10 minutos: el Entrenamiento.', '15 minutos: el Accesorio.', 'En El Comienzo, la primera zona, la expedición dura 2 minutos.'],
            'Si le ganás, hay un 10% de chance de que te caiga esa parte (con el buff o la Poción de Búsqueda, más o seguro). A veces también caen pociones.',
            'Mientras estás de expedición podés cancelarla desde el panel.',
        ]],
        ['Hallazgos', '🗺️', [
            'Durante la expedición pueden pasar cosas: cruzarte con una criatura, encontrar un cofre, hierbas, minerales, una reliquia o un tesoro. Pasan solas, no hace falta que estés conectado, y no cambian cuánto dura.',
            ['Cada ' . \App\Support\Exploracion::MINUTOS_POR_TRAMO . ' minutos elegidos hay una oportunidad de encontrar algo: 1 en la de 5, 2 en la de 10 y 3 en la de 15. Con Expedición rápida son las mismas.', 'Al terminar te aparece el enemigo de siempre. Lo que encontraste es tuyo ganes, pierdas o huyas.', 'Si cancelás la expedición, perdés los hallazgos.'],
            'En Hallazgos, desde la Ciudad, ves lo que descubriste. Cada zona tiene 3 criaturas, un material especial, una reliquia y un tesoro. Si la completás ganás oro, gemas, una piedra protectora y +' . \App\Support\Exploracion::PODER_POR_ZONA . ' de Poder de Batalla para siempre.',
            ['Hierbas: con ellas preparás pociones en Actividades, en la Cocina.', 'Minerales: son gemas para la Herrería.', 'Material especial: te da una piedra protectora. Usala en la Herrería y, si lo que forjás se iba a romper, se gasta la piedra y no lo perdés.', 'Cofres: traen oro y a veces una poción, un objeto u otro cofre.', 'Muy rara vez pasa algo extraordinario.'],
            'Las misiones de explorador avanzan solas y dan premios. Descubriendo también ganás títulos y marcos para tu foto: se ponen en Extras, en Cosméticos.',
            'Cada mascota sabe hacer algo: puesta, te da más chance de encontrar criaturas, cofres, minerales, hierbas o reliquias. Tocala en tu inventario para ver qué hace.',
        ]],
        ['Actividades', '🧰', [
            'Los trabajos y los minijuegos se pueden hacer siempre, también mientras entrenás. No frenan ni cambian tu entrenamiento.',
            ['Ayudante de herrero: consigue gemas para la Herrería.', 'Pescador: consigue peces, que van a tu inventario. Los cortás para la Cocina o los vendés, y completan la colección de Hallazgos.', 'Alquimista: junta hierbas para preparar pociones.', 'Comerciante: gana oro.', 'Explorador: encuentra hallazgos de la zona donde estás, hierbas y gemas.'],
            'Los trabajos avanzan solos, no hace falta que estés conectado. Podés tener uno a la vez y sumar hasta ' . intdiv(\App\Support\Actividades::MINUTOS_POR_DIA, 60) . ' horas por día. Si lo dejás antes, no cobrás nada.',
            'Cada nivel de una profesión te da un ' . \App\Support\Actividades::BONUS_POR_NIVEL . '% más de lo que conseguís (un ' . \App\Support\Actividades::BONUS_NIVEL_ALTO . '% más desde el nivel ' . (\App\Support\Actividades::NIVEL_ALTO + 1) . '). Los rangos son Principiante, Aprendiz, Oficial, Experto y Maestro. Los rangos abren trabajos que pagan más y, desde Oficial, un encargo especial por día.',
            'En la Cocina, con los cortes de pescado, preparás comidas. Quedan en tu inventario: click derecho para comerlas, o tocalas para comerlas, venderlas, compartirlas o guardarlas en el clan. Cuando comés una, te da bonus por un rato: Poder de Batalla, experiencia, oro, drops, hallazgos, menos espera después de pelear o trabajos que rinden más. Hace efecto una por vez y no cuenta en el Torneo.',
            'Si mezclás los cortes con hierbas, hacés pociones. Con más rango de Pescador salen más cortes de cada pez y se abren más comidas; con más rango de Alquimista, más pociones.',
            'Con los trofeos de la Caza hay recetas especiales: comidas que te dan más Poder de Batalla contra las bestias o más garras al vencerlas, y pociones más fuertes. Están en la Cocina, en "Con trofeos de caza".',
            'Las pociones de Veneno, Fuego, Hielo, Sangrado, Aturdimiento y Parálisis le bajan el Poder de Batalla a tu rival durante la pelea cuando atacás (entre ' . min(array_column(\App\Support\PocionEstado::TIPOS, 'baja')) . '% y ' . max(array_column(\App\Support\PocionEstado::TIPOS, 'baja')) . '%). Si le ganás a otro jugador, hay ' . \App\Support\PocionEstado::CHANCE_QUEDAR . '% de que le quede ese estado por ' . \App\Support\PocionEstado::MINUTOS . ' minutos: aturdido no puede pelear, congelado no puede viajar y paralizado no puede hacer ninguna de las dos cosas. No valen en el Torneo ni en los duelos.',
            'La Poción Buscaesmeraldas te puede dar esmeraldas cada vez que ganás. El Pescador también puede hallarlas en el fondo del mar.',
            ['Memoria: encontrar las parejas.', 'Ganzúas: buscar el punto justo de cada traba para abrir un cofre.', 'Reflejos: tocar en el momento justo.', 'Runas mágicas: adivinar una combinación. Verde: la runa está en su lugar. Amarillo: está, pero va en otro lugar. Gris: no está.'],
            'Cada minijuego da premio ' . \App\Support\Minijuegos::PREMIOS_POR_DIA . ' veces por día y tiene ' . \App\Support\Minijuegos::NIVEL_MAXIMO . ' niveles. Practicar no tiene límite, pero no da premios.',
        ]],
        ['Pelear', '⚔️', [
            'Cuando aparece un enemigo elegís "Atacar" o "Huir". La pelea se juega sola, en ' . \App\Livewire\Explorar::RONDAS . ' rondas: en cada una ataca uno solo, por sorteo (el más rápido tiene más chance), y gana el que hizo más daño en total. El Poder de Batalla, el tipo de daño y los poderes de cada uno son los que pesan: tener más poder te da más chance, pero no te asegura ganar.',
            'Si el golpe del rival no supera tu defensa, frenás la mitad. En los golpes críticos, si están parejos, se tiran dados.',
            'Cuando tu Poder de Batalla crece también podés contraatacar (bloqueás el golpe y pegás) y rebotar golpes (no recibís el daño y le devolvés la mitad al que te pegó).',
            'Después de cada pelea hay un tiempo de recuperación:',
            ['En expediciones, en misiones y en la torre: 15 segundos si ganás y 1 minuto si perdés.', 'Contra jugadores (PvP): 10 segundos hasta el nivel 20 y 1 minuto desde el 21.', 'Si empatás: 5 segundos, siempre.', 'Podés saltearlo pagando oro con "Recuperar ya".'],
            'En Mis Peleas tenés tus últimas peleas: podés volver a verlas o compartirlas en el chat.',
        ]],
        ['Sets y partes', '🎽', [
            'Cada personaje del juego es un set de 3 partes: Equipo, Entrenamiento y Accesorio. Cada parte suma a tu Poder de Batalla y pide un nivel mínimo.',
            'Las partes pueden ser normales, raras (15% más de poder), épicas (30% más) o legendarias (50% más). En las expediciones salen ' . \App\Support\Botin::CHANCE_RAREZA['expedicion'][1] . '% raras, ' . \App\Support\Botin::CHANCE_RAREZA['expedicion'][2] . '% épicas y ' . \App\Support\Botin::CHANCE_RAREZA['expedicion'][3] . '% legendarias; en los sets que tocan en cofres y premios, ' . \App\Support\Botin::CHANCE_RAREZA['cofre'][1] . '%, ' . \App\Support\Botin::CHANCE_RAREZA['cofre'][2] . '% y ' . \App\Support\Botin::CHANCE_RAREZA['cofre'][3] . '%. Las que se compran son normales.',
            'Si te equipás las 3 partes del mismo set, peleás como ese personaje: con su imagen, su tipo de daño y los poderes que le hayas fusionado.',
            'El set completo te da un bonus: ' . min(\App\Support\PoderBatalla::BONUS_SET) . '% más de lo que suman sus 3 partes. Con las 3 en +25 pasa a 10%, en +50 a 15%, en +75 a 20% y en +100 a 25% (cuenta la menos forjada).',
            'En Mis Personajes ves todos los sets del juego; los que ya usaste quedan desbloqueados.',
        ]],
        ['Herrería', '🔨', [
            'En la Herrería mejorás tus partes, tus anillos, tu botín y tus sets:',
            [
                'Forja: sube una parte, un anillo, un arma, un casco, una armadura, unos guantes, unas botas, una reliquia o una mascota de a +1 hasta +' . \App\Support\Herreria::FORJA_MAX . '. Cada + suma 1 de Poder de Batalla. Podés subir varios de una: elegís hasta cuánto y te muestra la probabilidad de llegar y el gasto aproximado.',
                'Hasta +' . \App\Support\Herreria::FORJA_SEGURA . ' no hay riesgo. Después, si falla, se puede romper y lo perdés, salvo que uses una piedra protectora (se encuentran en las expediciones).',
                'Cada intento gasta gemas del tipo de la parte: de Equipo, de Entrenamiento o de Accesorio (cascos, armaduras, guantes y botas usan las de Equipo; armas, las de Entrenamiento; anillos, reliquias y mascotas, las de Accesorio). Hasta +10 gasta 1, hasta +20 gasta 2, y así hasta 10.',
                'Las gemas caen en las expediciones (5 minutos: Equipo, 10: Entrenamiento, 15: Accesorio; las más largas y las zonas más altas dan más), las da el jefe de la semana, salen en el Casino y se compran en Extras.',
                'En +25, +50, +75 y +100 gana reflejos nuevos, y los ven los demás en el mercado, el clan y el chat.',
                'Fusión: le da un poder al azar a un set completo (las 3 partes del mismo personaje). Desde el nivel ' . \App\Support\Herreria::FUSION_NIVEL_DOS_PODERES . ' pueden salir 2. Si ya tenía poderes, los nuevos los reemplazan.',
                'En las dos, invertir más oro y esmeraldas te da más probabilidad. En los + bajos ya es casi segura: ahí solo aparece la inversión que sirve.',
                'El + es de cada objeto y no se puede pasar a otro: si conseguís algo mejor, hay que forjarlo desde cero.',
                'Destruir: cambia lo que no uses por oro, según su nivel, su rareza y su forja, con chance de que te dé gemas. Da más que tirarlo desde el inventario.',
                'Los poderes de un set funcionan con sus 3 partes puestas.',
                'Fusionar con tu personaje: le pasa a tu personaje, para siempre, los + del set, lo que suma por su rareza, el ' . \App\Support\Herreria::PERSONAJE_NIVEL . '% de lo que trae por su nivel y sus poderes (se queda con hasta ' . \App\Support\Herreria::PODERES_PROPIOS . '). El set se rompe, y después podés ponerte otro. Cuesta oro y gemas de los 3 tipos: ' . number_format(\App\Support\Herreria::PERSONAJE_ORO, 0, ',', '.') . ' de oro y ' . \App\Support\Herreria::PERSONAJE_GEMAS . ' de cada gema la primera vez, el doble la segunda, el triple la tercera, y así.',
            ],
        ]],
        ['Tipos de daño y poderes', '⚡', [
            'Cada set tiene un tipo de daño (físico, elemental o híbrido). Los sets no traen poderes: se consiguen en la Herrería.',
            'Los poderes pueden aumentar tu daño, curarte, dejar al rival aturdido, congelado, envenenado o quemado, acortar los viajes y mucho más.',
            'En todo el juego, tocando o pasando el mouse por el ícono de un poder ves su nombre y qué hace.',
        ]],
        ['Cómo pelea tu poder', '💥', [
            'Tu Poder de Batalla se reparte solo entre ataque, defensa y velocidad según el tipo de daño de tu set (lo ves en tu panel):',
            [
                'Físico: más golpes físicos y críticos.',
                'Elemental: más daño elemental.',
                'Híbrido: pega físico y elemental a la vez (65% de cada uno).',
            ],
            'Cuando tu poder crece se activan cosas nuevas:',
            [
                'Golpes críticos (pegan ' . (int) round((\App\Livewire\Explorar::FACTOR_CRITICO - 1) * 100) . '% más) y movimientos especiales (' . (int) round((\App\Livewire\Explorar::FACTOR_ESPECIAL - 1) * 100) . '% más).',
                "Contraataque: bloqueás el golpe y pegás (hasta {$topeContra}% de chance).",
                "Rebote: no recibís el daño y le devolvés la mitad al que te pegó (hasta {$topeRebote}% de chance).",
            ],
        ]],
        ['Inventario', '🎒', [
            'Tocando un objeto de tu inventario podés:',
            ['Equiparlo.', 'Ponerlo a la venta para otros jugadores, con el precio que quieras.', 'Tirarlo a cambio de oro.', 'Guardarlo en el inventario de tu clan.', 'Compartirlo en el chat con el ícono de la esquina.'],
            'Desde el inventario también elegís la foto que usás en el chat: la del set que tenés equipado o una tuya.',
        ]],
        ['Pociones', '🧪', [
            'Las pociones se equipan y se gastan al pelear:',
            ['Poción de Búsqueda: la parte del enemigo te cae seguro.', 'Poción de Recuperación: la espera después de perder queda en 15 segundos como máximo.', 'Pociones de Poder: suben todo tu Poder de Batalla en la pelea. La común +10%, la rara +20% y la legendaria +30%.', 'Poción de Oro: duplica el oro de la próxima pelea que ganes.', 'Poción de Esmeraldas: te da 100 esmeraldas en la próxima pelea que ganes.'],
            'Las conseguís en las expediciones, en el Mercado, en los cofres, en el Casino y en Extras (las Pociones de Poder).',
        ]],
        ['Joyas y cofres', '💍', [
            'En los niveles 10, 20, 30… hasta 100, la Torre y las Misiones te dan un cofre o una joya (una sola vez).',
            ['La joya (anillo) se equipa en el inventario y te suma Poder de Batalla: podés llevar 2 puestos. En la Herrería los podés forjar hasta +100.', 'El cofre se abre pagando oro (' . \App\Support\RecompensasTorre::ORO_ABRIR_COFRE_POR_NIVEL . ' por nivel del cofre, mínimo ' . \App\Support\RecompensasTorre::ORO_ABRIR_COFRE_MIN . ') y trae un set completo, un objeto de botín o 3 pociones (casi siempre de oro).'],
        ]],
        ['Botín', '⚔️', [
            'Además del set, tenés 6 ranuras: arma, casco, armadura, guantes, botas y reliquia. Lo que pongas ahí te suma Poder de Batalla.',
            ['Suman lo mismo que su nivel: uno de nivel 5 da +5 y uno de nivel 100 da +100.', 'Hay 4 rarezas: Raro da 15% más, Épico 30% más y Legendario 50% más.', 'En la Herrería los podés forjar hasta +' . \App\Support\Herreria::FORJA_MAX . ': cada + suma 1 de poder. En +25, +50, +75 y +100 gana una estrella en la esquina: de bronce, de plata, de oro y, la última, con rayos.', 'En las expediciones caen con el nivel de la zona donde estás, desde las de nivel ' . \App\Support\Botin::NIVEL_MINIMO_ZONA . '. Cuanto más larga, más chance: ' . \App\Support\Botin::CHANCE[0] . '% la de 5 minutos, ' . \App\Support\Botin::CHANCE[10] . '% la de 10 y ' . \App\Support\Botin::CHANCE[15] . '% la de 15. Con Exploración Rápida la chance es la misma.', 'También salen de los cofres (Misiones, Torre, Mazmorra y Casino), de la Mazmorra y del jefe de la semana, que siempre tira uno.', 'Lo que no uses lo podés vender en el Mercado, cambiar con otro jugador o tirar por oro.', 'En el Torneo no cuenta.'],
            'Equipamientos: 6 piezas del mismo tema, una por ranura. Caen en cualquier zona, y te salen más seguido las piezas que te faltan del que tenés más avanzado. Hay ' . count(\App\Support\Equipamiento::disponibles()) . ': ' . collect(\App\Support\Equipamiento::disponibles())->pluck('nombre')->join(', ', ' y ') . '.',
            ['Las piezas salen con el nivel de la zona. Cuando pasás a una más alta, las que tenés de menos nivel te vuelven a caer más seguido: así renovás el equipamiento de a poco, y mientras tanto podés mezclar niveles.', 'Llevar varias piezas del mismo suma más: ' . collect(\App\Support\Equipamiento::BONUS)->sortKeys()->map(fn ($p, $n) => "con {$n}, +{$p}%")->join('; ') . ' de lo que dan esas piezas.', 'Para verlos todos, y qué piezas ya tenés, tocá Equipos en la Ciudad, abajo de todo.'],
            'Mascotas: ocupan su propia ranura, suman poder como el resto y te acompañan en la ciudad (con el ojo la mostrás o la ocultás).',
            ['En las expediciones puede salir: ' . \App\Support\Mascota::nombres('expedicion') . '. Chance: ' . \App\Support\Mascota::CHANCE_EXPEDICION[0] . '% la de 5 minutos, ' . \App\Support\Mascota::CHANCE_EXPEDICION[10] . '% la de 10 y ' . \App\Support\Mascota::CHANCE_EXPEDICION[15] . '% la de 15.', 'El jefe de la semana puede tirar: ' . \App\Support\Mascota::nombres('jefe') . '. Chance: ' . \App\Support\Mascota::CHANCE_JEFE . '% de chance.', 'En Extras se venden ' . collect(\App\Support\Mascota::enVenta())->keys()->map(fn ($c) => \App\Support\Mascota::TODAS[$c]['nombre'])->join(', ', ' y ') . '.'],
        ]],
        ['Viajar', '🌍', [
            'Cada zona tiene un nivel: podés viajar a las de tu nivel o menos. Las más altas tienen enemigos más fuertes y dan más oro.',
            ['Viajar tarda 1 hora y cuesta 50 de oro por tu nivel.', "El Teleport te lleva al instante por {$costoTeleport} esmeraldas.", 'Con el poder Súper Velocidad el viaje tarda la mitad; con Teletransportarse, el viaje es instantáneo y el Teleport es gratis.'],
        ]],
        ['Pase de batalla', '⭐', [
            'Cada mes empieza un pase nuevo de ' . \App\Support\PaseBatalla::NIVELES . ' niveles. Ganando peleas sumás puntos: cada ' . \App\Support\PaseBatalla::PUNTOS_POR_NIVEL . ' subís un nivel. Los duelos no dan puntos.',
            [
                'La fila Normal es gratis para todos: oro, gemas y, cada 5 niveles, un premio más grande. Completándola ganás ' . \App\Support\PaseBatalla::esmeraldas('normal') . ' esmeraldas. En el nivel 50 del pase te da un arma Rara.',
                'La fila Premium se abre con ' . \App\Support\PaseBatalla::PRECIO . ' esmeraldas, vale por ese mes y da más y mejores premios: completándola juntás un equipamiento Épico entero y una mascota Épica (cambian todos los meses; son de nivel ' . \App\Support\PaseBatalla::NIVEL_EQUIPO . ', o del tuyo si es más alto) y recuperás las esmeraldas que pagaste. Si la comprás tarde, también recibís los de los niveles que ya alcanzaste.',
                'Los premios se reclaman en la sección Pase. Lo que no reclamaste lo podés pedir hasta el final del mes siguiente.',
            ],
        ]],
        ['Misiones', '📜', [
            'Las Misiones son una escalera de rivales especiales, cada uno en su escenario. Las vas ganando en orden y cada una se gana una sola vez.',
            ['Dan 50% más de experiencia que una pelea común.', 'Dan un premio fijo de oro (no dan partes).', 'Las primeras 4 son contra rivales de nivel 1 a 4: ganándolas subís de nivel mucho más rápido.', 'Cada ' . \App\Support\MiniPase::CADA . ' misiones tenés un premio para reclamar ahí mismo: oro y ' . \App\Support\MiniPase::CHANCE_GEMAS . '% de chance de gemas para forjar. Cada ' . \App\Support\MiniPase::GRANDE . ', las gemas son seguras.', 'La primera misión de cada nivel 10, 20, 30… da además un cofre o una joya.'],
        ]],
        ['Torre', '🗼', [
            'La Torre tiene un piso por cada nivel, del 1 al 100, con un rival y un escenario. Subís piso por piso.',
            ['Cada piso da 50% más de experiencia que una pelea común, y oro según su nivel.', 'Los primeros 4 pisos te hacen subir de nivel mucho más rápido.', 'Cada ' . \App\Support\MiniPase::CADA . ' pisos tenés un premio para reclamar, igual que en las Misiones.', 'Los pisos de nivel 10, 20, 30… hasta 100 dan además un cofre o una joya la primera vez que los superás.'],
        ]],
        ['Caza', '🎯', [
            'Seguís el rastro de una de las cinco bestias (Kraken, Ojo Maldito, Hidra, Medusa y Gólem de Runas) y peleás con ella. Es siempre de tu nivel.',
            ['El rastro tiene ' . \App\Models\Caza::PASOS . ' pasos y en cada uno elegís una pista. Las huellas son seguras; la sangre, la cueva y el nido dan más, pero pueden salir mal.', 'Si salen bien, la bestia llega herida y con menos Poder de Batalla. Si hacés ruido se enfurece: pega más, pero deja una garra de más.', 'Antes de salir podés preparar una Carnada (' . \App\Models\Caza::COSTO_CARNADA . ' peces), para que vengan bestias más raras, y una Trampa (' . \App\Models\Caza::COSTO_TRAMPA . ' hierbas), que le saca ' . \App\Models\Caza::TRAMPA . '% de Poder.', 'Una mascota Rastreadora puesta huele una pista en cada paso y te dice cómo va a salir.', 'Al ganar te deja garras, colmillos y pieles, y las cambiás por la parte de set que elijas, gemas, un cofre o el Ojo Errante, una mascota que solo sale de acá.', 'Tenés ' . \App\Models\Caza::CARGAS_MAX . ' cacerías: vuelve una cada ' . \App\Models\Caza::CARGA_HORAS . ' horas y podés comprar otra por ' . \App\Models\Caza::COSTO_CARGA_DIAMANTES . ' esmeraldas.',
                'Bestiario: vencer a cada bestia ' . collect(\App\Support\Cazador::NIVELES)->keys()->join(', ', ' y ') . ' veces, y la primera vez que vencés a su versión rara, legendaria y ancestral, te da Poder de Batalla para siempre (hasta ' . \App\Support\Cazador::poderMaximo() . ').',
                'Rango de cazador: sube con las bestias que vencés, y más con las raras. Los rangos altos te dan más garras y más oro.',
                'Bestia de la semana: cada lunes aparece una bestia ancestral, la misma para todos. Tenés ' . \App\Models\BestiaSemanal::INTENTOS . ' intentos, vale tu mejor pelea aunque pierdas, y los mejores del ranking ganan premios.'],
        ]],
        ['Pelear contra jugadores (PvP)', '🤺', [
            'Podés atacar a otro jugador desde la lista de usuarios de la zona o desde el Ranking.',
            ['Los dos tienen que estar en la misma zona.', "Los dos tienen que ser nivel " . ($nivelMaxNovato + 1) . " o más.", 'Si le ganás, cobrás el 5% de la experiencia de tu nivel si la diferencia de nivel es de 5 o menos, y el 1,5% si es mayor.', 'Si te atacan y el otro pierde, esa experiencia la cobrás vos.', 'Si te atacan, vos también quedás en recuperación, igual que el que atacó.'],
        ]],
        ['Arena', '🏟️', [
            'Armás un equipo de ' . \App\Models\Arena::SETS . ' sets completos de los que tenés y los ponés en orden. Tu set 1 pelea contra el 1 del rival, el 2 contra el 2, y así: gana el primero que llega a ' . \App\Models\Arena::VICTORIAS . '.',
            ['Cada set pelea con su propio poder: el de sus 3 partes (con su rareza, su + y el bonus de set) más el del nivel del set. Si lo mejorás en la Herrería, pega más fuerte. Tu nivel, tus anillos, tu botín, tus pociones y tu mascota no cuentan.', 'Para usar un set tenés que tener sus 3 partes y su nivel. Los lugares que te falten los ocupan sets prestados, que son más flojos.', 'Ves los sets del rival, pero no en qué orden los usa.', 'Tenés ' . \App\Models\Arena::PELEAS_POR_DIA . ' peleas por día. No gastás nada ni quedás recuperándote.', 'En el Ranking podés tocar a cualquier jugador para ver su equipo y atacarlo, una vez por día a cada uno. También gasta una de tus peleas del día.', 'Ganarle a alguien con más puntos te da más. Tu equipo también te defiende cuando otro te ataca, y ahí ganás o perdés la mitad.', 'Las ligas son ' . collect(\App\Models\Arena::LIGAS)->reverse()->map(fn ($liga, $desde) => $desde ? "{$liga['nombre']} (desde {$desde})" : $liga['nombre'])->join(', ', ' y ') . '. Todos empiezan con ' . \App\Models\Arena::PUNTOS . ' puntos.', 'Si alguien le gana a tu equipo mientras defendía, tenés una revancha contra esa persona: está en «Tus últimas peleas», dura ' . \App\Models\Arena::DIAS_GUARDADAS . ' días y no gasta una pelea del día.', 'Cada pelea da medallas, que cambiás en la Tienda de la Arena por gemas, piedras protectoras, cofres y un título, un marco y un aura que solo se consiguen ahí.', 'Los lunes se reparten los premios de la semana: esmeraldas y medallas para los 10 primeros, y el título «Campeón de la Arena» para el primero hasta el lunes siguiente. Después, los puntos de todos se acercan un poco a ' . \App\Models\Arena::PUNTOS . '.'],
        ]],
        ['Mercado', '🛒', [
            ['Sets completos para comprar con esmeraldas.', 'Pociones.', 'Objetos de la Semana: partes de sets, botín, piezas de equipamientos y una mascota. Son iguales para todos, de 5 niveles menos que el mejor jugador, y no cambian hasta que se renueva el mercado. Lo Raro se compra con oro, y lo Épico y la mascota, con esmeraldas.', 'Vendidos por jugadores: lo que otros pusieron a la venta. Para vender algo tuyo, tocalo en el inventario, poné el precio y elegí si lo cobrás en oro o en esmeraldas.'],
        ]],
        ['Banco de Oro', '🪙', [
            'Tocando tu oro en el panel abrís el banco: podés guardar oro y retirarlo cuando quieras.',
        ]],
        ['Casino', '🎰', [
            'En el Casino jugás a la tragamonedas con tus vidas (se recargan con el tiempo). Según la combinación podés ganar sets, gemas, buffs, expedición rápida, pociones, vidas, cacerías y más.',
        ]],
        ['Clanes', '🚩', [
            'Podés fundar un clan o pedir entrar a uno desde el Ranking de clanes. Los miembros comparten un inventario del clan y suman prestigio juntos.',
        ]],
        ['Extras', '✨', [
            ['Comprar oro con esmeraldas.', 'Gemas para la Herrería.', 'Mascotas, del nivel que elijas: cuestan lo mismo. Si es más alto que el tuyo, la guardás hasta llegar.', 'Cosméticos: efectos para tu burbuja del chat, tu nombre, tu aura, unas alas o una capa para tu personaje y tu fila en el ranking. Se compran una vez y los ponés o sacás cuando quieras. Los títulos y los marcos no se compran: se ganan explorando.', 'Pociones de Poder: común, rara y legendaria.', 'Buffs de experiencia, oro y drop.', 'Expedición rápida: las expediciones y los rastreos de caza duran menos.'],
        ]],
        ['Ranking', '🏆', [
            'En el Ranking ves a los mejores por pestañas: Nivel, Poder de Batalla, PvP, Arena, Expedición, Misiones, Torre, Clanes y los últimos Campeones (los que llegaron al nivel 100). Tocando a un jugador ves su personaje y las partes que tiene equipadas: tocá cada una para ver su nivel, su + y su poder.',
        ]],
        ['Chat', '💬', [
            ['Chat general para hablar con todos.', 'Privados: tocá "Online" o el nombre de alguien para escribirle. La casilla ✉ te avisa cuántos mensajes sin leer tenés.', 'Podés subir GIFs y compartir objetos del inventario y peleas de Mis Peleas.'],
        ]],
        ['Mis Drops y Anuncios', '🎁', [
            ['Mis Drops: todo lo que te cayó en las expediciones, por zona.', 'Anuncios: en la Ciudad, las novedades y eventos que publican los administradores. Podés darles "me gusta".'],
        ]],
    ];
    $abrirSolo = ($personaje->nivel ?? 1) <= $nivelMaxNovato;
@endphp

<div wire:ignore x-data="{ abierto: false, paso: 0, total: {{ count($temas) }}, abrirSolo: @js($abrirSolo),
        // Se abre solo la primera vez a los personajes nuevos (queda recordado en el navegador)
        init() { if (this.abrirSolo) { try { if (! localStorage.getItem('fb_tutorial_visto')) this.abierto = true; } catch (e) {} } },
        cerrar() { this.abierto = false; try { localStorage.setItem('fb_tutorial_visto', '1'); } catch (e) {} },
        ir(i) { this.paso = Math.max(0, Math.min(this.total - 1, i)); this.$nextTick(() => { this.$refs.contenido.scrollTop = 0; const b = this.$refs.indice.querySelector(`[data-tema='${this.paso}']`); b && b.scrollIntoView({ block: 'nearest', inline: 'nearest' }); }); } }"
     @abrir-tutorial.window="abierto = true"
     @keydown.escape.window="abierto && cerrar()"
     @keydown.arrow-right.window="abierto && ir(paso + 1)" @keydown.arrow-left.window="abierto && ir(paso - 1)">
    <div x-show="abierto" x-cloak x-transition.opacity class="fixed inset-0 z-[9000] flex items-center justify-center bg-black/80 p-2 sm:p-4" @click.self="cerrar()">
        <div class="metal-panel relative w-full max-w-3xl h-[88vh] sm:h-[80vh] flex flex-col sm:flex-row overflow-hidden rounded-xl text-white">

            <button type="button" @click="cerrar()" aria-label="Cerrar tutorial"
                class="metal-boton absolute top-2 right-2 z-10 w-8 h-8 flex items-center justify-center rounded-md font-bold text-white bg-gradient-to-b from-red-500 to-red-800">&times;</button>

            {{-- Índice de temas: columna en PC, fila con scroll en el celular --}}
            <nav x-ref="indice" class="shrink-0 sm:w-56 flex sm:flex-col gap-1 overflow-x-auto sm:overflow-y-auto sidebar-pj p-2 pr-12 sm:pr-2 border-b sm:border-b-0 sm:border-r border-black bg-black/30">
                <p class="hidden sm:block px-2 pt-1 pb-2 text-xs font-bold uppercase tracking-wide text-yellow-300">Cómo jugar</p>
                @foreach ($temas as $i => [$titulo, $icono])
                    <button type="button" data-tema="{{ $i }}" @click="ir({{ $i }})"
                        :class="paso === {{ $i }} ? 'bg-gradient-to-b from-yellow-300 to-yellow-600 text-black border-black' : 'text-gray-200 border-transparent hover:bg-white/5'"
                        class="shrink-0 flex items-center gap-2 px-2 py-1.5 rounded-md border text-xs sm:text-sm font-semibold text-left whitespace-nowrap sm:whitespace-normal">
                        <span class="w-5 text-center text-base leading-none">{{ $icono }}</span>{{ $titulo }}
                    </button>
                @endforeach
            </nav>

            {{-- Contenido del tema --}}
            <div class="flex-1 min-h-0 flex flex-col">
                <div x-ref="contenido" class="flex-1 min-h-0 overflow-y-auto sidebar-pj p-4 sm:p-6">
                    @foreach ($temas as $i => [$titulo, $icono, $bloques])
                        <section x-show="paso === {{ $i }}" {{ $i === 0 ? '' : 'x-cloak' }}>
                            <h2 class="flex items-center gap-2 mb-3 pr-8 text-xl sm:text-2xl font-bold text-yellow-300 [text-shadow:0_2px_0_#000]">
                                <span class="metal-etiqueta w-9 h-9 shrink-0 flex items-center justify-center rounded-full bg-gradient-to-b from-red-700 to-red-950 text-white text-xl leading-none">{{ $icono }}</span>
                                {{ $titulo }}
                            </h2>
                            <div class="space-y-3 text-sm sm:text-base leading-relaxed text-gray-200">
                                @foreach ($bloques as $bloque)
                                    @if (is_array($bloque))
                                        <ul class="space-y-1.5">
                                            @foreach ($bloque as $punto)
                                                <li class="flex gap-2"><span class="mt-2 w-1.5 h-1.5 shrink-0 rounded-full bg-yellow-400"></span><span>{{ $punto }}</span></li>
                                            @endforeach
                                        </ul>
                                    @else
                                        <p>{{ $bloque }}</p>
                                    @endif
                                @endforeach
                            </div>
                        </section>
                    @endforeach
                </div>

                {{-- Anterior · progreso · Siguiente --}}
                <div class="shrink-0 flex items-center gap-2 p-3 border-t border-black bg-black/30">
                    <button type="button" @click="ir(paso - 1)" :disabled="paso === 0"
                        class="metal-boton px-3 py-1.5 rounded-lg text-sm font-bold bg-gradient-to-b from-[#2a3240] to-[#10141b] disabled:opacity-40 disabled:pointer-events-none">
                        <i class="fa-solid fa-arrow-left"></i> Anterior
                    </button>
                    <p class="flex-1 text-center text-xs text-gray-400"><span x-text="paso + 1"></span> / <span x-text="total"></span></p>
                    <button type="button" x-show="paso < total - 1" @click="ir(paso + 1)"
                        class="metal-boton px-3 py-1.5 rounded-lg text-sm font-bold bg-gradient-to-b from-green-500 to-green-800">
                        Siguiente <i class="fa-solid fa-arrow-right"></i>
                    </button>
                    <button type="button" x-show="paso === total - 1" x-cloak @click="cerrar()"
                        class="metal-boton px-3 py-1.5 rounded-lg text-sm font-bold text-black bg-gradient-to-b from-yellow-300 to-yellow-600">
                        ¡A jugar!
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
