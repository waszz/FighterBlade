<?php

namespace App\Support;

use App\Models\Objeto;
use App\Models\Personaje;
use App\Models\Poder;
use App\Models\Post;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

// Herrería:
//  - Forja: sube una parte, un anillo (joya) o un objeto de botín (equipado o en el inventario) de a +1 hasta +100; cada + suma 1 de poder. Puede fallar y,
//    desde el +11, romperse: se pierde esa parte. En +25, +50, +75 y +100 la parte cambia de reflejos
//  - Fusión: trabaja sobre un set completo (las 3 partes del mismo personaje) y le pone un poder al azar (los sets no traen). Desde el nivel 50 puede salir con 2. Si falla solo se pierde
//    lo invertido; si sale, reemplaza los poderes que tenía
//    Con una piedra protectora (se encuentran explorando, App\Support\Exploracion) no se rompe: se gasta la piedra
//  - Pasar el +: dos objetos del mismo lugar (casco con casco) cambian su + entre ellos. Cuesta oro y no puede fallar
//  - Destruir: cambia objetos del inventario por oro y, a veces, gemas (cuánto da cada uno: App\Support\Desguace)
// La forja gasta además gemas del tipo de la parte (ver App\Support\Gemas): las mismas con cualquier inversión.
// En las dos, cuanto más se invierte, más probabilidad. Los porcentajes van en centésimas (10000 = 100%)
class Herreria
{
    const PARTES = ['equipo', 'entrenamiento', 'accesorio'];
    const FORJABLES = [...self::PARTES, 'joya', 'arma', 'casco', 'armadura', 'guantes', 'botas', 'reliquia', 'mascota']; // lo que se puede subir en la forja (la fusión es solo de las partes)

    const FORJA_MAX = 100;
    const FORJA_SEGURA = 10;         // hasta acá no se rompe
    const FORJA_ORO = 25;            // × el + al que se quiere llegar
    const FORJA_BAJA_POR_NIVEL = 70; // cada + baja la probabilidad 0,7
    const FORJA_EXITO_MIN = 3000;
    const FORJA_EXITO_MAX = 9500;
    const FORJA_ROTURA_POR_NIVEL = 5; // cada + pasado el seguro suma 0,05% de rotura (+100 → 4,5%)
    // oro: por cuánto multiplica. exito: lo que suma. Cerca del tope suma menos y se cobra en proporción (ver forja())
    const FORJA_INVERSION = [
        'normal' => ['nombre' => 'Normal', 'oro' => 1, 'esmeraldas' => 0, 'exito' => 0],
        'alta'   => ['nombre' => 'Alta', 'oro' => 2, 'esmeraldas' => 4, 'exito' => 1000],
        'maxima' => ['nombre' => 'Máxima', 'oro' => 4, 'esmeraldas' => 8, 'exito' => 2000],
    ];

    const FORJA_MEJORA_MIN = 100; // centésimas
    const PASAR_ORO = 50; // × el + que se pasa

    const BRILLOS = [100, 75, 50, 25]; // desde qué + cambian los reflejos (.brillo-X en app.css)

    const FUSION_NIVEL_DOS_PODERES = 50;
    // oro: × el nivel del set. doble: de las fusiones que salen, cuántas traen 2 poderes (sets de nivel 50 o más)
    const FUSION_INVERSION = [
        'normal' => ['nombre' => 'Normal', 'oro' => 40, 'esmeraldas' => 10, 'exito' => 2000, 'doble' => 1000],
        'alta'   => ['nombre' => 'Alta', 'oro' => 100, 'esmeraldas' => 50, 'exito' => 4000, 'doble' => 2000],
        'maxima' => ['nombre' => 'Máxima', 'oro' => 200, 'esmeraldas' => 100, 'exito' => 6500, 'doble' => 3500],
    ];

    // Poderes que no le hacen nada a un tipo de daño (multiplican un atributo que ese tipo no usa): no le salen
    const SIN_EFECTO = ['fisico' => ['SUPER ENERGÍA'], 'elemental' => ['SUPER FUERZA']];

