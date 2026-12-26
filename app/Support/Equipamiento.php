<?php

namespace App\Support;

use App\Models\Personaje;

// Equipamientos: 6 objetos del botín (uno por ranura) con el mismo tema. Juntar piezas del mismo suma un % más de lo que dan esas
// piezas, y en los personajes que tienen los dibujos hechos se ven puestas, con su reflejo según la forja (x-gif-personaje).
// Los guantes y las botas solo salen de acá. Salen con el nivel de la zona, como el resto del botín
class Equipamiento
{
    const TODOS = [
        'demoniaco' => ['nombre' => 'Demoníaco', 'objetos' => [
            'arma' => 'Espada Demoníaca', 'casco' => 'Yelmo Demoníaco', 'armadura' => 'Coraza Demoníaca',
            'guantes' => 'Guanteletes Demoníacos', 'botas' => 'Botas Demoníacas', 'reliquia' => 'Amuleto Demoníaco',
        ]],
    ];

    // De lo que cae de botín, % que es de un equipamiento
    const CHANCE = 30;

    // Piezas puestas del mismo => % más de lo que suman esas piezas
    const BONUS = [6 => 20, 4 => 10, 2 => 5];

    // Lo que se dibuja puesto => letra en el nombre del gif (el arma y la reliquia no se dibujan)
    const VISIBLES = ['casco' => 'c', 'armadura' => 'a', 'guantes' => 'g', 'botas' => 'b'];

    // Personajes que ya lo muestran, por el nombre de su gif (sin .gif). Medidas en px del gif original: su tamaño y
    // dónde va el dibujo nuevo [x, y, ancho, alto]. Archivos: public/images/equipado/{equipamiento}/{gif}/{letras}.gif y
    // brillo-{pieza}.webp, la silueta por donde pasa el reflejo (y brillo-armadura-guantes.webp, con las dos). Se arman con resources/equipado/armar.py
    const PERSONAJES = [
        'demoniaco' => [
            'set-45namor_gif' => ['ancho' => 103, 'alto' => 126, 'dibujo' => [-6, -10, 115, 138]],
        ],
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

    // Una pieza de un equipamiento al azar. Primero salen las que todavía no tiene, así se puede completar
    public static function objeto(Personaje $personaje, int $nivel, string $rareza): array
    {
        $clave = array_rand(self::TODOS);
        $objetos = self::TODOS[$clave]['objetos'];
        $tiene = \App\Models\Objeto::where('personaje_id', $personaje->id)->where('equipamiento', $clave)->distinct()->pluck('tipo')->all();
        $faltan = array_diff(array_keys($objetos), $tiene);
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
                    'clave' => $clave, 'nombre' => self::TODOS[$clave]['nombre'], 'piezas' => $piezas->count(), 'porcentaje' => $porcentaje,
                    'poder' => (int) round($piezas->sum(fn ($objeto) => PoderBatalla::total($objeto->stats)) * $porcentaje / 100),
                ];
            })
            ->values()->all();
    }

    // Cómo se ve ese gif con lo que lleva puesto, o null si ese personaje no tiene dibujos o no lleva nada que se vea.
    // reflejos: [silueta => clase del brillo] de las piezas en +25 o más. chispas: el brillo de los destellos, si alguna llega a +50
    // Si el jugador lo ocultó con el ojo del inventario no se le ve a nadie; $aunqueOculto: para saber si hay algo que ocultar
    public static function visual(?Personaje $personaje, ?string $gif, bool $aunqueOculto = false): ?array
    {
        $nombre = pathinfo((string) $gif, PATHINFO_FILENAME);
        if (! $personaje || $nombre === '' || ($personaje->ocultar_equipamiento && ! $aunqueOculto)) {
            return null;
        }
        foreach (self::PERSONAJES as $clave => $personajes) {
            if (! isset($personajes[$nombre])) {
                continue;
            }
            $puestas = array_filter(self::VISIBLES, fn ($lugar) => $personaje->$lugar?->equipamiento === $clave, ARRAY_FILTER_USE_KEY);
            if (! $puestas) {
                continue;
            }
            $carpeta = "images/equipado/{$clave}/{$nombre}";
            $reflejos = [];
            $mejor = max(array_map(fn ($lugar) => (int) $personaje->$lugar->forja, array_keys($puestas)));
            foreach (array_keys($puestas) as $lugar) {
                if ($brillo = Herreria::brillo((int) $personaje->$lugar->forja)) {
                    // Con guantes, el antebrazo tapa otra parte del pecho: la armadura usa otra silueta
                    $silueta = $lugar === 'armadura' && isset($puestas['guantes']) ? 'armadura-guantes' : $lugar;
                    $reflejos["{$carpeta}/brillo-{$silueta}.webp"] = $brillo;
                }
            }

            return $personajes[$nombre] + ['gif' => "{$carpeta}/" . implode('', $puestas) . '.gif', 'reflejos' => $reflejos, 'chispas' => $mejor >= 50 ? Herreria::brillo($mejor) : null];
        }
        return null;
    }
}
