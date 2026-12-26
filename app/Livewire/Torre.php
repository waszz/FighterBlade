<?php

namespace App\Livewire;

use App\Models\Caza;
use App\Models\Personaje;
use App\Models\TorrePiso;
use Livewire\Component;

// Torre: se sube de a un piso peleando contra su rival (set normal o especial) en su zona
class Torre extends Component
{
    use Concerns\ConMiniPase;

    public $personajeId;
    // Piso cuyo rival se ve en el modal (tocando su card)
    public $rivalModalId = null;

    public function mount($personaje)
    {
        $this->personajeId = $personaje->id;
    }

    protected function seccionMiniPase(): string
    {
        return 'torre';
    }

    // Modal del rival: solo de los pisos superados o del actual (los de más arriba siguen siendo "???")
    public function verRival($piso)
    {
        $personaje = Personaje::find($this->personajeId);
        if ($personaje && (int) $piso >= 1 && (int) $piso <= (TorrePiso::siguientePara($personaje)?->piso ?? (int) $personaje->torre_piso)) {
            $this->rivalModalId = (int) $piso;
        }
    }

    // Torre terminada: empieza otra vez desde el piso 1, con rivales de nivel 101, 102... (ver Explorar::nivelRivalVuelta)
    public function empezarDeNuevo()
    {
        $personaje = Personaje::find($this->personajeId);
        if (! $personaje || $personaje->user_id !== auth()->id() || $personaje->torre_piso_activo) {
            return;
        }
        if (TorrePiso::siguientePara($personaje)) {
            $this->dispatch('error', ['message' => 'Primero llegá a la cima de la Torre.']);
            return;
        }
        // Los premios que le quedaban sin reclamar los cobra ahora
        $this->cobrarMiniPase($personaje);
        $personaje->refresh();
        $personaje->premio_torre = 0;
        $personaje->torre_piso = 0;
        $personaje->torre_vuelta = (int) $personaje->torre_vuelta + 1;
        $personaje->save();
        $this->dispatch('success', ['message' => '¡Vuelta ' . ($personaje->torre_vuelta + 1) . ' de la Torre! Los rivales son más fuertes.']);
    }

    // Pelear contra el rival del piso que le toca
    public function subir()
    {
        $personaje = Personaje::with('estadosTemporales')->find($this->personajeId);
        if (! $personaje || $personaje->user_id !== auth()->id()) {
            return;
        }
        if ($personaje->nivel < TorrePiso::NIVEL_MINIMO) {
            $this->dispatch('error', ['message' => 'Necesitás nivel ' . TorrePiso::NIVEL_MINIMO . ' para entrar a la Torre.']);
            return;
        }

        $piso = TorrePiso::siguientePara($personaje);
        if (! $piso) {
            $this->dispatch('success', ['message' => '¡Ya llegaste a la cima de la Torre!']);
            return;
        }

        if ($motivo = $this->motivoBloqueo($personaje)) {
            $this->dispatch('error', ['message' => $motivo]);
            return;
        }

        $personaje->torre_piso_activo = $piso->piso;
        $personaje->enemigo_actual_id = $piso->post_id;
        $personaje->save();

        session([
            'enemigo'        => ['id' => $piso->post_id],
            'combate_activo' => true,
        ]);

        $this->dispatch('cambiarSeccion', nuevaSeccion: 'inicio');
    }

    // Mismas restricciones que Misiones y Caza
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
        if ($personaje->enemigo_actual_id || (session('combate_activo') === true && session()->has('enemigo'))) {
            return 'Terminá tu combate actual antes de pelear.';
        }
        if (Caza::activaDe($personaje->id)) {
            return 'Tenés una caza en curso. Terminala antes de pelear.';
        }

        return null;
    }

    public function render()
    {
        $personaje = Personaje::find($this->personajeId);
        $superado = (int) ($personaje->torre_piso ?? 0);
        $total = (int) TorrePiso::max('piso');
        $actual = $personaje ? (TorrePiso::siguientePara($personaje)?->piso ?? $total) : 1;

        // Pisos que se ven: unos cuantos superados abajo, el actual y los próximos arriba (bloqueados)
        $desde = max(1, $actual - 3);
        $hasta = min($total, $actual + 6);
        $pisos = TorrePiso::with('rival.poderesRival')->whereBetween('piso', [$desde, $hasta])->orderByDesc('piso')->get();

        $pisoModal = $this->rivalModalId ? TorrePiso::with('rival.poderesRival')->where('piso', $this->rivalModalId)->first() : null;

        // Con qué + sale el rival de un piso y los stats con los que pelea
        $datosRival = function (TorrePiso $piso) use ($personaje) {
            if (! $piso->rival) {
                return ['forja' => null, 'stats' => []];
            }
            $nivelVuelta = Explorar::nivelRivalVuelta((int) $personaje->torre_vuelta, (int) $piso->piso);
            $forja = $piso->forjaRival($personaje, $nivelVuelta ?? (int) $piso->rival->nivel);
            return ['forja' => $forja, 'stats' => Explorar::statsRivalMisionTorre($piso->rival, 'torre', $forja, 1.0, $nivelVuelta)];
        };

        return view('livewire.torre', [
            'rivalModal'      => $pisoModal?->rival,
            'escenarioModal'  => $pisoModal?->escenario,
            'nivelRivalModal' => $pisoModal ? Explorar::nivelRivalVuelta((int) $personaje->torre_vuelta, (int) $pisoModal->piso) : null,
            'forjaRivalModal' => $pisoModal ? $datosRival($pisoModal)['forja'] : null,
            'statsRivalModal' => $pisoModal ? $datosRival($pisoModal)['stats'] : [],
            'datosRivales'    => $pisos->where('piso', '<=', $actual)->mapWithKeys(fn ($p) => [$p->piso => $datosRival($p)]),
            'vuelta'          => (int) $personaje->torre_vuelta + 1,
            'miniPase'        => $this->datosMiniPase($personaje),
            'personaje'    => $personaje,
            'pisos'        => $pisos,
            'superado'     => $superado,
            'actual'       => $actual,
            'total'        => $total,
            'terminada'    => $superado >= $total && $total > 0,
            'recuperacion' => $personaje?->segundosRecuperacion() ?? 0,
            'nivelMinimo'  => TorrePiso::NIVEL_MINIMO,
        ]);
    }
}
