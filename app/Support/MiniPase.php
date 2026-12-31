<?php

namespace App\Support;

use App\Models\Mision;
use App\Models\NotificacionJuego;
use App\Models\Personaje;
use App\Models\TorrePiso;
use Illuminate\Support\Facades\DB;

// Mini pase de las Misiones y de la Torre: cada CADA misiones ganadas (o pisos superados) hay un premio para reclamar: oro seguro y
// chance de gemas de la Herrería. Cada GRANDE, gemas seguras de los 3 tipos. En cada vuelta nueva se vuelven a ganar.
// En el personaje se guarda hasta qué premio cobró (columnas premio_misiones y premio_torre)
class MiniPase
{
    const CADA = 5;
    const GRANDE = 25;

    // Oro: esto × el nivel del premio (el de las 5 misiones da 200; el del piso 100, 4.000)
    const ORO_POR_NIVEL = 40;

    // % de que un premio común traiga gemas, de un tipo al azar
    const CHANCE_GEMAS = 50;

    // cobrado y vuelta: columnas de personajes. unidad: en singular y en plural
    const SECCIONES = [
        'misiones' => ['cobrado' => 'premio_misiones', 'vuelta' => 'misiones_vuelta', 'unidad' => ['misión', 'misiones']],
        'torre'    => ['cobrado' => 'premio_torre',    'vuelta' => 'torre_vuelta',    'unidad' => ['piso', 'pisos']],
    ];

    // Misiones ganadas o pisos superados en esta vuelta
    public static function avance(Personaje $personaje, string $seccion): int
    {
        return $seccion === 'torre'
            ? (int) $personaje->torre_piso
            : DB::table('mision_personaje')->where('personaje_id', $personaje->id)->count();
    }

    // En qué números hay premio: 5, 10, 15... y siempre el último
    public static function hitos(string $seccion): array
    {
        $total = $seccion === 'torre' ? (int) TorrePiso::max('piso') : Mision::count();
        if ($total < self::CADA) {
            return $total ? [$total] : [];
        }
        $hitos = range(self::CADA, $total, self::CADA);

        return end($hitos) === $total ? $hitos : [...$hitos, $total];
    }

    public static function pendientes(Personaje $personaje, string $seccion): array
    {
        $avance = self::avance($personaje, $seccion);
        $cobrado = (int) $personaje->{self::SECCIONES[$seccion]['cobrado']};
        if ($avance < self::CADA || $avance <= $cobrado) {
            return [];
        }

        return array_values(array_filter(self::hitos($seccion), fn ($hito) => $hito > $cobrado && $hito <= $avance));
    }

    // Lo que puede dar un premio. gemas: cuántas de cada tipo que salga
    public static function premio(int $hito, int $vuelta = 0): array
    {
        $grande = $hito % self::GRANDE === 0;

        return [
            'oro'    => (100 * $vuelta + $hito) * self::ORO_POR_NIVEL,
            'gemas'  => 2 + intdiv(min(100, 100 * $vuelta + $hito), 10),
            'chance' => $grande ? 100 : self::CHANCE_GEMAS,
            'grande' => $grande,
        ];
    }

    // Cobra todos los premios listos. Devuelve ['premios' => cantidad, 'oro' => oro, 'gemas' => [tipo => cantidad]]
    public static function cobrar(Personaje $personaje, string $seccion): array
    {
        return DB::transaction(function () use ($personaje, $seccion) {
            $datos = self::SECCIONES[$seccion];
            // Con la fila trabada: dos toques seguidos no cobran dos veces
            $personaje = Personaje::whereKey($personaje->id)->lockForUpdate()->firstOrFail();
            $pendientes = self::pendientes($personaje, $seccion);
            $oro = 0;
            $gemas = [];
            foreach ($pendientes as $hito) {
                $premio = self::premio($hito, (int) $personaje->{$datos['vuelta']});
                $oro += $premio['oro'];
                $tipos = match (true) {
                    $premio['grande']                      => array_keys(Gemas::TIPOS),
                    random_int(1, 100) <= $premio['chance'] => [array_rand(Gemas::TIPOS)],
                    default                                => [],
                };
                foreach ($tipos as $tipo) {
                    $gemas[$tipo] = ($gemas[$tipo] ?? 0) + $premio['gemas'];
                }
            }
            if ($pendientes) {
                $personaje->increment('oro', $oro, [$datos['cobrado'] => end($pendientes)]);
                Gemas::dar($personaje, $gemas);
            }

            return ['premios' => count($pendientes), 'oro' => $oro, 'gemas' => $gemas];
        });
    }

    // "300 de oro, 4 Gema de Equipo"
    public static function texto(array $cobrado): string
    {
        $partes = [number_format($cobrado['oro'], 0, ',', '.') . ' de oro'];
        foreach ($cobrado['gemas'] as $tipo => $cantidad) {
            $nombre = Gemas::TIPOS[$tipo]['nombre'];
            $partes[] = $cantidad . ' ' . ($cantidad === 1 ? $nombre : preg_replace('/^Gema/', 'Gemas', $nombre));
        }

        return implode(', ', $partes) . ($cobrado['gemas'] ? '' : '. Esta vez no salieron gemas');
    }

    // Después de una victoria: si llegó justo a un premio, queda en la campanita
    public static function avisar(Personaje $personaje, string $seccion, int $avance): void
    {
        if (in_array($avance, self::hitos($seccion), true)) {
            NotificacionJuego::avisar($personaje->id, '🎁', $seccion === 'torre'
                ? "Llegaste al piso {$avance} de la Torre: tenés un premio para reclamar ahí."
                : "Completaste {$avance} misiones: tenés un premio para reclamar en Misiones.");
        }
    }
}
