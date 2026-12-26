<?php

namespace App\Livewire\Concerns;

use App\Models\Personaje;
use App\Support\MiniPase;

// El mini pase de Misiones y Torre (reglas en App\Support\MiniPase). La sección que lo usa define seccionMiniPase()
trait ConMiniPase
{
    abstract protected function seccionMiniPase(): string;

    public function reclamarMiniPase()
    {
        $personaje = Personaje::whereKey($this->personajeId)->where('user_id', auth()->id())->first();
        if ($personaje) {
            $this->cobrarMiniPase($personaje);
        }
    }

    protected function cobrarMiniPase(Personaje $personaje): void
    {
        $cobrado = MiniPase::cobrar($personaje, $this->seccionMiniPase());
        if ($cobrado['premios']) {
            $this->dispatch('success', ['message' => '🎁 Recibiste: ' . MiniPase::texto($cobrado) . '.']);
            $this->dispatch('statsActualizados');
        }
    }

    protected function datosMiniPase(Personaje $personaje): array
    {
        $seccion = $this->seccionMiniPase();
        $datos = MiniPase::SECCIONES[$seccion];

        return [
            'avance'     => MiniPase::avance($personaje, $seccion),
            'hitos'      => MiniPase::hitos($seccion),
            'cobrado'    => (int) $personaje->{$datos['cobrado']},
            'pendientes' => MiniPase::pendientes($personaje, $seccion),
            'vuelta'     => (int) $personaje->{$datos['vuelta']},
            'unidad'     => $datos['unidad'],
        ];
    }
}
