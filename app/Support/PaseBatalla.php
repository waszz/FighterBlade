<?php

namespace App\Support;

use App\Models\NotificacionJuego;
use App\Models\Objeto;
use App\Models\Pase;
use App\Models\Personaje;
use App\Models\Torneo;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

// Pase de batalla: cada mes empieza uno nuevo. Las victorias dan puntos, cada PUNTOS_POR_NIVEL se sube un nivel y cada nivel
// tiene un premio en la pista normal (gratis) y otro en la premium (se compra con esmeraldas, y completándola se recuperan). Cada 5 niveles el premio es grande.
// Cada temporada tiene un equipamiento y una mascota propios, siempre los mismos dentro del mes
class PaseBatalla
{
    const NIVELES = 100;
    const PUNTOS_POR_NIVEL = 50;
    const NIVEL_GRANDE = 5;
    const PRECIO = 500; // esmeraldas
    const PISTAS = ['premium', 'normal'];

    // La temporada cambia a la medianoche de acá (igual que el tablero de Caza)
    const ZONA_HORARIA = 'America/Montevideo';

    // Puntos por victoria según de dónde salió la pelea. La expedición depende de los minutos (ver puntos()) y los duelos no dan
    const PUNTOS = ['pvp' => 10, 'caza' => 30, 'mision' => 40, 'torre' => 40, 'mazmorra' => 20, 'jefe' => 150];
    const PUNTOS_JEFE_MAZMORRA = 80;
    const PUNTOS_POR_MINUTO = 2;
    const PUNTOS_EXPEDICION_MAX = 30;

    // Oro de un premio: esto × el nivel del jugador
    const ORO_NORMAL = 20;
    const ORO_PREMIUM = 50;

    // Gemas de los niveles comunes
    const GEMAS_NORMAL = 1;
    const GEMAS_PREMIUM = 3;

    // El equipamiento y la mascota salen de este nivel, o del nivel del jugador si es más alto: así no quedan viejos enseguida
    const NIVEL_EQUIPO = 50;

    // Premios de cada 5 niveles: [tipo, cantidad, cual] (gemas = esa cantidad de cada una; equipo: cual = pieza y rareza).
    // Las esmeraldas de la normal suman la mitad de PRECIO: con dos meses completos se compra la premium. Las de la premium suman PRECIO y sus 6 piezas completan el equipamiento de la temporada
    const GRANDES = [
        'premium' => [
            5   => [['pocion', 1, 'rara'], ['esmeraldas', 50]],
            10  => [['cofre', 1, 'Difícil']],
            15  => [['joya', 1, 'rara'], ['esmeraldas', 50]],
            20  => [['equipo', 1, 'botas-epico']],
            25  => [['pocion', 1, 'legendaria'], ['esmeraldas', 50]],
            30  => [['equipo', 1, 'guantes-epico']],
            35  => [['gemas', 8], ['esmeraldas', 50]],
            40  => [['equipo', 1, 'casco-epico']],
            45  => [['joya', 1, 'legendaria'], ['esmeraldas', 50]],
            50  => [['equipo', 1, 'reliquia-epico']],
            55  => [['cofre', 1, 'Difícil'], ['esmeraldas', 50]],
            60  => [['equipo', 1, 'armadura-epico']],
            65  => [['gemas', 10], ['esmeraldas', 50]],
            70  => [['set', 1]],
            75  => [['pocion', 1, 'legendaria'], ['esmeraldas', 50]],
            80  => [['equipo', 1, 'arma-epico']],
            85  => [['joya', 1, 'legendaria'], ['esmeraldas', 50]],
            90  => [['cofre', 1, 'Pesadilla']],
            95  => [['gemas', 12], ['esmeraldas', 50]],
            100 => [['mascota', 1, 'epico'], ['cofre', 1, 'Pesadilla']],
        ],
        'normal' => [
            5   => [['pocion', 1, 'comun']],
            10  => [['cofre', 1], ['esmeraldas', 25]],
            15  => [['gemas', 3]],
            20  => [['pocion', 1, 'rara'], ['esmeraldas', 25]],
            25  => [['joya', 1, 'normal']],
            30  => [['joya', 1, 'rara'], ['esmeraldas', 25]],
            35  => [['pocion', 1, 'comun']],
            40  => [['cofre', 1], ['esmeraldas', 25]],
            45  => [['gemas', 3]],
            50  => [['equipo', 1, 'arma-raro'], ['esmeraldas', 25]],
            55  => [['pocion', 1, 'comun']],
            60  => [['cofre', 1], ['esmeraldas', 25]],
            65  => [['gemas', 4]],
            70  => [['pocion', 1, 'rara'], ['esmeraldas', 25]],
            75  => [['joya', 1, 'rara']],
            80  => [['cofre', 1], ['esmeraldas', 25]],
            85  => [['gemas', 5]],
            90  => [['pocion', 1, 'legendaria'], ['esmeraldas', 25]],
            95  => [['cofre', 1, 'Difícil'], ['esmeraldas', 25]],
            100 => [['joya', 1, 'legendaria'], ['cofre', 1, 'Difícil']],
        ],
    ];

