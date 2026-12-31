<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

// Mazmorra: se elige una dificultad (normal, difícil, pesadilla) y se pelea contra 4 enemigos y después el jefe.
// Cada pelea cuesta ENERGIA_POR_PELEA rayitos (de ENERGIA_DIARIA por día: dos mazmorras completas). Si perdés, seguís
// en el mismo rival y lo podés volver a intentar (gastando otra vez). Una vez por día se compran +100 rayitos con esmeraldas.
//  - Enemigos: oro y a veces una poción (cualquiera)
//  - Jefe: oro, esmeraldas (según la dificultad) y un cofre o un anillo, y la mazmorra termina
// Las dificultades más altas tienen rivales más fuertes y multiplican el premio.
class Mazmorra extends Model
{
    const NIVEL_MINIMO = 10;
    const ENERGIA_DIARIA = 100;
    const ENERGIA_POR_PELEA = 10;
    const ENERGIA_COMPRA = 100;
    const PRECIO_COMPRA = 1000; // esmeraldas
    const ENEMIGOS = 4;         // antes del jefe

    // stats: sobre el refuerzo de Misiones/Torre (un jugador equipado de su nivel). premio: multiplica el oro.
    // esmeraldas: las que da el jefe
    const DIFICULTADES = [
        'normal'    => ['nombre' => 'Normal',    'icono' => '🟢', 'stats' => 1.0,  'premio' => 1, 'esmeraldas' => 100],
        'dificil'   => ['nombre' => 'Difícil',   'icono' => '🟠', 'stats' => 1.25, 'premio' => 2, 'esmeraldas' => 200],
        'pesadilla' => ['nombre' => 'Pesadilla', 'icono' => '🔴', 'stats' => 1.5,  'premio' => 3, 'esmeraldas' => 400],
    ];
    const FACTOR_JEFE = 1.15;         // el jefe pega un poco más que los enemigos de su dificultad
    const ORO_ENEMIGO_POR_NIVEL = 14; // oro de un enemigo = nivel × esto × premio
    const ORO_JEFE_POR_NIVEL = 42;
    const CHANCE_POCION = 30;         // % de que un enemigo tire una poción

    protected $table = 'mazmorras';
    protected $fillable = ['personaje_id', 'energia', 'energia_dia', 'compra_dia', 'dificultad', 'rivales', 'paso', 'en_pelea', 'jefes_derrotados'];
    protected $casts = [
        'rivales'     => 'array',
        'en_pelea'    => 'boolean',
        'energia_dia' => 'date',
        'compra_dia'  => 'date',
    ];

    public function personaje()
    {
        return $this->belongsTo(Personaje::class);
    }

    // La fila del personaje (se crea la primera vez) con la energía del día ya recargada
    public static function de(int $personajeId): self
    {
        $mazmorra = self::firstOrCreate(['personaje_id' => $personajeId], ['energia' => self::ENERGIA_DIARIA, 'energia_dia' => self::hoy()]);
        $mazmorra->recargarEnergia();
        return $mazmorra;
    }

    // El día de la mazmorra cambia a la medianoche local del juego (la misma zona que el Mercado y la Caza).
    // Antes era la del servidor (UTC), que acá son las 21:00
    public static function hoy(): string
    {
        return now()->setTimezone(Caza::ZONA_HORARIA)->toDateString();
    }

    // Cada día vuelve a ENERGIA_DIARIA (si le quedaba más de lo comprado, lo conserva)
    // Si había gastado energía, le llega un aviso (campanita) de que está otra vez llena
    public function recargarEnergia(): void
    {
        if ($this->energia_dia?->toDateString() !== self::hoy()) {
            $estabaGastada = (int) $this->energia < self::ENERGIA_DIARIA;
            $this->energia = max((int) $this->energia, self::ENERGIA_DIARIA);
            $this->energia_dia = self::hoy();
            $this->save();
            if ($estabaGastada) {
                NotificacionJuego::avisar($this->personaje_id, '⚡', 'Tu energía de la Mazmorra se recargó: ' . $this->energia . '/' . self::ENERGIA_DIARIA . '. ¡Ya podés volver a entrar!');
            }
        }
    }

