<?php

namespace App\Models;

use App\Support\Botin;
use App\Support\Cazador;
use App\Support\Exploracion;
use App\Support\Gemas;
use App\Support\PoderesStats;
use App\Support\PoderRival;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

// Cacería de Bestias. Se sigue un rastro de PASOS pasos, eligiendo en cada uno una de tres pistas; lo que pasa en el rastro cambia la
// pelea: las heridas le sacan Poder de Batalla a la bestia y los ruidos la ponen furiosa (más poder, pero más garras al ganar).
// Al ganar deja trofeos, que se cambian por partes, gemas, cofres o una mascota (App\Support\CanjeCaza).
// La bestia es siempre del nivel del jugador. Sus dibujos: public/images/bestias (resources/bestias); para pelear son sets ocultos (Post::BESTIA)
class Caza extends Model
{
    protected $table = 'cacerias';

    protected $guarded = [];

    protected $attributes = ['estado' => 'rastro', 'paso' => 0, 'heridas' => 0, 'ruidos' => 0, 'carnada' => false, 'trampa' => false];

    protected $casts = ['pasos' => 'array', 'elegidas' => 'array', 'trofeos' => 'array', 'carnada' => 'boolean', 'trampa' => 'boolean'];

    // pasos: lo que hay detrás de cada pista. Nunca tiene que llegar al navegador antes de elegir
    protected $hidden = ['pasos'];

    // La hora local del juego: con ella cambian de día el Mercado, el Calendario, el Pase, el Torneo, las Actividades...
    const ZONA_HORARIA = 'America/Montevideo';

    // rastro: lo que se nota mientras se la sigue, sin saber todavía cuál es. poderes: los tiene desde el nivel 50, como los demás rivales
    const BESTIAS = [
        'kraken' => ['nombre' => 'Kraken', 'tipo' => 'fisico', 'color' => '#2dd4bf', 'stats' => ['fuerza' => 28, 'resistencia' => 26, 'ataque' => 20, 'defensa' => 12, 'velocidad' => 7, 'energia' => 7],
            'poderes' => ['HEMORRAGIA', 'ROBAR VIDA'], 'rastro' => 'El suelo está mojado y huele a mar.'],
        'ojo'    => ['nombre' => 'Ojo Maldito', 'tipo' => 'elemental', 'color' => '#f472b6', 'stats' => ['energia' => 34, 'velocidad' => 18, 'resistencia' => 18, 'defensa' => 16, 'ataque' => 7, 'fuerza' => 7],
            'poderes' => ['SUPER NOVA', 'INTIMIDAR'], 'rastro' => 'No hay pisadas, pero sentís que algo te mira.'],
        'hidra'  => ['nombre' => 'Hidra', 'tipo' => 'hibrido', 'color' => '#84cc16', 'stats' => ['fuerza' => 18, 'ataque' => 18, 'energia' => 22, 'resistencia' => 22, 'defensa' => 11, 'velocidad' => 9],
            'poderes' => ['REGENERAR', 'ENVENENAR'], 'rastro' => 'El pasto está quemado y el aire pica en la garganta.'],
        'medusa' => ['nombre' => 'Medusa', 'tipo' => 'elemental', 'color' => '#22c55e', 'stats' => ['velocidad' => 26, 'energia' => 28, 'ataque' => 12, 'resistencia' => 14, 'defensa' => 12, 'fuerza' => 8],
            'poderes' => ['PARALIZAR', 'COMBO VELOZ'], 'rastro' => 'Encontrás estatuas con cara de susto.'],
        'golem'  => ['nombre' => 'Gólem de Runas', 'tipo' => 'fisico', 'color' => '#fb923c', 'stats' => ['defensa' => 28, 'fuerza' => 28, 'resistencia' => 22, 'ataque' => 12, 'velocidad' => 5, 'energia' => 5],
            'poderes' => ['PIEL DURA', 'ESPINAS'], 'rastro' => 'El suelo tiembla y hay rocas partidas.'],
    ];

