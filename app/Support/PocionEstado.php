<?php

namespace App\Support;

use App\Models\Objeto;
use App\Models\Personaje;

// Pociones de estado: se hacen en la Cocina y van en el lugar de la poción de siempre. Al atacar, el rival (del juego o un jugador) pelea
// toda la pelea con dos atributos más bajos. Si le ganás a otro jugador, además puede quedar con ese estado, como con los poderes
// (qué impide cada uno: Personaje::ESTADOS_QUE_BLOQUEAN). Gastan un uso al ganar, igual que la de Poder. No valen en el Torneo ni en los duelos
class PocionEstado
{
    const AFECTA = 'estado_'; // stats['afecta'] = estado_ y la clave
    const CHANCE_QUEDAR = 30; // % de que a un jugador le quede el estado
    const MINUTOS = 30;

    // baja: % que pierden esos atributos en la pelea. Medido con peleas parejas: todas suben la chance de ganar de 50% a cerca de 60%
    const TIPOS = [
        'veneno'   => ['estado' => 'Envenenado', 'icono' => '☠️', 'stats' => ['fuerza', 'defensa'], 'baja' => 45, 'texto' => 'Fuerza y Defensa'],
        'fuego'    => ['estado' => 'Quemado', 'icono' => '🔥', 'stats' => ['resistencia', 'defensa'], 'baja' => 40, 'texto' => 'Resistencia y Defensa'],
        'hielo'    => ['estado' => 'Congelado', 'icono' => '❄️', 'stats' => ['energia', 'velocidad'], 'baja' => 50, 'texto' => 'Energía y Velocidad'],
        'mareo'    => ['estado' => 'Aturdido', 'icono' => '💫', 'stats' => ['fuerza', 'velocidad'], 'baja' => 45, 'texto' => 'Fuerza y Velocidad'],
        'paralisis' => ['estado' => 'Paralizado', 'icono' => '⚡', 'stats' => ['velocidad', 'ataque'], 'baja' => 30, 'texto' => 'Velocidad y Ataque'],
    ];

    public static function descripcion(string $clave): string
    {
        return 'Tu rival pelea con ' . self::TIPOS[$clave]['baja'] . '% menos de ' . self::TIPOS[$clave]['texto'];
    }

    // La clave de la que tiene equipada, o null
    public static function equipada(Personaje $personaje): ?string
    {
        $objeto = $personaje->objeto_consumible_id ? Objeto::find($personaje->objeto_consumible_id) : null;
        $afecta = (string) ($objeto?->stats['afecta'] ?? '');
        $clave = str_starts_with($afecta, self::AFECTA) ? substr($afecta, strlen(self::AFECTA)) : '';

        return isset(self::TIPOS[$clave]) ? $clave : null;
    }

    public static function bajar(array $stats, string $clave): array
    {
        foreach (self::TIPOS[$clave]['stats'] as $stat) {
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
            ['expira_en' => now()->addMinutes(self::MINUTOS), 'porcentaje' => 15, 'stats_afectados' => $tipo['stats']]);

        return true;
    }
}
