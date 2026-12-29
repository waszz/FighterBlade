<?php

namespace App\Support;

use App\Livewire\Explorar;
use App\Models\Ciudad;
use App\Models\NotificacionJuego;
use App\Models\Objeto;
use App\Models\Personaje;
use Illuminate\Support\Facades\DB;

// Exploración: lo que pasa durante las expediciones, aparte de la pelea del final. Lo que se encuentra se sortea al salir, queda guardado en
// personajes.expedicion y se cobra una sola vez al terminar el tiempo, se gane, se pierda o se huya. Cancelarla pierde todo.
// Cada zona tiene 6 descubrimientos (config/hallazgos.php). Completarla da oro, gemas y poder para siempre; juntar varios, títulos y
// marcos (App\Support\Cosmeticos). Lo que se junta se usa en lo que ya existe: gemas y piedras protectoras en la Herrería, hierbas para
// pociones, y los cofres, el botín y las mascotas van al inventario
class Exploracion
{
    // Cuántas veces puede pasar algo: una cada 5 minutos elegidos (con Exploración Rápida son las mismas)
    const MINUTOS_POR_TRAMO = 5;

    // De cada 1000 tramos, en cuántos aparece cada cosa. En el resto solo hay una anécdota
    const CHANCES = ['hierbas' => 150, 'mineral' => 90, 'cofre' => 80, 'criatura' => 100, 'coleccion' => 40, 'extraordinario' => 4];

    // El Comienzo: las expediciones son de 2 minutos en vez de 5
    const FACTOR_ZONA_INICIAL = 0.4;

    // Los 6 de cada zona, en el orden de config/hallazgos.php. peso: contra los otros de su grupo
    const TIPOS = [
        1 => ['grupo' => 'criatura',  'nombre' => 'Criatura',          'rareza' => 'comun',      'peso' => 65],
        2 => ['grupo' => 'criatura',  'nombre' => 'Criatura',          'rareza' => 'raro',       'peso' => 28],
        3 => ['grupo' => 'criatura',  'nombre' => 'Criatura',          'rareza' => 'epico',      'peso' => 7],
        4 => ['grupo' => 'coleccion', 'nombre' => 'Material especial', 'rareza' => 'raro',       'peso' => 40],
        5 => ['grupo' => 'coleccion', 'nombre' => 'Reliquia',          'rareza' => 'epico',      'peso' => 35],
        6 => ['grupo' => 'coleccion', 'nombre' => 'Tesoro',            'rareza' => 'legendario', 'peso' => 25],
    ];
    const PESO_FALTA = 2; // los que todavía no descubrió salen tantas veces más

    // De cualquier zona (claves x-1 a x-5)
    const EXTRAORDINARIOS = [
        1 => 'Tres piedras protectoras caídas del cielo.',
        2 => 'Una geoda llena de gemas de los 3 tipos.',
        3 => 'Un huevo del que sale una mascota Épica.',
        4 => 'Una pieza Legendaria de un equipamiento.',
        5 => '100 esmeraldas.',
    ];
    const ESMERALDAS = 100;

    // Oro, en veces lo que da ganar en esa zona
    const ORO_COFRE = [50, 150];     // % al azar entre estos
    const ORO_CRIATURA = ['nueva' => 100, 'repetida' => 25];
    const ORO_TESORO = 400;
    const ORO_INVENTARIO_LLENO = 200; // en vez del objeto que no entró

    // Un cofre, además del oro, a veces trae algo: % de cada cosa
    const COFRE_POCION = 20;
    const COFRE_BOTIN = 12;
    const COFRE_COFRE = 5;

    // Completar una zona
    const PODER_POR_ZONA = 2;
    const ORO_ZONA = 300;
    const ORO_ZONA_POR_NIVEL = 40;

