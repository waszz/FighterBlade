<?php

namespace App\Support;

use App\Models\Caza;
use App\Models\Objeto;
use App\Models\Personaje;
use Illuminate\Support\Facades\DB;

// La cocina de Actividades: los peces se guardan en la bolsa (personajes.peces), al cortarlos dejan cortes (personajes.cortes) y con ellos se hacen comidas, que dan bonus por un rato,
// y pociones, mezclándolos con hierbas. Las comidas piden rango de Pescador y las pociones, de Alquimista.
// Las comidas hechas son objetos del inventario (tipo comida, stats.comida = clave) y hace efecto una por vez (personajes.comida = clave y fin)
class Cocina
{
    // Cortes que deja cada pez, y cuánto más por cada rango de Pescador después del primero
    const CORTES = ['comun' => 2, 'raro' => 3, 'epico' => 5, 'legendario' => 10];
    const CORTES_POR_RANGO = 25; // %

    const PRECIO_PEZ = ['comun' => 30, 'raro' => 70, 'epico' => 180, 'legendario' => 700]; // oro al venderlo en vez de cortarlo

    const MAXIMO_GUARDADAS = 99; // de cada comida

    // Qué aumenta cada bonus, siempre en %. En el Torneo la comida no cuenta
    const BONUS = [
        'poder'        => ['nombre' => 'Poder de Batalla', 'imagen' => 'images/iconos/guerra.png?v=3'],
        'xp'           => ['nombre' => 'experiencia al pelear', 'imagen' => 'images/buff-exp.png'],
        'oro'          => ['nombre' => 'oro al pelear', 'imagen' => 'images/oro.png?v=3'],
        'drop'         => ['nombre' => 'chance de drop', 'imagen' => 'images/buff-drop.png'],
        'hallazgos'    => ['nombre' => 'chance de hallazgos', 'imagen' => 'images/iconos/descubrimientos.png?v=3'],
        'recuperacion' => ['nombre' => 'menos espera después de pelear', 'imagen' => 'images/casino/rapida.png'],
        'trabajo'      => ['nombre' => 'premios del trabajo que empieces', 'imagen' => 'images/iconos/actividades.png?v=3'],
        'bestias'      => ['nombre' => 'Poder de Batalla contra las bestias', 'imagen' => 'images/caza/huellas.webp?v=3'],
        'garras'       => ['nombre' => 'garras al vencer bestias', 'imagen' => 'images/caza/garra.webp?v=2'],
    ];

