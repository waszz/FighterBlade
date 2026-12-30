<?php

namespace App\Support;

use App\Models\Personaje;

// Equipamientos: 6 objetos del botín (uno por ranura) con el mismo tema. Juntar piezas del mismo suma un % más de lo que dan esas
// piezas. No se ven puestas sobre el personaje: ver $seVen.
// Son los de TODOS más los de zonas(), y salen todos en cualquier zona, con el nivel de esa zona
class Equipamiento
{
    // Dibujar las piezas puestas sobre el personaje (x-gif-personaje). Apagado: todos muestran su gif de siempre y el inventario
    // no tiene los ojos. Al prenderlo se ven en los personajes que tienen los dibujos hechos
    public static bool $seVen = false;

    const TODOS = [
        'demoniaco' => ['nombre' => 'Demoníaco', 'texto' => 'text-red-400', 'tela' => '#3a3234', 'objetos' => [
            'arma' => 'Espada Demoníaca', 'casco' => 'Yelmo Demoníaco', 'armadura' => 'Coraza Demoníaca',
            'guantes' => 'Guanteletes Demoníacos', 'botas' => 'Botas Demoníacas', 'reliquia' => 'Amuleto Demoníaco',
        ]],
        'glacial' => ['nombre' => 'Glacial', 'texto' => 'text-sky-300', 'tela' => '#96cdeb', 'objetos' => [
            'arma' => 'Espada Glacial', 'casco' => 'Yelmo Glacial', 'armadura' => 'Coraza Glacial',
            'guantes' => 'Guanteletes Glaciales', 'botas' => 'Botas Glaciales', 'reliquia' => 'Copo Eterno',
        ]],
        'dragon' => ['nombre' => 'Dragón', 'texto' => 'text-green-400', 'tela' => '#226834', 'objetos' => [
            'arma' => 'Hacha del Dragón', 'casco' => 'Yelmo del Dragón', 'armadura' => 'Coraza del Dragón',
            'guantes' => 'Garras del Dragón', 'botas' => 'Botas del Dragón', 'reliquia' => 'Ojo del Dragón',
        ]],
        'celestial' => ['nombre' => 'Celestial', 'texto' => 'text-amber-200', 'tela' => '#e2cca0', 'objetos' => [
            'arma' => 'Lanza Celestial', 'casco' => 'Yelmo Celestial', 'armadura' => 'Coraza Celestial',
            'guantes' => 'Guanteletes Celestiales', 'botas' => 'Botas Celestiales', 'reliquia' => 'Corazón Celestial',
        ]],
        'samurai' => ['nombre' => 'Samurái', 'texto' => 'text-rose-400', 'tela' => '#961a18', 'objetos' => [
            'arma' => 'Katana del Samurái', 'casco' => 'Kabuto del Samurái', 'armadura' => 'Armadura del Samurái',
            'guantes' => 'Guantes del Samurái', 'botas' => 'Botas del Samurái', 'reliquia' => 'Sello del Samurái',
        ]],
        'espectral' => ['nombre' => 'Espectral', 'texto' => 'text-purple-300', 'tela' => '#423260', 'objetos' => [
            'arma' => 'Guadaña Espectral', 'casco' => 'Yelmo Espectral', 'armadura' => 'Coraza Espectral',
            'guantes' => 'Guanteletes Espectrales', 'botas' => 'Botas Espectrales', 'reliquia' => 'Amuleto Espectral',
        ]],
        'trueno' => ['nombre' => 'Trueno', 'texto' => 'text-yellow-300', 'tela' => '#606268', 'objetos' => [
            'arma' => 'Martillo del Trueno', 'casco' => 'Yelmo del Trueno', 'armadura' => 'Coraza del Trueno',
            'guantes' => 'Guanteletes del Trueno', 'botas' => 'Botas del Trueno', 'reliquia' => 'Medallón del Trueno',
        ]],
        'faraon' => ['nombre' => 'Faraón', 'texto' => 'text-teal-300', 'tela' => '#c89228', 'objetos' => [
            'arma' => 'Sable del Faraón', 'casco' => 'Máscara del Faraón', 'armadura' => 'Coraza del Faraón',
            'guantes' => 'Guantes del Faraón', 'botas' => 'Botas del Faraón', 'reliquia' => 'Ankh del Faraón',
        ]],
        // Imitan los trajes de los personajes del juego. desde: la primera temporada del pase que lo puede tocar, así sumar uno
        // no cambia el de la temporada en curso
        'karateka' => ['nombre' => 'Karateka', 'texto' => 'text-orange-300', 'tela' => '#d8cdb4', 'desde' => '2027-01', 'objetos' => [
            'arma' => 'Esfera de Energía', 'casco' => 'Cinta del Karateka', 'armadura' => 'Kimono del Karateka',
            'guantes' => 'Guantillas del Karateka', 'botas' => 'Vendas del Karateka', 'reliquia' => 'Rosario del Maestro',
        ]],
        'arana' => ['nombre' => 'Caballero Araña', 'texto' => 'text-red-300', 'tela' => '#a81c24', 'desde' => '2027-01', 'objetos' => [
            'arma' => 'Cetro de Seda', 'casco' => 'Yelmo de la Araña', 'armadura' => 'Coraza de la Araña',
            'guantes' => 'Guanteletes de la Araña', 'botas' => 'Botas de la Araña', 'reliquia' => 'Dije de la Araña',
        ]],
        'murcielago' => ['nombre' => 'Murciélago', 'texto' => 'text-blue-300', 'tela' => '#3c4454', 'desde' => '2027-01', 'objetos' => [
            'arma' => 'Bumerán del Murciélago', 'casco' => 'Máscara del Murciélago', 'armadura' => 'Traje del Murciélago',
            'guantes' => 'Guantes del Murciélago', 'botas' => 'Botas del Murciélago', 'reliquia' => 'Cinturón del Murciélago',
        ]],
        'garras' => ['nombre' => 'Fiera', 'texto' => 'text-yellow-200', 'tela' => '#2c56a8', 'desde' => '2027-01', 'objetos' => [
            'arma' => 'Garras de la Fiera', 'casco' => 'Capucha de la Fiera', 'armadura' => 'Chaleco de la Fiera',
            'guantes' => 'Guantes de la Fiera', 'botas' => 'Botas de la Fiera', 'reliquia' => 'Collar de la Fiera',
        ]],
        'dorado' => ['nombre' => 'Monje Dorado', 'texto' => 'text-amber-300', 'tela' => '#8a2420', 'desde' => '2027-01', 'objetos' => [
            'arma' => 'Bastón del Monje', 'casco' => 'Diadema del Monje', 'armadura' => 'Túnica del Monje',
            'guantes' => 'Brazales del Monje', 'botas' => 'Botas del Monje', 'reliquia' => 'Perla del Dragón',
        ]],
        'ninja' => ['nombre' => 'Ninja de Brasas', 'texto' => 'text-orange-400', 'tela' => '#26262a', 'desde' => '2027-01', 'objetos' => [
            'arma' => 'Estrella de Brasas', 'casco' => 'Capucha de Brasas', 'armadura' => 'Traje de Brasas',
            'guantes' => 'Guantes de Brasas', 'botas' => 'Botas de Brasas', 'reliquia' => 'Frasco de Brasas',
        ]],
        'hierro' => ['nombre' => 'Hierro', 'texto' => 'text-red-400', 'tela' => '#a01c20', 'desde' => '2027-01', 'objetos' => [
            'arma' => 'Cañón de Hierro', 'casco' => 'Yelmo de Hierro', 'armadura' => 'Coraza de Hierro',
            'guantes' => 'Guanteletes de Hierro', 'botas' => 'Botas de Hierro', 'reliquia' => 'Reactor de Hierro',
        ]],
        'patriota' => ['nombre' => 'Guardián', 'texto' => 'text-blue-400', 'tela' => '#2c4c94', 'desde' => '2027-01', 'objetos' => [
            'arma' => 'Escudo del Guardián', 'casco' => 'Yelmo del Guardián', 'armadura' => 'Coraza del Guardián',
            'guantes' => 'Guanteletes del Guardián', 'botas' => 'Botas del Guardián', 'reliquia' => 'Medalla del Guardián',
        ]],
        'luna' => ['nombre' => 'Señor de la Luna', 'texto' => 'text-indigo-300', 'tela' => '#d8d4d8', 'desde' => '2027-01', 'objetos' => [
            'arma' => 'Katana Lunar', 'casco' => 'Kabuto Lunar', 'armadura' => 'Armadura Lunar',
            'guantes' => 'Garras Lunares', 'botas' => 'Botas Lunares', 'reliquia' => 'Amuleto Lunar',
        ]],
        'sol' => ['nombre' => 'Héroe del Cielo', 'texto' => 'text-sky-400', 'tela' => '#2c4c94', 'desde' => '2027-01', 'objetos' => [
            'arma' => 'Orbe Solar', 'casco' => 'Yelmo del Cielo', 'armadura' => 'Coraza del Cielo',
            'guantes' => 'Guanteletes del Cielo', 'botas' => 'Botas del Cielo', 'reliquia' => 'Cristal del Cielo',
        ]],
        'espartano' => ['nombre' => 'Espartano', 'texto' => 'text-red-400', 'tela' => '#8a1c1c', 'desde' => '2027-01', 'objetos' => [
            'arma' => 'Espada de Brasas', 'casco' => 'Yelmo Espartano', 'armadura' => 'Arnés del León',
            'guantes' => 'Brazales Encadenados', 'botas' => 'Grebas Espartanas', 'reliquia' => 'Medallón del León',
        ]],
        'jinete' => ['nombre' => 'Jinete en Llamas', 'texto' => 'text-orange-400', 'tela' => '#26262a', 'desde' => '2027-01', 'objetos' => [
            'arma' => 'Cadena en Llamas', 'casco' => 'Calavera en Llamas', 'armadura' => 'Campera de Púas',
            'guantes' => 'Puños en Llamas', 'botas' => 'Botas con Hebillas', 'reliquia' => 'Medallón del Jinete',
        ]],
        // Los de las skins de elie automata. aparte: sus dibujos no van al repo (resources/equipado/iconos_autor.py), se suben a mano;
        // sin ellos no salen en ningún lado (ver disponibles)
        'huesos' => ['nombre' => 'Serafín Demoníaco', 'texto' => 'text-rose-300', 'tela' => '#2a2a30', 'aparte' => true, 'objetos' => [
            'arma' => 'Espada Carmesí', 'casco' => 'Yelmo de Cuernos', 'armadura' => 'Coraza de Costillas',
            'guantes' => 'Garras de Hueso', 'botas' => 'Grebas de Hueso', 'reliquia' => 'Pluma del Serafín',
        ]],
        'orco' => ['nombre' => 'Señor de la Guerra', 'texto' => 'text-orange-400', 'tela' => '#4a3a30', 'aparte' => true, 'objetos' => [
            'arma' => 'Hacha de Guerra', 'casco' => 'Yelmo de Guerra', 'armadura' => 'Coraza de Guerra',
            'guantes' => 'Brazales de Guerra', 'botas' => 'Botas de Guerra', 'reliquia' => 'Talismán de Colmillos',
        ]],
        'guardiana' => ['nombre' => 'Santuario', 'texto' => 'text-sky-200', 'tela' => '#7c93b0', 'aparte' => true, 'objetos' => [
            'arma' => 'Bastón del Santuario', 'casco' => 'Yelmo del Santuario', 'armadura' => 'Coraza del Santuario',
            'guantes' => 'Brazales del Santuario', 'botas' => 'Botas del Santuario', 'reliquia' => 'Lazo del Santuario',
        ]],
        'inquisidor' => ['nombre' => 'Inquisidor', 'texto' => 'text-amber-400', 'tela' => '#3c3634', 'aparte' => true, 'objetos' => [
            'arma' => 'Maza del Inquisidor', 'casco' => 'Corona del Inquisidor', 'armadura' => 'Coraza del Inquisidor',
            'guantes' => 'Guanteletes del Inquisidor', 'botas' => 'Botas del Inquisidor', 'reliquia' => 'Cruz de Marfil',
        ]],
        'bruto' => ['nombre' => 'Bruto de la Arena', 'texto' => 'text-orange-300', 'tela' => '#8a4420', 'aparte' => true, 'objetos' => [
            'arma' => 'Martillo de la Arena', 'casco' => 'Cresta de la Arena', 'armadura' => 'Coraza de la Arena',
            'guantes' => 'Guanteletes de la Arena', 'botas' => 'Botas de la Arena', 'reliquia' => 'Núcleo Carmesí',
        ]],
        'caudillo' => ['nombre' => 'Caudillo del Norte', 'texto' => 'text-slate-300', 'tela' => '#565c66', 'aparte' => true, 'objetos' => [
            'arma' => 'Hacha del Norte', 'casco' => 'Yelmo del Norte', 'armadura' => 'Coraza del Norte',
            'guantes' => 'Guanteletes del Norte', 'botas' => 'Botas del Norte', 'reliquia' => 'Cristal del Norte',
        ]],
        'magister' => ['nombre' => 'Magíster del Rayo', 'texto' => 'text-yellow-400', 'tela' => '#5a4326', 'aparte' => true, 'objetos' => [
            'arma' => 'Bastón del Magíster', 'casco' => 'Yelmo del Magíster', 'armadura' => 'Coraza del Magíster',
            'guantes' => 'Brazales del Magíster', 'botas' => 'Botas del Magíster', 'reliquia' => 'Foco de Ámbar',
        ]],
        'serafin' => ['nombre' => 'Serafín del Santuario', 'texto' => 'text-amber-100', 'tela' => '#d8cdbc', 'aparte' => true, 'objetos' => [
            'arma' => 'Bastón del Alba', 'casco' => 'Halo del Alba', 'armadura' => 'Coraza del Alba',
            'guantes' => 'Mangas del Alba', 'botas' => 'Botas del Alba', 'reliquia' => 'Pluma de Marfil',
        ]],
        // exclusivo: solo del admin, que lo saca de su inventario (Inventario::agregarExclusivoAdmin). No cae, no se vende ni aparece en las listas
        'marcado' => ['nombre' => 'The Marked', 'texto' => 'text-violet-400', 'tela' => '#241f30', 'aparte' => true, 'exclusivo' => true, 'alas' => 'capa_marcado', 'mascota' => 'umbra', 'anillo' => 'Anillo de The Marked', 'objetos' => [
            'arma' => 'Lanza de The Marked', 'casco' => 'Yelmo de The Marked', 'armadura' => 'Coraza de The Marked',
            'guantes' => 'Guanteletes de The Marked', 'botas' => 'Botas de The Marked', 'reliquia' => 'Vórtice de The Marked',
        ]],
        'elegido' => ['nombre' => 'The Chosen', 'texto' => 'text-amber-200', 'tela' => '#5c6478', 'aparte' => true, 'exclusivo' => true, 'alas' => 'capa_elegido', 'mascota' => 'aurum', 'anillo' => 'Anillo de The Chosen', 'objetos' => [
            'arma' => 'Lanza de The Chosen', 'casco' => 'Yelmo de The Chosen', 'armadura' => 'Coraza de The Chosen',
            'guantes' => 'Guanteletes de The Chosen', 'botas' => 'Botas de The Chosen', 'reliquia' => 'Sol de The Chosen',
        ]],
    ];

