<?php

namespace App\Livewire;

use App\Models\Personaje;
use App\Support\Exploracion;
use Livewire\Attributes\Locked;
use Livewire\Component;

// En la Ciudad, abajo de la escena: lo que va pasando en la expedición y, al terminar, lo que encontró (App\Support\Exploracion)
class Hallazgos extends Component
{
    #[Locked]
    public int $personajeId;

    public function cerrar()
    {
        $personaje = Personaje::where('user_id', auth()->id())->find($this->personajeId);
        if ($personaje?->expedicion['cobrada'] ?? false) {
            $personaje->expedicion = null;
            $personaje->save();
        }
    }

    public function render()
    {
        $personaje = Personaje::where('user_id', auth()->id())->select('id', 'expedicion', 'exploracion_duracion', 'fin_exploracion')->find($this->personajeId);
        $expedicion = $personaje?->expedicion;
        $enCurso = $expedicion && ! $expedicion['cobrada'] && $personaje->exploracion_duracion > 0;

        return view('livewire.hallazgos', [
            'enCurso'   => $enCurso,
            'relato'    => $enCurso ? Exploracion::relato($personaje) : [],
            'hallazgos' => $expedicion && $expedicion['cobrada'] ? $expedicion['hallazgos'] : [],
        ]);
    }
}