    // stats: × los de un rival de la Torre de tu nivel. chance y carnada: % de que salga, sin y con Carnada
    const RAREZAS = [
        'comun'      => ['nombre' => 'Común',      'stats' => 0.85, 'oro' => 1.5, 'diamantes' => 0,  'chance' => 70, 'carnada' => 42, 'trofeos' => ['garra' => 3], 'aura' => null],
        'rara'       => ['nombre' => 'Rara',       'stats' => 1.0, 'oro' => 2,   'diamantes' => 0,  'chance' => 25, 'carnada' => 43, 'trofeos' => ['garra' => 5, 'colmillo' => 2], 'aura' => 'hielo'],
        'legendaria' => ['nombre' => 'Legendaria', 'stats' => 1.2,  'oro' => 3,   'diamantes' => 25, 'chance' => 5,  'carnada' => 15, 'trofeos' => ['garra' => 8, 'colmillo' => 5, 'piel' => 1], 'aura' => 'dorada'],
        // La de la semana (BestiaSemanal): no sale en los rastros. La piel, solo la primera vez que se la vence en la semana
        'ancestral'  => ['nombre' => 'Ancestral',  'stats' => 2.4,  'oro' => 4,   'diamantes' => 25, 'chance' => 0,  'carnada' => 0,  'trofeos' => ['garra' => 8, 'colmillo' => 4, 'piel' => 1], 'aura' => 'furia'],
    ];

    // columna: en personajes
    const TROFEOS = [
        'garra'    => ['nombre' => 'Garra',    'plural' => 'Garras',    'columna' => 'trofeo_garras',    'texto' => 'text-lime-300',   'de' => 'Las dejan todas las bestias.'],
        'colmillo' => ['nombre' => 'Colmillo', 'plural' => 'Colmillos', 'columna' => 'trofeo_colmillos', 'texto' => 'text-sky-300',    'de' => 'Los dejan las raras y las legendarias.'],
        'piel'     => ['nombre' => 'Piel',     'plural' => 'Pieles',    'columna' => 'trofeo_pieles',    'texto' => 'text-yellow-300', 'de' => 'Las dejan solo las legendarias.'],
    ];

    const PASOS = 4;
    // bien: % de que salga bien. hiere: % de Poder de Batalla que pierde la bestia. mal: qué pasa si sale mal
    const PISTAS = [
        'huellas' => ['nombre' => 'Huellas frescas', 'texto' => 'Seguro: te acercás sin que se entere.', 'bien' => 100, 'hiere' => 5, 'mal' => null],
        'sangre'  => ['nombre' => 'Rastro de sangre', 'texto' => 'Puede estar herida… o ser de otro animal.', 'bien' => 60, 'hiere' => 10, 'mal' => 'nada'],
        'cueva'   => ['nombre' => 'Cueva oscura', 'texto' => 'Podés sorprenderla dormida, o despertarla.', 'bien' => 55, 'hiere' => 15, 'mal' => 'ruido'],
        'nido'    => ['nombre' => 'Nido escondido', 'texto' => 'Suele haber algo de valor. Si te oye, se enfurece.', 'bien' => 65, 'hiere' => 0, 'mal' => 'ruido'],
    ];
    const RUIDO = 8;           // % de Poder de Batalla que gana con cada ruido, y una garra más si le ganás
    const HERIDAS_MAX = 40;

    const TRAMPA = 12;         // % de Poder de Batalla que le saca
    const COSTO_CARNADA = 3;   // peces, de los más comunes que haya
    const COSTO_TRAMPA = 8;    // hierbas

    // Cacerías: 3 por día, vuelve una cada 8 horas
    const CARGAS_MAX = 3;
    const CARGA_HORAS = 8;
    const COSTO_CARGA_DIAMANTES = 30;

    public function post()
    {
        return $this->belongsTo(Post::class);
    }

    public function personaje()
    {
        return $this->belongsTo(Personaje::class);
    }