    // rango: 0 a 4, de Pescador. trofeos: las especiales, que además piden lo que dejan las bestias (Caza::TROFEOS)
    const COMIDAS = [
        'parrilla'  => ['nombre' => 'Pescado a la parrilla', 'rareza' => 'comun', 'rango' => 0, 'cortes' => 4, 'hierbas' => 0, 'minutos' => 60, 'bonus' => ['poder' => 5]],
        'sopa'      => ['nombre' => 'Sopa de pescado', 'rareza' => 'comun', 'rango' => 0, 'cortes' => 4, 'hierbas' => 0, 'minutos' => 60, 'bonus' => ['xp' => 10]],
        'sandwich'  => ['nombre' => 'Sándwich de pescado', 'rareza' => 'comun', 'rango' => 0, 'cortes' => 4, 'hierbas' => 0, 'minutos' => 60, 'bonus' => ['oro' => 15]],
        'ensalada'  => ['nombre' => 'Ensalada de algas', 'rareza' => 'raro', 'rango' => 1, 'cortes' => 6, 'hierbas' => 3, 'minutos' => 60, 'bonus' => ['hallazgos' => 20]],
        'omelette'  => ['nombre' => 'Omelette de mar', 'rareza' => 'raro', 'rango' => 1, 'cortes' => 6, 'hierbas' => 0, 'minutos' => 60, 'bonus' => ['recuperacion' => 30]],
        'empanadas' => ['nombre' => 'Empanadas de pescado', 'rareza' => 'raro', 'rango' => 1, 'cortes' => 8, 'hierbas' => 0, 'minutos' => 60, 'bonus' => ['drop' => 10]],
        'guiso'     => ['nombre' => 'Guiso del pescador', 'rareza' => 'epico', 'rango' => 2, 'cortes' => 14, 'hierbas' => 3, 'minutos' => 90, 'bonus' => ['poder' => 8, 'recuperacion' => 30]],
        'paella'    => ['nombre' => 'Paella', 'rareza' => 'epico', 'rango' => 2, 'cortes' => 14, 'hierbas' => 3, 'minutos' => 90, 'bonus' => ['xp' => 20, 'oro' => 20]],
        'tarta'     => ['nombre' => 'Tarta de pescado', 'rareza' => 'epico', 'rango' => 2, 'cortes' => 14, 'hierbas' => 0, 'minutos' => 60, 'bonus' => ['trabajo' => 15]],
        'sushi'     => ['nombre' => 'Tabla de sushi', 'rareza' => 'epico', 'rango' => 3, 'cortes' => 24, 'hierbas' => 6, 'minutos' => 120, 'bonus' => ['hallazgos' => 35, 'drop' => 20]],
        'langosta'  => ['nombre' => 'Langosta con papas', 'rareza' => 'epico', 'rango' => 3, 'cortes' => 26, 'hierbas' => 6, 'minutos' => 120, 'bonus' => ['poder' => 12, 'xp' => 25]],
        'banquete'  => ['nombre' => 'Banquete real', 'rareza' => 'legendario', 'rango' => 4, 'cortes' => 50, 'hierbas' => 15, 'minutos' => 180,
            'bonus' => ['poder' => 15, 'xp' => 30, 'oro' => 30, 'drop' => 25, 'hallazgos' => 40, 'recuperacion' => 50, 'trabajo' => 20]],

        'brochetas' => ['nombre' => 'Brochetas de bestia', 'rareza' => 'raro', 'rango' => 0, 'cortes' => 4, 'hierbas' => 2, 'trofeos' => ['garra' => 2], 'minutos' => 60, 'bonus' => ['bestias' => 15]],
        'caldo'     => ['nombre' => 'Caldo de garras', 'rareza' => 'raro', 'rango' => 1, 'cortes' => 8, 'hierbas' => 5, 'trofeos' => ['garra' => 3], 'minutos' => 90, 'bonus' => ['xp' => 20, 'recuperacion' => 40]],
        'estofado'  => ['nombre' => 'Estofado del cazador', 'rareza' => 'epico', 'rango' => 2, 'cortes' => 14, 'hierbas' => 6, 'trofeos' => ['garra' => 5], 'minutos' => 90, 'bonus' => ['poder' => 10, 'bestias' => 10]],
        'curry'     => ['nombre' => 'Curry de colmillo', 'rareza' => 'epico', 'rango' => 2, 'cortes' => 12, 'hierbas' => 10, 'trofeos' => ['garra' => 3, 'colmillo' => 1], 'minutos' => 90, 'bonus' => ['garras' => 50, 'drop' => 15]],
        'asado'     => ['nombre' => 'Asado del rastreador', 'rareza' => 'epico', 'rango' => 3, 'cortes' => 24, 'hierbas' => 12, 'trofeos' => ['garra' => 7, 'colmillo' => 3], 'minutos' => 120, 'bonus' => ['poder' => 14, 'oro' => 25, 'drop' => 20]],
        'festin'    => ['nombre' => 'Festín de la bestia', 'rareza' => 'legendario', 'rango' => 4, 'cortes' => 45, 'hierbas' => 25, 'trofeos' => ['garra' => 12, 'colmillo' => 5, 'piel' => 1], 'minutos' => 180,
            'bonus' => ['poder' => 20, 'xp' => 35, 'oro' => 35, 'drop' => 30, 'recuperacion' => 50, 'bestias' => 15, 'garras' => 50]],
    ];

