<?php

namespace App\Models;

use App\Livewire\Explorar;
use App\Support\Botin;
use App\Support\Herreria;
use App\Support\PoderBatalla;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

// La Arena: cada jugador arma un equipo de SETS sets completos de los que tiene y los pone en orden. El set 1 pelea contra el 1 del
// rival, el 2 contra el 2..., y gana el primero que llega a VICTORIAS.
//  - Cada set pelea con su poder real: el de sus 3 partes (rareza, forja y bonus de set) más el del nivel del set. Lo demás del
//    personaje (su nivel, anillos, botín, poción, comida, mascota) no cuenta. Las partes se buscan al pelear: si las mejora, ya vale.
//  - Los lugares vacíos los ocupan sets prestados. El equipo también defiende cuando el jugador no está.
//  - Las peleas usan el motor del PvP sin guardar nada (Explorar::peleaDeTorneo): no dan oro ni exp, ni dejan recuperándose.
//  - Puntos: sistema Elo. El que defiende gana o pierde la mitad, porque no eligió pelear.
//  - Cada pelea da medallas para la tienda (App\Support\TiendaArena), y al que le ganaron defendiendo le toca una revancha.
//  - Los lunes se cierra la semana: premios, título y puntos (App\Models\ArenaSemana).
//  - Los bots también tienen equipo y puntos, para que siempre haya rivales, pero no salen en el ranking.
class Arena extends Model
{
    protected $table = 'arenas';
    protected $guarded = [];
    protected $casts = ['equipo' => 'array', 'rivales' => 'array'];

    const SETS = 5;
    const VICTORIAS = 3;
    const PELEAS_POR_DIA = 5;
    const RIVALES = 3;
    const PUNTOS = 1000;
    const K = 32;                 // lo máximo que se gana o se pierde en un enfrentamiento
    const DIAS_GUARDADAS = 7;     // las repeticiones más viejas se borran
    const NIVEL_PRESTADO_MIN = 5;
    const MEDALLAS = ['victoria' => 3, 'derrota' => 1, 'defensa' => 1]; // atacando, y por defender y ganar
    const PARTES = ['equipo', 'entrenamiento', 'accesorio'];
    // Marca de sus peleas en peleas.ciudad_actual: no van a Mis Peleas (se ven desde la Arena)
    const MARCA = 'Arena';

    // Desde cuántos puntos arranca cada liga, de mayor a menor
    const LIGAS = [
        1600 => ['nombre' => 'Leyenda',  'texto' => 'text-fuchsia-300'],
        1400 => ['nombre' => 'Diamante', 'texto' => 'text-sky-300'],
        1250 => ['nombre' => 'Oro',      'texto' => 'text-yellow-300'],
        1100 => ['nombre' => 'Plata',    'texto' => 'text-slate-200'],
        0    => ['nombre' => 'Bronce',   'texto' => 'text-orange-400'],
    ];

    public function personaje()
    {
        return $this->belongsTo(Personaje::class);
    }

    public static function de(Personaje $personaje): self
    {
        return self::firstOrCreate(['personaje_id' => $personaje->id], ['puntos' => self::PUNTOS])->refresh();
    }

    public static function liga(int $puntos): array
    {
        foreach (self::LIGAS as $desde => $liga) {
            if ($puntos >= $desde) {
                return $liga + ['desde' => $desde];
            }
        }

        return self::LIGAS[0] + ['desde' => 0];
    }

    // La liga que sigue: [puntos, nombre], o null si ya está en la última
    public static function ligaSiguiente(int $puntos): ?array
    {
        $sigue = collect(self::LIGAS)->keys()->filter(fn ($desde) => $desde > $puntos)->min();

        return $sigue ? ['desde' => $sigue, 'nombre' => self::LIGAS[$sigue]['nombre']] : null;
    }

    public static function hoy(): string
    {
        return Torneo::ahoraLocal()->toDateString();
    }

    public function peleasQueQuedan(): int
    {
        return $this->dia === self::hoy() ? max(0, self::PELEAS_POR_DIA - $this->peleas_hoy) : self::PELEAS_POR_DIA;
    }

    // Solo jugadores: sin bots ni admins, como los demás rankings. [personaje_id => puntos], y solo los que ya pelearon
    public static function ranking(int $cuantos = 50): Collection
    {
        return self::whereRaw('ganadas + perdidas > 0')->whereHas('personaje', fn ($q) => $q->sinAdmins()->sinBots())
            ->orderByDesc('puntos')->orderByDesc('ganadas')->orderBy('id')->take($cuantos)->get()->keyBy('personaje_id');
    }