    // Las esmeraldas que da una pista completa
    public static function esmeraldas(string $pista): int
    {
        return collect(self::GRANDES[$pista])->flatten(1)->where(0, 'esmeraldas')->sum(1);
    }

    // ===== Temporada =====

    public static function temporada(): string
    {
        return CarbonImmutable::now(self::ZONA_HORARIA)->format('Y-m');
    }

    public static function temporadaAnterior(): string
    {
        return CarbonImmutable::now(self::ZONA_HORARIA)->startOfMonth()->subMonth()->format('Y-m');
    }

    public static function fin(): CarbonImmutable
    {
        return CarbonImmutable::now(self::ZONA_HORARIA)->startOfMonth()->addMonth();
    }

    public static function nombreTemporada(string $temporada): string
    {
        return ucfirst(CarbonImmutable::createFromFormat('!Y-m', $temporada)->locale('es')->isoFormat('MMMM'));
    }

    // Cuántos meses pasaron: con eso rotan el equipamiento y la mascota
    private static function numero(string $temporada): int
    {
        [$ano, $mes] = array_map('intval', explode('-', $temporada));

        return $ano * 12 + $mes;
    }

    // El equipamiento (clave de Equipamiento::TODOS) de esa temporada. Los que van aparte no entran: subir sus dibujos lo cambiaría a mitad de mes
    public static function equipamiento(string $temporada): string
    {
        $todos = array_keys(array_filter(Equipamiento::TODOS, fn ($equipamiento) => empty($equipamiento['aparte']) && ($equipamiento['desde'] ?? '') <= $temporada));

        return $todos[self::numero($temporada) % count($todos)];
    }

    // La mascota (clave de Mascota::TODAS) de esa temporada: una de las épicas de Extras (sin las que van aparte, como arriba)
    public static function mascota(string $temporada): string
    {
        $epicas = array_keys(array_filter(Mascota::EXTRAS, fn ($mascota, $clave) => $mascota['rareza'] === 'epico' && empty(Mascota::TODAS[$clave]['aparte']), ARRAY_FILTER_USE_BOTH));

        return $epicas[self::numero($temporada) % count($epicas)];
    }

    // El pase de esta temporada (sin guardarlo si todavía no sumó nada)
    public static function de(Personaje $personaje): Pase
    {
        return Pase::firstOrNew(['personaje_id' => $personaje->id, 'temporada' => self::temporada()]);
    }

    // El del mes pasado, solo si quedaron premios sin reclamar
    public static function anterior(Personaje $personaje): ?Pase
    {
        $pase = Pase::where('personaje_id', $personaje->id)->where('temporada', self::temporadaAnterior())->first();

        return $pase?->pendientes() ? $pase : null;
    }

