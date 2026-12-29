<?php

namespace App\Support;

use App\Models\Personaje;
use Illuminate\Support\Facades\DB;

// Los minijuegos de la sección Actividades: memoria, ganzúas, reflejos y runas. Cada uno tiene 10 niveles (ganar uno abre el que sigue) y
// pocas partidas con premio por día; practicar se puede siempre, pero no da nada.
// La partida, con la solución, vive en la base: al navegador le llega solo lo que ya se destapó (vista()), y cada jugada se resuelve acá
class Minijuegos
{
    const NIVEL_MAXIMO = 10;
    const PREMIOS_POR_DIA = 3; // de cada juego

    // profesion: las que ganan experiencia y dan el premio (la primera, si no se elige)
    const JUEGOS = [
        'memoria'  => ['nombre' => 'Memoria',        'profesiones' => ['comerciante'],         'texto' => 'Encontrá las parejas antes de quedarte sin errores.'],
        'ganzuas'  => ['nombre' => 'Ganzúas',        'profesiones' => ['explorador'],          'texto' => 'Buscá el punto justo de cada traba y abrí el cofre.'],
        'reflejos' => ['nombre' => 'Reflejos',       'profesiones' => ['herrero', 'pescador'], 'texto' => 'Tocá cuando la marca pase por la zona verde.'],
        'runas'    => ['nombre' => 'Runas mágicas',  'profesiones' => ['alquimista'],          'texto' => 'Adiviná qué runas forman la combinación secreta y en qué orden van.'],
    ];

    const EXP_GANAR = [10, 3]; // 10 + 3 por nivel
    const EXP_PERDER = 3;

    // Lo que cambia con el nivel (1 a 10)
    const MEMORIA = ['parejas' => [4, 5, 6, 6, 8, 8, 10, 10, 12, 12], 'errores' => [6, 6, 7, 6, 9, 8, 11, 10, 13, 11]];
    const GANZUAS = ['trabas' => [2, 2, 3, 3, 3, 4, 4, 4, 5, 5], 'margen' => [12, 11, 10, 9, 8, 8, 7, 6, 6, 5], 'ganzuas' => [5, 5, 6, 6, 6, 7, 7, 7, 9, 9]];
    const REFLEJOS = ['rondas' => [5, 5, 5, 6, 6, 6, 7, 7, 8, 8], 'zona' => [22, 21, 19, 18, 17, 16, 15, 13, 12, 11], 'vuelta' => [2600, 2500, 2350, 2250, 2100, 2000, 1850, 1750, 1600, 1500], 'errores' => 2];
    const RUNAS = ['largo' => [3, 3, 4, 4, 4, 4, 5, 5, 5, 5], 'runas' => [4, 5, 5, 6, 6, 7, 6, 7, 7, 8], 'intentos' => 6];

    const GANZUA_ABANICO = 60;   // grados desde los que la ganzúa ya se mueve algo
    const REFLEJOS_ESPERA = 700; // ms que hay que esperar entre un toque y el siguiente
    const REFLEJOS_DEMORA = 3000; // ms que puede tardar en llegar un toque
    const REFLEJOS_RONDA = 30;   // segundos para tocar en cada ronda
    const VENCE_HORAS = 12;      // una partida abandonada

    const NOMBRES_RUNAS = ['Fuego', 'Agua', 'Tierra', 'Viento', 'Luna', 'Sol', 'Rayo', 'Hielo'];

    // ===== Avance =====

    // Lo de cada juego: ['nivel', 'ganadas', 'quedan' (premios de hoy), 'jugando']
    public static function avance(int $personajeId): array
    {
        $filas = DB::table('minijuegos')->where('personaje_id', $personajeId)->get()->keyBy('juego');
        $hoy = Actividades::hoy()->toDateString();

        return collect(self::JUEGOS)->map(fn ($datos, $juego) => [
            'nivel' => (int) ($filas[$juego]->nivel ?? 1), 'ganadas' => (int) ($filas[$juego]->ganadas ?? 0),
            'quedan' => self::PREMIOS_POR_DIA - (($filas[$juego]->dia ?? null) === $hoy ? (int) $filas[$juego]->jugadas : 0),
            'jugando' => isset($filas[$juego]) && self::vigente($filas[$juego]->partida) !== null,
        ])->all();
    }