    // rango: 0 a 4, de Alquimista. Las que no traen nombre son las de PocionPoder
    const POCIONES = [
        'comun'        => ['rango' => 0, 'cortes' => 4, 'hierbas' => 6, 'rareza' => 'comun'],
        'recuperacion' => ['rango' => 0, 'cortes' => 5, 'hierbas' => 7, 'rareza' => 'comun', 'nombre' => 'Poción de Recuperacion', 'afecta' => 'recuperacion', 'multiplicador' => 15, 'imagen' => 'pocion-recuperacion.png', 'descripcion' => 'Recuperación de 15 segundos'],
        'veneno'       => ['rango' => 0, 'cortes' => 8, 'hierbas' => 12, 'rareza' => 'raro', 'nombre' => 'Poción de Veneno'],
        'oro'          => ['rango' => 1, 'cortes' => 6, 'hierbas' => 6, 'rareza' => 'raro', 'nombre' => 'Poción de Oro', 'afecta' => 'oro', 'multiplicador' => 2, 'imagen' => 'pocion-oro.png', 'descripcion' => 'Duplica el oro de la próxima victoria'],
        'rara'         => ['rango' => 1, 'cortes' => 10, 'hierbas' => 17, 'rareza' => 'raro'],
        'fuego'        => ['rango' => 1, 'cortes' => 10, 'hierbas' => 15, 'rareza' => 'raro', 'nombre' => 'Poción de Fuego'],
        'hielo'        => ['rango' => 1, 'cortes' => 10, 'hierbas' => 15, 'rareza' => 'raro', 'nombre' => 'Poción de Hielo'],
        'busqueda'     => ['rango' => 2, 'cortes' => 14, 'hierbas' => 22, 'rareza' => 'epico', 'nombre' => 'Poción de Búsqueda', 'afecta' => 'drop_partes', 'multiplicador' => 1, 'imagen' => 'pocion-busqueda.png', 'descripcion' => '100% de probabilidad de drop'],
        'mareo'        => ['rango' => 2, 'cortes' => 14, 'hierbas' => 20, 'rareza' => 'epico', 'nombre' => 'Poción de Aturdimiento'],
        'paralisis'    => ['rango' => 2, 'cortes' => 16, 'hierbas' => 24, 'rareza' => 'epico', 'nombre' => 'Poción de Parálisis'],
        'esmeraldas'   => ['rango' => 2, 'cortes' => 24, 'hierbas' => 30, 'rareza' => 'epico', 'nombre' => 'Poción Buscaesmeraldas', 'afecta' => 'esmeraldas', 'multiplicador' => 1, 'imagen' => 'pocion-buscaesmeraldas.png',
            'descripcion' => 'Cada vez que ganás, ' . self::CHANCE_ESMERALDAS . '% de hallar de ' . self::ESMERALDAS[0] . ' a ' . self::ESMERALDAS[1] . ' esmeraldas'],
        'legendaria'   => ['rango' => 3, 'cortes' => 24, 'hierbas' => 40, 'rareza' => 'legendario'],
        'mar'          => ['rango' => 4, 'cortes' => 40, 'hierbas' => 55, 'rareza' => 'legendario', 'nombre' => 'Elixir del Mar', 'afecta' => PocionPoder::AFECTA, 'multiplicador' => 1.35, 'imagen' => 'pocion-mar.png', 'descripcion' => '+35% de Poder de Batalla'],

        'sangrado'     => ['rango' => 1, 'cortes' => 8, 'hierbas' => 12, 'trofeos' => ['garra' => 3], 'rareza' => 'raro', 'nombre' => 'Poción de Sangrado'],
        'colmillo'     => ['rango' => 2, 'cortes' => 12, 'hierbas' => 20, 'trofeos' => ['garra' => 5, 'colmillo' => 2], 'rareza' => 'epico', 'nombre' => 'Poción del Colmillo', 'afecta' => PocionPoder::AFECTA, 'multiplicador' => 1.25, 'imagen' => 'pocion-colmillo.png', 'descripcion' => '+25% de Poder de Batalla'],
        'bestia'       => ['rango' => 4, 'cortes' => 40, 'hierbas' => 50, 'trofeos' => ['garra' => 12, 'colmillo' => 6, 'piel' => 1], 'rareza' => 'legendario', 'nombre' => 'Elixir de la Bestia', 'afecta' => PocionPoder::AFECTA, 'multiplicador' => 1.4, 'imagen' => 'pocion-bestia.png', 'descripcion' => '+40% de Poder de Batalla'],
    ];