    // Los inspirados en una zona, por el nivel de esa zona: sus piezas son las de Botin::OBJETOS y su clave es z y ese nivel
    const ZONAS = [
        5   => ['nombre' => 'Recluta', 'texto' => 'text-stone-300'],
        10  => ['nombre' => 'Pirata', 'texto' => 'text-orange-300'],
        15  => ['nombre' => 'Bosque', 'texto' => 'text-lime-400'],
        20  => ['nombre' => 'Escarcha', 'texto' => 'text-sky-200'],
        25  => ['nombre' => 'Verdugo', 'texto' => 'text-red-400'],
        30  => ['nombre' => 'Desierto', 'texto' => 'text-amber-200'],
        35  => ['nombre' => 'Samurái de Jade', 'texto' => 'text-emerald-300'],
        40  => ['nombre' => 'Sombras', 'texto' => 'text-violet-400'],
        45  => ['nombre' => 'Gladiador', 'texto' => 'text-yellow-500'],
        50  => ['nombre' => 'Valquiria', 'texto' => 'text-cyan-300'],
        55  => ['nombre' => 'Realeza', 'texto' => 'text-blue-400'],
        60  => ['nombre' => 'Paladín del Sol', 'texto' => 'text-yellow-300'],
        65  => ['nombre' => 'Esmeralda', 'texto' => 'text-green-400'],
        70  => ['nombre' => 'Vampiro', 'texto' => 'text-rose-500'],
        75  => ['nombre' => 'Volcán', 'texto' => 'text-orange-500'],
        80  => ['nombre' => 'Abismo', 'texto' => 'text-teal-300'],
        85  => ['nombre' => 'Plaga', 'texto' => 'text-lime-300'],
        90  => ['nombre' => 'Demonio Carmesí', 'texto' => 'text-red-500'],
        95  => ['nombre' => 'Conquistador', 'texto' => 'text-purple-300'],
        100 => ['nombre' => 'Campeón', 'texto' => 'text-yellow-400'],
    ];