    // La partida guardada si todavía se puede seguir, o null
    private static function vigente(?string $json): ?array
    {
        $partida = $json ? json_decode($json, true) : null;

        return $partida && ! $partida['fin'] && $partida['inicio'] > now()->timestamp - self::VENCE_HORAS * 3600 ? $partida : null;
    }

    // Lo que se puede ganar en ese nivel, para mostrar
    public static function premioTexto(string $juego, int $nivel, string $profesion): string
    {
        [$oro, $n] = [self::oro($juego, $nivel, $profesion), self::cantidad($juego, $nivel)];

        return match (true) {
            $juego === 'memoria'      => "{$oro} de oro",
            $juego === 'ganzuas'      => "{$oro} de oro y {$nivel}% de que el cofre tenga algo más",
            $juego === 'runas'        => "{$n} hierbas y {$nivel}% de una poción",
            $profesion === 'pescador' => "un pez, {$oro} de oro y {$nivel}% de hallar esmeraldas",
            default                   => $n === 1 ? 'una gema' : "{$n} gemas",
        };
    }

    private static function oro(string $juego, int $nivel, string $profesion): int
    {
        return match (true) {
            $juego === 'memoria' => 40 + 25 * $nivel,
            $juego === 'ganzuas' => 30 + 20 * $nivel,
            $juego === 'reflejos' && $profesion === 'pescador' => 10 * $nivel,
            default => 0,
        };
    }

    private static function cantidad(string $juego, int $nivel): int
    {
        return $juego === 'runas' ? 2 + intdiv($nivel, 2) : ($nivel >= 6 ? 2 : 1);
    }

    private static function premios(string $juego, int $nivel, string $profesion, int $rango): array
    {
        $premios = [];
        if ($oro = self::oro($juego, $nivel, $profesion)) {
            $premios[] = ['que' => 'oro', 'cantidad' => $oro];
        }
        if ($juego === 'runas') {
            $premios[] = ['que' => 'hierbas', 'cantidad' => self::cantidad($juego, $nivel)];
        } elseif ($juego === 'reflejos') {
            $premios[] = $profesion === 'pescador' ? ['que' => 'pez', 'clave' => Actividades::pez($rango)] : ['que' => 'mineral', 'gema' => array_rand(Gemas::TIPOS), 'cantidad' => self::cantidad($juego, $nivel)];
        }
        if ($juego === 'reflejos' && $profesion === 'pescador' && random_int(1, 100) <= $nivel) {
            $premios[] = ['que' => 'esmeraldas', 'raro' => true];
        }
        if (in_array($juego, ['ganzuas', 'runas'], true) && random_int(1, 100) <= $nivel) {
            $premios[] = ['que' => $juego === 'runas' ? 'pocion' : 'cofre', 'raro' => true];
        }

        return $premios;
    }

    // ===== Jugar =====

