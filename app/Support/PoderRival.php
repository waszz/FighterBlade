<?php

namespace App\Support;

// La forja de los rivales del juego (expedición, misiones, Torre, Mazmorra, caza y jefe): cada uno sale con sus 3 partes a un + al azar.
// Vale lo mismo que en la Herrería: cada + suma 1 de poder por parte, o sea 3 en total.
// El tope es su nivel (nivel 40 → hasta +40, máximo +100) y los + altos salen menos. El poder de antes de cada lugar es el del rival
// con el + promedio: los que salen con menos son más fáciles y los que salen con más, más difíciles; en promedio la dificultad no cambia
class PoderRival
{
    const PARTES = 3;

    // Los rivales de menos nivel pelean sin poderes. Cuenta el nivel con el que pelean: el de la vuelta en Torre y Misiones, y el del jugador en el jefe
    const PODERES_DESDE = 50;

    // Vencerlo da más oro y experiencia: este % por cada + (+10 → 5%, +100 → 50%)
    const PREMIO_POR_FORJA = 0.5;

    // Entre qué % de su nivel puede salir el + en cada lugar
    const RANGOS = [
        'explorar'           => [0, 100],
        'mision'             => [0, 100],
        'torre'              => [0, 100],
        'mazmorra-normal'    => [0, 60],
        'mazmorra-dificil'   => [30, 80],
        'mazmorra-pesadilla' => [60, 100],
        'caza-comun'         => [0, 60],
        'caza-rara'          => [30, 80],
        'caza-legendaria'    => [60, 100],
        'jefe'               => [70, 100],
    ];

    // $azar: de 0 a 1. Va al cuadrado para que los + altos sean más raros
    public static function forja(string $lugar, int $nivel, float $azar): int
    {
        [$desde, $hasta] = self::RANGOS[$lugar];

        return (int) round(self::tope($nivel) * ($desde + ($hasta - $desde) * $azar ** 2) / 100);
    }

    public static function alAzar(string $lugar, int $nivel): int
    {
        return self::forja($lugar, $nivel, random_int(0, 1000000) / 1000000);
    }

    // Siempre el mismo + para la misma clave: saliendo y volviendo a entrar no cambia el rival
    public static function fija(string $lugar, int $nivel, string $clave): int
    {
        return self::forja($lugar, $nivel, hexdec(substr(md5("{$lugar}-{$clave}"), 0, 8)) / 0xFFFFFFFF);
    }

    public static function promedio(string $lugar, int $nivel): float
    {
        [$desde, $hasta] = self::RANGOS[$lugar];

        return self::tope($nivel) * ($desde + ($hasta - $desde) / 3) / 100;
    }

    // Los stats del rival con esa forja. null (peleas que ya estaban empezadas cuando se agregó): quedan como estaban
    public static function aplicar(array $stats, string $lugar, int $nivel, ?int $forja): array
    {
        $total = PoderBatalla::total($stats);
        if ($forja === null || $total <= 0) {
            return $stats;
        }
        $factor = max(0.1, 1 + self::PARTES * ($forja - self::promedio($lugar, $nivel)) / $total);

        return array_map(fn ($valor) => is_numeric($valor) ? (int) round($valor * $factor) : $valor, $stats);
    }

    // Los poderes con los que pelea ese rival a ese nivel (los propios del set: los de la Herrería son de los jugadores)
    public static function poderes(?\App\Models\Post $rival, int $nivel): \Illuminate\Support\Collection
    {
        return $nivel >= self::PODERES_DESDE && $rival ? $rival->poderesRival : collect();
    }

    // Cuánto más dan el oro y la experiencia, en %
    public static function premio(?int $forja): float
    {
        return self::PREMIO_POR_FORJA * (int) $forja;
    }

    public static function textoPremio(?int $forja): string
    {
        return '+' . str_replace('.', ',', (string) self::premio($forja)) . '% de oro y experiencia';
    }

    private static function tope(int $nivel): int
    {
        return min(Herreria::FORJA_MAX, max(1, $nivel));
    }
}
