<?php

namespace App\Support;

use App\Models\Objeto;

// Mascotas: un objeto más del botín, con su ranura (Botin::LUGARES). Suman poder y se forjan como los demás, y al tocarlas en el
// inventario se ven animadas en su tarjeta (x-mascota); también en la zona, al lado del personaje, salvo que se oculten con el ojo. Los osos caen en las expediciones, los
// dragones los tira el jefe de la semana y algunas se compran en Extras.
// Dibujos: public/images/mascotas/{clave}.webp (resources/mascotas) y su ícono, botin/mascota-{clave}.webp
class Mascota
{
    const TODAS = [
        'dragon'           => ['nombre' => 'Dragón Rojo', 'texto' => 'text-red-400', 'vuela' => true],
        'dragon-hielo'     => ['nombre' => 'Dragón de Hielo', 'texto' => 'text-sky-300', 'vuela' => true],
        'dragon-esmeralda' => ['nombre' => 'Dragón Esmeralda', 'texto' => 'text-emerald-400', 'vuela' => true],
        'dragon-sombrio'   => ['nombre' => 'Dragón Sombrío', 'texto' => 'text-purple-400', 'vuela' => true],
        'oso-fuego'        => ['nombre' => 'Oso de Fuego', 'texto' => 'text-orange-400', 'vuela' => false],
        'oso-pardo'        => ['nombre' => 'Oso Pardo', 'texto' => 'text-amber-300', 'vuela' => false],
        'oso-polar'        => ['nombre' => 'Oso Polar', 'texto' => 'text-slate-200', 'vuela' => false],
    ];

    // % de que salga una mascota en vez del botín: en la expedición, un oso [desde cuántos minutos => %]; en el jefe, un dragón
    const CHANCE_EXPEDICION = [15 => 3, 10 => 2, 0 => 1];
    const CHANCE_JEFE = 5;

    // Las que se venden en Extras, en esmeraldas
    const EXTRAS = [
        'oso-pardo' => ['precio' => 1000, 'rareza' => 'raro'],
        'dragon'    => ['precio' => 3000, 'rareza' => 'epico'],
    ];

    public static function chanceExpedicion(int $minutos, bool $zonaInicial): int
    {
        return $zonaInicial ? self::CHANCE_EXPEDICION[0] : collect(self::CHANCE_EXPEDICION)->first(fn ($chance, $desde) => $minutos >= $desde, 0);
    }

    // Una al azar de las que vuelan (dragones) o de las que no (osos)
    public static function alAzar(bool $vuela, int $nivel, string $rareza): array
    {
        return self::objeto(array_rand(array_filter(self::TODAS, fn ($mascota) => $mascota['vuela'] === $vuela)), $nivel, $rareza);
    }

    public static function objeto(string $clave, int $nivel, string $rareza): array
    {
        $nivel = Botin::nivelDeZona($nivel);

        return [
            'nombre' => self::TODAS[$clave]['nombre'],
            'tipo'   => 'mascota',
            'nivel'  => $nivel,
            'rareza' => $rareza,
            'stats'  => ['poder' => Botin::poder($nivel, $rareza)],
            'imagen' => "botin/mascota-{$clave}.webp",
        ];
    }

    // Cuál es ese objeto (la clave de TODAS), o null
    public static function de(?Objeto $objeto): ?string
    {
        $clave = substr(pathinfo((string) $objeto?->imagen, PATHINFO_FILENAME), strlen('mascota-'));

        return isset(self::TODAS[$clave]) ? $clave : null;
    }
}