    // Misiones de explorador: progresan solas. metas: cada una da el premio del mismo número en PREMIOS
    const MISIONES = [
        'expediciones' => ['nombre' => 'Completar expediciones', 'imagen' => 'iconos/expedicion.png', 'metas' => [10, 50, 200, 500, 1500]],
        'cofres'       => ['nombre' => 'Encontrar cofres',       'imagen' => 'iconos/drops.png',      'metas' => [3, 15, 50, 150, 400]],
        'materiales'   => ['nombre' => 'Recolectar materiales',  'imagen' => 'hallazgos/hierbas.webp', 'metas' => [10, 50, 150, 400, 1000]],
        'criaturas'    => ['nombre' => 'Descubrir criaturas',    'imagen' => 'hallazgos/5-1-3.webp',  'metas' => [3, 15, 40, 80, 123]],
        'reliquias'    => ['nombre' => 'Encontrar reliquias',    'imagen' => 'hallazgos/20-0-5.webp', 'metas' => [1, 5, 12, 25, 41]],
    ];
    const PREMIOS = [
        ['oro' => 200,   'hierbas' => 5,  'piedras' => 0, 'esmeraldas' => 0],
        ['oro' => 600,   'hierbas' => 10, 'piedras' => 1, 'esmeraldas' => 0],
        ['oro' => 1500,  'hierbas' => 15, 'piedras' => 2, 'esmeraldas' => 25],
        ['oro' => 4000,  'hierbas' => 25, 'piedras' => 3, 'esmeraldas' => 50],
        ['oro' => 10000, 'hierbas' => 40, 'piedras' => 5, 'esmeraldas' => 100],
    ];

    // Pociones que se preparan con hierbas
    const RECETAS = [
        'comun'        => ['hierbas' => 12],
        'recuperacion' => ['hierbas' => 15, 'nombre' => 'Poción de Recuperacion', 'afecta' => 'recuperacion', 'multiplicador' => 15, 'imagen' => 'pocion-recuperacion.png', 'descripcion' => 'Recuperación de 15 segundos'],
        'rara'         => ['hierbas' => 35],
        'busqueda'     => ['hierbas' => 45, 'nombre' => 'Poción de Búsqueda', 'afecta' => 'drop_partes', 'multiplicador' => 1, 'imagen' => 'pocion-busqueda.png', 'descripcion' => '100% de probabilidad de drop'],
        'legendaria'   => ['hierbas' => 80],
    ];

    // Lo que sabe hacer cada mascota puesta: aumenta la chance de ese hallazgo según su rareza
    const HABILIDADES = [
        'criatura'  => ['nombre' => 'Rastreador',      'texto' => 'encontrar criaturas',                       'mascotas' => ['gato', 'tigrillo', 'halcon', 'aguila', 'glacial']],
        'cofre'     => ['nombre' => 'Buscatesoros',    'texto' => 'encontrar cofres',                          'mascotas' => ['kitsune', 'bulldog', 'cocodrilo', 'rex', 'renek']],
        'mineral'   => ['nombre' => 'Minero',          'texto' => 'encontrar minerales',                       'mascotas' => ['coloso', 'lobo', 'centella', 'mecanico', 'titan']],
        'hierbas'   => ['nombre' => 'Herborista',      'texto' => 'encontrar hierbas',                         'mascotas' => ['sapo', 'brasas', 'gorila', 'cabra', 'trol']],
        'coleccion' => ['nombre' => 'Olfato antiguo',  'texto' => 'encontrar reliquias, tesoros y materiales', 'mascotas' => ['encadenado', 'dragoncito', 'grifo', 'escorpion', 'centauro', 'neon']],
    ];
    const HABILIDAD_RAREZA = ['comun' => 25, 'raro' => 35, 'epico' => 50, 'legendario' => 75]; // % más

    const ANECDOTAS = [
        'Seguiste unas huellas que terminaban en la nada.', 'Cruzaste un paso angosto sin mirar abajo.', 'Descansaste un rato a la sombra.',
        'Escuchaste un ruido, pero era el viento.', 'Encontraste un campamento vacío y todavía tibio.', 'Te perdiste y volviste a encontrar el camino.',
        'Un viajero te saludó de lejos.', 'Revisaste una cueva: estaba vacía.', 'Dejaste una marca para reconocer el lugar.', 'Algo se movió entre las sombras y desapareció.',
        'Subiste a un punto alto para mirar la zona.', 'Encontraste restos de una pelea vieja.',
    ];

    // ===== Catálogo =====

    // La clave de esa ciudad en config/hallazgos.php. Una ciudad sin lista propia usa la de su nivel o la más cercana hacia abajo
    public static function zona(?Ciudad $ciudad): string
    {
        $zonas = config('hallazgos.zonas');
        $nivel = (int) $ciudad?->nivel;
        foreach (["{$nivel}-" . (int) $ciudad?->variante, "{$nivel}-0"] as $clave) {
            if (isset($zonas[$clave])) {
                return $clave;
            }
        }

        return collect(array_keys($zonas))->last(fn ($clave) => (int) $clave <= $nivel) ?? '0-0';
    }