    // Clase de los reflejos de una parte ('' si todavía no llegó a +25). El botín arranca con los de su rareza: valen los mejores de los dos
    public static function brillo(int $forja, ?string $rareza = null): string
    {
        $deRareza = $rareza ? Botin::RAREZAS[$rareza]['brillo'] : '';
        foreach (self::BRILLOS as $desde) {
            if ($forja >= $desde || $deRareza === "brillo-{$desde}") {
                return "brillo-{$desde}";
            }
        }
        return '';
    }

    // Lo que cuesta y las probabilidades de llevar una parte de +$actual al siguiente
    public static function forja(int $actual, string $inversion): array
    {
        $datos    = self::FORJA_INVERSION[$inversion];
        $objetivo = $actual + 1;
        $base     = max(self::FORJA_EXITO_MIN, 10000 - self::FORJA_BAJA_POR_NIVEL * $objetivo);
        $exito    = min(self::FORJA_EXITO_MAX, $base + $datos['exito']);
        $suma     = $datos['exito'] ? ($exito - min(self::FORJA_EXITO_MAX, $base)) / $datos['exito'] : 0; // qué parte de lo que promete da de verdad

        return [
            'oro'        => (int) ceil(round(self::FORJA_ORO * $objetivo * (1 + ($datos['oro'] - 1) * $suma), 6)),
            'esmeraldas' => (int) ceil(round($datos['esmeraldas'] * $suma, 6)),
            'gemas'      => Gemas::costo($objetivo),
            'exito'      => $exito,
            'rotura'     => max(0, $objetivo - self::FORJA_SEGURA) * self::FORJA_ROTURA_POR_NIVEL,
        ];
    }

    // Lo que se puede invertir para subir $niveles: ['normal' => cuenta, ...]. Las más caras aparecen solo si dan FORJA_MEJORA_MIN más
    public static function inversiones(int $actual, int $niveles): array
    {
        $cuentas = [];
        $mejor = 0;
        foreach (self::FORJA_INVERSION as $clave => $datos) {
            $cuenta = $niveles > 1 ? self::estimar($actual, $niveles, $clave) : self::forja($actual, $clave);
            if (! $cuentas || $cuenta['exito'] >= $mejor + self::FORJA_MEJORA_MIN) {
                $mejor = $cuenta['exito'];
                $cuentas[$clave] = ['nombre' => $datos['nombre']] + $cuenta;
            }
        }

        return $cuentas;
    }

    // Subir varios + de una: se intenta cada + las veces que haga falta, con los mismos costos y porcentajes que de a uno.
    // exito: probabilidad de llegar sin que se rompa en el camino; rotura: el resto. oro, esmeraldas y gemas: lo que se gasta
    // en promedio (depende de cuántos intentos fallen)
    public static function estimar(int $actual, int $niveles, string $inversion): array
    {
        $llegar = 1.0;
        $oro = $esmeraldas = $gemas = 0.0;
        for ($i = 0; $i < $niveles; $i++) {
            $cuenta = self::forja($actual + $i, $inversion);
            $corta  = $cuenta['exito'] + $cuenta['rotura']; // los intentos que no dejan todo igual
            $oro        += $llegar * $cuenta['oro'] * 10000 / $corta;
            $esmeraldas += $llegar * $cuenta['esmeraldas'] * 10000 / $corta;
            $gemas      += $llegar * $cuenta['gemas'] * 10000 / $corta;
            $llegar     *= $cuenta['exito'] / $corta;
        }
        $exito = (int) floor(round($llegar * 10000, 6));

        return ['oro' => (int) ceil(round($oro, 6)), 'esmeraldas' => (int) ceil(round($esmeraldas, 6)), 'gemas' => (int) ceil(round($gemas, 6)), 'exito' => $exito, 'rotura' => 10000 - $exito];
    }

    public static function fusion(int $nivelSet, string $inversion): array
    {
        $datos = self::FUSION_INVERSION[$inversion];

        return [
            'oro'        => $datos['oro'] * max(1, $nivelSet),
            'esmeraldas' => $datos['esmeraldas'],
            'exito'      => $datos['exito'],
            'doble'      => $nivelSet >= self::FUSION_NIVEL_DOS_PODERES ? $datos['doble'] : 0,
        ];
    }

    private static function equipadas(Personaje $personaje): array
    {
        return array_filter(array_map(fn ($tipo) => $personaje->{"{$tipo}_id"}, self::FORJABLES));
    }