    public function bestiaInfo(): array
    {
        return self::BESTIAS[$this->bestia] ?? self::BESTIAS['kraken'];
    }

    public function rarezaInfo(): array
    {
        return self::RAREZAS[$this->rareza] ?? self::RAREZAS['comun'];
    }

    public static function imagen(string $bestia, string $final = '-quieta'): string
    {
        return asset("images/bestias/{$bestia}{$final}.webp") . '?v=1';
    }

    public static function icono(string $nombre): string
    {
        return asset("images/caza/{$nombre}.webp") . '?v=3';
    }

    // La cacería en curso: rastro (siguiéndola), encontrada, o lista (peleando)
    public static function activaDe(int $personajeId): ?self
    {
        return self::where('personaje_id', $personajeId)->whereIn('estado', ['rastro', 'encontrada', 'lista'])->latest('id')->first();
    }

    // ===== El rastro =====

    public static function rarezaAlAzar(bool $carnada): string
    {
        $tirada = random_int(1, 100);
        foreach (self::RAREZAS as $clave => $rareza) {
            if (($tirada -= $rareza[$carnada ? 'carnada' : 'chance']) <= 0) {
                return $clave;
            }
        }

        return 'comun';
    }

    // En cada paso, las huellas y otras dos pistas, con lo que hay detrás ya decidido. huele: la que descubre una mascota Rastreadora
    public static function armarRastro(int $nivel): array
    {
        return array_map(function () use ($nivel) {
            $otras = array_diff(array_keys(self::PISTAS), ['huellas']);
            shuffle($otras);
            $tipos = ['huellas', ...array_slice($otras, 0, 2)];
            shuffle($tipos);
            $pistas = array_map(function ($tipo) use ($nivel) {
                $bien = random_int(1, 100) <= self::PISTAS[$tipo]['bien'];

                return ['tipo' => $tipo, 'bien' => $bien] + ($bien && $tipo === 'nido' ? ['premio' => self::premioNido($nivel)] : []);
            }, $tipos);
            $riesgosas = array_keys(array_filter($tipos, fn ($tipo) => $tipo !== 'huellas'));

            return ['pistas' => $pistas, 'huele' => $riesgosas[array_rand($riesgosas)]];
        }, range(1, self::PASOS));
    }

    private static function premioNido(int $nivel): array
    {
        return match (random_int(1, 4)) {
            1 => ['que' => 'garra', 'cantidad' => 1],
            2 => ['que' => 'gemas', 'tipo' => array_rand(Gemas::TIPOS), 'cantidad' => 1 + intdiv($nivel, 40)],
            3 => ['que' => 'hierbas', 'cantidad' => random_int(4, 8)],
            4 => ['que' => 'oro', 'cantidad' => 120 + 16 * $nivel],
        };
    }

    // Las pistas del paso actual, sin decir qué hay detrás (salvo la que olfateó la mascota)
    public function pistas(bool $rastreadora): array
    {
        $paso = $this->estado === 'rastro' ? ($this->pasos[$this->paso] ?? null) : null;

        return $paso ? collect($paso['pistas'])->map(fn ($pista, $i) => ['tipo' => $pista['tipo'], 'huele' => $rastreadora && $paso['huele'] === $i ? $pista['bien'] : null] + self::PISTAS[$pista['tipo']])->all() : [];
    }

    // Sigue esa pista. Se llama con la cacería y el personaje bloqueados
    public function seguir(int $cual, Personaje $personaje): array
    {
        $pista = $this->pasos[$this->paso]['pistas'][$cual];
        $datos = self::PISTAS[$pista['tipo']];
        $ruido = ! $pista['bien'] && $datos['mal'] === 'ruido';
        $hiere = $pista['bien'] ? min($datos['hiere'], self::HERIDAS_MAX - $this->heridas) : 0;

        $this->heridas += $hiere;
        $this->ruidos += $ruido ? 1 : 0;
        $this->paso++;
        $this->elegidas = [...($this->elegidas ?? []), ['tipo' => $pista['tipo'], 'bien' => $pista['bien'], 'hiere' => $hiere, 'ruido' => $ruido, 'premio' => $pista['premio'] ?? null]];
        if ($this->paso >= self::PASOS) {
            $this->estado = 'encontrada';
        }
        $this->save();
        if (isset($pista['premio'])) {
            self::darPremioNido($personaje, $pista['premio']);
        }

        return $this->elegidas[$this->paso - 1];
    }