    // Un descubrimiento por su clave (5-1-3 o x-2), o null si no existe
    public static function dato(string $clave): ?array
    {
        [$zona, $n] = [substr($clave, 0, (int) strrpos($clave, '-')), (int) substr($clave, (int) strrpos($clave, '-') + 1)];
        if ($zona === 'x') {
            $texto = config("hallazgos.otros.{$clave}");

            return $texto ? ['clave' => $clave, 'zona' => 'x', 'n' => $n, 'grupo' => 'extraordinario', 'tipo' => 'Hallazgo extraordinario', 'rareza' => 'legendario',
                'nombre' => strtok($texto, '|'), 'imagen' => "images/hallazgos/{$clave}.webp", 'detalle' => self::EXTRAORDINARIOS[$n]] : null;
        }
        // Los peces de los trabajos y los minijuegos (App\Support\Actividades)
        if ($zona === 'p') {
            $texto = config("hallazgos.otros.{$clave}");
            $rareza = collect(Actividades::PECES)->search(fn ($peces) => in_array($n, $peces, true));

            return $texto && $rareza ? ['clave' => $clave, 'zona' => 'p', 'n' => $n, 'grupo' => 'pez', 'tipo' => 'Pez', 'rareza' => $rareza,
                'nombre' => strtok($texto, '|'), 'imagen' => "images/hallazgos/{$clave}.webp?v=2"] : null;
        }
        $texto = config('hallazgos.zonas')[$zona][$n - 1] ?? null;

        return $texto ? ['clave' => $clave, 'zona' => $zona, 'n' => $n, 'grupo' => self::TIPOS[$n]['grupo'], 'tipo' => self::TIPOS[$n]['nombre'],
            'rareza' => self::TIPOS[$n]['rareza'], 'nombre' => strtok($texto, '|'), 'imagen' => "images/hallazgos/{$clave}.webp"] : null;
    }

    // Los 6 de una zona
    public static function deZona(string $zona): array
    {
        return array_map(fn ($n) => self::dato("{$zona}-{$n}"), array_keys(self::TIPOS));
    }

    // [clave => veces] de lo que ya descubrió
    public static function descubiertos(Personaje $personaje): array
    {
        return DB::table('descubrimientos')->where('personaje_id', $personaje->id)->pluck('veces', 'clave')->all();
    }

    // Lo que hace esa mascota explorando: ['grupo', 'nombre', 'texto', 'porcentaje'], o null
    public static function habilidad(?Objeto $mascota): ?array
    {
        $clave = Mascota::de($mascota);
        foreach ($clave ? self::HABILIDADES : [] as $grupo => $habilidad) {
            if (in_array($clave, $habilidad['mascotas'], true)) {
                return ['grupo' => $grupo, 'nombre' => $habilidad['nombre'], 'texto' => $habilidad['texto'], 'porcentaje' => self::HABILIDAD_RAREZA[$mascota->rareza] ?? self::HABILIDAD_RAREZA['comun']];
            }
        }

        return null;
    }

    // ===== La expedición =====

    // Lo que va a pasar en la expedición que empieza. El que llama lo guarda en personajes.expedicion junto con el contador
    public static function preparar(Personaje $personaje, ?Ciudad $ciudad, int $minutos, int $segundos, bool $zonaInicial): array
    {
        $zona = self::zona($ciudad);
        $tramos = max(1, min(3, intdiv($minutos, self::MINUTOS_POR_TRAMO)));
        $chances = self::CHANCES;
        if ($habilidad = self::habilidad($personaje->mascota)) {
            $chances[$habilidad['grupo']] *= 1 + $habilidad['porcentaje'] / 100;
        }
        // La comida que esté haciendo efecto al salir aumenta todas
        $factor = ($zonaInicial ? self::FACTOR_ZONA_INICIAL : 1) * (1 + Cocina::bonus($personaje, 'hallazgos') / 100);
        $tiene = self::descubiertos($personaje);
        $inicio = now()->timestamp;
        $largo = $segundos / $tramos;

        $sucesos = [];
        for ($i = 0; $i < $tramos; $i++) {
            // Siempre antes de que termine: el contador no se toca
            $en = $inicio + (int) floor($largo * ($i + random_int(20, 90) / 100));
            $sucesos[] = ['en' => $en] + self::sortear($chances, $factor, $zona, (int) $ciudad?->nivel, $tiene);
        }

        return ['zona' => $zona, 'nivel' => (int) $ciudad?->nivel, 'inicio' => $inicio, 'sucesos' => $sucesos, 'cobrada' => false];
    }