    // ===== Los sets =====

    // Los sets completos que tiene y que puede usar por su nivel: [id del set => ['post', 'partes', 'poder' (nivel + partes), 'prestado' => false]],
    // del más fuerte al más débil. Si tiene partes repetidas van las mejores. Las que están en venta no cuentan
    public static function setsDe(Personaje $personaje): Collection
    {
        $partes = Objeto::where('personaje_id', $personaje->id)->whereIn('tipo', self::PARTES)->whereNotNull('origen_post_id')->whereNull('precio_venta')
            ->get()->groupBy('origen_post_id')->filter(fn ($grupo) => $grupo->pluck('tipo')->unique()->count() === count(self::PARTES));
        $sets = Post::conRivales()->whereIn('id', $partes->keys())->get()->keyBy('id');

        return $partes->filter(fn ($grupo, $id) => $sets->has($id) && (int) $sets[$id]->nivel <= max(self::NIVEL_PRESTADO_MIN, (int) $personaje->nivel))
            ->map(fn ($grupo, $id) => self::armar($sets[$id], self::mejoresPartes($grupo)))
            ->sortByDesc('poder');
    }

    // De las partes repetidas de un set, el trío que más poder da. Cada poder de la fusión que las 3 tengan en común vale como un 10% más
    private static function mejoresPartes(Collection $grupo): Collection
    {
        $opciones = $grupo->groupBy('tipo')->map(fn ($iguales) => $iguales->sortByDesc(fn ($o) => PoderBatalla::total($o->stats))->take(2)
            ->merge($iguales->sortByDesc(fn ($o) => [count($o->poderes_fusion ?? []), PoderBatalla::total($o->stats)])->take(2))->unique('id'));
        $mejor = null;
        $mejorValor = -1;
        foreach ($opciones['equipo'] as $a) {
            foreach ($opciones['entrenamiento'] as $b) {
                foreach ($opciones['accesorio'] as $c) {
                    $trio = collect([$a, $b, $c]);
                    $poderes = count(array_intersect($a->poderes_fusion ?? [], $b->poderes_fusion ?? [], $c->poderes_fusion ?? []));
                    $valor = self::poderDePartes($trio) * (1 + $poderes / 10);
                    if ($valor > $mejorValor) {
                        [$mejor, $mejorValor] = [$trio, $valor];
                    }
                }
            }
        }

        return $mejor;
    }

    private static function poderDePartes(Collection $partes): int
    {
        return $partes->sum(fn ($o) => PoderBatalla::total($o->stats)) + PoderBatalla::bonusSet($partes);
    }

    private static function armar(Post $post, Collection $partes, bool $prestado = false): array
    {
        $rarezas = array_keys(Botin::RAREZAS);
        $menor = $partes->min(fn ($o) => (int) array_search($o->rareza ?? 'comun', $rarezas, true));

        return [
            'post' => $post, 'partes' => $partes->keyBy('tipo'), 'prestado' => $prestado,
            'nivel' => PoderBatalla::porNivel((int) $post->nivel), 'suman' => self::poderDePartes($partes),
            'poder' => PoderBatalla::porNivel((int) $post->nivel) + self::poderDePartes($partes),
            'forja' => (int) $partes->min('forja'), 'rareza' => $menor ? $rarezas[$menor] : null, // las de la parte más floja
        ];
    }

    // Un set normal con partes comunes y sin forja, que existe solo en memoria
    private static function prestado(Post $post): array
    {
        return self::armar($post, collect(self::PARTES)->map(function ($tipo) use ($post) {
            $parte = (new Objeto)->forceFill(['nombre' => $post->titulo, 'tipo' => $tipo, 'nivel' => (int) $post->nivel, 'origen_post_id' => $post->id, 'stats' => [], 'forja' => 0]);

            return $parte->setRelation('post', $post);
        }), true);
    }

    // Los sets prestados que le tocan: siempre los mismos mientras no cambien su nivel ni sus sets. A los jugadores, de la mitad de su nivel; a los bots, del suyo
    private static function prestados(Personaje $personaje, array $yaTiene, int $cuantos): Collection
    {
        if ($cuantos < 1) {
            return collect();
        }
        $esBot = self::esBot($personaje); // los suyos no se marcan como prestados
        $nivel = self::nivelPrestado($personaje, $esBot);
        $ids = Torneo::setsNormales()->whereNotIn('id', $yaTiene)->whereBetween('nivel', [self::NIVEL_PRESTADO_MIN, $nivel])
            ->orderByDesc('nivel')->take(60)->get(['id', 'nivel'])
            ->sortBy(fn ($set) => [-$set->nivel, crc32("{$personaje->id}-{$set->id}")])->take($cuantos)->pluck('id');

        return Post::whereIn('id', $ids)->get()->sortBy(fn ($post) => $ids->search($post->id))->values()->map(fn ($post) => ['prestado' => ! $esBot] + self::prestado($post));
    }

