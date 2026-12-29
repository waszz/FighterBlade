<?php

namespace App\Support;

use App\Models\Objeto;

// Mascotas: un objeto más del botín, con su ranura (Botin::LUGARES). Suman poder y se forjan como los demás, y al tocarlas en el
// inventario se ven animadas en su tarjeta (x-mascota); también en la zona, al lado del personaje, salvo que se oculten con el ojo.
// Unas caen en las expediciones, otras las tira el jefe de la semana, y algunas se compran en Extras.
// Dibujos: public/images/mascotas/{clave}.webp (resources/mascotas) y su ícono, botin/mascota-{clave}.webp
class Mascota
{
    // sale: de dónde caen. clase: cómo se muestra (app.css): suave, un dibujo grande con más detalle; vuela, en el aire
    // talla: cuánto más grande que un gato (1, si no dice). Los robots y las criaturas mitológicas, un poco más altos que el personaje
    const TODAS = [
        'gato'       => ['nombre' => 'Gato Ninja', 'texto' => 'text-purple-400', 'sale' => 'expedicion', 'clase' => 'mascota-suave'],
        'tigrillo'   => ['nombre' => 'Tigrillo', 'texto' => 'text-orange-400', 'sale' => 'expedicion', 'clase' => 'mascota-suave'],
        'sapo'       => ['nombre' => 'Sapo Samurái', 'texto' => 'text-emerald-400', 'sale' => 'expedicion', 'clase' => 'mascota-suave'],
        'kitsune'    => ['nombre' => 'Kitsune', 'texto' => 'text-pink-300', 'sale' => 'expedicion', 'clase' => 'mascota-suave mascota-ancha', 'talla' => 2],
        'encadenado' => ['nombre' => 'Lobo Encadenado', 'texto' => 'text-gray-400', 'sale' => 'expedicion', 'clase' => 'mascota-suave mascota-ancha', 'talla' => 2.25],
        'coloso'     => ['nombre' => 'Coloso', 'texto' => 'text-lime-400', 'sale' => 'expedicion', 'clase' => 'mascota-suave mascota-ancha', 'talla' => 2],
        'cocodrilo'  => ['nombre' => 'Cocodrilo Guerrero', 'texto' => 'text-teal-300', 'sale' => 'expedicion', 'clase' => 'mascota-suave mascota-ancha', 'talla' => 1.8],
        'gorila'     => ['nombre' => 'Gorila de Cristal', 'texto' => 'text-rose-300', 'sale' => 'expedicion', 'clase' => 'mascota-suave mascota-ancha', 'talla' => 1.75],
        'dragoncito' => ['nombre' => 'Dragoncito', 'texto' => 'text-red-400', 'sale' => 'jefe', 'clase' => 'mascota-vuela', 'talla' => 1.67],
        'bulldog'    => ['nombre' => 'Bulldog de Hierro', 'texto' => 'text-sky-300', 'sale' => 'jefe', 'clase' => 'mascota-suave mascota-ancha', 'talla' => 1.25],
        'lobo'       => ['nombre' => 'Lobo de Bronce', 'texto' => 'text-gray-300', 'sale' => 'jefe', 'clase' => 'mascota-suave mascota-ancha', 'talla' => 1.4],
        'brasas'     => ['nombre' => 'Gato de Brasas', 'texto' => 'text-amber-300', 'sale' => 'jefe', 'clase' => 'mascota-suave'],
        'grifo'      => ['nombre' => 'Grifo Dorado', 'texto' => 'text-yellow-300', 'sale' => 'jefe', 'clase' => 'mascota-suave mascota-ancha', 'talla' => 2.05],
        'centella'   => ['nombre' => 'Centella', 'texto' => 'text-cyan-300', 'sale' => 'jefe', 'clase' => 'mascota-suave', 'talla' => 1.9],
        'halcon'     => ['nombre' => 'Halcón Rojo', 'texto' => 'text-rose-400', 'sale' => 'jefe', 'clase' => 'mascota-suave mascota-vuela', 'talla' => 2.05],
        'escorpion'  => ['nombre' => 'Escorpión de Escarcha', 'texto' => 'text-sky-400', 'sale' => 'jefe', 'clase' => 'mascota-suave mascota-ancha', 'talla' => 1.7],
        'mecanico'   => ['nombre' => 'Escorpión Mecánico', 'texto' => 'text-gray-300', 'sale' => 'jefe', 'clase' => 'mascota-suave mascota-ancha', 'talla' => 1.7],
        'titan'      => ['nombre' => 'Gorila de Hierro', 'texto' => 'text-orange-300', 'sale' => 'jefe', 'clase' => 'mascota-suave mascota-ancha', 'talla' => 1.75],
        'centauro'   => ['nombre' => 'Centauro de Cobre', 'texto' => 'text-orange-400', 'sale' => 'jefe', 'clase' => 'mascota-suave mascota-ancha', 'talla' => 1.75],
        'rex'        => ['nombre' => 'Tiranosaurio de Hielo', 'texto' => 'text-orange-400', 'sale' => 'jefe', 'clase' => 'mascota-suave mascota-ancha', 'talla' => 1.85],
        'aguila'     => ['nombre' => 'Águila Esmeralda', 'texto' => 'text-emerald-300', 'sale' => 'jefe', 'clase' => 'mascota-suave mascota-ancha', 'talla' => 1.75],
    ];