    private static function sortear(array $chances, float $factor, string $zona, int $nivel, array $tiene): array
    {
        $tirada = random_int(1, 100000) / 100;
        foreach ($chances as $que => $chance) {
            if (($tirada -= $chance * $factor) > 0) {
                continue;
            }

            return match ($que) {
                'hierbas'        => ['que' => $que, 'cantidad' => random_int(2, 4)],
                'mineral'        => ['que' => $que, 'gema' => array_rand(Gemas::TIPOS), 'cantidad' => Gemas::cantidadExpedicion(self::MINUTOS_POR_TRAMO, $nivel)],
                'cofre'          => ['que' => $que, 'oro' => random_int(...self::ORO_COFRE), 'trae' => self::contenidoCofre()],
                'extraordinario' => ['que' => 'descubrimiento', 'clave' => 'x-' . array_rand(self::EXTRAORDINARIOS)],
                default          => ['que' => 'descubrimiento', 'clave' => self::elegir($zona, $que, $tiene)],
            };
        }

        return ['que' => 'nada', 'anecdota' => array_rand(self::ANECDOTAS)];
    }

    private static function contenidoCofre(): ?string
    {
        $tirada = random_int(1, 100);

        return match (true) {
            $tirada <= self::COFRE_POCION => 'pocion',
            $tirada <= self::COFRE_POCION + self::COFRE_BOTIN => 'botin',
            $tirada <= self::COFRE_POCION + self::COFRE_BOTIN + self::COFRE_COFRE => 'cofre',
            default => null,
        };
    }

    public static function elegir(string $zona, string $grupo, array $tiene): string
    {
        $pesos = [];
        foreach (self::TIPOS as $n => $tipo) {
            if ($tipo['grupo'] === $grupo) {
                $pesos["{$zona}-{$n}"] = $tipo['peso'] * (isset($tiene["{$zona}-{$n}"]) ? 1 : self::PESO_FALTA);
            }
        }
        $tirada = random_int(1, array_sum($pesos));
        foreach ($pesos as $clave => $peso) {
            if (($tirada -= $peso) <= 0) {
                break;
            }
        }

        return $clave;
    }

    // Lo que ya pasó de la expedición en curso, para mostrarlo: [['minuto', 'texto', 'imagen', 'algo'], ...]. Lo que falta no se manda nunca al navegador
    public static function relato(Personaje $personaje): array
    {
        $expedicion = $personaje->expedicion;
        if (! $expedicion || $expedicion['cobrada'] || ! ($personaje->exploracion_duracion > 0)) {
            return [];
        }

        return collect($expedicion['sucesos'])->where('en', '<=', now()->timestamp)->map(fn ($s) => [
            'minuto' => intdiv($s['en'] - $expedicion['inicio'], 60), 'algo' => $s['que'] !== 'nada', 'texto' => match ($s['que']) {
                'hierbas' => 'Encontraste unas hierbas.', 'mineral' => 'Encontraste una veta de mineral.', 'cofre' => '¡Encontraste un cofre!',
                'descubrimiento' => ($d = self::dato($s['clave'])) ? match (true) {
                    $d['grupo'] === 'extraordinario' => "¡Algo extraordinario! {$d['nombre']}.",
                    $d['grupo'] === 'criatura' => "Viste una criatura: {$d['nombre']}.",
                    default => "Encontraste algo: {$d['nombre']}.",
                } : 'Encontraste algo.',
                default => self::ANECDOTAS[$s['anecdota']] ?? self::ANECDOTAS[0],
            },
        ] + ['imagen' => self::imagen($s)])->values()->all();
    }

    private static function imagen(array $suceso): string
    {
        return match ($suceso['que']) {
            'hierbas'        => 'images/hallazgos/hierbas.webp',
            'mineral'        => 'images/iconos/' . Gemas::TIPOS[$suceso['gema']]['imagen'] . '.png',
            'cofre'          => 'images/iconos/drops.png',
            'descubrimiento' => "images/hallazgos/{$suceso['clave']}.webp",
            default          => 'images/hallazgos/nada.webp',
        };
    }