    private static function nivelPrestado(Personaje $personaje, bool $esBot): int
    {
        return max(self::NIVEL_PRESTADO_MIN, intdiv((int) $personaje->nivel, $esBot ? 5 : 10) * 5);
    }

    // El poder de un set normal de ese nivel, sin rareza ni forja
    private static function poderComun(int $nivel): int
    {
        return PoderBatalla::porNivel($nivel) + $nivel * 3 + (int) round($nivel * 3 * PoderBatalla::porcentajeSet(0) / 100);
    }

    // Los ids de sus 5 sets más fuertes. Los más flojos que un prestado no van: ese lugar queda libre
    public static function mejores(Personaje $personaje, Collection $sets): array
    {
        $prestado = self::poderComun(self::nivelPrestado($personaje, self::esBot($personaje)));

        return $sets->filter(fn ($set) => $set['poder'] >= $prestado)->keys()->take(self::SETS)->pad(self::SETS, null)->all();
    }

    private static function esBot(Personaje $personaje): bool
    {
        return str_ends_with((string) $personaje->user()->withTrashed()->value('email'), '@' . \Database\Seeders\BotsSeeder::DOMINIO);
    }

    // Los 5 lugares del equipo, en orden, con el set que pelea en cada uno. $sets: los de setsDe, si ya se buscaron
    public function lugares(?Collection $sets = null): Collection
    {
        $personaje = $this->personaje;
        $sets ??= self::setsDe($personaje);
        $elegidos = $this->equipo ?? self::mejores($personaje, $sets);
        $lugares = collect(range(0, self::SETS - 1))->map(fn ($i) => isset($elegidos[$i]) ? $sets->get($elegidos[$i]) : null);
        $prestados = self::prestados($personaje, $sets->keys()->all(), $lugares->filter(fn ($l) => ! $l)->count());

        return $lugares->map(function ($lugar) use (&$prestados) {
            return $lugar ?? $prestados->shift();
        })->filter()->values();
    }

    // El personaje como pelea en la Arena con ese set: copia en memoria, nunca se guarda
    public static function luchador(Personaje $personaje, array $lugar): Personaje
    {
        $post = $lugar['post'];
        $pj = clone $personaje;
        $pj->nivel = (int) $post->nivel;
        $pj->mision_activa_id = null;
        $pj->torre_piso_activo = null;
        $pj->objeto_consumible_id = null;
        foreach (Personaje::LUGARES_EQUIPO as $donde) {
            $parte = $lugar['partes'][$donde] ?? null;
            $pj->{"{$donde}_id"} = $parte?->id;
            $pj->setRelation($donde, $parte?->setRelation('post', $post));
        }
        // Con statsFijos no cuentan sus poderes propios ni la comida; las partes y su bonus se suman aparte (Personaje::statsDelPoder)
        $pj->statsFijos = PoderBatalla::repartir($lugar['nivel'], $post->tipo);
        $pj->setRelation('post', $post);
        $pj->setRelation('estadosTemporales', collect());

        return $pj;
    }

    public static function poderesDe(array $lugar): Collection
    {
        return Herreria::poderesDelSet($lugar['partes']);
    }

    // Guarda el orden del equipo. $ids: 5 ids de sets o null
    public function guardarEquipo(array $ids): void
    {
        $this->update(['equipo' => array_slice(array_pad(array_values($ids), self::SETS, null), 0, self::SETS)]);
    }

    public function anotarPoder(Collection $lugares): void
    {
        $poder = (int) $lugares->sum('poder');
        if ($poder !== (int) $this->poder) {
            self::whereKey($this->id)->update(['poder' => $poder]);
            $this->poder = $poder;
        }
    }

    // ===== Los rivales =====