    // Las partes y los anillos que se pueden trabajar (sin lo que está en venta): primero las equipadas y las más forjadas
    public static function partes(Personaje $personaje, bool $bloquear = false): Collection
    {
        $equipadas = self::equipadas($personaje);

        return Objeto::where('personaje_id', $personaje->id)
            ->whereIn('tipo', self::FORJABLES)
            ->where(fn ($q) => $q->whereNull('precio_venta')->orWhere('precio_venta', 0))
            ->when($bloquear, fn ($q) => $q->lockForUpdate())
            ->get()
            ->sortByDesc(fn ($o) => [in_array($o->id, $equipadas), (int) $o->forja, (int) $o->nivel, -$o->id])
            ->values();
    }

    public static function costoPasar(int $forja): int
    {
        return self::PASAR_ORO * $forja;
    }

    // Los que pueden dar su +: los que tienen otro del mismo lugar con menos
    public static function puedenPasar(Collection $partes): Collection
    {
        $minimos = $partes->groupBy('tipo')->map(fn ($delTipo) => (int) $delTipo->min('forja'));

        return $partes->filter(fn ($o) => (int) $o->forja > $minimos[$o->tipo])->values();
    }

    // A cuáles se lo puede pasar, con los de más poder sin contar el + primero
    public static function reciben(Collection $partes, Objeto $de): Collection
    {
        return $partes->filter(fn ($o) => $o->tipo === $de->tipo && (int) $o->forja < (int) $de->forja)
            ->sortByDesc(fn ($o) => PoderBatalla::total($o->stats) - (int) $o->forja)->values();
    }

    // Cambia el + entre los dos: el que lo da se queda con el del otro. $esperado: el + que se veía en la pantalla (si cambió, no se cobra)
    public static function pasar(int $personajeId, int $deId, int $aId, int $esperado): array
    {
        return self::trabajar($personajeId, function ($personaje) use ($deId, $aId, $esperado) {
            $partes = self::partes($personaje, true);
            $de = $partes->firstWhere('id', $deId);
            $a  = $de ? self::reciben($partes, $de)->firstWhere('id', $aId) : null;
            if (! $a || (int) $de->forja !== $esperado) {
                return self::error('Tus objetos cambiaron: volvé a elegirlos.');
            }
            if ($falta = self::cobrar($personaje, ['oro' => self::costoPasar($esperado), 'esmeraldas' => 0])) {
                return self::error($falta);
            }
            $de->forja = (int) $a->forja;
            $a->forja  = $esperado;
            $de->save();
            $a->save();

            return ['resultado' => 'exito', 'mensaje' => "¡Listo! {$a->nombre} ahora es +{$a->forja} y {$de->nombre} quedó en +{$de->forja}."];
        });
    }

    // Lo que se puede destruir: lo mismo, sin lo que lleva puesto
    public static function destruibles(Personaje $personaje, bool $bloquear = false): Collection
    {
        return self::partes($personaje, $bloquear)->whereNotIn('id', self::equipadas($personaje))->values();
    }