    // Cobra los hallazgos de la expedición que terminó. Con la fila trabada y la marca 'cobrada': por más avisos que lleguen, una sola vez.
    // Un suceso que todavía no pasó no se cobra. Devuelve si cobró
    public static function cobrar(int $personajeId): bool
    {
        return DB::transaction(function () use ($personajeId) {
            $personaje = Personaje::lockForUpdate()->find($personajeId);
            $expedicion = $personaje?->expedicion;
            if (! $expedicion || $expedicion['cobrada']) {
                return false;
            }
            $explorador = self::explorador($personaje, true);
            $suma = ['expediciones' => 1, 'cofres' => 0, 'materiales' => 0];
            $hallazgos = [];
            foreach ($expedicion['sucesos'] as $suceso) {
                if ($suceso['en'] > now()->timestamp || $suceso['que'] === 'nada') {
                    continue;
                }
                $hallazgos[] = self::aplicar($personaje, $suceso, (int) $expedicion['nivel'], $suma);
            }
            DB::table('exploradores')->where('id', $explorador->id)->update(collect($suma)->map(fn ($n, $columna) => DB::raw("{$columna} + {$n}"))->all() + ['updated_at' => now()]);
            $personaje->expedicion = ['cobrada' => true, 'inicio' => $expedicion['inicio'], 'hallazgos' => $hallazgos];
            $personaje->save();
            self::darLogros($personaje);

            return true;
        }, 3);
    }

    // Da un hallazgo: el oro y lo demás quedan en $personaje (lo guarda el que llama) y los objetos se crean. Devuelve lo que se muestra
    public static function aplicar(Personaje $personaje, array $suceso, int $nivel, array &$suma): array
    {
        $base = Explorar::ORO_ZONA_INICIAL + Explorar::ORO_POR_NIVEL_ZONA * $nivel;
        $da = [];
        $oro = 0; // en % de $base
        $dato = $objeto = null;
        $nuevo = false;
        switch ($suceso['que']) {
            case 'hierbas':
                $personaje->hierbas += $suceso['cantidad'];
                $suma['materiales'] += $suceso['cantidad'];
                $da[] = "+{$suceso['cantidad']} hierbas";
                break;
            case 'mineral':
                $personaje->{Gemas::TIPOS[$suceso['gema']]['columna']} += $suceso['cantidad'];
                $suma['materiales'] += $suceso['cantidad'];
                $da[] = self::textoGemas($suceso['cantidad'], $suceso['gema']);
                break;
            case 'cofre':
                $suma['cofres']++;
                $oro = $suceso['oro'];
                $objeto = match ($suceso['trae']) {
                    'pocion' => self::pocion(PocionPoder::alAzar()),
                    'botin'  => Botin::objeto($nivel, personaje: $personaje),
                    'cofre'  => RecompensasTorre::cofre(max(10, intdiv($nivel, 10) * 10)),
                    default  => null,
                };
                break;
            default:
                $dato = self::dato($suceso['clave']);
                $nuevo = self::anotar($personaje, $suceso['clave']);
                if ($dato['grupo'] === 'criatura') {
                    $oro = self::ORO_CRIATURA[$nuevo ? 'nueva' : 'repetida'];
                } elseif ($dato['grupo'] === 'coleccion') {
                    if ($dato['n'] === 4) {
                        $personaje->piedras_protectoras++;
                        $suma['materiales']++;
                        $da[] = '+1 piedra protectora';
                    } elseif ($dato['n'] === 5) {
                        $cantidad = 2 * Gemas::cantidadExpedicion(self::MINUTOS_POR_TRAMO, $nivel);
                        $personaje->{Gemas::TIPOS['accesorio']['columna']} += $cantidad;
                        $da[] = self::textoGemas($cantidad, 'accesorio');
                    } else {
                        $oro = self::ORO_TESORO;
                    }
                } elseif ($dato['n'] === 1) {
                    $personaje->piedras_protectoras += 3;
                    $da[] = '+3 piedras protectoras';
                } elseif ($dato['n'] === 2) {
                    $cantidad = Gemas::cantidadJefe($nivel);
                    foreach (Gemas::TIPOS as $gema) {
                        $personaje->{$gema['columna']} += $cantidad;
                    }
                    $da[] = "+{$cantidad} gemas de cada tipo";
                } elseif ($dato['n'] === 3) {
                    $objeto = Mascota::alAzar('expedicion', $nivel, 'epico');
                } elseif ($dato['n'] === 4) {
                    $objeto = Equipamiento::objeto($personaje, $nivel, 'legendario');
                } else {
                    $personaje->diamante += self::ESMERALDAS;
                    $da[] = '+' . self::ESMERALDAS . ' esmeraldas';
                }
        }

        if ($objeto) {
            if ($personaje->tieneLugar()) {
                self::guardar($personaje, $objeto);
                $da[] = $objeto['nombre'] . (isset($objeto['rareza']) ? ' (' . Botin::RAREZAS[$objeto['rareza']]['nombre'] . ')' : '');
            } else {
                $oro += self::ORO_INVENTARIO_LLENO;
                $da[] = "{$objeto['nombre']} no entró en el inventario: lo vendiste";
            }
        }
        if ($oro) {
            $oro = (int) round($base * $oro / 100);
            $personaje->oro += $oro;
            array_unshift($da, '+' . number_format($oro, 0, ',', '.') . ' de oro');
        }
        if (($dato['grupo'] ?? null) === 'extraordinario') {
            NotificacionJuego::avisar($personaje->id, '✨', "¡Hallazgo extraordinario! {$dato['nombre']}: " . implode(', ', $da) . '.');
        }

        return ['nombre' => $dato['nombre'] ?? ['hierbas' => 'Hierbas', 'mineral' => 'Veta de mineral', 'cofre' => 'Cofre escondido'][$suceso['que']],
            'tipo' => $dato['tipo'] ?? null, 'rareza' => $dato['rareza'] ?? 'comun', 'imagen' => self::imagen($suceso), 'nuevo' => $nuevo, 'da' => implode(' · ', $da)];
    }