    // De las piezas que caen, % que es del equipamiento que el jugador tiene más avanzado sin completar (si no, ninguno se completaría)
    const CHANCE_SEGUIR = 30;

    // Las piezas que le faltan salen tantas veces más que las que ya tiene
    const PESO_FALTA = 2;

    // Piezas puestas del mismo => % más de lo que suman esas piezas
    const BONUS = [6 => 20, 4 => 10, 2 => 5];

    // Lo que se dibuja puesto, de adelante para atrás (el arma y la reliquia no se dibujan)
    const VISIBLES = ['guantes', 'armadura', 'casco', 'botas'];

    // Las partes sueltas de cada pieza, de atrás para adelante: [zona, pieza, partes]. Con zona, las partes se
    // recortan con la forma de esa zona de su cuerpo y toman sus sombras; lo que no tapan queda del color 'tela' del equipamiento
    const CAPAS = [
        ['piernas', 'botas', ['musloL', 'canaL', 'pieL', 'musloR', 'canaR', 'pieR']],
        ['pecho', 'armadura', ['pechoL', 'pechoR']],
        [null, 'armadura', ['falda']],
        ['mangas', 'guantes', ['brazoL', 'guanteL', 'brazoR', 'guanteR']],
        [null, 'armadura', ['hombroL', 'hombroR']],
        [null, 'casco', ['casco']],
    ];

