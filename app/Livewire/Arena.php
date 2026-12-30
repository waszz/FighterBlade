<?php

namespace App\Livewire;

use App\Models\Arena as ArenaModelo;
use App\Models\ArenaPelea;
use App\Models\ArenaSemana;
use App\Models\Personaje;
use App\Support\TiendaArena;
use Livewire\Attributes\Locked;
use Livewire\Component;

// Sección Arena: el equipo de 5 sets, los rivales, el resultado de cada enfrentamiento y el ranking. Ver App\Models\Arena
class Arena extends Component
{
    const PESTANAS = ['pelear' => 'Pelear', 'tienda' => 'Tienda', 'ranking' => 'Ranking'];

    #[Locked]
    public $personajeId;
    #[Locked]
    public string $pestana = 'pelear';
    // El lugar del equipo para el que se está eligiendo un set (0 a 4)
    #[Locked]
    public ?int $eligiendo = null;
    // El enfrentamiento que se está viendo, y cuál de sus peleas
    #[Locked]
    public ?int $resultadoId = null;
    #[Locked]
    public ?int $dueloAbierto = null;
    // Recién jugado: los resultados van apareciendo de a uno
    #[Locked]
    public bool $reciente = false;

    // El equipo del ranking que se está mirando
    #[Locked]
    public ?int $viendoId = null;

    // $rival: viene del Ranking, con su equipo abierto
    public function mount($personaje, $rival = null)
    {
        $this->personajeId = $personaje->id;
        if ($rival) {
            $this->pestana = 'ranking';
            $this->verEquipo($rival);
        }
    }

    public function ver($pestana)
    {
        $this->pestana = is_string($pestana) && isset(self::PESTANAS[$pestana]) ? $pestana : 'pelear';
        $this->eligiendo = null;
    }

    // Solo los que están en el ranking
    public function verEquipo($id)
    {
        $this->viendoId = ArenaModelo::ranking()->has((int) $id) ? (int) $id : null;
    }

    public function cerrarEquipo()
    {
        $this->viendoId = null;
    }

    private function personaje(): Personaje
    {
        return Personaje::where('user_id', auth()->id())->findOrFail($this->personajeId);
    }

    // Los 5 lugares como están guardados; si nunca lo armó, los mejores que tiene
    private function guardado(ArenaModelo $arena, $sets): array
    {
        $ids = $arena->equipo ?? ArenaModelo::mejores($this->personaje(), $sets);

        return array_map(fn ($id) => $sets->has($id) ? $id : null, array_pad($ids, ArenaModelo::SETS, null));
    }

    private function cambiarEquipo(callable $cambio): void
    {
        $personaje = $this->personaje();
        $sets = ArenaModelo::setsDe($personaje);
        $arena = ArenaModelo::de($personaje);
        $arena->guardarEquipo($cambio($this->guardado($arena, $sets), $sets));
        $this->eligiendo = null;
    }

    public function elegirLugar($lugar)
    {
        $lugar = (int) $lugar;
        $this->eligiendo = $lugar === $this->eligiendo || $lugar < 0 || $lugar >= ArenaModelo::SETS ? null : $lugar;
    }

    // Pone un set en el lugar elegido (0 lo deja vacío). Si ya estaba en otro lugar, se cambian entre ellos
    public function ponerSet($setId)
    {
        $lugar = $this->eligiendo;
        if ($lugar === null) {
            return;
        }
        $this->cambiarEquipo(function ($ids, $sets) use ($lugar, $setId) {
            $setId = $sets->has((int) $setId) ? (int) $setId : null;
            $otro = $setId ? array_search($setId, $ids) : false;
            if ($otro !== false) {
                $ids[$otro] = $ids[$lugar];
            }
            $ids[$lugar] = $setId;

            return $ids;
        });
    }

    // Cambia dos sets de lugar entre ellos (al arrastrar uno sobre el otro)
    public function cambiarLugar($de, $a)
    {
        [$de, $a] = [(int) $de, (int) $a];
        if ($de === $a || min($de, $a) < 0 || max($de, $a) >= ArenaModelo::SETS) {
            return;
        }
        $this->cambiarEquipo(function ($ids) use ($de, $a) {
            [$ids[$de], $ids[$a]] = [$ids[$a], $ids[$de]];

            return $ids;
        });
    }

    public function ponerMejores()
    {
        $this->cambiarEquipo(fn ($ids, $sets) => ArenaModelo::mejores($this->personaje(), $sets));
    }

    public function pelear($rivalId)
    {
        $this->mostrar(ArenaModelo::pelear($this->personaje(), (int) $rivalId));
    }

    public function revancha($id)
    {
        $this->mostrar(ArenaModelo::revancha($this->personaje(), (int) $id));
    }