    // +1 Gema de Equipo, +2 Gemas de Equipo
    private static function textoGemas(int $cantidad, string $tipo): string
    {
        $nombre = Gemas::TIPOS[$tipo]['nombre'];

        return "+{$cantidad} " . ($cantidad === 1 ? $nombre : str_replace('Gema ', 'Gemas ', $nombre));
    }

    // Suma una vez ese descubrimiento. Devuelve si es la primera
    public static function anotar(Personaje $personaje, string $clave): bool
    {
        $fila = DB::table('descubrimientos')->where('personaje_id', $personaje->id)->where('clave', $clave);
        if ($fila->increment('veces', 1, ['updated_at' => now()])) {
            return false;
        }
        DB::table('descubrimientos')->insert(['personaje_id' => $personaje->id, 'clave' => $clave, 'created_at' => now(), 'updated_at' => now()]);

        return true;
    }

    public static function pocion(array $datos): array
    {
        return ['nombre' => $datos['nombre'], 'tipo' => 'pocion', 'pocion' => true, 'nivel' => 1, 'imagen' => $datos['imagen'], 'descripcion' => $datos['descripcion'],
            'stats' => ['usos_restantes' => 1, 'usos_totales' => 1, 'multiplicador' => $datos['multiplicador'], 'afecta' => $datos['afecta']]];
    }

    public static function guardar(Personaje $personaje, array $objeto): void
    {
        Objeto::create(array_intersect_key($objeto, array_flip((new Objeto)->getFillable())) + ['personaje_id' => $personaje->id]);
    }

    // ===== Colecciones, misiones y pociones =====

    // Su fila de exploradores (la crea si no está), con lo cobrado como array
    public static function explorador(Personaje $personaje, bool $bloquear = false): object
    {
        $fila = fn () => DB::table('exploradores')->where('personaje_id', $personaje->id)->when($bloquear, fn ($q) => $q->lockForUpdate())->first();
        if (! $explorador = $fila()) {
            DB::table('exploradores')->insertOrIgnore(['personaje_id' => $personaje->id, 'created_at' => now(), 'updated_at' => now()]);
            $explorador = $fila();
        }
        $explorador->cobrado = json_decode($explorador->cobrado ?? '', true) ?: [];

        return $explorador;
    }

    // Cuántos descubrió de cada cosa: criaturas, reliquias, tesoros, extraordinarios y zonas completas (sus claves)
    public static function cuenta(array $descubiertos): array
    {
        $claves = collect(array_keys($descubiertos))->filter(fn ($clave) => self::dato($clave));
        $de = fn (array $numeros) => $claves->filter(fn ($c) => ctype_digit($c[0]) && in_array((int) substr($c, -1), $numeros, true))->count();

        return [
            'criaturas' => $de([1, 2, 3]), 'reliquias' => $de([5]), 'tesoros' => $de([6]),
            'extraordinarios' => $claves->filter(fn ($c) => $c[0] === 'x')->count(), 'peces' => $claves->filter(fn ($c) => $c[0] === 'p')->count(),
            'zonas' => $claves->filter(fn ($c) => ctype_digit($c[0]))->countBy(fn ($c) => substr($c, 0, -2))->filter(fn ($n) => $n === count(self::TIPOS))->keys()->all(),
        ];
    }