    // Empieza una partida; la que estaba sin terminar se pierde. El premio del día se usa acá: salir en la mitad no lo devuelve.
    // $conPremio falso: practicar. Devuelve el motivo si no se pudo, o null
    public static function empezar(int $personajeId, string $juego, int $nivel, bool $conPremio = true, ?string $profesion = null): ?string
    {
        if (! isset(self::JUEGOS[$juego])) {
            return 'Ese juego no existe.';
        }
        $profesion ??= self::JUEGOS[$juego]['profesiones'][0];
        if (! in_array($profesion, self::JUEGOS[$juego]['profesiones'], true)) {
            return 'Ese premio no es de este juego.';
        }

        return self::conFila($personajeId, $juego, function ($personaje, $fila) use ($juego, $nivel, $conPremio, $profesion) {
            if ($nivel < 1 || $nivel > $fila->nivel) {
                return ['error' => 'Todavía no llegaste a ese nivel.'];
            }
            $hoy = Actividades::hoy()->toDateString();
            $jugadas = $fila->dia === $hoy ? (int) $fila->jugadas : 0;
            if ($conPremio && $jugadas >= self::PREMIOS_POR_DIA) {
                return ['error' => 'Ya jugaste las partidas con premio de hoy. Podés practicar.'];
            }
            $partida = self::{'nueva' . ucfirst($juego)}($nivel - 1) + ['juego' => $juego, 'nivel' => $nivel, 'premio' => $conPremio, 'profesion' => $profesion, 'inicio' => now()->timestamp, 'fin' => null];

            return ['cambios' => ['partida' => json_encode($partida), 'dia' => $hoy, 'jugadas' => $jugadas + (int) $conPremio], 'devuelve' => null];
        }, 'No se puede empezar.');
    }

    // Una jugada. $valor: la carta, el ángulo, los ms del toque o la lista de runas. Devuelve ['vista', 'pasa' => lo que pasó, 'final' => ver terminar] o null si no valía
    public static function jugar(int $personajeId, string $juego, mixed $valor): ?array
    {
        if (! isset(self::JUEGOS[$juego])) {
            return null;
        }

        return self::conFila($personajeId, $juego, function ($personaje, $fila) use ($juego, $valor) {
            $partida = self::vigente($fila->partida);
            $pasa = $partida ? self::{'jugar' . ucfirst($juego)}($partida, $valor) : null;
            if ($pasa === null) {
                return ['devuelve' => null];
            }
            $cambios = ['partida' => json_encode($partida)];
            $final = null;
            if ($partida['fin']) {
                $gano = $partida['fin'] === 'gano';
                $final = ['gano' => $gano, 'premios' => [], 'exp' => null, 'abre' => null, 'profesion' => $partida['profesion'], 'practica' => ! $partida['premio']];
                if ($gano) {
                    $cambios['ganadas'] = $fila->ganadas + 1;
                    // Practicar también abre niveles: el premio lo limita el día
                    if ($partida['nivel'] === (int) $fila->nivel && $fila->nivel < self::NIVEL_MAXIMO) {
                        $final['abre'] = $cambios['nivel'] = $fila->nivel + 1;
                    }
                }
                if ($partida['premio']) {
                    $rango = Actividades::profesiones($personaje->id)[$partida['profesion']]['rango'];
                    $final['premios'] = $gano ? Actividades::dar($personaje, self::premios($juego, $partida['nivel'], $partida['profesion'], $rango)) : [];
                    $final['exp'] = Actividades::sumarExp($personaje, $partida['profesion'], $gano ? self::EXP_GANAR[0] + self::EXP_GANAR[1] * $partida['nivel'] : self::EXP_PERDER);
                }
            }

            return ['cambios' => $cambios, 'devuelve' => ['vista' => self::ver($partida), 'pasa' => $pasa, 'final' => $final]];
        }, null);
    }

    // Deja la partida sin terminar. El premio del día que usó no vuelve
    public static function dejar(int $personajeId, string $juego): void
    {
        if (isset(self::JUEGOS[$juego])) {
            self::conFila($personajeId, $juego, fn () => ['cambios' => ['partida' => null], 'devuelve' => null], null);
        }
    }

    // Lo que se puede mostrar de la partida en curso, o null
    public static function vista(int $personajeId, string $juego): ?array
    {
        $partida = self::vigente(DB::table('minijuegos')->where('personaje_id', $personajeId)->where('juego', $juego)->value('partida'));

        return $partida ? self::ver($partida) : null;
    }