    // Los bots entran con puntos según su nivel; después suben y bajan como cualquiera
    private static function sumarBots(): void
    {
        $bots = DB::table('personajes')->join('users', 'users.id', '=', 'personajes.user_id')
            ->where('users.email', 'like', '%@' . \Database\Seeders\BotsSeeder::DOMINIO)
            ->whereNotExists(fn ($q) => $q->from('arenas')->whereColumn('arenas.personaje_id', 'personajes.id'))
            ->get(['personajes.id', 'personajes.nivel']);
        $filas = $bots->map(function ($bot) {
            $set = max(self::NIVEL_PRESTADO_MIN, intdiv((int) $bot->nivel, 5) * 5);

            return ['personaje_id' => $bot->id, 'puntos' => 900 + 4 * (int) $bot->nivel, 'created_at' => now(), 'updated_at' => now(),
                'poder' => self::SETS * self::poderComun($set)];
        });
        foreach ($filas->chunk(200) as $grupo) {
            DB::table('arenas')->insertOrIgnore($grupo->all());
        }
    }

    // Los 3 rivales ofrecidos (filas de arenas), de menos a más puntos. Quedan fijos hasta que pelea o cambia el día
    public function rivalesOfrecidos(): Collection
    {
        $hoy = self::hoy();
        $guardados = $this->rivales['dia'] ?? null;
        $ids = $guardados === $hoy ? ($this->rivales['ids'] ?? []) : [];
        $filas = $ids ? self::with('personaje')->whereIn('personaje_id', $ids)->get()->filter(fn ($a) => $a->personaje) : collect();
        if ($filas->isEmpty()) {
            $filas = $this->buscarRivales();
            $this->update(['rivales' => ['dia' => $hoy, 'ids' => $filas->pluck('personaje_id')->all()]]);
        }

        return $filas->sortBy('puntos')->values();
    }

    private function buscarRivales(): Collection
    {
        self::sumarBots();
        $yo = $this->personaje;
        $mio = max(1, (int) $this->poder);
        $candidatos = DB::table('arenas')->join('personajes', 'personajes.id', '=', 'arenas.personaje_id')->join('users', 'users.id', '=', 'personajes.user_id')
            ->where('personajes.user_id', '<>', $yo->user_id)->where('arenas.personaje_id', '<>', (int) $this->ultimo_rival_id)
            ->get(['arenas.personaje_id', 'arenas.puntos', 'arenas.poder', 'users.email']);
        // Los más parecidos en puntos y en poder; a igual parecido, primero los jugadores
        $cerca = $candidatos->sortBy(fn ($r) => abs($r->puntos - $this->puntos) / 100 + 3 * abs(log(max(1, $r->poder ?: $mio) / $mio))
            - (str_ends_with($r->email, '@' . \Database\Seeders\BotsSeeder::DOMINIO) ? 0 : 0.5))->take(9)->pluck('personaje_id')->shuffle()->take(self::RIVALES);

        return self::with('personaje')->whereIn('personaje_id', $cerca)->get();
    }

    // ===== El enfrentamiento =====

    // Lo que gana (o pierde, en negativo) alguien con $mios puntos contra uno con $suyos
    public static function cambio(int $mios, int $suyos, bool $gano): int
    {
        $esperado = 1 / (1 + 10 ** (($suyos - $mios) / 400));

        return $gano ? max(1, (int) round(self::K * (1 - $esperado))) : -max(1, (int) round(self::K * $esperado));
    }

    // Por qué no puede atacar a uno del ranking, o null si puede. A cada uno, una vez por día (la revancha va aparte)
    public function motivoNoAtacar(int $rivalId): ?string
    {
        if ($rivalId === (int) $this->personaje_id || Personaje::whereKey($rivalId)->value('user_id') === $this->personaje->user_id) {
            return 'Es tu propio equipo.';
        }
        if ($this->personaje->esNovato()) {
            return 'La Arena se abre en el nivel ' . (Explorar::NIVEL_MAX_ENEMIGO_ESPECIAL + 1) . '.';
        }
        if ($this->peleasQueQuedan() < 1) {
            return 'Ya usaste tus ' . self::PELEAS_POR_DIA . ' peleas de hoy. Mañana tenés más.';
        }
        $hoy = Torneo::ahoraLocal()->startOfDay()->setTimezone(config('app.timezone'));

        return ArenaPelea::where('atacante_id', $this->personaje_id)->where('defensor_id', $rivalId)->where('es_revancha', false)->where('created_at', '>=', $hoy)->exists()
            ? 'Ya atacaste a este equipo hoy. Mañana podés de nuevo.' : null;
    }