    // Al entrar al juego: si ya es otro día, recarga la energía de la Mazmorra (y avisa) sin tener que abrirla
    public static function recargarAlEntrar(int $personajeId): void
    {
        self::where('personaje_id', $personajeId)->where(fn ($q) => $q->whereNull('energia_dia')->orWhere('energia_dia', '!=', self::hoy()))
            ->first()?->recargarEnergia();
    }

    public function puedeComprar(): bool
    {
        return $this->compra_dia?->toDateString() !== self::hoy();
    }

    public function enCurso(): bool
    {
        return $this->dificultad !== null && ! empty($this->rivales);
    }

    public function datosDificultad(): array
    {
        return self::DIFICULTADES[$this->dificultad] ?? self::DIFICULTADES['normal'];
    }

    public function esJefe(?int $paso = null): bool
    {
        return ($paso ?? $this->paso) >= self::ENEMIGOS;
    }

    // Rival del paso actual: ['post_id' => .., 'escenario' => ..]
    public function rivalActual(): ?array
    {
        return $this->rivales[$this->paso] ?? null;
    }

    public function lugarRival(): string
    {
        return 'mazmorra-' . (isset(self::DIFICULTADES[$this->dificultad]) ? $this->dificultad : 'normal');
    }

    // El + con el que sale el rival de ese paso: el mismo durante toda la mazmorra (cambia al empezar otra)
    public function forjaRival(int $paso, int $nivel): int
    {
        return \App\Support\PoderRival::fija($this->lugarRival(), $nivel, "{$this->id}-{$paso}-" . json_encode($this->rivales));
    }

    // Stats × esto sobre el refuerzo de Misiones/Torre
    public function factorStats(?int $paso = null): float
    {
        return $this->datosDificultad()['stats'] * ($this->esJefe($paso) ? self::FACTOR_JEFE : 1);
    }

    public function oroPorVictoria(int $nivelRival): int
    {
        $porNivel = $this->esJefe() ? self::ORO_JEFE_POR_NIVEL : self::ORO_ENEMIGO_POR_NIVEL;
        return $nivelRival * $porNivel * $this->datosDificultad()['premio'];
    }

    // Anillos (joyas) del jefe: % de cada rareza según la dificultad (más difícil, más chance de legendario)
    const RAREZA_ANILLO = [
        'normal'    => ['normal' => 70, 'rara' => 25, 'legendaria' => 5],
        'dificil'   => ['normal' => 45, 'rara' => 40, 'legendaria' => 15],
        'pesadilla' => ['normal' => 20, 'rara' => 45, 'legendaria' => 35],
    ];

    // El nivel del cofre o del anillo que da un jefe de ese nivel
    public static function nivelPremio(int $nivel): int
    {
        return max(10, min(100, $nivel));
    }

    // Premio extra del jefe: un cofre de la Mazmorra (su chance de set sube con la dificultad, ver RecompensasTorre)
    // o un anillo con rareza (mitad y mitad). Mismo formato que los drops de pelea
    public function premioJefe(int $nivel): array
    {
        $nivel = self::nivelPremio($nivel);
        if (random_int(0, 1) === 0) {
            return \App\Support\RecompensasTorre::cofre($nivel, $this->datosDificultad()['nombre']);
        }
        $chances = self::RAREZA_ANILLO[$this->dificultad] ?? self::RAREZA_ANILLO['normal'];
        $tiro = random_int(1, array_sum($chances));
        foreach ($chances as $rareza => $peso) {
            $tiro -= $peso;
            if ($tiro <= 0) {
                break;
            }
        }
        return \App\Support\RecompensasTorre::joya($nivel, $rareza);
    }

    public function esmeraldasPorVictoria(): int
    {
        return $this->esJefe() ? $this->datosDificultad()['esmeraldas'] : 0;
    }

    // Los rivales que le tocan en esa dificultad: 4 enemigos de su nivel (hasta +4) y un jefe de +5 a +9, cada uno en un escenario.
    // Son siempre los mismos hasta que vence a un jefe, sube de nivel o cambia el día: así se ve al jefe antes de entrar y
    // abandonar no los cambia
    public function rivalesPara(Personaje $personaje, string $dificultad): array
    {
        $nivel = max(self::NIVEL_MINIMO, (int) $personaje->nivel);
        $semilla = implode('-', [$personaje->id, $dificultad, $nivel, self::hoy(), (int) $this->jefes_derrotados]);
        $posts = self::setsEntre($nivel, min(100, $nivel + 4), self::ENEMIGOS, $semilla)
            ->concat(self::setsEntre(min(100, $nivel + 5), min(100, $nivel + 9), 1, $semilla, true));

        $escenarios = collect(Mision::pluck('escenario'))->merge(TorrePiso::pluck('escenario'))->filter()->unique()
            ->sortBy(fn ($escenario) => md5("{$semilla}-{$escenario}"))->values();

        return $posts->values()->map(fn ($post, $i) => ['post_id' => $post->id, 'escenario' => $escenarios[$i % max(1, $escenarios->count())] ?? null])->all();
    }

