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
// tiene un premio en la pista normal (gratis) y otro en la premium (se compra con esmeraldas). Cada 5 niveles el premio es grande
class PaseBatalla
{
    const NIVELES = 30;
    const PUNTOS_POR_NIVEL = 100;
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
    const ORO_NORMAL = 10;
    const ORO_PREMIUM = 25;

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

    // Lo que da un nivel en una pista. Cada premio: tipo, cantidad y, según el tipo, cual (gema, rareza o dificultad)
    public static function premios(string $pista, int $nivel): array
    {
        $p = fn (string $tipo, int $cantidad = 1, ?string $cual = null) => compact('tipo', 'cantidad', 'cual');
        $gemas = fn (int $cantidad) => array_map(fn ($cual) => $p('gema', $cantidad, $cual), array_keys(Gemas::TIPOS));
        $premium = $pista === 'premium';

        if ($nivel % self::NIVEL_GRANDE !== 0) {
            return [match ($nivel % self::NIVEL_GRANDE) {
                1 => $p('oro', $premium ? self::ORO_PREMIUM : self::ORO_NORMAL),
                2 => $p('gema', $premium ? 4 : 2, 'equipo'),
                3 => $p('gema', $premium ? 4 : 2, 'entrenamiento'),
                4 => $p('gema', $premium ? 4 : 2, 'accesorio'),
            }];
        }

        return $premium
            ? match ($nivel) {
                5  => [$p('pocion', 1, 'rara'), $p('esmeraldas', 50)],
                10 => [$p('cofre', 1, 'Difícil')],
                15 => [$p('joya', 1, 'rara'), $p('esmeraldas', 50)],
                20 => [$p('pocion', 1, 'legendaria'), ...$gemas(8)],
                25 => [$p('joya', 1, 'legendaria'), $p('esmeraldas', 100)],
                30 => [$p('set'), $p('cofre', 1, 'Pesadilla')],
            }
            : match ($nivel) {
                5  => [$p('pocion', 1, 'comun')],
                10 => [$p('cofre')],
                15 => $gemas(3),
                20 => [$p('pocion', 1, 'rara')],
                25 => [$p('joya', 1, 'normal')],
                30 => [$p('joya', 1, 'rara'), $p('esmeraldas', 25)],
            };
    }

    // Cofres y joyas: del escalón de 10 del jugador (nivel 26 → 20), como mínimo de 10
    private static function escalon(Personaje $personaje): int
    {
        return max(10, intdiv((int) $personaje->nivel, 10) * 10);
    }

    private static function objeto(array $premio, Personaje $personaje): array
    {
        return $premio['tipo'] === 'cofre'
            ? RecompensasTorre::cofre(self::escalon($personaje), $premio['cual'])
            : RecompensasTorre::joya(self::escalon($personaje), $premio['cual']);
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
            'set'        => ['Un set completo de tu nivel', 'Set completo', 'images/iconos/galeria.png'],
        };

        return compact('nombre', 'corto', 'imagen');
    }

    // Lugares del inventario que ocupa
    private static function lugares(array $premios): int
    {
        return array_sum(array_map(fn ($p) => match ($p['tipo']) {
            'set' => 3,
            'pocion', 'cofre', 'joya' => $p['cantidad'],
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
        $datos = PocionPoder::RAREZAS[$rareza];
        Objeto::create([
            'personaje_id' => $personaje->id, 'nombre' => $datos['nombre'], 'tipo' => 'pocion', 'nivel' => 1, 'stats' => PocionPoder::stats($rareza),
            'imagen' => $datos['imagen'], 'pocion' => true, 'descripcion' => $datos['descripcion'],
            'requisitos_equipo' => [], 'requisitos_entrenamiento' => [], 'requisitos_accesorio' => [],
        ]);
    }

    // Un set normal al azar del nivel más alto que puede usar
    private static function darSet(Personaje $personaje): void
    {
        $nivel = Torneo::setsNormales()->where('nivel', '<=', $personaje->nivel)->max('nivel') ?? Torneo::setsNormales()->min('nivel');
        RecompensasTorre::darSetCompleto($personaje, Torneo::setsNormales()->where('nivel', $nivel)->inRandomOrder()->firstOrFail());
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
                $premios = self::premios($pista, $nivel);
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