    private static function darPremioNido(Personaje $personaje, array $premio): void
    {
        match ($premio['que']) {
            'garra'   => self::darTrofeos($personaje, ['garra' => $premio['cantidad']]),
            'gemas'   => Gemas::dar($personaje, [$premio['tipo'] => $premio['cantidad']]),
            'hierbas' => $personaje->increment('hierbas', $premio['cantidad']),
            'oro'     => $personaje->increment('oro', $premio['cantidad']),
        };
    }

    public static function textoPremio(array $premio): string
    {
        return match ($premio['que']) {
            'garra'   => 'una garra',
            'gemas'   => $premio['cantidad'] . ' ' . ($premio['cantidad'] === 1 ? 'gema' : 'gemas') . ' de ' . ucfirst($premio['tipo']),
            'hierbas' => $premio['cantidad'] . ' hierbas',
            'oro'     => number_format($premio['cantidad'], 0, ',', '.') . ' de oro',
        };
    }

    // Qué pasó al seguir una pista
    public static function relato(array $paso): string
    {
        return match (true) {
            (bool) $paso['premio']       => 'El nido estaba vacío: encontraste ' . self::textoPremio($paso['premio']) . '.',
            $paso['ruido']               => $paso['tipo'] === 'nido' ? '¡La bestia te oyó y está furiosa!' : '¡Despertaste a la bestia y está furiosa!',
            $paso['tipo'] === 'huellas'  => 'Te acercaste sin que se entere.',
            $paso['tipo'] === 'sangre'   => $paso['bien'] ? 'La sangre era suya: está herida.' : 'La sangre era de otro animal.',
            default                      => 'La sorprendiste dormida y la heriste.',
        };
    }

    // ===== La pelea =====

    // El Poder de Batalla con el que pelea, en % del normal: heridas y trampa le sacan, los ruidos le suman
    public function porcentajePoder(): int
    {
        return 100 - $this->heridas - ($this->trampa ? self::TRAMPA : 0) + $this->ruidos * self::RUIDO;
    }

    public function stats(bool $conPoderes = false): array
    {
        $puntos = 30 + 5 * $this->nivel;
        $factor = $puntos * \App\Livewire\Explorar::refuerzoRivalMisionTorre($this->nivel) * $this->rarezaInfo()['stats'] * $this->porcentajePoder() / 100 / 100;
        $stats = array_map(fn ($porciento) => max(1, (int) round($porciento * $factor)), $this->bestiaInfo()['stats']);

        return $conPoderes ? PoderesStats::aplicar($stats, PoderRival::poderes($this->post, $this->nivel)) : $stats;
    }

    // Lo que deja si le gana ese personaje (su rango de cazador y la comida suman garras): [trofeo => cantidad]
    public function trofeosAlGanar(?Personaje $personaje = null): array
    {
        $trofeos = $this->rarezaInfo()['trofeos'];
        $trofeos['garra'] += $this->ruidos + ($personaje ? Cazador::rango((int) $personaje->puntos_cazador)['garras'] : 0);
        $trofeos['garra'] = (int) ceil($trofeos['garra'] * (100 + \App\Support\Cocina::bonus($personaje, 'garras')) / 100);
        if ($this->semanal_id && self::where('semanal_id', $this->semanal_id)->where('personaje_id', $this->personaje_id)->where('estado', 'ganada')->exists()) {
            unset($trofeos['piel']);
        }

        return $trofeos;
    }