    // Esta mazmorra como si estuviera frente al jefe de esa dificultad (sin guardar), para mostrarlo antes de entrar
    public function conJefeDe(Personaje $personaje, string $dificultad): self
    {
        return (clone $this)->fill(['dificultad' => $dificultad, 'rivales' => $this->rivalesPara($personaje, $dificultad), 'paso' => self::ENEMIGOS]);
    }

    public function empezar(Personaje $personaje, string $dificultad): void
    {
        $this->fill(['dificultad' => $dificultad, 'rivales' => $this->rivalesPara($personaje, $dificultad), 'paso' => 0, 'en_pelea' => false])->save();
    }

    // Sets normales (los de exploración; el scope de Post deja afuera rivales de misión, especiales y variantes) entre esos niveles
    // (si no alcanzan, se completan con los más cercanos). La semilla decide cuáles
    private static function setsEntre(int $desde, int $hasta, int $cantidad, string $semilla, bool $elMasFuerte = false)
    {
        $orden = fn ($post) => md5("{$semilla}-{$post->id}");
        $sets = Post::query()->whereBetween('nivel', [$desde, $hasta])->get(['id', 'nivel'])->sortBy($orden)->values();
        if ($elMasFuerte) {
            $sets = $sets->sortByDesc('nivel')->values();
        }
        if ($sets->count() < $cantidad) {
            $medio = intdiv($desde + $hasta, 2);
            $cercanos = Post::query()->whereNotIn('id', $sets->pluck('id'))
                ->orderByRaw('ABS(nivel - ?), id', [$medio])->limit($cantidad - $sets->count())->get(['id', 'nivel']);
            $sets = $sets->concat($cercanos);
        }
        return $sets->take($cantidad)->values();
    }

    // Las pociones que puede tirar un enemigo, en el formato de drop de la pelea:
    // 3 de 4 una de Poder (su rareza la decide App\Support\PocionPoder) y si no recuperación, búsqueda u oro. Muy rara vez, la de Esmeraldas
    const CHANCE_ESMERALDAS = 2; // % de las pociones que caen

    public static function pocionAlAzar(): array
    {
        $esmeraldas = ['nombre' => 'Poción de Esmeraldas', 'afecta' => 'diamante', 'multiplicador' => 1, 'imagen' => 'pocion-diamantes.png', 'descripcion' => 'Otorga 100 esmeraldas'];
        $p = random_int(1, 100) <= self::CHANCE_ESMERALDAS ? $esmeraldas : (rand(1, 4) <= 3 ? \App\Support\PocionPoder::alAzar() : collect([
            ['nombre' => 'Poción de Recuperacion', 'afecta' => 'recuperacion', 'multiplicador' => 15, 'imagen' => 'pocion-recuperacion.png', 'descripcion' => 'Recuperación de 15 segundos'],
            ['nombre' => 'Poción de Búsqueda', 'afecta' => 'drop_partes', 'multiplicador' => 1, 'imagen' => 'pocion-busqueda.png', 'descripcion' => '100% de probabilidad de drop'],
            ['nombre' => 'Poción de Oro', 'afecta' => 'oro', 'multiplicador' => 2, 'imagen' => 'pocion-oro.png', 'descripcion' => 'Duplica el oro de la próxima victoria'],
        ])->random());
        return [
            'tipo'        => 'pocion',
            'nombre'      => $p['nombre'],
            'stats'       => ['usos_restantes' => 1, 'usos_totales' => 1, 'multiplicador' => $p['multiplicador'], 'afecta' => $p['afecta']],
            'imagen'      => $p['imagen'],
            'descripcion' => $p['descripcion'],
            'nivel'       => 1,
            'requisitos'  => [],
            'origen_post_id' => null,
        ];
    }
}
