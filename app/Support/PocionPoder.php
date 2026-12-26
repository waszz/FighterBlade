<?php

namespace App\Support;

// Pociones de Poder: suben un % todo el Poder de Batalla durante la pelea (5 usos, ver Objeto::conUsosDePocion).
// Reemplazan a las pociones de atributo (×1.5) y a las super pociones (×2). Caen explorando y en la mazmorra,
// salen en la ruleta del casino y se compran en Extras con esmeraldas
class PocionPoder
{
    const AFECTA = 'poder';

    // peso = chance en % de que sea de esa rareza cuando sale una (suman 100). precio = esmeraldas en Extras
    const RAREZAS = [
        'comun'      => ['nombre' => 'Poción de Poder Común',      'multiplicador' => 1.1, 'peso' => 70, 'precio' => 50,  'imagen' => 'pocion-poder-comun.png',      'descripcion' => '+10% de Poder de Batalla'],
        'rara'       => ['nombre' => 'Poción de Poder Rara',       'multiplicador' => 1.2, 'peso' => 25, 'precio' => 150, 'imagen' => 'pocion-poder-rara.png',       'descripcion' => '+20% de Poder de Batalla'],
        'legendaria' => ['nombre' => 'Poción de Poder Legendaria', 'multiplicador' => 1.3, 'peso' => 5,  'precio' => 300, 'imagen' => 'pocion-poder-legendaria.png', 'descripcion' => '+30% de Poder de Batalla'],
    ];

    public static function nombres(): array
    {
        return array_column(self::RAREZAS, 'nombre');
    }

    public static function stats(string $rareza): array
    {
        return ['afecta' => self::AFECTA, 'multiplicador' => self::RAREZAS[$rareza]['multiplicador'], 'usos_totales' => 5, 'usos_restantes' => 5];
    }

    // Una al azar según su peso: nombre, afecta, multiplicador, imagen y descripción
    public static function alAzar(): array
    {
        $tiro = random_int(1, array_sum(array_column(self::RAREZAS, 'peso')));
        foreach (self::RAREZAS as $pocion) {
            $tiro -= $pocion['peso'];
            if ($tiro <= 0) {
                break;
            }
        }

        return ['afecta' => self::AFECTA] + array_diff_key($pocion, ['peso' => 0, 'precio' => 0]);
    }
}