    // Trae la fila del juego con el personaje trabado (dos toques a la vez van uno atrás del otro), guarda los cambios y devuelve
    private static function conFila(int $personajeId, string $juego, callable $hacer, mixed $sinPersonaje): mixed
    {
        return DB::transaction(function () use ($personajeId, $juego, $hacer, $sinPersonaje) {
            $personaje = Personaje::where('user_id', auth()->id())->lockForUpdate()->find($personajeId);
            if (! $personaje) {
                return $sinPersonaje;
            }
            DB::table('minijuegos')->insertOrIgnore(['personaje_id' => $personajeId, 'juego' => $juego, 'created_at' => now(), 'updated_at' => now()]);
            $fila = DB::table('minijuegos')->where('personaje_id', $personajeId)->where('juego', $juego)->first();
            $sale = $hacer($personaje, $fila);
            if (isset($sale['cambios'])) {
                DB::table('minijuegos')->where('id', $fila->id)->update($sale['cambios'] + ['updated_at' => now()]);
            }

            return $sale['error'] ?? $sale['devuelve'];
        }, 3);
    }

    // Lo público de cada partida: nunca la solución mientras se juega
    private static function ver(array $p): array
    {
        $vista = ['juego' => $p['juego'], 'nivel' => $p['nivel'], 'premio' => $p['premio'], 'fin' => $p['fin']];

        return $vista + match ($p['juego']) {
            // Las cartas tapadas van en null
            'memoria'  => ['cartas' => array_map(fn ($carta, $i) => $p['fin'] || in_array($i, $p['vistas'], true) || $p['abierta'] === $i ? $carta : null, $p['cartas'], array_keys($p['cartas'])),
                'hechas' => $p['vistas'], 'abierta' => $p['abierta'], 'errores' => $p['errores']],
            'ganzuas'  => ['trabas' => count($p['angulos']), 'abiertas' => $p['abiertas'], 'ganzuas' => $p['ganzuas'], 'pruebas' => $p['pruebas']],
            // Los reflejos se ven: la zona y la marca se dibujan en la pantalla. Lo que no se puede es mentir la hora
            'reflejos' => ['rondas' => $p['rondas'], 'ronda' => $p['ronda'], 'errores' => $p['errores'], 'zona' => $p['zona'], 'ancho' => $p['ancho'], 'vuelta' => $p['vuelta'], 'fase' => $p['fase'],
                'va' => max(0, self::ms() - $p['desde']), 'limite' => self::REFLEJOS_RONDA],
            'runas'    => ['largo' => count($p['clave']), 'runas' => $p['runas'], 'intentos' => $p['intentos'], 'pistas' => $p['pistas'], 'pruebas' => $p['pruebas'], 'clave' => $p['fin'] ? $p['clave'] : null],
        };
    }

    // ===== Memoria =====

    private static function nuevaMemoria(int $n): array
    {
        $dibujos = (array) array_rand(array_flip(range(0, 11)), self::MEMORIA['parejas'][$n]);
        $cartas = [...$dibujos, ...$dibujos];

        return ['cartas' => self::mezclar($cartas), 'vistas' => [], 'abierta' => null, 'errores' => self::MEMORIA['errores'][$n], 'conocidas' => []];
    }

    // Solo cuenta como error destapar dos distintas cuando alguna ya se había visto: la primera vez es suerte
    private static function jugarMemoria(array &$p, mixed $i): ?array
    {
        if (! is_int($i) || ! isset($p['cartas'][$i]) || in_array($i, $p['vistas'], true) || $p['abierta'] === $i) {
            return null;
        }
        if ($p['abierta'] === null) {
            $p['abierta'] = $i;

            return ['carta' => $i, 'dibujo' => $p['cartas'][$i], 'pareja' => null];
        }
        $otra = $p['abierta'];
        $p['abierta'] = null;
        $pareja = $p['cartas'][$i] === $p['cartas'][$otra];
        $error = false;
        if ($pareja) {
            array_push($p['vistas'], $otra, $i);
            $p['fin'] = count($p['vistas']) === count($p['cartas']) ? 'gano' : null;
        } else {
            $error = (bool) array_intersect([$i, $otra], $p['conocidas']);
            $p['errores'] -= (int) $error;
            $p['fin'] = $p['errores'] <= 0 ? 'perdio' : null;
        }
        $p['conocidas'] = array_values(array_unique([...$p['conocidas'], $i, $otra]));

        return ['carta' => $i, 'dibujo' => $p['cartas'][$i], 'pareja' => $pareja, 'otra' => $otra, 'error' => $error];
    }

