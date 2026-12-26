<?php

namespace App\Support;

use App\Models\Objeto;

// Destruir en la Herrería: el objeto se pierde y da oro, según su nivel, su rareza y su forja, y a veces gemas del tipo que usa para forjarse.
// Siempre da más oro que tirarlo desde el inventario, y mucho menos de lo que cuesta comprarlo o forjarlo
class Desguace
{
    // Oro: (base + nivel × esto) × la rareza
    const ORO_BASE = 20;
    const ORO_POR_NIVEL = 4;

    // De la forja vuelve esta parte del oro y de las gemas que cuesta llegar a su + sin fallar ninguna
    const VUELVE_FORJA = 20;

    // % de que dé gemas: esto + el de la rareza + CHANCE_POR_FORJA por cada +
    const CHANCE = 20;
    const CHANCE_POR_FORJA = 0.5;

    // Cuántas gemas: 1, más 1 cada estos niveles, más las que vuelven de la forja
    const NIVELES_POR_GEMA = 25;

    const RAREZAS = [
        'comun'      => ['oro' => 1.0, 'chance' => 0],
        'raro'       => ['oro' => 1.5, 'chance' => 10],
        'epico'      => ['oro' => 2.5, 'chance' => 20],
        'legendario' => ['oro' => 4.0, 'chance' => 35],
    ];

    // Las partes de los sets son comunes; los anillos llevan la rareza en el nombre (ver RecompensasTorre::RAREZAS_JOYA)
    public static function rareza(Objeto $objeto): string
    {
        return match (true) {
            isset(self::RAREZAS[$objeto->rareza])                                        => $objeto->rareza,
            $objeto->tipo === 'joya' && str_contains($objeto->nombre, ' Legendaria (Nv') => 'legendario',
            $objeto->tipo === 'joya' && str_contains($objeto->nombre, ' Rara (Nv')       => 'raro',
            default                                                                      => 'comun',
        };
    }

    // Lo que da: ['oro' => seguro, 'chance' => % de gemas, 'gemas' => cuántas si salen, 'tipo' => cuáles, 'rareza' => ...]
    public static function premio(Objeto $objeto): array
    {
        $nivel = max(1, (int) $objeto->nivel);
        $forja = (int) $objeto->forja;
        $rareza = self::rareza($objeto);
        $oroForja = Herreria::FORJA_ORO * $forja * ($forja + 1) / 2;
        $gemasForja = array_sum(array_map(fn ($mas) => Gemas::costo($mas), $forja ? range(1, $forja) : []));

        return [
            'oro'    => (int) round((self::ORO_BASE + self::ORO_POR_NIVEL * $nivel) * self::RAREZAS[$rareza]['oro'] + $oroForja * self::VUELVE_FORJA / 100),
            'chance' => (int) min(100, self::CHANCE + self::RAREZAS[$rareza]['chance'] + $forja * self::CHANCE_POR_FORJA),
            'gemas'  => 1 + intdiv($nivel, self::NIVELES_POR_GEMA) + intdiv($gemasForja * self::VUELVE_FORJA, 100),
            'tipo'   => Gemas::tipoDe($objeto->tipo),
            'rareza' => $rareza,
        ];
    }
}
