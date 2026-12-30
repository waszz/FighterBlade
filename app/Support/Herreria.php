<?php

namespace App\Support;

use App\Models\Objeto;
use App\Models\Personaje;
use App\Models\Poder;
use App\Models\Post;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

// Herrería:
//  - Forja: sube una parte, un anillo (joya) o un objeto de botín (equipado o en el inventario) de a +1 hasta +100; cada + suma 1 de poder y queda en ese objeto (no se pasa a otro). Puede fallar y,
//    desde el +11, romperse: se pierde esa parte. En +25, +50, +75 y +100 la parte cambia de reflejos
//  - Fusión: trabaja sobre un set completo (las 3 partes del mismo personaje) y le pone un poder al azar (los sets no traen). Desde el nivel 50 puede salir con 2. Si falla solo se pierde
//    lo invertido; si sale, reemplaza los poderes que tenía
//    Con una piedra protectora (se encuentran explorando, App\Support\Exploracion) no se rompe: se gasta la piedra
//  - Fusión con el personaje: le pasa a su personaje, para siempre, lo que se le mejoró a un set (los +, lo que suma por la rareza y sus poderes) y una parte de lo que trae por su nivel, y el set
//    se pierde. Siempre sale; cuesta oro y gemas de los 3 tipos, y cada vez más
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

    const BRILLOS = [100, 75, 50, 25]; // desde qué + cambian los reflejos (.brillo-X en app.css)

    const FUSION_NIVEL_DOS_PODERES = 50;
    // oro: × el nivel del set. doble: de las fusiones que salen, cuántas traen 2 poderes (sets de nivel 50 o más)
    const FUSION_INVERSION = [
        'normal' => ['nombre' => 'Normal', 'oro' => 40, 'esmeraldas' => 10, 'exito' => 2000, 'doble' => 1000],
        'alta'   => ['nombre' => 'Alta', 'oro' => 100, 'esmeraldas' => 50, 'exito' => 4000, 'doble' => 2000],
        'maxima' => ['nombre' => 'Máxima', 'oro' => 200, 'esmeraldas' => 100, 'exito' => 6500, 'doble' => 3500],
    ];

    // Fusión con el personaje: la número N cuesta N veces esto (las gemas, de cada tipo)
    const PERSONAJE_ORO = 5000;
    const PERSONAJE_GEMAS = 10;
    const PERSONAJE_NIVEL = 20; // % de lo que el set trae por su nivel que también pasa
    const PODERES_PROPIOS = 2; // cuántos poderes puede tener el personaje, además de los del set que lleve puesto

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

    // Al admin la forja siempre le sale y nunca se le rompe nada
    public static function segura(Personaje $personaje): bool
    {
        return (bool) $personaje->user?->isAdmin();
    }

    // Lo que cuesta y las probabilidades de llevar una parte de +$actual al siguiente. $segura: ver segura()
    public static function forja(int $actual, string $inversion, bool $segura = false): array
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
            'exito'      => $segura ? 10000 : $exito,
            'rotura'     => $segura ? 0 : max(0, $objetivo - self::FORJA_SEGURA) * self::FORJA_ROTURA_POR_NIVEL,
        ];
    }

    // Lo que se puede invertir para subir $niveles: ['normal' => cuenta, ...]. Las más caras aparecen solo si dan FORJA_MEJORA_MIN más
    public static function inversiones(int $actual, int $niveles, bool $segura = false): array
    {
        $cuentas = [];
        $mejor = 0;
        foreach (self::FORJA_INVERSION as $clave => $datos) {
            $cuenta = $niveles > 1 ? self::estimar($actual, $niveles, $clave, $segura) : self::forja($actual, $clave, $segura);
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
    public static function estimar(int $actual, int $niveles, string $inversion, bool $segura = false): array
    {
        $llegar = 1.0;
        $oro = $esmeraldas = $gemas = 0.0;
        for ($i = 0; $i < $niveles; $i++) {
            $cuenta = self::forja($actual + $i, $inversion, $segura);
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
        return array_filter(array_map(fn ($lugar) => $personaje->{"{$lugar}_id"}, Personaje::LUGARES_EQUIPO));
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
            ->sortByDesc(fn ($o) => [in_array($o->id, $equipadas), (int) $o->forja, (int) $o->nivel, PoderBatalla::total($o->stats), -$o->id])
            ->values();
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
    // $otros: ids de los que se suman (los propios del personaje)
    public static function poderesDelSet($partes, array $otros = []): Collection
    {
        $ids = array_values(array_intersect(...collect($partes)->map(fn ($o) => $o->poderes_fusion ?? [])->values()->all()));

        return self::poderesPorId([...$ids, ...$otros]);
    }

    public static function poderesPorId(array $ids): Collection
    {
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
            $cuenta = self::forja($actual, $inversion, self::segura($personaje));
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
        $segura = self::segura($personaje);
        while ($forja < $meta && ! $roto && ! ($piedra && $usadas >= $piedras)) {
            $cuenta = self::forja($forja, $inversion, $segura);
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
        foreach (Personaje::LUGARES_EQUIPO as $lugar) {
            if ((int) $personaje->{"{$lugar}_id"} === $parte->id) {
                $personaje->{"{$lugar}_id"} = null;
                $personaje->save();
            }
        }
        $parte->delete();
    }

    // Lo que cuesta la próxima fusión con el personaje. gemas: de cada tipo
    public static function costoPersonaje(int $fusiones): array
    {
        return ['oro' => self::PERSONAJE_ORO * ($fusiones + 1), 'gemas' => self::PERSONAJE_GEMAS * ($fusiones + 1)];
    }

    // Lo que un set (de sets()) le pasaría al personaje. mejora: los + de sus partes y lo que suman por su rareza. poder: eso más PERSONAJE_NIVEL % de
    // lo que traen por su nivel. sirve: si tiene algo mejorado (sin eso no se fusiona, para que no se junten sets sin tocar).
    // nuevos: los poderes que todavía no tiene. todos: esos y los que ya tiene (si son más de PODERES_PROPIOS, elige con cuáles se queda)
    public static function loQuePasa(Personaje $personaje, array $set): array
    {
        $propios = self::poderesPorId($personaje->poderes_propios ?? []);
        $nuevos  = $set['poderes']->whereNotIn('id', $propios->pluck('id'))->values();

        $mejora  = (int) $set['partes']->sum(fn ($o) => max(0, PoderBatalla::total($o->stats) - (int) $o->nivel));

        return [
            'mejora' => $mejora,
            'poder'  => $mejora + (int) round($set['partes']->sum('nivel') * self::PERSONAJE_NIVEL / 100),
            'sirve'  => $mejora > 0 || $nuevos->isNotEmpty(),
            'nuevos' => $nuevos,
            'todos'  => $nuevos->concat($propios)->values(),
        ];
    }

    // $partes, $fusiones y $quedan (ids de los poderes con los que se queda): lo que se vio al confirmar; si algo cambió, no hace nada.
    // Si sale, además devuelve 'poder' (lo que sumó) y 'poderes' (los nuevos con los que se quedó)
    public static function fusionarPersonaje(int $personajeId, int $postId, array $partes, int $fusiones, array $quedan): array
    {
        return self::trabajar($personajeId, function ($personaje) use ($postId, $partes, $fusiones, $quedan) {
            $set = self::sets($personaje, true)->get($postId);
            if (! $set) {
                return self::error('Ya no tenés las 3 partes de ese set.');
            }
            if ($set['partes']->pluck('id')->sort()->values()->all() !== collect($partes)->map(fn ($id) => (int) $id)->sort()->values()->all()
                || (int) $personaje->fusion_nivel !== $fusiones) {
                return self::error('Algo cambió: revisalo y volvé a intentar.');
            }
            if ($set['partes']->max('nivel') > $personaje->nivel) {
                return self::error('Todavía no tenés el nivel de ese set.');
            }
            $pasa = self::loQuePasa($personaje, $set);
            if (! $pasa['sirve']) {
                return self::error('Ese set no tiene ninguna mejora para pasarle a tu personaje.');
            }
            $quedan  = array_values(array_unique(array_map('intval', $quedan)));
            $poderes = $pasa['todos']->whereIn('id', $quedan);
            if ($poderes->count() !== count($quedan) || count($quedan) !== min(self::PODERES_PROPIOS, $pasa['todos']->count())) {
                return self::error('Elegí con qué ' . self::PODERES_PROPIOS . ' poderes se queda tu personaje.');
            }

            $costo = self::costoPersonaje($fusiones);
            foreach (Gemas::TIPOS as $tipo => $gema) {
                if (Gemas::tiene($personaje, $tipo) < $costo['gemas']) {
                    return self::error("No tenés suficientes gemas: hacen falta {$costo['gemas']} de cada tipo.");
                }
            }
            if ($falta = self::cobrar($personaje, ['oro' => $costo['oro'], 'esmeraldas' => 0])) {
                return self::error($falta);
            }
            foreach (Gemas::TIPOS as $gema) {
                $personaje->{$gema['columna']} -= $costo['gemas'];
            }
            $personaje->fusion_nivel = $fusiones + 1;
            $personaje->poder_fusion += $pasa['poder'];
            $personaje->poderes_propios = $quedan ?: null;
            $personaje->save();
            foreach ($set['partes'] as $parte) {
                self::romper($personaje, $parte);
            }

            $nuevos = $pasa['nuevos']->whereIn('id', $quedan)->values();
            $gano = $nuevos->pluck('nombre')->when($pasa['poder'], fn ($g) => $g->prepend("+{$pasa['poder']} de Poder de Batalla"));

            return ['resultado' => 'exito', 'poder' => $pasa['poder'],
                'mensaje' => "¡Fusión nivel {$personaje->fusion_nivel}! {$set['post']->titulo} se rompió y tu personaje se quedó " . ($gano->isEmpty() ? 'con los poderes que ya tenía' : 'con ' . $gano->join(', ', ' y ')) . '.',
                'poderes' => $nuevos->map->only(['nombre', 'imagen', 'descripcion'])->values()->all()];
        });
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
            $poderes  = self::poderesPosibles()->shuffle()->take($cantidad);
            foreach ($set['partes'] as $parte) {
                $parte->poderes_fusion = $poderes->pluck('id')->values()->all();
                $parte->save();
            }
            return ['resultado' => 'exito', 'mensaje' => "¡Fusión exitosa! {$set['post']->titulo} obtuvo " . $poderes->pluck('nombre')->join(' y ') . '.',
                'poderes' => $poderes->map->only(['nombre', 'imagen', 'descripcion'])->values()->all()];
        });
    }

    public static function poderesPosibles(): Collection
    {
        return Poder::orderBy('nombre')->get();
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
