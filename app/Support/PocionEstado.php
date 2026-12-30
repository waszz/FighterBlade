<?php

namespace App\Support;

use App\Models\Objeto;
use App\Models\Personaje;

// Pociones de estado: se hacen en la Cocina y van en el lugar de la poción de siempre. Al atacar, el rival (del juego o un jugador) pelea
// toda la pelea con menos Poder de Batalla. Si le ganás a otro jugador, además puede quedar con ese estado, como con los poderes
// (qué impide cada uno: Personaje::ESTADOS_QUE_BLOQUEAN). Gastan un uso al ganar, igual que la de Poder. No valen en el Torneo ni en los duelos
class PocionEstado
{
    const AFECTA = 'estado_'; // stats['afecta'] = estado_ y la clave
    const CHANCE_QUEDAR = 30; // % de que a un jugador le quede el estado
    const MINUTOS = 30;

    // baja: % de Poder de Batalla que pierde en la pelea. Medido con peleas parejas: la chance de ganar sube de 50% a entre 57% y 64%
    const TIPOS = [
        'veneno'    => ['estado' => 'Envenenado', 'icono' => '☠️', 'baja' => 10],
        'fuego'     => ['estado' => 'Quemado', 'icono' => '🔥', 'baja' => 12],
        'hielo'     => ['estado' => 'Congelado', 'icono' => '❄️', 'baja' => 12],
        'sangrado'  => ['estado' => 'Desangrado', 'icono' => '🩸', 'baja' => 14], // de garras de bestia
        'mareo'     => ['estado' => 'Aturdido', 'icono' => '💫', 'baja' => 15],
        'paralisis' => ['estado' => 'Paralizado', 'icono' => '⚡', 'baja' => 15],
    ];
    const BAJA_AL_QUEDAR = 5; // % de Poder de Batalla que pierde el jugador al que le queda el estado

    public static function descripcion(string $clave): string
    {
        return 'Tu rival pelea con ' . self::TIPOS[$clave]['baja'] . '% menos de Poder de Batalla';
    }

    // La clave de la que tiene equipada, o null
    public static function equipada(Personaje $personaje): ?string
    {
        $objeto = $personaje->objeto_consumible_id ? Objeto::find($personaje->objeto_consumible_id) : null;
        $afecta = (string) ($objeto?->stats['afecta'] ?? '');
        $clave = str_starts_with($afecta, self::AFECTA) ? substr($afecta, strlen(self::AFECTA)) : '';

        return isset(self::TIPOS[$clave]) ? $clave : null;
    }

    // En los que se reparte el Poder de Batalla para pelear: bajarlos todos es bajar el Poder (también los estados que dejan los poderes, en Explorar)
    public static function atributos(): array
    {
        return array_keys(PoderBatalla::REPARTO['fisico']);
    }

    public static function bajar(array $stats, string $clave): array
    {
        foreach (self::atributos() as $stat) {
            if (is_numeric($stats[$stat] ?? null)) {
                $stats[$stat] = (int) round($stats[$stat] * (100 - self::TIPOS[$clave]['baja']) / 100);
            }
        }

        return $stats;
    }

    // Al ganarle a un jugador: puede quedarle el estado. Si ya lo tiene no se le alarga. Devuelve si le quedó
    public static function contagiar(Personaje $rival, string $clave): bool
    {
        $tipo = self::TIPOS[$clave];
        $anterior = $rival->estadosTemporales()->where('estado', $tipo['estado'])->first();
        if ($anterior?->estaActivo() || random_int(1, 100) > self::CHANCE_QUEDAR) {
            return false;
        }
        $rival->estadosTemporales()->updateOrCreate(['estado' => $tipo['estado']],
            ['expira_en' => now()->addMinutes(self::MINUTOS), 'porcentaje' => self::BAJA_AL_QUEDAR, 'stats_afectados' => self::atributos()]);

        return true;
    }
}
