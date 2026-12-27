<?php

namespace App\Support;

use App\Models\Personaje;

// Equipamientos: 6 objetos del botín (uno por ranura) con el mismo tema. Juntar piezas del mismo suma un % más de lo que dan esas
// piezas. No se ven puestas sobre el personaje: ver $seVen.
// Los guantes y las botas solo salen de acá. Salen con el nivel de la zona, como el resto del botín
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
    ];

    // De lo que cae de botín, % que es de un equipamiento
    const CHANCE = 30;

    // De esas piezas, % que es del equipamiento que el jugador tiene más avanzado sin completar (si no, ninguno se completaría)
    const CHANCE_SEGUIR = 60;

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

    public static function porcentaje(int $piezas): int
    {
        foreach (self::BONUS as $desde => $porcentaje) {
            if ($piezas >= $desde) {
                return $porcentaje;
            }
        }
        return 0;
    }

    // Una pieza de equipamiento: CHANCE_SEGUIR% del que tiene más avanzado, si no de cualquiera. Primero salen las que
    // todavía no tiene, así se puede completar
    public static function objeto(Personaje $personaje, int $nivel, string $rareza): array
    {
        $tiene = \App\Models\Objeto::where('personaje_id', $personaje->id)->whereIn('equipamiento', array_keys(self::TODOS))
            ->distinct()->get(['equipamiento', 'tipo'])->groupBy('equipamiento')->map(fn ($piezas) => $piezas->pluck('tipo')->all());
        $seguir = $tiene->filter(fn ($tipos) => count($tipos) < 6)->sortByDesc(fn ($tipos) => count($tipos))->keys()->first();
        $clave = $seguir && random_int(1, 100) <= self::CHANCE_SEGUIR ? $seguir : array_rand(self::TODOS);
        $objetos = self::TODOS[$clave]['objetos'];
        $faltan = array_diff(array_keys($objetos), $tiene[$clave] ?? []);
        $posibles = array_values($faltan ?: array_keys($objetos));

        return self::pieza($clave, $posibles[array_rand($posibles)], $nivel, $rareza);
    }

    public static function pieza(string $clave, string $tipo, int $nivel, string $rareza): array
    {
        $nivel = Botin::nivelDeZona($nivel);

        return [
            'nombre' => self::TODOS[$clave]['objetos'][$tipo],
            'tipo'   => $tipo,
            'nivel'  => $nivel,
            'rareza' => $rareza,
            'stats'  => ['poder' => Botin::poder($nivel, $rareza)],
            'imagen' => "botin/{$clave}-{$tipo}.webp",
            'equipamiento' => $clave,
        ];
    }

    // Las piezas puestas de cada equipamiento: [['clave', 'nombre', 'piezas', 'porcentaje', 'poder'], ...]
    public static function puestos(Personaje $personaje): array
    {
        return collect(array_keys(Botin::LUGARES))
            ->map(fn ($lugar) => $personaje->$lugar)
            ->filter(fn ($objeto) => isset(self::TODOS[$objeto?->equipamiento ?? '']))
            ->groupBy('equipamiento')
            ->map(function ($piezas, $clave) {
                $porcentaje = self::porcentaje($piezas->count());

                return [
                    'clave' => $clave, 'nombre' => self::TODOS[$clave]['nombre'], 'texto' => self::TODOS[$clave]['texto'], 'piezas' => $piezas->count(), 'porcentaje' => $porcentaje,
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
