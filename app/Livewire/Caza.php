<?php

namespace App\Livewire;

use App\Models\BestiaSemanal;
use App\Models\Caza as CazaModel;
use App\Models\Personaje;
use App\Models\Post;
use App\Support\CanjeCaza;
use App\Support\Cazador;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;

// Cacería de Bestias: las reglas están en App\Models\Caza, los canjes en App\Support\CanjeCaza, el bestiario y el rango en
// App\Support\Cazador y la bestia de la semana en App\Models\BestiaSemanal
class Caza extends Component
{
    const PESTANAS = ['caceria' => 'Cacería', 'semanal' => 'Bestia de la semana', 'bestiario' => 'Bestiario', 'canje' => 'Cambiar trofeos'];

    #[Locked]
    public $personajeId;

    public string $pestana = 'caceria';

    // Preparación
    public bool $carnada = false;
    public bool $trampa = false;

    // Lo que pasó con la última pista, para mostrarlo arriba de las siguientes
    #[Locked]
    public ?array $ultimo = null;

    // Canje: la parte elegida
    public $setId = null;
    public $parte = 'equipo';
    public $rareza = 'comun';

    public function mount($personaje)
    {
        $this->personajeId = $personaje->id;
    }

    public function ver($pestana)
    {
        $this->pestana = is_string($pestana) && isset(self::PESTANAS[$pestana]) ? $pestana : 'caceria';
    }

    private function mio(): ?Personaje
    {
        return Personaje::where('user_id', auth()->id())->lockForUpdate()->find($this->personajeId);
    }

    public function salir()
    {
        $error = DB::transaction(function () {
            $personaje = $this->mio();
            if (! $personaje) {
                return 'Personaje no encontrado.';
            }
            if ($motivo = $this->motivoBloqueo($personaje)) {
                return $motivo;
            }
            if ($this->carnada && CazaModel::cuantosPeces($personaje) < CazaModel::COSTO_CARNADA) {
                return 'Te faltan peces para la carnada.';
            }
            if ($this->trampa && $personaje->hierbas < CazaModel::COSTO_TRAMPA) {
                return 'Te faltan hierbas para la trampa.';
            }
            CazaModel::recargarCargas($personaje);
            if ($personaje->caza_cargas < 1) {
                return 'No te quedan cacerías. Esperá a que vuelva una o comprala.';
            }
            $bestias = CazaModel::posts();
            if ($bestias->isEmpty()) {
                return 'Todavía no hay bestias para cazar.';
            }

            $personaje->caza_cargas--;
            if ($personaje->caza_cargas < CazaModel::CARGAS_MAX && ! $personaje->caza_cargas_desde) {
                $personaje->caza_cargas_desde = now();
            }
            if ($this->carnada) {
                CazaModel::usarPeces($personaje, CazaModel::COSTO_CARNADA);
            }
            if ($this->trampa) {
                $personaje->hierbas -= CazaModel::COSTO_TRAMPA;
            }
            $personaje->save();

            $bestia = $bestias->keys()->random();
            CazaModel::create([
                'personaje_id' => $personaje->id,
                'post_id'      => $bestias[$bestia]->id,
                'bestia'       => $bestia,
                'rareza'       => CazaModel::rarezaAlAzar($this->carnada),
                'nivel'        => max(1, (int) $personaje->nivel),
                'carnada'      => $this->carnada,
                'trampa'       => $this->trampa,
                'pasos'        => CazaModel::armarRastro((int) $personaje->nivel),
            ]);

            return null;
        }, 3);

        if ($error) {
            $this->dispatch('error', ['message' => $error]);
            return;
        }
        $this->reset('carnada', 'trampa', 'ultimo');
    }

    // $paso: el que estaba en pantalla, así dos toques seguidos no eligen también en el siguiente
    public function seguir($paso, $cual)
    {
        $resultado = DB::transaction(function () use ($paso, $cual) {
            $personaje = $this->mio();
            $caza = $personaje ? CazaModel::activaDe($personaje->id) : null;
            if (! $caza || $caza->estado !== 'rastro' || $caza->paso !== (int) $paso || ! isset($caza->pasos[$caza->paso]['pistas'][(int) $cual])) {
                return null;
            }

            return $caza->seguir((int) $cual, $personaje);
        }, 3);

        if ($resultado) {
            $this->ultimo = $resultado;
            if ($resultado['premio']) {
                $this->dispatch('statsActualizados');
            }
        }
    }