    // La zona del cuerpo que cubre cada pieza
    const CUERPO = ['casco' => 'cabeza', 'botas' => 'piernas', 'guantes' => 'mangas', 'armadura' => 'pecho'];

    // Las partes que usan el mismo dibujo
    const DIBUJO = ['canaL' => 'greba', 'canaR' => 'greba', 'musloL' => 'placa', 'musloR' => 'placa', 'brazoL' => 'placa', 'brazoR' => 'placa'];

    // Los demás personajes que lo muestran están en config/equipado.php: usan las partes sueltas, acomodadas a su cuerpo por
    // public/images/equipado/pj/{gif}/pose.css (resources/equipado/vestir.py). Este tiene dibujos propios.
    // Personajes por el nombre de su gif (sin .gif). Medidas en px del gif original: su tamaño y dónde va el
    // dibujo nuevo [x, y, ancho, alto]. Cada pieza es una capa, así se mezclan las de distintos equipamientos:
    // public/images/equipado/{equipamiento}/{gif}/{pieza}.webp (tira de 4 cuadros; en "base", el cuerpo sin pieza) y brillo-{pieza}.webp,
    // la silueta por donde pasa el reflejo (brillo-armadura-guantes.webp: la armadura cuando hay guantes). Se arman con resources/equipado/armar.py
    const PERSONAJES = [
        'set-45namor_gif' => ['ancho' => 103, 'alto' => 126, 'dibujo' => [-8, -14, 119, 142]],
    ];