    // Las misiones con su avance: [clave => ['nombre', 'imagen', 'avance', 'nivel' (las cobradas), 'meta' o null si terminó, 'premio', 'lista']]
    public static function misiones(object $explorador, array $cuenta): array
    {
        return collect(self::MISIONES)->map(function ($mision, $clave) use ($explorador, $cuenta) {
            $nivel = (int) ($explorador->cobrado['misiones'][$clave] ?? 0);
            $meta = $mision['metas'][$nivel] ?? null;
            $avance = (int) ($cuenta[$clave] ?? $explorador->$clave);

            return $mision + ['avance' => $avance, 'nivel' => $nivel, 'meta' => $meta, 'premio' => $meta ? self::PREMIOS[$nivel] : null, 'lista' => $meta && $avance >= $meta];
        })->all();
    }

    public static function premioZona(string $zona): array
    {
        $nivel = (int) $zona;

        return ['oro' => self::ORO_ZONA + self::ORO_ZONA_POR_NIVEL * $nivel, 'gemas' => 5 + intdiv($nivel, 10), 'piedras' => 1, 'poder' => self::PODER_POR_ZONA];
    }

    // Zonas completas y misiones listas para cobrar (el número rojo del botón)
    public static function pendientes(Personaje $personaje): int
    {
        $descubiertos = self::descubiertos($personaje);
        $explorador = DB::table('exploradores')->where('personaje_id', $personaje->id)->first();
        if (! $explorador) {
            return 0;
        }
        $explorador->cobrado = json_decode($explorador->cobrado ?? '', true) ?: [];
        $cuenta = self::cuenta($descubiertos);

        return count(array_diff($cuenta['zonas'], $explorador->cobrado['zonas'] ?? [])) + count(array_filter(self::misiones($explorador, $cuenta), fn ($m) => $m['lista']));
    }

    // Cobra el premio de una zona completa. Devuelve el texto, o null si no corresponde
    public static function cobrarZona(int $personajeId, string $zona): ?string
    {
        return self::cobrarPremio($personajeId, function ($personaje, $explorador, $cuenta) use ($zona) {
            if (! in_array($zona, $cuenta['zonas'], true) || in_array($zona, $explorador->cobrado['zonas'] ?? [], true)) {
                return null;
            }
            $explorador->cobrado['zonas'][] = $zona;
            $premio = self::premioZona($zona);
            $personaje->oro += $premio['oro'];
            $personaje->piedras_protectoras += $premio['piedras'];
            $personaje->poder_explorador += $premio['poder'];
            foreach (Gemas::TIPOS as $gema) {
                $personaje->{$gema['columna']} += $premio['gemas'];
            }

            return number_format($premio['oro'], 0, ',', '.') . " de oro, {$premio['gemas']} gemas de cada tipo, 1 piedra protectora y +{$premio['poder']} de Poder de Batalla para siempre";
        });
    }

    public static function cobrarMision(int $personajeId, string $clave): ?string
    {
        return self::cobrarPremio($personajeId, function ($personaje, $explorador, $cuenta) use ($clave) {
            $mision = self::misiones($explorador, $cuenta)[$clave] ?? null;
            if (! $mision || ! $mision['lista']) {
                return null;
            }
            $explorador->cobrado['misiones'][$clave] = $mision['nivel'] + 1;
            $personaje->oro += $mision['premio']['oro'];
            $personaje->hierbas += $mision['premio']['hierbas'];
            $personaje->piedras_protectoras += $mision['premio']['piedras'];
            $personaje->diamante += $mision['premio']['esmeraldas'];

            return self::textoPremio($mision['premio']);
        });
    }

    public static function textoPremio(array $premio): string
    {
        return collect([number_format($premio['oro'], 0, ',', '.') . ' de oro', "{$premio['hierbas']} hierbas",
            $premio['piedras'] ? $premio['piedras'] . ($premio['piedras'] === 1 ? ' piedra protectora' : ' piedras protectoras') : null,
            $premio['esmeraldas'] ? "{$premio['esmeraldas']} esmeraldas" : null])->filter()->join(', ', ' y ');
    }