    // % de que salga una mascota en vez del botín: en la expedición [desde cuántos minutos => %] y en el jefe
    const CHANCE_EXPEDICION = [15 => 3, 10 => 2, 0 => 1];
    const CHANCE_JEFE = 5;

    // Las que se venden en Extras, en esmeraldas
    const EXTRAS = [
        'gato'       => ['precio' => 1000, 'rareza' => 'raro'],
        'tigrillo'   => ['precio' => 1000, 'rareza' => 'raro'],
        'sapo'       => ['precio' => 1000, 'rareza' => 'raro'],
        'kitsune'    => ['precio' => 1000, 'rareza' => 'raro'],
        'encadenado' => ['precio' => 1000, 'rareza' => 'raro'],
        'coloso'     => ['precio' => 1000, 'rareza' => 'raro'],
        'cocodrilo'  => ['precio' => 1000, 'rareza' => 'raro'],
        'gorila'     => ['precio' => 1000, 'rareza' => 'raro'],
        'dragoncito' => ['precio' => 3000, 'rareza' => 'epico'],
        'bulldog'    => ['precio' => 3000, 'rareza' => 'epico'],
        'lobo'       => ['precio' => 3000, 'rareza' => 'epico'],
        'brasas'     => ['precio' => 3000, 'rareza' => 'epico'],
        'grifo'      => ['precio' => 3000, 'rareza' => 'epico'],
        'centella'   => ['precio' => 3000, 'rareza' => 'epico'],
        'halcon'     => ['precio' => 3000, 'rareza' => 'epico'],
        'escorpion'  => ['precio' => 3000, 'rareza' => 'epico'],
        'mecanico'   => ['precio' => 3000, 'rareza' => 'epico'],
        'titan'      => ['precio' => 3000, 'rareza' => 'epico'],
        'centauro'   => ['precio' => 3000, 'rareza' => 'epico'],
        'rex'        => ['precio' => 3000, 'rareza' => 'epico'],
        'aguila'     => ['precio' => 3000, 'rareza' => 'epico'],
    ];

    public static function chanceExpedicion(int $minutos, bool $zonaInicial): int
    {
        return $zonaInicial ? self::CHANCE_EXPEDICION[0] : collect(self::CHANCE_EXPEDICION)->first(fn ($chance, $desde) => $minutos >= $desde, 0);
    }

    // Los nombres de las que salen de ahí, separados por comas
    public static function nombres(string $sale): string
    {
        return collect(self::TODAS)->where('sale', $sale)->pluck('nombre')->join(', ', ' y ');
    }

    // Una al azar de las que salen de ahí
    public static function alAzar(string $sale, int $nivel, string $rareza): array
    {
        return self::objeto(array_rand(array_filter(self::TODAS, fn ($mascota) => $mascota['sale'] === $sale)), $nivel, $rareza);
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