    // Las ranuras a los costados del personaje, en el inventario y en la ficha de un jugador (.equipo-grilla en app.css)
    const RANURAS = [
        'equipo-izquierda' => ['equipo' => 'Equipo', 'entrenamiento' => 'Entreno', 'accesorio' => 'Accesorio', 'joya' => 'Anillo', 'joya2' => 'Anillo 2'],
        'equipo-derecha' => ['arma' => 'Arma', 'casco' => 'Casco', 'armadura' => 'Armadura', 'guantes' => 'Guantes', 'botas' => 'Botas'],
    ];

    // Los que pueden salir y se muestran: todos menos los que van aparte y todavía no tienen los dibujos subidos
    public static function disponibles(): array
    {
        static $disponibles = null;

        return $disponibles ??= array_filter(self::TODOS, fn ($e, $clave) => empty($e['exclusivo']) && (empty($e['aparte'])
            || count(array_filter(array_keys($e['objetos']), fn ($tipo) => is_file(storage_path("app/public/posts/botin/{$clave}-{$tipo}.webp")))) === 6), ARRAY_FILTER_USE_BOTH) + self::zonas();
    }

    // Los de las zonas que ya tienen las 6 piezas, con la misma forma que TODOS
    public static function zonas(): array
    {
        static $zonas = null;
        if ($zonas === null) {
            $zonas = [];
            foreach (Botin::OBJETOS as $nivel => $objetos) {
                if (count($objetos) === 6) {
                    $zonas["z{$nivel}"] = self::ZONAS[$nivel] + ['objetos' => $objetos];
                }
            }
        }

        return $zonas;
    }