    // Terminó la pelea. Con derrota o empate la bestia se escapa, pero a la de la semana igual le cuentan los puntos. Devuelve los avisos
    public function terminar(string $resultado, int $danio, Personaje $personaje): array
    {
        $puntos = $this->semanal_id ? BestiaSemanal::puntos($danio, $this) : null;
        $this->update(['estado' => $resultado === 'Victoria' ? 'ganada' : 'perdida', 'puntos' => $puntos]);

        return [
            ...($puntos === null ? [] : ["Hiciste {$puntos} puntos contra la bestia de la semana."]),
            ...($resultado === 'Victoria' ? Cazador::actualizar($personaje) : []),
        ];
    }

    public static function darTrofeos(Personaje $personaje, array $trofeos): void
    {
        foreach ($trofeos as $clave => $cantidad) {
            $personaje->increment(self::TROFEOS[$clave]['columna'], $cantidad);
        }
    }

    public static function tieneTrofeos(Personaje $personaje, array $costo): bool
    {
        return collect($costo)->every(fn ($cantidad, $clave) => $personaje->{self::TROFEOS[$clave]['columna']} >= $cantidad);
    }

    // Los sets ocultos de las bestias: [clave => Post]
    public static function posts(): Collection
    {
        return Post::conRivales()->where('es_enemigo', Post::BESTIA)->get()->keyBy(fn ($post) => str_replace('-quieta', '', pathinfo((string) $post->gif, PATHINFO_FILENAME)));
    }

    // ===== Las cacerías del día =====

    // Suma las que se recuperaron por el tiempo que pasó (no guarda)
    public static function recargarCargas(Personaje $personaje): void
    {
        if ($personaje->caza_cargas >= self::CARGAS_MAX) {
            $personaje->caza_cargas_desde = null;
            return;
        }

        if (! $personaje->caza_cargas_desde) {
            $personaje->caza_cargas_desde = now();
            return;
        }

        $segundosCarga = self::CARGA_HORAS * 3600;
        $recuperadas = intdiv(max(0, now()->timestamp - $personaje->caza_cargas_desde->timestamp), $segundosCarga);
        if ($recuperadas <= 0) {
            return;
        }

        $personaje->caza_cargas = min(self::CARGAS_MAX, $personaje->caza_cargas + $recuperadas);
        $personaje->caza_cargas_desde = $personaje->caza_cargas >= self::CARGAS_MAX
            ? null
            : $personaje->caza_cargas_desde->copy()->addSeconds($recuperadas * $segundosCarga);
    }

    // Segundos para la próxima (null si están todas)
    public static function segundosProximaCarga(Personaje $personaje): ?int
    {
        if (! $personaje->caza_cargas_desde || $personaje->caza_cargas >= self::CARGAS_MAX) {
            return null;
        }

        return max(0, $personaje->caza_cargas_desde->timestamp + self::CARGA_HORAS * 3600 - now()->timestamp);
    }

    // ===== Preparación =====

    public static function cuantosPeces(Personaje $personaje): int
    {
        return (int) array_sum($personaje->peces ?? []);
    }

    // Saca los peces de la carnada, empezando por los más comunes (no guarda)
    public static function usarPeces(Personaje $personaje, int $cuantos): void
    {
        $orden = array_flip(array_keys(Botin::RAREZAS));
        $peces = collect($personaje->peces ?? [])->sortBy(fn ($cantidad, $clave) => $orden[Exploracion::dato($clave)['rareza'] ?? 'comun'] ?? 0, SORT_REGULAR)->all();
        foreach ($peces as $clave => $cantidad) {
            $usa = min($cuantos, $cantidad);
            $peces[$clave] -= $usa;
            $cuantos -= $usa;
        }
        $personaje->peces = array_filter($peces) ?: null;
    }

    // Una mascota puesta con la habilidad Rastreador huele una pista en cada paso
    public static function tieneRastreadora(Personaje $personaje): bool
    {
        return (Exploracion::habilidad($personaje->mascota)['grupo'] ?? null) === 'criatura';
    }
}