    // La revancha contra uno que le ganó mientras defendía: una por cada derrota, no gasta pelea del día y no da otra revancha
    public static function revancha(Personaje $personaje, int $peleaId): ArenaPelea|string
    {
        $original = ArenaPelea::with('atacante')->where('defensor_id', $personaje->id)->find($peleaId);
        if (! $original?->daRevancha($personaje->id) || ! $original->atacante) {
            return 'Esa revancha ya no está disponible.';
        }
        $cerro = self::cerrarSemana();
        if ($cerro) {
            return $cerro;
        }
        self::de($personaje);
        // Se marca primero: dos toques seguidos no pelean dos veces
        if (! ArenaPelea::whereKey($original->id)->where('revancha_usada', false)->update(['revancha_usada' => true])) {
            return 'Ya te tomaste esa revancha.';
        }

        return self::jugar($personaje, self::with('personaje')->where('personaje_id', $personaje->id)->first(), (int) $original->atacante_id, true,
            fn () => ArenaPelea::whereKey($original->id)->update(['revancha_usada' => false]));
    }

    // Antes de pelear: si empezó otra semana, primero se reparten los premios de la anterior con los puntos como quedaron
    private static function cerrarSemana(): ?string
    {
        try {
            ArenaSemana::actualizar();
        } catch (\Throwable $e) {
            report($e);

            return 'La Arena está cerrando la semana. Probá de nuevo en un momento.';
        }

        return null;
    }

    // Pelea contra uno de los rivales ofrecidos o del ranking. Devuelve la ArenaPelea, o un texto con el motivo si no se puede
    public static function pelear(Personaje $personaje, int $rivalId): ArenaPelea|string
    {
        if ($personaje->esNovato()) {
            return 'La Arena se abre en el nivel ' . (Explorar::NIVEL_MAX_ENEMIGO_ESPECIAL + 1) . '.';
        }
        if ($cerro = self::cerrarSemana()) {
            return $cerro;
        }
        self::de($personaje);
        // Primero se gasta la pelea del día y se sacan los rivales: dos toques seguidos no pelean dos veces
        $antes = DB::transaction(function () use ($personaje, $rivalId) {
            $mia = self::where('personaje_id', $personaje->id)->lockForUpdate()->first();
            if ($mia->peleasQueQuedan() < 1) {
                return 'Ya usaste tus ' . self::PELEAS_POR_DIA . ' peleas de hoy. Mañana tenés más.';
            }
            $ofrecido = ($mia->rivales['dia'] ?? null) === self::hoy() && in_array($rivalId, $mia->rivales['ids'] ?? [], true);
            if (! $ofrecido) {
                if (! self::ranking()->has($rivalId)) {
                    return 'Ese rival ya no está disponible. Elegí otro.';
                }
                if ($motivo = $mia->motivoNoAtacar($rivalId)) {
                    return $motivo;
                }
            }
            $copia = clone $mia;
            $mia->update(['peleas_hoy' => self::PELEAS_POR_DIA - $mia->peleasQueQuedan() + 1, 'dia' => self::hoy(), 'rivales' => $ofrecido ? null : $mia->rivales, 'ultimo_rival_id' => $rivalId]);

            return $copia;
        }, 3);
        if (is_string($antes)) {
            return $antes;
        }

        return self::jugar($personaje, $antes, $rivalId, false, fn () => self::whereKey($antes->id)->update(['peleas_hoy' => DB::raw('GREATEST(peleas_hoy, 1) - 1')]));
    }

    // $devolver: lo que se deshace si algo falla, para que no pierda la pelea del día o la revancha
    private static function jugar(Personaje $personaje, self $mia, int $rivalId, bool $revancha, callable $devolver): ArenaPelea|string
    {
        try {
            $rival = self::with('personaje')->where('personaje_id', $rivalId)->firstOrFail();
            $duelos = self::duelos($personaje, $mia->lugares(), $rival->personaje, $rival->lugares());

            return DB::transaction(fn () => self::cerrar($personaje, $mia, $rival, $duelos, $revancha), 3);
        } catch (\Throwable $e) {
            $devolver();
            report($e);

            return 'La pelea no se pudo jugar. Probá de nuevo: no te gastó ninguna.';
        }
    }