    // La bestia pasa a ser el enemigo actual y se pelea en la Ciudad
    public function enfrentar()
    {
        $personaje = Personaje::where('user_id', auth()->id())->find($this->personajeId);
        $caza = $personaje ? CazaModel::activaDe($personaje->id) : null;

        if (! $caza || $caza->estado === 'rastro') {
            $this->dispatch('error', ['message' => 'Todavía estás siguiendo el rastro.']);
            return;
        }
        if ($personaje->enemigo_actual_id && (int) $personaje->enemigo_actual_id !== (int) $caza->post_id) {
            $this->dispatch('error', ['message' => 'Terminá tu combate actual antes de enfrentar a la bestia.']);
            return;
        }
        if ($personaje->fin_exploracion && now()->lt($personaje->fin_exploracion)) {
            $this->dispatch('error', ['message' => 'Te estás recuperando. Esperá para enfrentar a la bestia.']);
            return;
        }
        if ($estado = $personaje->estadoQueBloquea('pelear')) {
            $this->dispatch('error', ['message' => "No podés pelear porque estás $estado."]);
            return;
        }

        $caza->update(['estado' => 'lista']);
        $this->aPelear($personaje, $caza);
    }

    // La bestia de la semana se pelea directo, sin rastro. El intento se gasta al empezar
    public function enfrentarSemanal()
    {
        $semana = BestiaSemanal::actual();
        $r = DB::transaction(function () use ($semana) {
            $personaje = $this->mio();
            if (! $personaje) {
                return 'Personaje no encontrado.';
            }
            if ($motivo = $this->motivoBloqueo($personaje)) {
                return $motivo;
            }
            if ($semana->intentosDe($personaje->id)->count() >= BestiaSemanal::INTENTOS) {
                return 'Ya usaste tus intentos de esta semana.';
            }
            $post = CazaModel::posts()[$semana->bestia] ?? null;
            if (! $post) {
                return 'Todavía no hay bestias para cazar.';
            }

            return [$personaje, CazaModel::create([
                'personaje_id' => $personaje->id,
                'post_id'      => $post->id,
                'bestia'       => $semana->bestia,
                'rareza'       => 'ancestral',
                'nivel'        => max(1, (int) $personaje->nivel),
                'pasos'        => [],
                'estado'       => 'lista',
                'semanal_id'   => $semana->id,
            ])];
        }, 3);

        if (is_string($r)) {
            $this->dispatch('error', ['message' => $r]);
            return;
        }
        $this->aPelear(...$r);
    }

    private function aPelear(Personaje $personaje, CazaModel $caza): void
    {
        $personaje->enemigo_actual_id = $caza->post_id;
        $personaje->save();

        session([
            'enemigo'        => ['id' => $caza->post_id],
            'combate_activo' => true,
        ]);

        $this->dispatch('cambiarSeccion', nuevaSeccion: 'inicio');
    }

    public function abandonar()
    {
        $caza = CazaModel::activaDe($this->personajeId);
        if ($caza && $caza->estado !== 'lista' && $caza->personaje?->user_id === auth()->id()) {
            $caza->update(['estado' => 'perdida']);
            $this->ultimo = null;
            $this->dispatch('success', ['message' => 'Dejaste ir a la bestia.']);
        }
    }

    public function comprarCarga()
    {
        $error = DB::transaction(function () {
            $personaje = $this->mio();
            if (! $personaje) {
                return 'Personaje no encontrado.';
            }
            if ($personaje->diamante < CazaModel::COSTO_CARGA_DIAMANTES) {
                return 'No tenés suficientes esmeraldas.';
            }

            CazaModel::recargarCargas($personaje);
            $personaje->diamante -= CazaModel::COSTO_CARGA_DIAMANTES;
            $personaje->caza_cargas++;
            if ($personaje->caza_cargas >= CazaModel::CARGAS_MAX) {
                $personaje->caza_cargas_desde = null;
            }
            $personaje->save();

            return null;
        }, 3);

        $this->dispatch($error ? 'error' : 'success', ['message' => $error ?? 'Compraste una cacería más.']);
        if (! $error) {
            $this->dispatch('statsActualizados');
        }
    }

