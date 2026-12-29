<?php

namespace App\Livewire;

use App\Models\Objeto;
use App\Models\Personaje;
use App\Support\Equipamiento;
use Livewire\Attributes\Locked;
use Livewire\Component;

// Todos los equipamientos del juego (App\Support\Equipamiento), con las piezas que ya tiene el jugador marcadas.
// Se abre desde la ciudad, al lado de Personajes y Poderes. Lo que se toca adentro lo resuelve resources/js/equipos.js
class Equipos extends Component
{
    #[Locked]
    public int $personajeId;

    // Con qué + se muestran las piezas (solo para verlas: no cambia ningún objeto): sin forjar o donde cambian los reflejos
    const FORJAS = [0, 25, 50, 75, 100];

    public function mount(Personaje $personaje)
    {
        $this->personajeId = $personaje->id;
    }

    public function render()
    {
        // equipamiento => los tipos de pieza que tiene, puestos o guardados
        $tiene = Objeto::where('personaje_id', $this->personajeId)->whereIn('equipamiento', array_keys(Equipamiento::disponibles()))
            ->select('equipamiento', 'tipo')->distinct()->get()->groupBy('equipamiento')->map(fn ($piezas) => $piezas->pluck('tipo')->all());

        $equipos = Equipamiento::disponibles();

        return view('livewire.equipos', [
            'equipos' => $equipos,
            'tiene'   => $tiene,
            // Lo que usa equipos.js
            'datos'   => collect($equipos)->map(fn ($equipo, $clave) => [
                'nombre' => $equipo['nombre'],
                'texto'  => $equipo['texto'],
                'piezas' => $equipo['objetos'],
                'fotos'  => collect($equipo['objetos'])->map(fn ($nombre, $tipo) => Equipamiento::imagen($clave, $tipo)),
            ]),
        ]);
    }
}