    // Premios sin reclamar (el número rojo del menú)
    public static function cantidadPendientes(Personaje $personaje): int
    {
        return Pase::where('personaje_id', $personaje->id)->whereIn('temporada', [self::temporada(), self::temporadaAnterior()])
            ->get()->sum(fn (Pase $pase) => count($pase->pendientes()));
    }

    // ===== Puntos =====

    public static function puntos(string $origen, int $minutos = 0, bool $jefeMazmorra = false): int
    {
        return match (true) {
            $origen === 'explorar' => max(5, min(self::PUNTOS_EXPEDICION_MAX, $minutos * self::PUNTOS_POR_MINUTO)),
            $origen === 'mazmorra' && $jefeMazmorra => self::PUNTOS_JEFE_MAZMORRA,
            default => self::PUNTOS[$origen] ?? 0,
        };
    }

    // Suma los puntos de una victoria y avisa al llegar a un premio grande
    public static function sumar(Personaje $personaje, int $puntos): void
    {
        if ($puntos <= 0) {
            return;
        }
        $pase = Pase::firstOrCreate(['personaje_id' => $personaje->id, 'temporada' => self::temporada()]);
        $antes = $pase->nivel();
        $pase->increment('puntos', $puntos);
        $grande = intdiv($pase->nivel(), self::NIVEL_GRANDE);
        if ($grande > intdiv($antes, self::NIVEL_GRANDE)) {
            NotificacionJuego::avisar($personaje->id, '⭐', 'Llegaste al nivel ' . $grande * self::NIVEL_GRANDE . ' del Pase de batalla: tenés un premio grande para reclamar.');
        }
    }

    // ===== Premios =====

    // Lo que da un nivel en una pista esa temporada. Cada premio: tipo, cantidad y, según el tipo, cual (gema, rareza, dificultad,
    // pieza del equipamiento o mascota)
    public static function premios(string $pista, int $nivel, ?string $temporada = null): array
    {
        $temporada ??= self::temporada();
        $p = fn (string $tipo, int $cantidad = 1, ?string $cual = null) => compact('tipo', 'cantidad', 'cual');
        $premium = $pista === 'premium';
        $gemas = $premium ? self::GEMAS_PREMIUM : self::GEMAS_NORMAL;

        return match ($nivel % self::NIVEL_GRANDE) {
            1 => [$p('oro', $premium ? self::ORO_PREMIUM : self::ORO_NORMAL)],
            2 => [$p('gema', $gemas, 'equipo')],
            3 => [$p('gema', $gemas, 'entrenamiento')],
            4 => [$p('gema', $gemas, 'accesorio')],
            0 => array_merge(...array_map(fn ($premio) => match ($premio[0]) {
                'gemas'   => array_map(fn ($cual) => $p('gema', $premio[1], $cual), array_keys(Gemas::TIPOS)),
                'equipo'  => [$p('equipo', 1, self::equipamiento($temporada) . '-' . $premio[2])],
                'mascota' => [$p('mascota', 1, self::mascota($temporada) . '-' . $premio[2])],
                default   => [$p(...$premio)],
            }, self::GRANDES[$pista][$nivel])),
        };
    }

    // Cofres y joyas: del escalón de 10 del jugador (nivel 26 → 20), como mínimo de 10
    private static function escalon(Personaje $personaje): int
    {
        return max(10, intdiv((int) $personaje->nivel, 10) * 10);
    }

    private static function objeto(array $premio, Personaje $personaje): array
    {
        $nivel = max(self::NIVEL_EQUIPO, (int) $personaje->nivel);
        $partes = explode('-', (string) $premio['cual']);
        return match ($premio['tipo']) {
            'cofre'   => RecompensasTorre::cofre(self::escalon($personaje), $premio['cual']),
            'joya'    => RecompensasTorre::joya(self::escalon($personaje), $premio['cual']),
            'equipo'  => Equipamiento::pieza($partes[0], $partes[1], $nivel, $partes[2]),
            'mascota' => Mascota::objeto($partes[0], $nivel, $partes[1]),
        };
    }