    // Las piezas que son solo del admin no pueden pasar a otro jugador
    // El anillo de un equipo exclusivo: vale lo que uno Legendario de la Torre. No cuenta para el bonus de las piezas. Null si falta su dibujo
    public static function anillo(string $clave, int $nivel): ?array
    {
        $imagen = "botin/{$clave}-anillo.webp";
        if (! self::esExclusivo($clave) || ! is_file(storage_path("app/public/posts/{$imagen}"))) {
            return null;
        }
        $nombre = self::TODOS[$clave]['nombre'];

        return ['nombre' => self::TODOS[$clave]['anillo'], 'imagen' => $imagen, 'rareza' => 'legendario', 'equipamiento' => $clave,
            'descripcion' => "El anillo de {$nombre}. Suma Poder de Batalla y es solo tuyo."] + RecompensasTorre::joya($nivel, 'legendaria');
    }

    public static function esExclusivo(?string $clave): bool
    {
        return ! empty(self::TODOS[$clave ?? '']['exclusivo']);
    }

    // Uno por su clave, sea de TODOS o de una zona
    public static function buscar(?string $clave): ?array
    {
        return self::TODOS[$clave ?? ''] ?? self::zonas()[$clave ?? ''] ?? null;
    }

    // El ícono de una pieza, dentro de storage/posts
    public static function imagen(string $clave, string $tipo): string
    {
        return isset(self::TODOS[$clave]) ? "botin/{$clave}-{$tipo}.webp" : "botin/{$tipo}-" . substr($clave, 1) . '.webp';
    }

    public static function porcentaje(int $piezas): int
    {
        foreach (self::BONUS as $desde => $porcentaje) {
            if ($piezas >= $desde) {
                return $porcentaje;
            }
        }
        return 0;
    }

    // Una pieza de equipamiento: CHANCE_SEGUIR% del que tiene más avanzado, si no de cualquiera. Puede ser una que ya
    // tiene (en cualquier rareza), pero las que le faltan de ese nivel salen PESO_FALTA veces más: una más vieja que la zona cuenta como que falta
    public static function objeto(Personaje $personaje, int $nivel, string $rareza): array
    {
        $nivel = Botin::nivelDeZona($nivel);
        $tiene = \App\Models\Objeto::where('personaje_id', $personaje->id)->whereIn('equipamiento', array_keys(self::disponibles()))
            ->groupBy('equipamiento', 'tipo')->selectRaw('equipamiento, tipo, MAX(nivel) as nivel')->get()->groupBy('equipamiento');
        $alDia = $tiene->map(fn ($piezas) => $piezas->where('nivel', '>=', $nivel)->pluck('tipo')->all());
        // El más avanzado: el de más piezas de cualquier nivel y, si empatan, el de más piezas al día
        $seguir = $tiene->filter(fn ($piezas, $clave) => count($alDia[$clave]) < 6)
            ->sortByDesc(fn ($piezas, $clave) => $piezas->count() * 10 + count($alDia[$clave]))->keys()->first();
        $clave = $seguir && random_int(1, 100) <= self::CHANCE_SEGUIR ? $seguir : self::alAzar();
        $objetos = self::objetos($clave);
        $posibles = [];
        foreach (array_keys($objetos) as $tipo) {
            array_push($posibles, ...array_fill(0, in_array($tipo, $alDia[$clave] ?? [], true) ? 1 : self::PESO_FALTA, $tipo));
        }

        return self::pieza($clave, $posibles[array_rand($posibles)], $nivel, $rareza);
    }