    // Cambia medallas por un premio de la tienda
    public function canjear($que)
    {
        $r = TiendaArena::canjear((int) $this->personajeId, is_string($que) ? $que : '');
        if (isset($r['error'])) {
            $this->dispatch('error', ['message' => $r['error']]);

            return;
        }
        $this->dispatch('success', ['message' => $r['mensaje']]);
        $this->dispatch('statsActualizados');
    }

    private function mostrar(ArenaPelea|string $resultado): void
    {
        if (is_string($resultado)) {
            $this->dispatch('error', ['message' => $resultado]);

            return;
        }
        $this->resultadoId = $resultado->id;
        $this->dueloAbierto = null;
        $this->eligiendo = null;
        $this->viendoId = null;
        $this->reciente = true;
    }

    // Un enfrentamiento del historial, solo los propios
    public function verResultado($id)
    {
        $this->resultadoId = ArenaPelea::where(fn ($q) => $q->where('atacante_id', $this->personajeId)->orWhere('defensor_id', $this->personajeId))->whereKey((int) $id)->value('id');
        $this->dueloAbierto = null;
        $this->reciente = false;
    }

    public function verDuelo($cual)
    {
        $this->dueloAbierto = $this->dueloAbierto === (int) $cual ? null : (int) $cual;
        $this->reciente = false;
    }

    public function cerrarResultado()
    {
        $this->reset('resultadoId', 'dueloAbierto', 'reciente');
    }

    public function render()
    {
        try {
            ArenaSemana::actualizar();
        } catch (\Throwable $e) {
            report($e);
        }
        $personaje = $this->personaje();
        $arena = ArenaModelo::de($personaje)->setRelation('personaje', $personaje);
        $sets = ArenaModelo::setsDe($personaje);
        $lugares = $arena->lugares($sets);
        $arena->anotarPoder($lugares);

        $resultado = $this->resultadoId ? ArenaPelea::with('atacante', 'defensor')->find($this->resultadoId) : null;
        $novato = $personaje->esNovato();
        // Con un resultado en pantalla, o en otra pestaña, los rivales no se ven: no hace falta buscarlos
        $rivales = $resultado || $novato || $this->pestana !== 'pelear' ? collect() : $arena->rivalesOfrecidos()->map(fn ($rival) => $this->datosRival($arena, $rival));
        $viendo = $this->viendoId && ! $resultado ? ArenaModelo::with('personaje')->where('personaje_id', $this->viendoId)->first() : null;
        $ranking = ArenaModelo::ranking();
        $jugadores = Personaje::with(['clan', 'post', 'equipo', 'entrenamiento', 'accesorio'])->whereIn('id', $ranking->keys())->get()->keyBy('id');

        return view('livewire.arena', [
            'personaje' => $personaje, 'arena' => $arena, 'sets' => $sets, 'lugares' => $lugares, 'rivales' => $rivales, 'resultado' => $resultado, 'novato' => $novato,
            'historial' => ArenaPelea::with('atacante', 'defensor')
                ->where(fn ($q) => $q->where('atacante_id', $personaje->id)->orWhere('defensor_id', $personaje->id))->latest('id')->take(10)->get(),
            'ranking' => $ranking->filter(fn ($fila, $id) => $jugadores->has($id))->map(fn ($fila, $id) => $jugadores[$id]->filaRanking(self::datoRanking((int) $fila->puntos), $id === $personaje->id))->values(),
            'viendo' => $viendo?->personaje ? $this->datosRival($arena, $viendo) + ['motivo' => $arena->motivoNoAtacar($viendo->personaje_id)] : null,
            'comprados' => $this->pestana === 'tienda' ? $personaje->cosmeticosComprados() : [],
            'campeon' => $this->pestana === 'ranking' ? Personaje::find(ArenaSemana::campeonActual()?->campeon_id) : null,
            'puesto' => ($p = $ranking->keys()->search($personaje->id)) === false ? null : $p + 1,
        ]);
    }

    private function datosRival(ArenaModelo $arena, ArenaModelo $rival): array
    {
        $suyos = $rival->lugares();
        $rival->anotarPoder($suyos);

        return [
            'arena' => $rival, 'personaje' => $rival->personaje, 'poder' => $suyos->sum('poder'),
            // De más fuerte a más débil: el orden en que pelean no se muestra
            'sets' => $suyos->sortByDesc('poder')->values(),
            'gana' => ArenaModelo::cambio((int) $arena->puntos, (int) $rival->puntos, true),
            'pierde' => abs(ArenaModelo::cambio((int) $arena->puntos, (int) $rival->puntos, false)),
        ];
    }

    // "1.120 · Plata", con el color de la liga
    public static function datoRanking(int $puntos): \Illuminate\Support\HtmlString
    {
        $liga = ArenaModelo::liga($puntos);

        return new \Illuminate\Support\HtmlString('<span class="' . $liga['texto'] . '">' . number_format($puntos, 0, ',', '.') . ' · ' . $liga['nombre'] . '</span>');
    }
}
