<?php

namespace App\Support;

use App\Models\Mazmorra;
use App\Models\Objeto;

// Lo que puede dar un rival de la Mazmorra, para mostrarlo antes de pelear. Solo muestra: los premios se dan en Explorar,
// Mazmorra::premioJefe y Botin::deMazmorra, de donde salen los números
class PremiosMazmorra
{
    // El equipamiento de muestra (puede salir una pieza de cualquiera)
    const MUESTRA = 'dragon';

    // Los del rival del paso en el que está $mazmorra: ['seguros' => [...], 'uno' => [...], 'botin' => [...], 'chanceBotin', 'rarezas'].
    // Cada premio: clave => [nombre, imagen, dato, texto, objeto (sin guardar) o null]
    public static function de(Mazmorra $mazmorra, int $nivelRival, int $nivelJugador, ?int $forja): array
    {
        $jefe = $mazmorra->esJefe();
        $dificultad = $mazmorra->dificultad;
        $oro = (int) round($mazmorra->oroPorVictoria($nivelRival) * (1 + PoderRival::premio($forja) / 100));
        $numero = fn (int $n) => number_format($n, 0, ',', '.');

        $seguros = [
            'oro' => self::premio($numero($oro) . ' de oro', 'images/oro.png?v=3', $numero($oro), 'Seguro. Con una Poción de Oro puesta es el doble.'),
        ];
        $uno = [];
        if ($jefe) {
            $esmeraldas = $mazmorra->esmeraldasPorVictoria();
            $seguros = ['esmeraldas' => self::premio("$esmeraldas esmeraldas", 'images/diamante.png?v=3', $numero($esmeraldas), 'Seguras cada vez que vencés al jefe. En las dificultades más altas da más.')] + $seguros;
            $nivel = Mazmorra::nivelPremio($nivelRival);
            $rarezas = Mazmorra::RAREZA_ANILLO[$dificultad];
            $uno = [
                'cofre' => self::deObjeto(RecompensasTorre::cofre($nivel, $mazmorra->datosDificultad()['nombre']), '50%'),
                'anillo' => self::deObjeto(['descripcion' => 'Se equipa en la ranura Joya. Puede salir '
                    . self::lista(['Común' => $rarezas['normal'], 'Raro' => $rarezas['rara'], 'Legendario' => $rarezas['legendaria']]) . '. El de la foto es el Legendario.']
                    + RecompensasTorre::joya($nivel, 'legendaria'), '50%'),
            ];
        } else {
            $chance = Mazmorra::CHANCE_POCION;
            $uno['pocion'] = self::premio('Poción', 'images/' . PocionPoder::RAREZAS['rara']['imagen'], "{$chance}%",
                "{$chance}% de chance. Casi siempre es una de Poder (Común, Rara o Legendaria); también puede ser de Recuperación, Búsqueda, Oro o, muy rara vez, Esmeraldas.");
        }

        $pesos = array_combine(array_column(Botin::RAREZAS, 'nombre'), Botin::CHANCE_RAREZA[$jefe ? $dificultad : 'expedicion']);
        $nivel = Botin::nivelDeZona($nivelJugador);
        $texto = 'Puede salir ' . self::lista($pesos) . '. Da de +' . Botin::poder($nivel, 'comun') . ' a +' . Botin::poder($nivel, 'legendario') . ' de poder según la rareza.';
        $botin = [];
        foreach (array_keys(Equipamiento::TODOS[self::MUESTRA]['objetos']) as $tipo) {
            $botin[$tipo] = isset(Botin::OBJETOS[$nivel][$tipo])
                ? self::deObjeto(['descripcion' => $texto] + Botin::objeto($nivel, 'comun', $tipo))
                : self::deObjeto(['descripcion' => 'Los guantes y las botas salen de los equipamientos: puede tocar una pieza de cualquiera de los ' . count(Equipamiento::disponibles()) . '. ' . $texto]
                    + Equipamiento::pieza(self::MUESTRA, $tipo, $nivel, 'comun'));
        }

        return [
            'seguros'     => $seguros,
            'uno'         => $uno,
            'botin'       => $botin,
            'chanceBotin' => $jefe ? Botin::CHANCE_JEFE_MAZMORRA[$dificultad] : Botin::CHANCE_MAZMORRA,
            'rarezas'     => array_combine(array_keys(Botin::RAREZAS), $pesos),
        ];
    }

    private static function premio(string $nombre, string $imagen, ?string $dato, string $texto): array
    {
        return compact('nombre', 'imagen', 'dato', 'texto') + ['objeto' => null];
    }

    private static function deObjeto(array $objeto, ?string $dato = null): array
    {
        return ['nombre' => $objeto['nombre'], 'imagen' => 'images/' . $objeto['imagen'], 'dato' => $dato, 'texto' => null, 'objeto' => new Objeto($objeto)];
    }

    // "Común 45%, Raro 35% o Legendario 5%"
    private static function lista(array $chances): string
    {
        return collect($chances)->map(fn ($chance, $nombre) => "{$nombre} {$chance}%")->join(', ', ' o ');
    }
}
