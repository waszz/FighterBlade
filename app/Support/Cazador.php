<?php

namespace App\Support;

use App\Models\Caza;
use App\Models\NotificacionJuego;
use App\Models\Personaje;

// Lo que queda para siempre de la Cacería (App\Models\Caza): el bestiario, que da Poder de Batalla, y el rango de cazador.
// Los dos salen de las bestias vencidas (cacerias) y se guardan en personajes.poder_cazador y puntos_cazador al ganar cada pelea
class Cazador
{
    // Veces que hay que vencer a la misma bestia => Poder de Batalla que suma
    const NIVELES = [1 => 1, 5 => 2, 15 => 3, 30 => 4];
    // La primera vez que se vence a esa bestia en cada rareza => Poder de Batalla que suma
    const MARCAS = ['rara' => 1, 'legendaria' => 4, 'ancestral' => 5];

    // Puntos de cazador por cada bestia vencida
    const PUNTOS = ['comun' => 1, 'rara' => 2, 'legendaria' => 5, 'ancestral' => 8];
    // garras: de más por bestia vencida. oro: % de más
    const RANGOS = [
        0   => ['nombre' => 'Novato',           'garras' => 0, 'oro' => 0,  'color' => '#9ca3af'],
        10  => ['nombre' => 'Rastreador',       'garras' => 1, 'oro' => 0,  'color' => '#84cc16'],
        40  => ['nombre' => 'Cazador',          'garras' => 1, 'oro' => 10, 'color' => '#38bdf8'],
        100 => ['nombre' => 'Cazador Experto',  'garras' => 2, 'oro' => 20, 'color' => '#c084fc'],
        220 => ['nombre' => 'Maestro Cazador',  'garras' => 2, 'oro' => 35, 'color' => '#fb923c'],
        450 => ['nombre' => 'Leyenda de la Caza', 'garras' => 3, 'oro' => 50, 'color' => '#facc15'],
    ];

    // Cuántas veces venció a cada una: [bestia => [rareza => veces]]
    public static function vencidas(int $personajeId): array
    {
        $vencidas = array_fill_keys(array_keys(Caza::BESTIAS), array_fill_keys(array_keys(Caza::RAREZAS), 0));
        foreach (Caza::where('personaje_id', $personajeId)->where('estado', 'ganada')->selectRaw('bestia, rareza, count(*) as veces')->groupBy('bestia', 'rareza')->get() as $fila) {
            if (isset($vencidas[$fila->bestia][$fila->rareza])) {
                $vencidas[$fila->bestia][$fila->rareza] = (int) $fila->veces;
            }
        }

        return $vencidas;
    }

    // El Poder de Batalla que da una bestia. $veces: [rareza => veces]
    public static function poderDe(array $veces): int
    {
        $total = array_sum($veces);

        return array_sum(array_filter(self::NIVELES, fn ($hacen) => $total >= $hacen, ARRAY_FILTER_USE_KEY))
            + array_sum(array_filter(self::MARCAS, fn ($rareza) => ($veces[$rareza] ?? 0) > 0, ARRAY_FILTER_USE_KEY));
    }

    public static function poderMaximo(): int
    {
        return count(Caza::BESTIAS) * (array_sum(self::NIVELES) + array_sum(self::MARCAS));
    }

    // ['poder' => ..., 'puntos' => ...] según todo lo que venció
    public static function cuentas(int $personajeId): array
    {
        $vencidas = self::vencidas($personajeId);

        return [
            'poder'  => array_sum(array_map(self::poderDe(...), $vencidas)),
            'puntos' => array_sum(array_map(fn ($veces) => collect($veces)->map(fn ($n, $rareza) => $n * self::PUNTOS[$rareza])->sum(), $vencidas)),
        ];
    }

    // Después de vencer a una bestia: guarda lo nuevo y lo avisa. Devuelve los avisos, para mostrarlos
    public static function actualizar(Personaje $personaje): array
    {
        $cuentas = self::cuentas($personaje->id);
        $gana = $cuentas['poder'] - (int) $personaje->poder_cazador;
        $antes = self::rango((int) $personaje->puntos_cazador)['nombre'];
        $rango = self::rango($cuentas['puntos']);
        $personaje->increment('poder_cazador', $gana);
        $personaje->increment('puntos_cazador', $cuentas['puntos'] - (int) $personaje->puntos_cazador);

        $avisos = [];
        if ($gana > 0) {
            $avisos[] = "Tu bestiario te dio +{$gana} de Poder de Batalla para siempre.";
        }
        if ($rango['nombre'] !== $antes) {
            $avisos[] = "Subiste de rango: ahora sos {$rango['nombre']}.";
        }
        foreach ($avisos as $aviso) {
            NotificacionJuego::avisar($personaje->id, '🎯', $aviso);
        }

        return $avisos;
    }

    // El rango con esos puntos: sus datos, desde cuántos puntos es y el siguiente (null si es el último)
    public static function rango(int $puntos): array
    {
        $desde = max(array_filter(array_keys(self::RANGOS), fn ($hacen) => $puntos >= $hacen) ?: [0]);
        $sigue = collect(self::RANGOS)->keys()->first(fn ($hacen) => $hacen > $puntos);

        return self::RANGOS[$desde] + ['desde' => $desde, 'sigue' => $sigue === null ? null : self::RANGOS[$sigue] + ['desde' => $sigue]];
    }

    // Lo que da un rango, en palabras
    public static function ventajas(array $rango): string
    {
        $da = array_filter([
            $rango['garras'] ? '+' . $rango['garras'] . ($rango['garras'] === 1 ? ' garra' : ' garras') . ' por bestia' : null,
            $rango['oro'] ? "+{$rango['oro']}% de oro" : null,
        ]);

        return $da ? implode(' y ', $da) : 'Sin ventajas todavía';
    }
}
