<?php

namespace App\Support;

// Poder de Batalla del jugador: un solo número en vez de repartir puntos en 6 atributos.
//  - Sube solo con el nivel: 30 en el nivel 1 y 5 más por cada nivel (los mismos puntos que daban los atributos)
//  - Las partes y la joya suman lo suyo, y el set completo un % más (BONUS_SET)
//  - Se puede entrenar con oro: de a 1, cada vez más caro, hasta 1 punto por nivel (Personaje::poder_entrenado)
// La pelea sigue usando los 6 atributos por dentro: salen de repartir el poder según el tipo de daño del set
// con el que pelea (ver Personaje::statsDelPoder)
class PoderBatalla
{
    const BASE = 30;
    const POR_NIVEL = 5;
    const COSTO_ENTRENAR = 250; // el punto 1 cuesta 250, el 2 cuesta 500, el 3 cuesta 750...

    // Qué parte del poder va a cada atributo (%). Cada tipo suma 100
    const REPARTO = [
        'fisico'    => ['ataque' => 30, 'fuerza' => 25, 'energia' => 0, 'defensa' => 15, 'resistencia' => 15, 'velocidad' => 15],
        'elemental' => ['ataque' => 30, 'fuerza' => 0, 'energia' => 25, 'defensa' => 15, 'resistencia' => 15, 'velocidad' => 15],
        'hibrido'   => ['ataque' => 25, 'fuerza' => 15, 'energia' => 15, 'defensa' => 15, 'resistencia' => 15, 'velocidad' => 15],
    ];

    // Llevar las 3 partes del mismo set suma este % de lo que dan esas partes: [+ de la parte menos forjada => %]
    const BONUS_SET = [100 => 25, 75 => 20, 50 => 15, 25 => 10, 0 => 5];

    public static function porcentajeSet(int $forjaMenor): int
    {
        foreach (self::BONUS_SET as $desde => $porcentaje) {
            if ($forjaMenor >= $desde) {
                return $porcentaje;
            }
        }
        return 0;
    }

    // Lo que suma de más un set completo. $partes: sus 3 partes
    public static function bonusSet($partes): int
    {
        $partes = collect($partes);

        return (int) round($partes->sum(fn ($o) => self::total($o->stats)) * self::porcentajeSet((int) $partes->min('forja')) / 100);
    }

    public static function porNivel(int $nivel): int
    {
        return self::BASE + self::POR_NIVEL * (max(1, $nivel) - 1);
    }

    // Reparte el poder en los 6 atributos. La suma da siempre el poder exacto (lo que sobra al redondear va al ataque)
    public static function repartir(int $poder, ?string $tipo): array
    {
        $stats = [];
        foreach (self::REPARTO[$tipo] ?? self::REPARTO['fisico'] as $stat => $porcentaje) {
            $stats[$stat] = intdiv($poder * $porcentaje, 100);
        }
        $stats['ataque'] += $poder - array_sum($stats);

        return $stats;
    }

    // El poder total de unos stats: los de un jugador ya equipado, los de un rival o lo que suma un objeto (['poder' => X])
    public static function total(array $stats): int
    {
        $claves = array_flip(['poder', ...array_keys(self::REPARTO['fisico'])]);

        return (int) round(array_sum(array_filter(array_intersect_key($stats, $claves), 'is_numeric')));
    }

    public static function costoEntrenar(int $entrenado): int
    {
        return self::COSTO_ENTRENAR * (max(0, $entrenado) + 1);
    }

    public static function topeEntrenar(int $nivel): int
    {
        return max(1, $nivel);
    }
}