    // Poción Buscaesmeraldas: en cada victoria, % de hallar y cuántas
    const CHANCE_ESMERALDAS = 50;
    const ESMERALDAS = [5, 15];

    public static function esmeraldasHalladas(): int
    {
        return random_int(1, 100) <= self::CHANCE_ESMERALDAS ? random_int(...self::ESMERALDAS) : 0;
    }

    public static function cortes(string $rareza, int $rango): int
    {
        return (int) round(self::CORTES[$rareza] * (1 + $rango * self::CORTES_POR_RANGO / 100));
    }

    public static function imagen(string $clave): string
    {
        return "images/comidas/{$clave}.webp";
    }

    // Los peces de la bolsa, con los más raros primero: [clave => datos + ['cantidad', 'cortes' y 'precio' de cada uno]]
    public static function peces(Personaje $personaje): array
    {
        if (! $personaje->peces) {
            return [];
        }
        $rango = Actividades::profesiones($personaje->id)['pescador']['rango'];

        return collect($personaje->peces)->map(function ($cantidad, $clave) use ($rango) {
            $pez = Exploracion::dato($clave);

            return $pez + ['cantidad' => $cantidad, 'cortes' => self::cortes($pez['rareza'], $rango), 'precio' => self::PRECIO_PEZ[$pez['rareza']]];
        })->sortByDesc('precio')->all();
    }

    // Corta los peces de la bolsa, o los vende: todos los de esa clase, uno solo o (sin clave) todos los que tenga.
    // Devuelve ['error'] o ['peces', 'cortes' u 'oro']
    public static function usarPeces(int $personajeId, ?string $clave, bool $todos, bool $vender = false): array
    {
        return DB::transaction(function () use ($personajeId, $clave, $todos, $vender) {
            $personaje = Personaje::where('user_id', auth()->id())->lockForUpdate()->find($personajeId);
            $tiene = $personaje ? self::peces($personaje) : [];
            $usa = $clave === null ? $tiene : array_intersect_key($tiene, [$clave => 1]);
            if (! $usa) {
                return ['error' => 'No tenés ese pez.'];
            }
            $quedan = $personaje->peces;
            $peces = $da = 0;
            foreach ($usa as $cual => $pez) {
                $n = $todos ? $pez['cantidad'] : 1;
                $quedan[$cual] -= $n;
                $peces += $n;
                $da += $n * $pez[$vender ? 'precio' : 'cortes'];
            }
            $que = $vender ? 'oro' : 'cortes';
            $personaje->peces = array_filter($quedan) ?: null;
            $personaje->$que += $da;
            $personaje->save();

            return ['peces' => $peces, $que => $da];
        }, 3);
    }

    // Las pociones con todos los datos de la suya
    public static function pociones(): array
    {
        return collect(self::POCIONES)->map(fn ($receta, $clave) => match (true) {
            isset(PocionEstado::TIPOS[$clave]) => $receta + ['afecta' => PocionEstado::AFECTA . $clave, 'multiplicador' => 1, 'imagen' => "pocion-{$clave}.png", 'descripcion' => PocionEstado::descripcion($clave)],
            isset($receta['nombre']) => $receta,
            default => $receta + ['afecta' => PocionPoder::AFECTA] + PocionPoder::RAREZAS[$clave],
        })->all();
    }

    // Las recetas de una pestaña de la Cocina: comidas, pociones o caza (las que piden trofeos, de los dos tipos)
    public static function recetas(string $cuales): array
    {
        $deCaza = fn ($receta) => isset($receta['trofeos']);

        return match ($cuales) {
            'pociones' => array_filter(self::pociones(), fn ($receta) => ! $deCaza($receta)),
            'caza'     => array_filter(self::COMIDAS, $deCaza) + array_filter(self::pociones(), $deCaza),
            default    => array_filter(self::COMIDAS, fn ($receta) => ! $deCaza($receta)),
        };
    }