    // ===== Ganzúas =====

    private static function nuevaGanzuas(int $n): array
    {
        return ['angulos' => array_map(fn () => random_int(5, 175), range(1, self::GANZUAS['trabas'][$n])), 'margen' => self::GANZUAS['margen'][$n],
            'abiertas' => 0, 'ganzuas' => self::GANZUAS['ganzuas'][$n], 'pruebas' => []];
    }

    // Cuanto más cerca del punto, más gira; si no abre, se gasta una ganzúa
    private static function jugarGanzuas(array &$p, mixed $angulo): ?array
    {
        if (! is_int($angulo) || $angulo < 0 || $angulo > 180) {
            return null;
        }
        $lejos = abs($angulo - $p['angulos'][$p['abiertas']]);
        if ($lejos <= $p['margen']) {
            $p['abiertas']++;
            $p['pruebas'] = [];
            $p['fin'] = $p['abiertas'] === count($p['angulos']) ? 'gano' : null;

            return ['angulo' => $angulo, 'gira' => 100, 'abrio' => true];
        }
        // De a 10: dice si va cerca, no dónde está
        $gira = (int) max(0, min(90, round((1 - ($lejos - $p['margen']) / self::GANZUA_ABANICO) * 10) * 10));
        $p['pruebas'][] = ['angulo' => $angulo, 'gira' => $gira];
        $p['fin'] = --$p['ganzuas'] <= 0 ? 'perdio' : null;

        return ['angulo' => $angulo, 'gira' => $gira, 'abrio' => false];
    }

    // ===== Reflejos =====

    private static function ms(): int
    {
        return (int) now()->getTimestampMs();
    }

    private static function nuevaReflejos(int $n): array
    {
        $p = ['rondas' => self::REFLEJOS['rondas'][$n], 'ronda' => 1, 'errores' => self::REFLEJOS['errores'], 'ancho' => self::REFLEJOS['zona'][$n], 'base' => self::REFLEJOS['vuelta'][$n]];
        self::rondaReflejos($p);

        return $p;
    }

    // Cada ronda cambia la zona, desde dónde arranca la marca y un poco la velocidad
    private static function rondaReflejos(array &$p): void
    {
        $p['zona'] = random_int(5, 95 - $p['ancho']);
        $p['fase'] = random_int(0, 99) / 100;
        $p['vuelta'] = (int) round($p['base'] * random_int(90, 110) / 100);
        $p['desde'] = self::ms();
    }

    // Dónde está la marca (0 a 100) a los $ms de la ronda: va y viene. La misma cuenta está en resources/js/minijuegos.js
    public static function marca(int $ms, int $vuelta, float $fase): float
    {
        $x = fmod($ms / $vuelta + $fase, 1) * 2;

        return ($x <= 1 ? $x : 2 - $x) * 100;
    }

    // El navegador manda cuándo se tocó, contando desde que empezó la ronda; vale solo si coincide con el reloj de acá
    private static function jugarReflejos(array &$p, mixed $ms): ?array
    {
        $paso = self::ms() - $p['desde'];
        if (! is_int($ms) || $ms < self::REFLEJOS_ESPERA || $ms > $paso + 60) {
            return null;
        }
        $marca = self::marca($ms, $p['vuelta'], $p['fase']);
        $bien = $paso - $ms <= self::REFLEJOS_DEMORA && $ms <= self::REFLEJOS_RONDA * 1000 && $marca >= $p['zona'] - 1 && $marca <= $p['zona'] + $p['ancho'] + 1;
        if ($bien) {
            $p['fin'] = $p['ronda'] === $p['rondas'] ? 'gano' : null;
            $p['ronda'] += $p['fin'] ? 0 : 1;
        } else {
            $p['fin'] = --$p['errores'] < 0 ? 'perdio' : null;
            $p['errores'] = max(0, $p['errores']);
        }
        if (! $p['fin']) {
            self::rondaReflejos($p);
        }

        return ['bien' => $bien, 'marca' => round($marca, 1)];
    }

