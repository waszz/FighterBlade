<?php

namespace App\Livewire;

use App\Models\Objeto;
use App\Models\Personaje;
use App\Support\Equipamiento;
use Livewire\Attributes\Locked;
use Livewire\Component;

// Todos los equipamientos del juego (App\Support\Equipamiento), con las piezas que ya tiene el jugador marcadas.
// Se abre desde la ciudad, al lado de Personajes y Poderes
class Equipos extends Component
{
    #[Locked]
    public int $personajeId;

    // Con qué + se muestran las piezas (solo para verlas: no cambia ningún objeto): sin forjar o donde cambian los reflejos
    const FORJAS = [0, 25, 50, 75, 100];

    #[Locked]
    public int $forja = 0;

    // La pieza abierta en grande: [equipamiento, tipo]
    #[Locked]
    public ?array $viendo = null;

    public function mount(Personaje $personaje)
    {
        $this->personajeId = $personaje->id;
    }

    public function verForja(int $forja)
    {
        $this->forja = in_array($forja, self::FORJAS, true) ? $forja : 0;
    }

    public function ver(string $clave, string $tipo)
    {
        $this->viendo = isset(Equipamiento::buscar($clave)['objetos'][$tipo]) ? [$clave, $tipo] : null;
    }

    public function cerrar()
    {
        $this->viendo = null;
    }

    public function render()
    {
        // equipamiento => los tipos de pieza que tiene, puestos o guardados
        $tiene = Objeto::where('personaje_id', $this->personajeId)->whereIn('equipamiento', array_keys(Equipamiento::disponibles()))
            ->select('equipamiento', 'tipo')->distinct()->get()->groupBy('equipamiento')->map(fn ($piezas) => $piezas->pluck('tipo')->all());

        return view('livewire.equipos', ['equipos' => Equipamiento::disponibles(), 'tiene' => $tiene]);
    }
}