    // Los datos para crear una comida en el inventario (Objeto::create, con personaje_id)
    public static function objeto(string $clave): array
    {
        return ['nombre' => self::COMIDAS[$clave]['nombre'], 'tipo' => 'comida', 'nivel' => 1, 'rareza' => self::COMIDAS[$clave]['rareza'], 'imagen' => "comidas/{$clave}.webp", 'stats' => ['comida' => $clave]];
    }

    // Los datos de COMIDAS de un objeto, o null si no es una comida
    public static function deObjeto(Objeto $objeto): ?array
    {
        return $objeto->tipo === 'comida' ? self::COMIDAS[$objeto->stats['comida'] ?? ''] ?? null : null;
    }

    // Las que tiene guardadas (sin lo que está en venta): [clave => cantidad], en el orden de COMIDAS
    public static function guardadas(Personaje $personaje): array
    {
        $tiene = self::sinVender($personaje->id)->get()->countBy(fn ($objeto) => $objeto->stats['comida'] ?? '')->all();

        return array_replace(array_intersect_key(array_fill_keys(array_keys(self::COMIDAS), 0), $tiene), array_intersect_key($tiene, self::COMIDAS));
    }

    private static function sinVender(int $personajeId): \Illuminate\Database\Eloquent\Builder
    {
        return Objeto::where('personaje_id', $personajeId)->where('tipo', 'comida')->where(fn ($q) => $q->whereNull('precio_venta')->orWhere('precio_venta', 0));
    }

    // Cuánto dura y qué da, para su descripción
    public static function texto(array $comida): string
    {
        $bonus = collect($comida['bonus'])->map(fn ($porcentaje, $que) => ($que === 'recuperacion' ? '' : '+') . "{$porcentaje}% " . ($que === 'recuperacion' ? '' : 'de ') . self::BONUS[$que]['nombre']);

        return 'Durante ' . self::duracion($comida['minutos']) . ' te da ' . $bonus->join(', ', ' y ') . '.';
    }

    public static function duracion(int $minutos): string
    {
        return $minutos < 60 ? "{$minutos} min" : intdiv($minutos, 60) . ' h' . ($minutos % 60 ? ' ' . $minutos % 60 . ' min' : '');
    }

    // La comida que está haciendo efecto: ['clave', 'fin' (hora en segundos)] y los datos de COMIDAS, o null
    public static function activa(?Personaje $personaje): ?array
    {
        $comida = $personaje?->comida;
        $datos = self::COMIDAS[$comida['clave'] ?? ''] ?? null;

        return $datos && $comida['fin'] > now()->timestamp ? $comida + $datos : null;
    }

    // El % que le da ahora la comida para eso, o 0
    public static function bonus(?Personaje $personaje, string $que): int
    {
        return self::activa($personaje)['bonus'][$que] ?? 0;
    }

    // Lo que hay que esperar después de una pelea, con la comida
    public static function recuperacion(?Personaje $personaje, int $segundos): int
    {
        return (int) ceil($segundos * (100 - self::bonus($personaje, 'recuperacion')) / 100);
    }

    // La experiencia de Pescador o Alquimista que da prepararlo
    public static function exp(array $receta): int
    {
        return $receta['cortes'] + $receta['hierbas'] + 2 * array_sum($receta['trofeos'] ?? []);
    }

    // Hace una comida: va al inventario. Devuelve ['error'] o ['nombre', 'exp' => ver Actividades::sumarExp]
    public static function cocinar(int $personajeId, string $clave): array
    {
        return self::preparar($personajeId, self::COMIDAS[$clave] ?? null, 'pescador', function ($personaje) use ($clave) {
            $tiene = self::guardadas($personaje)[$clave] ?? 0;
            if ($tiene >= self::MAXIMO_GUARDADAS) {
                return 'Ya tenés ' . self::MAXIMO_GUARDADAS . ' guardadas de esa comida.';
            }
            // Las iguales van juntas en un lugar de la bolsa
            if (! $tiene && ! $personaje->tieneLugar()) {
                return Personaje::MENSAJE_INVENTARIO_LLENO;
            }
            Objeto::create(self::objeto($clave) + ['personaje_id' => $personaje->id]);

            return null;
        });
    }