    // ===== Runas =====

    private static function nuevaRunas(int $n): array
    {
        [$largo, $runas] = [self::RUNAS['largo'][$n], self::RUNAS['runas'][$n]];
        $clave = array_map(fn () => random_int(0, $runas - 1), range(1, $largo));

        return ['clave' => $clave, 'runas' => $runas, 'intentos' => self::RUNAS['intentos'], 'pistas' => self::pistas($clave, $runas), 'pruebas' => []];
    }

    // Dos pistas, siempre ciertas para esa combinación
    private static function pistas(array $clave, int $runas): array
    {
        $nombre = fn ($runa) => self::NOMBRES_RUNAS[$runa];
        $pistas = [];
        $faltan = array_values(array_diff(range(0, $runas - 1), $clave));
        if ($faltan) {
            $pistas[] = 'La runa ' . $nombre($faltan[array_rand($faltan)]) . ' no está.';
        }
        $pistas[] = count(array_unique($clave)) < count($clave) ? 'Hay alguna runa repetida.' : 'Ninguna runa se repite.';
        [$a, $b] = (array) array_rand($clave, 2);
        $veces = array_count_values($clave);
        // Solo si la frase no deja dudas: cada una está una vez
        if ($veces[$clave[$a]] === 1 && $veces[$clave[$b]] === 1) {
            $pistas[] = $nombre($clave[$a]) . ' va antes que ' . $nombre($clave[$b]) . '.';
        }
        $ultima = $clave[count($clave) - 1];
        $pistas[] = $clave[0] === $ultima ? 'Empieza y termina con la misma runa.' : 'No empieza con ' . $nombre(self::otra($clave[0], $runas)) . ' ni termina con ' . $nombre(self::otra($ultima, $runas)) . '.';

        return array_slice(self::mezclar($pistas), 0, 2);
    }

    private static function otra(int $runa, int $runas): int
    {
        return ($runa + random_int(1, $runas - 1)) % $runas;
    }

    private static function jugarRunas(array &$p, mixed $prueba): ?array
    {
        if (! is_array($prueba) || ! array_is_list($prueba) || count($prueba) !== count($p['clave']) || array_filter($prueba, fn ($r) => ! is_int($r) || $r < 0 || $r >= $p['runas'])) {
            return null;
        }
        // Cada runa probada: bien (en su lugar), esta (va en otro lugar) o no. Una repetida se marca solo tantas veces como esté en la combinación
        $sobran = array_count_values(array_diff_assoc($p['clave'], $prueba));
        $marcas = [];
        foreach ($prueba as $i => $runa) {
            if ($runa === $p['clave'][$i]) {
                $marcas[] = 'bien';
            } else {
                $marcas[] = ($sobran[$runa] ?? 0) > 0 ? 'esta' : 'no';
                $sobran[$runa] = ($sobran[$runa] ?? 0) - 1;
            }
        }
        $p['pruebas'][] = ['runas' => $prueba, 'marcas' => $marcas];
        $p['intentos']--;
        $p['fin'] = $prueba === $p['clave'] ? 'gano' : ($p['intentos'] <= 0 ? 'perdio' : null);

        return ['marcas' => $marcas];
    }

    // Como shuffle(), pero con azar que no se puede adivinar
    private static function mezclar(array $lista): array
    {
        for ($i = count($lista) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$lista[$i], $lista[$j]] = [$lista[$j], $lista[$i]];
        }

        return $lista;
    }
}