    // Cualquiera, con la misma chance: también los que todavía no están completos
    private static function alAzar(): string
    {
        $claves = array_keys(self::disponibles() + array_combine(array_map(fn ($nivel) => "z{$nivel}", array_keys(self::ZONAS)), self::ZONAS));

        return $claves[array_rand($claves)];
    }

    private static function objetos(string $clave): array
    {
        return self::TODOS[$clave]['objetos'] ?? Botin::OBJETOS[(int) substr($clave, 1)];
    }

    public static function pieza(string $clave, string $tipo, int $nivel, string $rareza): array
    {
        $nivel = Botin::nivelDeZona($nivel);

        return [
            'nombre' => self::objetos($clave)[$tipo],
            'tipo'   => $tipo,
            'nivel'  => $nivel,
            'rareza' => $rareza,
            'stats'  => ['poder' => Botin::poder($nivel, $rareza)],
            'imagen' => self::imagen($clave, $tipo),
            'equipamiento' => self::buscar($clave) ? $clave : null,
        ];
    }

    // Las piezas puestas de cada equipamiento: [['clave', 'nombre', 'piezas', 'porcentaje', 'poder'], ...]
    public static function puestos(Personaje $personaje): array
    {
        return collect(array_keys(Botin::LUGARES))
            ->map(fn ($lugar) => $personaje->$lugar)
            ->filter(fn ($objeto) => self::buscar($objeto?->equipamiento))
            ->groupBy('equipamiento')
            ->map(function ($piezas, $clave) {
                $porcentaje = self::porcentaje($piezas->count());
                $equipamiento = self::buscar($clave);

                return [
                    'clave' => $clave, 'nombre' => $equipamiento['nombre'], 'texto' => $equipamiento['texto'], 'piezas' => $piezas->count(), 'porcentaje' => $porcentaje,
                    'poder' => (int) round($piezas->sum(fn ($objeto) => PoderBatalla::total($objeto->stats)) * $porcentaje / 100),
                ];
            })
            ->values()->all();
    }

    // Las piezas que el jugador ocultó con los ojos del inventario: nadie se las ve puestas, pero siguen sumando
    public static function ocultas(Personaje $personaje): array
    {
        return array_values(array_intersect(self::VISIBLES, explode(',', (string) $personaje->piezas_ocultas)));
    }

    // Las que lleva puestas y se dibujan en ese gif, ocultas o no
    public static function dibujables(?Personaje $personaje, ?string $gif): array
    {
        return self::$seVen && $personaje && self::medidas($gif) ? self::visiblesPuestas($personaje) : [];
    }

    private static function medidas(?string $gif): ?array
    {
        $nombre = pathinfo((string) $gif, PATHINFO_FILENAME);

        return self::PERSONAJES[$nombre] ?? config('equipado.personajes')[$nombre] ?? null;
    }

    public static function visiblesPuestas(Personaje $personaje): array
    {
        return array_values(array_filter(self::VISIBLES, fn ($lugar) => isset(self::TODOS[$personaje->$lugar?->equipamiento ?? ''])));
    }