    // Hace una poción con cortes y hierbas: va al inventario
    public static function mezclar(int $personajeId, string $clave): array
    {
        $receta = isset(self::POCIONES[$clave]) ? self::pociones()[$clave] : null;

        return self::preparar($personajeId, $receta, 'alquimista', function ($personaje) use ($receta) {
            if (! $personaje->tieneLugar()) {
                return Personaje::MENSAJE_INVENTARIO_LLENO;
            }
            Exploracion::guardar($personaje, Exploracion::pocion($receta));

            return null;
        });
    }

    // Con la fila trabada: dos toques seguidos no gastan de más. $hacer devuelve el motivo si no se pudo
    private static function preparar(int $personajeId, ?array $receta, string $profesion, callable $hacer): array
    {
        return DB::transaction(function () use ($personajeId, $receta, $profesion, $hacer) {
            $personaje = $receta ? Personaje::where('user_id', auth()->id())->lockForUpdate()->find($personajeId) : null;
            $error = match (true) {
                ! $personaje => 'No se puede preparar.',
                Actividades::profesiones($personajeId)[$profesion]['rango'] < $receta['rango'] => 'Te falta rango de ' . Actividades::PROFESIONES[$profesion]['nombre'] . ': es para ' . Actividades::nombreRango($receta['rango']) . ' o más.',
                $personaje->cortes < $receta['cortes'] => $personaje->peces ? 'Te faltan cortes: cortá los peces que tenés en la bolsa.' : 'Te faltan cortes de pescado: los conseguís pescando.',
                $personaje->hierbas < $receta['hierbas'] => 'Te faltan hierbas: las juntás en las expediciones y como Alquimista.',
                ! Caza::tieneTrofeos($personaje, $receta['trofeos'] ?? []) => 'Te faltan trofeos: los conseguís venciendo bestias en la Caza.',
                default => $hacer($personaje),
            };
            if ($error) {
                return ['error' => $error];
            }
            $personaje->cortes -= $receta['cortes'];
            $personaje->hierbas -= $receta['hierbas'];
            foreach ($receta['trofeos'] ?? [] as $trofeo => $cantidad) {
                $personaje->{Caza::TROFEOS[$trofeo]['columna']} -= $cantidad;
            }
            $personaje->save();

            return ['nombre' => $receta['nombre'], 'exp' => Actividades::sumarExp($personaje, $profesion, self::exp($receta))];
        }, 3);
    }

    // Come una de las guardadas ($objetoId: esa en particular). Si es la misma que está haciendo efecto, suma su tiempo; si es otra, la reemplaza.
    // Devuelve ['error'] o ['nombre']
    public static function comer(int $personajeId, string $clave, ?int $objetoId = null): array
    {
        return DB::transaction(function () use ($personajeId, $clave, $objetoId) {
            $personaje = Personaje::where('user_id', auth()->id())->lockForUpdate()->find($personajeId);
            $datos = self::COMIDAS[$clave] ?? null;
            $objeto = $personaje && $datos ? self::sinVender($personaje->id)->where('stats->comida', $clave)
                ->when($objetoId, fn ($q) => $q->whereKey($objetoId))->orderBy('id')->lockForUpdate()->first() : null;
            if (! $objeto) {
                return ['error' => 'No tenés esa comida.'];
            }
            $objeto->delete();
            $activa = self::activa($personaje);
            $desde = $activa && $activa['clave'] === $clave ? $activa['fin'] : now()->timestamp;
            $personaje->comida = ['clave' => $clave, 'fin' => $desde + $datos['minutos'] * 60];
            $personaje->save();

            return ['nombre' => $datos['nombre']];
        }, 3);
    }
}