    public function canjear($que)
    {
        $r = CanjeCaza::canjear((int) $this->personajeId, (string) $que, is_scalar($this->setId) ? (int) $this->setId : null, is_string($this->parte) ? $this->parte : null, is_string($this->rareza) ? $this->rareza : null);
        if (isset($r['error'])) {
            $this->dispatch('error', ['message' => $r['error']]);
            return;
        }
        $this->dispatch('success', ['message' => "¡Canjeaste tus trofeos por {$r['nombre']}!"]);
        $this->dispatch('statsActualizados');
    }

    // Mismas restricciones que para explorar
    private function motivoBloqueo(Personaje $personaje): ?string
    {
        if ($personaje->estaEntrenando()) {
            return Personaje::MENSAJE_ENTRENANDO;
        }
        if (CazaModel::activaDe($personaje->id)) {
            return 'Ya estás en una cacería.';
        }
        // Aturdido o Paralizado no dejan pelear (Congelado sí: solo impide viajar). Ver Personaje::ESTADOS_QUE_BLOQUEAN
        if ($estado = $personaje->estadoQueBloquea('pelear')) {
            return "No podés cazar porque estás $estado.";
        }
        if ($personaje->viajando_hasta && now()->lt($personaje->viajando_hasta)) {
            return 'Estás viajando. Cazá cuando llegues.';
        }
        if ($personaje->fin_exploracion && now()->lt($personaje->fin_exploracion)) {
            return $personaje->exploracion_duracion > 0
                ? 'Estás de expedición. Terminá la expedición antes de cazar.'
                : 'Te estás recuperando. Esperá para salir a cazar.';
        }
        // En combate: enemigo guardado, o marca de combate con un enemigo cargado en la sesión
        if ($personaje->enemigo_actual_id || $personaje->mision_activa_id || $personaje->torre_piso_activo
            || (session('combate_activo') === true && session()->has('enemigo'))) {
            return 'Terminá tu combate actual antes de cazar.';
        }

        return null;
    }

    public function render()
    {
        $personaje = Personaje::with('ciudadActual', 'mascota')->find($this->personajeId);

        CazaModel::recargarCargas($personaje);
        if ($personaje->isDirty(['caza_cargas', 'caza_cargas_desde'])) {
            $personaje->save();
        }

        $caza = CazaModel::activaDe($personaje->id);
        $rastreadora = CazaModel::tieneRastreadora($personaje);
        $sets = $this->pestana === 'canje' ? CanjeCaza::sets($personaje)->orderByDesc('nivel')->orderBy('titulo')->get() : collect();
        $set = $sets->firstWhere('id', is_scalar($this->setId) ? (int) $this->setId : 0) ?? $sets->first();
        $this->setId = $set?->id;
        if (! is_string($this->parte) || ! isset(CanjeCaza::TIPOS[$this->parte])) {
            $this->parte = 'equipo';
        }
        if (! is_string($this->rareza) || ! isset(CanjeCaza::PARTES[$this->rareza])) {
            $this->rareza = 'comun';
        }

        return view('livewire.caza', [
            'personaje'    => $personaje,
            'ciudad'       => $personaje->ciudadActual,
            'caza'         => $caza,
            'pistas'       => $caza?->pistas($rastreadora) ?? [],
            'rastreadora'  => $rastreadora,
            'peces'        => CazaModel::cuantosPeces($personaje),
            'recuperacion' => $personaje->segundosRecuperacion(),
            'proximaCarga' => CazaModel::segundosProximaCarga($personaje),
            'vencidas'     => Cazador::vencidas($personaje->id),
            'rango'        => Cazador::rango((int) $personaje->puntos_cazador),
            'semana'       => $semana = $this->pestana === 'semanal' ? BestiaSemanal::actual() : null,
            'intentos'     => $semana?->intentosDe($personaje->id),
            'ranking'      => $semana?->ranking(),
            'sets'         => $sets,
            'set'          => $set,
        ]);
    }
}