    // Cómo se muestra: nombre completo, texto corto para la tarjeta e imagen
    public static function describir(array $premio, Personaje $personaje): array
    {
        $n = $premio['cantidad'];
        $numero = fn (int $x) => number_format($x, 0, ',', '.');
        [$nombre, $corto, $imagen] = match ($premio['tipo']) {
            'oro'        => [$numero($n * $personaje->nivel) . ' de oro', $numero($n * $personaje->nivel), 'images/oro.png?v=3'],
            'esmeraldas' => ["$n esmeraldas", (string) $n, 'images/diamante.png?v=3'],
            'gema'       => ["$n × " . Gemas::TIPOS[$premio['cual']]['nombre'], "×$n", 'images/iconos/' . Gemas::TIPOS[$premio['cual']]['imagen'] . '.png'],
            'pocion'     => [PocionPoder::RAREZAS[$premio['cual']]['nombre'], 'Poción ' . ['comun' => 'Común', 'rara' => 'Rara', 'legendaria' => 'Legendaria'][$premio['cual']], 'images/' . PocionPoder::RAREZAS[$premio['cual']]['imagen']],
            'cofre'      => [self::objeto($premio, $personaje)['nombre'], 'Cofre' . ($premio['cual'] ? " {$premio['cual']}" : ''), 'images/' . self::objeto($premio, $personaje)['imagen']],
            'joya'       => [self::objeto($premio, $personaje)['nombre'], 'Joya' . RecompensasTorre::RAREZAS_JOYA[$premio['cual']]['nombre'], 'images/' . self::objeto($premio, $personaje)['imagen']],
            'equipo', 'mascota' => self::describirBotin(self::objeto($premio, $personaje)),
            'set'        => ['Un set completo de tu nivel', 'Set completo', 'images/iconos/galeria.png'],
        };

        return compact('nombre', 'corto', 'imagen');
    }

    private static function describirBotin(array $objeto): array
    {
        $rareza = Botin::RAREZAS[$objeto['rareza']]['nombre'];
        $lugar = Botin::LUGARES[$objeto['tipo']]['nombre'];

        return ["{$objeto['nombre']} ({$lugar}, {$rareza}, nivel {$objeto['nivel']})", "{$lugar} ({$rareza})", 'images/' . $objeto['imagen']];
    }

    // Lo que se ve al tocarlo: los que van al inventario, el objeto como lo recibiría (sin guardar); los demás, para qué sirven
    public static function detalle(array $premio, Personaje $personaje): array
    {
        $objeto = match ($premio['tipo']) {
            'pocion' => self::pocion($premio['cual']),
            'cofre', 'joya', 'equipo', 'mascota' => self::objeto($premio, $personaje),
            default => null,
        };

        return self::describir($premio, $personaje) + [
            'objeto' => $objeto ? new Objeto($objeto) : null,
            'texto'  => match ($premio['tipo']) {
                'oro'        => 'Va directo a tu personaje. Son ' . $premio['cantidad'] . ' por tu nivel: si subís antes de reclamarlo, te da más.',
                'esmeraldas' => 'Van directo a tu personaje. Se usan en Extras, para el Pase Premium y mucho más.',
                'gema'       => 'Se usa en la Herrería para forjar y sumar Poder de Batalla.',
                'set'        => 'Un set de nivel ' . self::nivelSet($personaje) . ' al azar, con sus 3 partes: equipo, entrenamiento y accesorio.',
                default      => null,
            },
        ];
    }

    // Lugares del inventario que ocupa
    private static function lugares(array $premios): int
    {
        return array_sum(array_map(fn ($p) => match ($p['tipo']) {
            'set' => 3,
            'pocion', 'cofre', 'joya', 'equipo', 'mascota' => $p['cantidad'],
            default => 0,
        }, $premios));
    }