    // Destruye varios de una. Si alguno ya no está (o se lo puso, o lo puso en venta) no destruye ninguno.
    // Devuelve ['resultado' => exito|error, 'mensaje' => ...] y 'mejor': el más valioso, para la animación
    public static function destruir(int $personajeId, array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));

        return self::trabajar($personajeId, function ($personaje) use ($ids) {
            $objetos = self::destruibles($personaje, true)->whereIn('id', $ids);
            if (! $ids || $objetos->count() !== count($ids)) {
                return self::error($ids ? 'Tus objetos cambiaron: volvé a elegir cuáles destruir.' : 'Elegí al menos un objeto.');
            }
            $oro = 0;
            $gemas = [];
            foreach ($objetos as $objeto) {
                $premio = Desguace::premio($objeto);
                $oro += $premio['oro'];
                if (random_int(1, 100) <= $premio['chance']) {
                    $gemas[$premio['tipo']] = ($gemas[$premio['tipo']] ?? 0) + $premio['gemas'];
                }
            }
            $mejor = $objetos->sortByDesc(fn ($o) => Desguace::premio($o)['oro'])->first();
            Objeto::whereIn('id', $objetos->pluck('id'))->delete();
            $personaje->increment('oro', $oro);
            Gemas::dar($personaje, $gemas);

            $cuales = $objetos->count() === 1 ? 'Destruiste ' . $mejor->nombre : 'Destruiste ' . $objetos->count() . ' objetos';

            return ['resultado' => 'exito', 'mejor' => $mejor, 'gemas' => $gemas,
                'mensaje' => "{$cuales}: recibiste " . MiniPase::texto(['oro' => $oro, 'gemas' => $gemas]) . '.'];
        });
    }

    // Los sets completos que tiene (sin lo que está en venta). Si tiene partes repetidas se usa la equipada o la más forjada
    public static function sets(Personaje $personaje, bool $bloquear = false): Collection
    {
        $partes    = self::partes($personaje, $bloquear);
        $equipadas = self::equipadas($personaje);

        $sets  = $partes->whereNotNull('origen_post_id')->groupBy('origen_post_id');
        $posts = Post::conRivales()->whereIn('id', $sets->keys())->get()->keyBy('id');

        return $sets->map(function ($delSet, $postId) use ($posts, $equipadas) {
            $elegidas = collect(self::PARTES)->mapWithKeys(fn ($tipo) => [$tipo => $delSet->firstWhere('tipo', $tipo)]);
            if ($elegidas->contains(null) || ! $posts->has($postId)) {
                return null;
            }

            return [
                'post'     => $posts[$postId],
                'partes'   => $elegidas,
                'poder'    => (int) $elegidas->sum(fn ($o) => PoderBatalla::total($o->stats)) + PoderBatalla::bonusSet($elegidas),
                'bonus'    => PoderBatalla::porcentajeSet((int) $elegidas->min('forja')),
                'poderes'  => self::poderesDelSet($elegidas),
                'equipado' => $elegidas->every(fn ($o) => in_array($o->id, $equipadas)),
            ];
        })->filter()->sortByDesc(fn ($s) => [$s['equipado'], $s['post']->nivel]);
    }

    // Los poderes de un set son los que tienen en común sus 3 partes: mezclando partes de dos sets fusionados no se suman
    public static function poderesDelSet($partes): Collection
    {
        $ids = array_values(array_intersect(...collect($partes)->map(fn ($o) => $o->poderes_fusion ?? [])->values()->all()));

        return $ids ? Poder::whereIn('id', $ids)->get() : new \Illuminate\Database\Eloquent\Collection();
    }

    // $piedra: usar las piedras protectoras. Si se iba a romper se gasta una y la parte queda como estaba; con las últimas gastadas, no sigue.
    // Intenta subir una parte $niveles + (con más de uno repite hasta llegar, romperse o quedarse sin plata). $esperado: el + que se veía en la pantalla (si cambió, no se cobra).
    // Devuelve ['resultado' => exito|fallo|roto|error, 'mensaje' => ...] y, si llegó a reflejos nuevos, 'brillo' => true
    public static function forjar(int $personajeId, int $objetoId, string $inversion, int $esperado, int $niveles = 1, bool $piedra = false): array
    {
        return self::trabajar($personajeId, function ($personaje) use ($objetoId, $inversion, $esperado, $niveles, $piedra) {
            $parte = self::partes($personaje, true)->firstWhere('id', $objetoId);
            if (! $parte) {
                return self::error('Ya no tenés ese objeto.');
            }
            $actual = (int) $parte->forja;
            if (! isset(self::FORJA_INVERSION[$inversion]) || $actual !== $esperado) {
                return self::error('El objeto cambió: revisalo y volvé a intentar.');
            }
            if ($actual >= self::FORJA_MAX) {
                return self::error('Ya está en +' . self::FORJA_MAX . '.');
            }
            if ($piedra && $personaje->piedras_protectoras < 1) {
                return self::error('Ya no tenés piedras protectoras.');
            }
            if ($niveles > 1) {
                return self::forjarVarios($personaje, $parte, $inversion, min($niveles, self::FORJA_MAX - $actual), $piedra);
            }
            $cuenta = self::forja($actual, $inversion);
            if ($falta = self::cobrar($personaje, $cuenta, Gemas::tipoDe($parte->tipo))) {
                return self::error($falta);
            }

            $tirada = random_int(1, 10000);
            if ($tirada <= $cuenta['exito']) {
                $parte->forja = $actual + 1;
                $parte->save();
                $brillo = in_array($parte->forja, self::BRILLOS, true);

                return ['resultado' => 'exito', 'brillo' => $brillo,
                    'mensaje' => "¡Forja exitosa! {$parte->nombre} ahora es +{$parte->forja}." . ($brillo ? ' ✨ ¡Tiene reflejos nuevos!' : '')];
            }
            if ($tirada <= $cuenta['exito'] + $cuenta['rotura']) {
                if ($piedra) {
                    $personaje->decrement('piedras_protectoras');

                    return ['resultado' => 'fallo', 'salvada' => true, 'mensaje' => "🧿 ¡Se iba a romper! La piedra protectora la salvó: {$parte->nombre} sigue en +{$actual}."];
                }
                self::romper($personaje, $parte);

                return ['resultado' => 'roto', 'mensaje' => "💥 ¡Se rompió! Perdiste {$parte->nombre} +{$actual}."];
            }
            return ['resultado' => 'fallo', 'mensaje' => "La forja falló: {$parte->nombre} sigue en +{$actual}."];
        });
    }

    // Lo cobra y lo guarda todo junto al final: los intentos se hacen en memoria, con el personaje y la parte bloqueados
    private static function forjarVarios(Personaje $personaje, Objeto $parte, string $inversion, int $niveles, bool $piedra = false): array
    {
        $inicio = $forja = (int) $parte->forja;
        $meta   = $inicio + $niveles;
        $tipoGema = Gemas::tipoDe($parte->tipo);
        $intentos = $oro = $esmeraldas = $gemas = 0;
        $roto = false;
        $piedras = $piedra ? (int) $personaje->piedras_protectoras : 0;
        $usadas = 0;
        while ($forja < $meta && ! $roto && ! ($piedra && $usadas >= $piedras)) {
            $cuenta = self::forja($forja, $inversion);
            if ($personaje->oro - $oro < $cuenta['oro'] || $personaje->diamante - $esmeraldas < $cuenta['esmeraldas']
                || Gemas::tiene($personaje, $tipoGema) - $gemas < $cuenta['gemas']) {
                break;
            }
            $oro        += $cuenta['oro'];
            $esmeraldas += $cuenta['esmeraldas'];
            $gemas      += $cuenta['gemas'];
            $intentos++;
            $tirada = random_int(1, 10000);
            if ($tirada <= $cuenta['exito']) {
                $forja++;
            } elseif ($tirada <= $cuenta['exito'] + $cuenta['rotura']) {
                $piedra ? $usadas++ : $roto = true;
            }
        }
        if (! $intentos) {
            return self::error('No te alcanza el oro, las esmeraldas o las gemas.');
        }
        $personaje->piedras_protectoras -= $usadas;
        self::cobrar($personaje, ['oro' => $oro, 'esmeraldas' => $esmeraldas, 'gemas' => $gemas], $tipoGema);

        $gasto = " ({$intentos} intentos: " . number_format($oro, 0, ',', '.') . ' de oro' . ($esmeraldas ? ', ' . number_format($esmeraldas, 0, ',', '.') . ' esmeraldas' : '') . ' y ' . number_format($gemas, 0, ',', '.') . ' gemas' . ($usadas ? ", {$usadas} " . ($usadas === 1 ? 'piedra protectora' : 'piedras protectoras') : '') . ')';
        if ($roto) {
            self::romper($personaje, $parte);

            return ['resultado' => 'roto', 'mensaje' => "💥 ¡Se rompió! {$parte->nombre} había llegado a +{$forja} y lo perdiste.{$gasto}"];
        }
        $parte->forja = $forja;
        $parte->save();
        $brillo = self::brillo($forja) !== self::brillo($inicio);
        if ($forja < $meta) {
            if ($piedra && $usadas >= $piedras) {
                return ['resultado' => 'fallo', 'salvada' => true, 'brillo' => $brillo, 'mensaje' => "🧿 Usaste tu última piedra protectora y frenaste: {$parte->nombre} quedó en +{$forja}.{$gasto}"];
            }

            return ['resultado' => 'fallo', 'brillo' => $brillo, 'mensaje' => "Te quedaste sin oro, esmeraldas o gemas: {$parte->nombre} quedó en +{$forja}.{$gasto}"];
        }

        return ['resultado' => 'exito', 'brillo' => $brillo,
            'mensaje' => "¡Forja exitosa! {$parte->nombre} ahora es +{$forja}." . ($brillo ? ' ✨ ¡Tiene reflejos nuevos!' : '') . $gasto];
    }

    // Se pierde: si estaba equipada, el lugar queda vacío
    private static function romper(Personaje $personaje, Objeto $parte): void
    {
        $columna = $parte->tipo . '_id';
        if ((int) $personaje->$columna === $parte->id) {
            $personaje->$columna = null;
            $personaje->save();
        }
        $parte->delete();
    }

    // Si sale, además devuelve 'poderes': los que tocaron (nombre, imagen y descripcion)
    public static function fusionar(int $personajeId, int $postId, string $inversion): array
    {
        return self::trabajar($personajeId, function ($personaje) use ($postId, $inversion) {
            $set = self::sets($personaje, true)->get($postId);
            if (! $set) {
                return self::error('Ya no tenés las 3 partes de ese set.');
            }
            if (! isset(self::FUSION_INVERSION[$inversion])) {
                return self::error('Elegí cuánto invertir.');
            }
            $cuenta = self::fusion((int) $set['post']->nivel, $inversion);
            if ($falta = self::cobrar($personaje, $cuenta)) {
                return self::error($falta);
            }
            if (random_int(1, 10000) > $cuenta['exito']) {
                return ['resultado' => 'fallo', 'mensaje' => 'La fusión falló: el set queda como estaba.'];
            }

            $cantidad = random_int(1, 10000) <= $cuenta['doble'] ? 2 : 1;
            $poderes  = self::poderesPosibles($set['post']->tipo)->shuffle()->take($cantidad);
            foreach ($set['partes'] as $parte) {
                $parte->poderes_fusion = $poderes->pluck('id')->values()->all();
                $parte->save();
            }
            return ['resultado' => 'exito', 'mensaje' => "¡Fusión exitosa! {$set['post']->titulo} obtuvo " . $poderes->pluck('nombre')->join(' y ') . '.',
                'poderes' => $poderes->map->only(['nombre', 'imagen', 'descripcion'])->values()->all()];
        });
    }

    public static function poderesPosibles(?string $tipo): Collection
    {
        return Poder::orderBy('nombre')->get()
            ->reject(fn ($p) => in_array(mb_strtoupper($p->nombre), self::SIN_EFECTO[$tipo] ?? [], true));
    }

    // Hace el trabajo con el personaje bloqueado (dos toques juntos no se pisan)
    private static function trabajar(int $personajeId, callable $trabajo): array
    {
        return DB::transaction(function () use ($personajeId, $trabajo) {
            $personaje = Personaje::where('user_id', auth()->id())->lockForUpdate()->find($personajeId);

            return $personaje ? $trabajo($personaje) : self::error('Personaje no encontrado.');
        }, 3); // si choca con otro pedido, reintenta
    }

    // Cobra, o devuelve qué falta. $tipoGema: la que gasta la forja (la fusión no usa)
    private static function cobrar(Personaje $personaje, array $cuenta, ?string $tipoGema = null): ?string
    {
        if ($personaje->oro < $cuenta['oro']) {
            return 'No tenés suficiente oro.';
        }
        if ($personaje->diamante < $cuenta['esmeraldas']) {
            return 'No tenés suficientes esmeraldas.';
        }
        if ($tipoGema) {
            $gema = Gemas::TIPOS[$tipoGema];
            if (Gemas::tiene($personaje, $tipoGema) < $cuenta['gemas']) {
                return "No tenés suficientes gemas: hacen falta {$cuenta['gemas']} ({$gema['nombre']}).";
            }
            $personaje->{$gema['columna']} -= $cuenta['gemas'];
        }
        $personaje->oro -= $cuenta['oro'];
        $personaje->diamante -= $cuenta['esmeraldas'];
        $personaje->save();

        return null;
    }

    private static function error(string $mensaje): array
    {
        return ['resultado' => 'error', 'mensaje' => $mensaje];
    }
}
