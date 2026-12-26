<?php

namespace App\Livewire;

use App\Models\Caza;
use App\Models\Mision;
use App\Models\Personaje;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class Misiones extends Component
{
    use Concerns\ConMiniPase;

    public $personajeId;
    // Misión cuyo rival se ve en el modal (tocando su card)
    public $rivalModalId = null;

    public function mount($personaje)
    {
        $this->personajeId = $personaje->id;
    }

    protected function seccionMiniPase(): string
    {
        return 'misiones';
    }

    // Modal del rival: solo de las misiones ya ganadas o de la siguiente (las bloqueadas siguen siendo "???")
    public function verRival($misionId)
    {
        $siguiente = Mision::siguientePara($this->personajeId);
        $hecha = DB::table('mision_personaje')->where('personaje_id', $this->personajeId)->where('mision_id', $misionId)->exists();
        if ($hecha || ($siguiente && $siguiente->id == $misionId)) {
            $this->rivalModalId = (int) $misionId;
        }
    }

    // Pelear contra el rival de la siguiente misión de la escalera
    public function pelear($misionId)
    {
        $personaje = Personaje::with('estadosTemporales')->find($this->personajeId);
        if (! $personaje || $personaje->user_id !== auth()->id()) {
            return;
        }

        $mision = Mision::find($misionId);
        $siguiente = Mision::siguientePara($personaje->id);
        if (! $mision || ! $siguiente || $mision->id !== $siguiente->id) {
            $this->dispatch('error', ['message' => 'Primero tenés que ganar las misiones anteriores.']);
            return;
        }

        if ($motivo = $this->motivoBloqueo($personaje)) {
            $this->dispatch('error', ['message' => $motivo]);
            return;
        }

        $personaje->mision_activa_id  = $mision->id;
        $personaje->enemigo_actual_id = $mision->post_id;
        $personaje->save();

        session([
            'enemigo'        => ['id' => $mision->post_id],
            'combate_activo' => true,
        ]);

        $this->dispatch('cambiarSeccion', nuevaSeccion: 'inicio');
    }

    // Mismas restricciones que para explorar o cazar
    private function motivoBloqueo(Personaje $personaje): ?string
    {
        if ($personaje->estaEntrenando()) {
            return Personaje::MENSAJE_ENTRENANDO;
        }
        // Aturdido o Paralizado no dejan pelear (Congelado sí: solo impide viajar). Ver Personaje::ESTADOS_QUE_BLOQUEAN
        if ($estado = $personaje->estadoQueBloquea('pelear')) {
            return "No podés pelear porque estás $estado.";
        }
        if ($personaje->viajando_hasta && now()->lt($personaje->viajando_hasta)) {
            return 'Estás viajando. Peleá cuando llegues.';
        }
        if ($personaje->fin_exploracion && now()->lt($personaje->fin_exploracion)) {
            return $personaje->exploracion_duracion > 0
                ? 'Estás de expedición. Terminá la expedición antes de pelear.'
                : 'Te estás recuperando. Esperá para pelear.';
        }
        // En combate: enemigo guardado, o marca de combate con un enemigo cargado en la sesión
        if ($personaje->enemigo_actual_id || (session('combate_activo') === true && session()->has('enemigo'))) {
            return 'Terminá tu combate actual antes de pelear.';
        }
        if (Caza::activaDe($personaje->id)) {
            return 'Tenés una caza en curso. Terminala antes de pelear.';
        }

        return null;
    }

    // Todas las misiones completadas: se empiezan otra vez desde la primera, con rivales de nivel 101, 102... (Explorar::nivelRivalVuelta).
    // Sus premios se vuelven a ganar
    public function empezarDeNuevo()
    {
        $personaje = Personaje::find($this->personajeId);
        if (! $personaje || $personaje->user_id !== auth()->id() || $personaje->mision_activa_id) {
            return;
        }
        if (Mision::siguientePara($personaje->id)) {
            $this->dispatch('error', ['message' => 'Primero completá todas las misiones.']);
            return;
        }
        // Los premios que le quedaban sin reclamar los cobra ahora
        $this->cobrarMiniPase($personaje);
        DB::table('mision_personaje')->where('personaje_id', $personaje->id)->delete();
        $personaje->refresh();
        $personaje->premio_misiones = 0;
        $personaje->misiones_vuelta = (int) $personaje->misiones_vuelta + 1;
        $personaje->save();
        $this->dispatch('success', ['message' => '¡Vuelta ' . ($personaje->misiones_vuelta + 1) . ' de las Misiones! Los rivales son más fuertes.']);
    }

    public function render()
    {
        $personaje = Personaje::find($this->personajeId);
        $completadas = DB::table('mision_personaje')->where('personaje_id', $this->personajeId)->pluck('mision_id')->all();
        $siguiente = Mision::siguientePara($this->personajeId);
        $misionModal = $this->rivalModalId ? Mision::with('rival.poderesRival')->find($this->rivalModalId) : null;

        // Misiones que se ven: unas cuantas ganadas, la siguiente y las próximas (bloqueadas), como los pisos de la Torre.
        // Antes se cargaban las 86 con su escenario y el gif del rival: la sección andaba muy lenta
        $total = Mision::count();
        $posicion = $siguiente ? Mision::where('orden', '<', $siguiente->orden)->count() : $total; // misiones antes de la siguiente
        $desde = max(0, $posicion - 3);
        $misiones = Mision::with('rival.poderesRival')->orderBy('orden')->skip($desde)->take(10)->get();

        // Con qué + sale el rival de una misión y los stats con los que pelea
        $datosRival = function (Mision $mision, int $lugarEnLista) use ($personaje) {
            if (! $mision->rival || ! $personaje) {
                return ['forja' => null, 'stats' => []];
            }
            $nivelVuelta = Explorar::nivelRivalVuelta((int) $personaje->misiones_vuelta, $lugarEnLista);
            $forja = $mision->forjaRival($personaje, $nivelVuelta ?? (int) $mision->rival->nivel);
            return ['forja' => $forja, 'stats' => Explorar::statsRivalMisionTorre($mision->rival, 'mision', $forja, 1.0, $nivelVuelta)];
        };

        return view('livewire.misiones', [
            'rivalModal'      => $misionModal?->rival,
            'escenarioModal'  => $misionModal?->escenario,
            'nivelRivalModal' => $misionModal ? Explorar::nivelRivalVuelta((int) $personaje?->misiones_vuelta, Explorar::posicionMision($misionModal)) : null,
            'forjaRivalModal' => $misionModal ? $datosRival($misionModal, Explorar::posicionMision($misionModal))['forja'] : null,
            'statsRivalModal' => $misionModal ? $datosRival($misionModal, Explorar::posicionMision($misionModal))['stats'] : [],
            'datosRivales'    => $misiones->values()->filter(fn ($m, $i) => $desde + $i <= $posicion)
                ->mapWithKeys(fn ($m, $i) => [$m->id => $datosRival($m, $desde + $i + 1)]),
            'vuelta'          => (int) $personaje?->misiones_vuelta + 1,
            'miniPase'        => $this->datosMiniPase($personaje),
            'recuperacion' => $personaje?->segundosRecuperacion() ?? 0,
            'misiones'    => $misiones,
            'total'       => $total,
            'desde'       => $desde,
            'completadas' => array_flip($completadas),
            'siguiente'   => $siguiente,
        ]);
    }
}