    private static function dar(Personaje $personaje, array $premio): void
    {
        $n = $premio['cantidad'];
        match ($premio['tipo']) {
            'oro'        => $personaje->increment('oro', $n * $personaje->nivel),
            'esmeraldas' => $personaje->increment('diamante', $n),
            'gema'       => Gemas::dar($personaje, [$premio['cual'] => $n]),
            'pocion'     => self::darPocion($personaje, $premio['cual']),
            'set'        => self::darSet($personaje),
            default      => Objeto::create(self::objeto($premio, $personaje) + ['personaje_id' => $personaje->id]),
        };
    }

    private static function darPocion(Personaje $personaje, string $rareza): void
    {
        Objeto::create(self::pocion($rareza) + ['personaje_id' => $personaje->id]);
    }

    private static function pocion(string $rareza): array
    {
        $datos = PocionPoder::RAREZAS[$rareza];

        return [
            'nombre' => $datos['nombre'], 'tipo' => 'pocion', 'nivel' => 1, 'stats' => PocionPoder::stats($rareza),
            'imagen' => $datos['imagen'], 'pocion' => true, 'descripcion' => $datos['descripcion'],
            'requisitos_equipo' => [], 'requisitos_entrenamiento' => [], 'requisitos_accesorio' => [],
        ];
    }

    // El nivel de sets más alto que puede usar
    private static function nivelSet(Personaje $personaje): int
    {
        return (int) (Torneo::setsNormales()->where('nivel', '<=', $personaje->nivel)->max('nivel') ?? Torneo::setsNormales()->min('nivel'));
    }

    // Un set normal al azar de ese nivel
    private static function darSet(Personaje $personaje): void
    {
        RecompensasTorre::darSetCompleto($personaje, Torneo::setsNormales()->where('nivel', self::nivelSet($personaje))->inRandomOrder()->firstOrFail());
    }

    // Cobra los premios pedidos ([[pista, nivel], ...]; null = todos los que estén listos). Los que no entran en el inventario
    // quedan para después. Devuelve ['cobrados' => [nombres], 'sin_lugar' => cantidad]
    public static function reclamar(Personaje $personaje, string $temporada, ?array $pedidos = null): array
    {
        return DB::transaction(function () use ($personaje, $temporada, $pedidos) {
            $resultado = ['cobrados' => [], 'sin_lugar' => 0];
            // Con la fila trabada: dos toques seguidos no cobran dos veces
            $pase = Pase::where('personaje_id', $personaje->id)->where('temporada', $temporada)->lockForUpdate()->first();
            if (! $pase) {
                return $resultado;
            }
            $personaje = Personaje::findOrFail($personaje->id);
            $reclamados = $pase->reclamados ?? [];
            foreach ($pedidos ?? $pase->pendientes() as [$pista, $nivel]) {
                if (! $pase->puedeReclamar($pista, $nivel)) {
                    continue;
                }
                $premios = self::premios($pista, $nivel, $temporada);
                $lugares = self::lugares($premios);
                if ($lugares > 0 && ! $personaje->tieneLugar($lugares)) {
                    $resultado['sin_lugar']++;
                    continue;
                }
                foreach ($premios as $premio) {
                    $resultado['cobrados'][] = self::describir($premio, $personaje)['nombre'];
                    self::dar($personaje, $premio);
                }
                $reclamados[$pista][] = $nivel;
                $pase->reclamados = $reclamados;
            }
            $pase->save();

            return $resultado;
        });
    }

    // Activa la pista premium de esta temporada. También abre los premios de los niveles ya alcanzados
    public static function comprar(Personaje $personaje): bool
    {
        return DB::transaction(function () use ($personaje) {
            Pase::firstOrCreate(['personaje_id' => $personaje->id, 'temporada' => self::temporada()]);
            $pase = Pase::where('personaje_id', $personaje->id)->where('temporada', self::temporada())->lockForUpdate()->first();
            if ($pase->premium || ! Personaje::whereKey($personaje->id)->where('diamante', '>=', self::PRECIO)->decrement('diamante', self::PRECIO)) {
                return false;
            }

            return $pase->update(['premium' => true]);
        });
    }
}