    // Cómo se ve ese gif con lo que lleva puesto, o null si ese personaje no tiene dibujos o no lleva nada que se vea.
    // capas: las 4 tiras, de adelante para atrás. reflejos: [silueta => clase del brillo] de las piezas en +25 o más.
    // chispas: el brillo de los destellos, si alguna llega a +50
    // Los de config/equipado.php traen zonas en vez de capas: [[zona, tela, brillo, partes], ...] (CAPAS) y carpeta, la de sus tiras
    public static function visual(?Personaje $personaje, ?string $gif): ?array
    {
        $puestas = self::dibujables($personaje, $gif);
        $puestas = $puestas ? array_values(array_diff($puestas, self::ocultas($personaje))) : [];
        if (! $puestas) {
            return null;
        }
        $nombre = pathinfo($gif, PATHINFO_FILENAME);
        if (! isset(self::PERSONAJES[$nombre])) {
            return self::enPartes($personaje, $nombre, $puestas);
        }
        $capas = $reflejos = [];
        $mejor = 0;
        foreach (self::VISIBLES as $lugar) {
            $puesta = in_array($lugar, $puestas, true);
            $carpeta = 'images/equipado/' . ($puesta ? $personaje->$lugar->equipamiento : 'base') . "/{$nombre}";
            $capas[] = "{$carpeta}/{$lugar}.webp";
            if ($puesta && ($brillo = Herreria::brillo((int) $personaje->$lugar->forja))) {
                // Con guantes, el antebrazo tapa otra parte del pecho: la armadura usa otra silueta
                $silueta = $lugar === 'armadura' && in_array('guantes', $puestas, true) ? 'armadura-guantes' : $lugar;
                $reflejos["{$carpeta}/brillo-{$silueta}.webp"] = $brillo;
                $mejor = max($mejor, (int) $personaje->$lugar->forja);
            }
        }

        return self::PERSONAJES[$nombre] + ['capas' => $capas, 'reflejos' => $reflejos, 'chispas' => $mejor >= 50 ? Herreria::brillo($mejor) : null];
    }

    private static function enPartes(Personaje $personaje, string $nombre, array $puestas): array
    {
        $medidas = config('equipado.personajes')[$nombre];
        $carpeta = "images/equipado/pj/{$nombre}";
        // Las piezas que ese personaje tiene dibujadas a medida (resources/equipado/dibujos.py) reemplazan a esa zona del cuerpo
        $dibujos = array_filter($puestas, fn ($lugar) => in_array($personaje->$lugar->equipamiento, $medidas['dibujos'] ?? [], true));
        $capas = [];
        foreach (self::CAPAS as [$zona, $lugar, $nombres]) {
            if (in_array($lugar, $puestas, true)) {
                $equipamiento = $personaje->$lugar->equipamiento;
                if (in_array($lugar, $dibujos, true)) {
                    // Sola: sin la pieza vecina del mismo equipamiento, que le tapa una parte
                    $vecina = ['botas' => 'armadura', 'guantes' => 'armadura', 'armadura' => 'botas'][$lugar] ?? null;
                    $sola = $vecina && ! (in_array($vecina, $dibujos, true) && $personaje->$vecina->equipamiento === $equipamiento) ? '-sola' : '';
                    unset($capas[$lugar]); // va en el último lugar de esa pieza: las hombreras, sobre los brazos
                    $capas[$lugar] = ['dibujo' => "{$carpeta}/{$equipamiento}/{$lugar}{$sola}.webp", 'brillo' => Herreria::brillo((int) $personaje->$lugar->forja) ?: null];
                    continue;
                }
                $capas[] = [
                    'zona' => $zona ? "{$carpeta}/{$zona}.webp" : null,
                    'tela' => self::TODOS[$equipamiento]['tela'],
                    'brillo' => Herreria::brillo((int) $personaje->$lugar->forja) ?: null,
                    'partes' => array_combine($nombres, array_map(fn ($parte) => "images/equipado/{$equipamiento}/partes/" . (self::DIBUJO[$parte] ?? $parte) . '.webp', $nombres)),
                ];
            }
        }
        $conPelo = $medidas['pelo'] && ! in_array('casco', $puestas, true); // si no hay piezas dibujadas va en una tira aparte
        $mejor = max(array_map(fn ($lugar) => (int) $personaje->$lugar->forja, $puestas));

        return ['cuerpo' => $dibujos ? array_map(fn ($zona) => "{$carpeta}/{$zona}" . match (true) { $zona === 'cabeza' && $conPelo => '-pelo', $zona === 'piernas' && in_array('armadura', $dibujos, true) => '-bajo', default => '' } . '-color.webp', array_values(array_diff_key(self::CUERPO, array_flip($dibujos)))) : null, 'zonas' => array_values($capas), 'pelo' => $conPelo && ! $dibujos, 'carpeta' => $carpeta, 'chispas' => $mejor >= 50 ? Herreria::brillo($mejor) : null] + $medidas;
    }
}