    // Con las filas trabadas: dos toques seguidos no cobran dos veces
    private static function cobrarPremio(int $personajeId, callable $premio): ?string
    {
        return DB::transaction(function () use ($personajeId, $premio) {
            $personaje = Personaje::where('user_id', auth()->id())->lockForUpdate()->find($personajeId);
            if (! $personaje) {
                return null;
            }
            $explorador = self::explorador($personaje, true);
            if ($texto = $premio($personaje, $explorador, self::cuenta(self::descubiertos($personaje)))) {
                $personaje->save();
                DB::table('exploradores')->where('id', $explorador->id)->update(['cobrado' => json_encode($explorador->cobrado), 'updated_at' => now()]);
            }

            return $texto;
        }, 3);
    }

    // Los títulos y marcos que ya se ganó y no tenía: quedan en sus cosméticos
    public static function darLogros(Personaje $personaje): void
    {
        // Las skins sin dibujo todavía no se dan
        $faltan = array_diff_key(array_filter(Cosmeticos::CATALOGO, fn ($c) => isset($c['pide'])), array_flip($personaje->cosmeticosComprados()),
            array_diff_key(Cosmeticos::delTipo('heroe'), Cosmeticos::heroes()));
        if (! $faltan) {
            return;
        }
        $cuenta = self::cuenta(self::descubiertos($personaje));
        $cuenta['zonas'] = count($cuenta['zonas']);
        $cuenta['nivel'] = (int) $personaje->nivel;
        $cuenta['torre'] = $personaje->torre_vuelta ? PHP_INT_MAX : (int) $personaje->torre_piso; // en otra vuelta: ya llegó a la cima
        $cuenta['jefes'] = DB::table('jefe_intentos')->where('personaje_id', $personaje->id)->where('derrotado', true)->count();
        $rangos = array_column(Actividades::profesiones($personaje->id), 'rango'); // sección Actividades
        $cuenta['oficios'] = count(array_filter($rangos, fn ($rango) => $rango >= 2));
        $cuenta['maestrias'] = count(array_filter($rangos, fn ($rango) => $rango >= 4));
        foreach ($faltan as $clave => $cosmetico) {
            if ($cuenta[$cosmetico['pide'][0]] < $cosmetico['pide'][1]) {
                continue;
            }
            if (DB::table('personaje_cosmeticos')->insertOrIgnore(['personaje_id' => $personaje->id, 'clave' => $clave, 'created_at' => now(), 'updated_at' => now()])) {
                $que = $cosmetico['tipo'] === 'titulo' ? 'el título' : 'el marco';
                NotificacionJuego::avisar($personaje->id, '🏆', $cosmetico['tipo'] === 'heroe'
                    ? "¡Desbloqueaste la skin {$cosmetico['nombre']}! Ponétela en Extras → Cosméticos → Skins."
                    : "¡Ganaste {$que} {$cosmetico['nombre']}" . (in_array($cosmetico['pide'][0], Cosmeticos::PIDE_APARTE, true) ? '' : ' explorando') . '! Ponételo en Extras → Cosméticos.');
            }
        }
    }

    // Las recetas con todos los datos de su poción
    public static function recetas(): array
    {
        return collect(self::RECETAS)->map(fn ($receta, $clave) => isset($receta['nombre']) ? $receta : $receta + ['afecta' => PocionPoder::AFECTA] + PocionPoder::RAREZAS[$clave])->all();
    }

    // Prepara una poción con hierbas. Devuelve ['error' => ...] o ['nombre' => ...]
    public static function hacerPocion(int $personajeId, string $clave): array
    {
        $receta = self::recetas()[$clave] ?? null;

        return DB::transaction(function () use ($personajeId, $receta) {
            $personaje = $receta ? Personaje::where('user_id', auth()->id())->lockForUpdate()->find($personajeId) : null;
            if (! $personaje) {
                return ['error' => 'No se puede preparar.'];
            }
            if ($personaje->hierbas < $receta['hierbas']) {
                return ['error' => 'Te faltan hierbas: se juntan en las expediciones.'];
            }
            if (! $personaje->tieneLugar()) {
                return ['error' => Personaje::MENSAJE_INVENTARIO_LLENO];
            }
            $personaje->decrement('hierbas', $receta['hierbas']);
            self::guardar($personaje, self::pocion($receta));

            return ['nombre' => $receta['nombre']];
        }, 3);
    }
}