    private static function duelos(Personaje $a, Collection $setsA, Personaje $b, Collection $setsB): array
    {
        $ciudad = Ciudad::whereNotNull('gif')->where('gif', '!=', '')->inRandomOrder()->first();
        $duelos = [];
        $ganados = ['a' => 0, 'b' => 0];
        foreach ($setsA as $i => $lugarA) {
            $lugarB = $setsB[$i];
            [$pa, $pb] = [self::luchador($a, $lugarA), self::luchador($b, $lugarB)];
            $motor = Explorar::peleaDeTorneo($pa, $pb, $ciudad);
            $gano = match ($motor['danio']['a'] <=> $motor['danio']['b']) {
                1 => 'a', -1 => 'b', default => mt_rand(0, 1) ? 'a' : 'b', // empate exacto: se sortea
            };
            $ganados[$gano]++;
            $duelos[] = [
                'a' => self::resumen($lugarA), 'b' => self::resumen($lugarB), 'gano' => $gano, 'danio' => [$motor['danio']['a'], $motor['danio']['b']],
                'guardar' => [$pa, $pb, $motor, $ciudad],
            ];
            if ($ganados[$gano] >= self::VICTORIAS) {
                break;
            }
        }

        return $duelos;
    }

    // Lo que se guarda y se muestra de un set
    public static function resumen(array $lugar): array
    {
        return ['set' => $lugar['post']->id, 'nombre' => $lugar['post']->titulo, 'imagen' => $lugar['post']->imagen, 'nivel' => (int) $lugar['post']->nivel,
            'poder' => $lugar['poder'], 'forja' => $lugar['forja'], 'rareza' => $lugar['rareza'], 'prestado' => $lugar['prestado']];
    }

    private static function cerrar(Personaje $personaje, self $mia, self $rival, array $duelos, bool $revancha): ArenaPelea
    {
        foreach ($duelos as &$duelo) {
            [$pa, $pb, $motor, $ciudad] = $duelo['guardar'];
            unset($duelo['guardar']);
            $duelo['pelea_id'] = Pelea::guardarSimulada($pa, $pb, $motor, $duelo['gano'], $ciudad, ['origen' => 'arena'], self::MARCA)->id;
        }
        unset($duelo);
        $gano = collect($duelos)->where('gano', 'a')->count() >= self::VICTORIAS;
        $cambio = self::cambio((int) $mia->puntos, (int) $rival->puntos, $gano);
        $suyo = (int) round(self::cambio((int) $rival->puntos, (int) $mia->puntos, ! $gano) / 2);

        $sumar = fn (self $quien, int $puntos, bool $victoria, int $medallas) => self::whereKey($quien->id)->update([
            'puntos' => DB::raw("GREATEST(0, puntos + ({$puntos}))"), ($victoria ? 'ganadas' : 'perdidas') => DB::raw(($victoria ? 'ganadas' : 'perdidas') . ' + 1'),
            'medallas' => DB::raw("medallas + {$medallas}"),
        ]);
        $sumar($mia, $cambio, $gano, self::MEDALLAS[$gano ? 'victoria' : 'derrota']);
        $sumar($rival, $suyo, ! $gano, $gano ? 0 : self::MEDALLAS['defensa']);

        self::borrarViejas($personaje->id);
        $pelea = ArenaPelea::create(['atacante_id' => $personaje->id, 'defensor_id' => $rival->personaje_id, 'gano' => $gano,
            'cambio_atacante' => $cambio, 'cambio_defensor' => $suyo, 'duelos' => $duelos, 'es_revancha' => $revancha]);
        if (! self::esBot($rival->personaje)) {
            [$a, $b] = $pelea->marcador();
            NotificacionJuego::avisar($rival->personaje_id, '🏟️', $gano
                ? "{$personaje->nombre} " . ($revancha ? 'se tomó la revancha y ' : '') . "le ganó a tu equipo en la Arena ({$a} a {$b}): " . ($suyo ? "perdiste " . abs($suyo) . ' puntos.' : 'no perdiste puntos.') . ($revancha ? '' : ' Tenés una revancha.')
                : "Tu equipo le ganó a {$personaje->nombre} defendiendo en la Arena ({$b} a {$a})" . ($suyo ? ": +{$suyo} puntos y " : ': ') . self::MEDALLAS['defensa'] . ' medalla.');
        }

        return $pelea;
    }

    private static function borrarViejas(int $personajeId): void
    {
        $viejas = ArenaPelea::where('atacante_id', $personajeId)->where('created_at', '<', now()->subDays(self::DIAS_GUARDADAS))->get();
        if ($viejas->isNotEmpty()) {
            Pelea::whereIn('id', $viejas->flatMap(fn ($v) => array_column($v->duelos, 'pelea_id')))->where('ciudad_actual', self::MARCA)->delete();
            ArenaPelea::whereIn('id', $viejas->pluck('id'))->delete();
        }
    }
}
