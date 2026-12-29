<?php

namespace App\Livewire;

use App\Models\Personaje;
use App\Support\Actividades as Reglas;
use Livewire\Attributes\Locked;
use Livewire\Component;

// Sección Actividades: trabajos, minijuegos (App\Livewire\Minijuegos, adentro de esta) y profesiones. Se puede usar mientras se entrena.
// Las reglas y los premios están en App\Support\Actividades
class Actividades extends Component
{
    const PESTANAS = ['trabajos' => 'Trabajos', 'minijuegos' => 'Minijuegos', 'profesiones' => 'Profesiones'];

    #[Locked]
    public int $personajeId;

    #[Locked]
    public string $pestana = 'trabajos';

    #[Locked]
    public string $profesion = 'herrero';

    #[Locked]
    public ?array $resultado = null; // lo que dio el último trabajo cobrado, mientras está abierto

    public function mount(Personaje $personaje)
    {
        $this->personajeId = $personaje->id;
        // Abre en la del trabajo que tiene, o en la que más avanzó
        $this->profesion = Reglas::actual($personaje->id)?->profesion ?? collect(Reglas::profesiones($personaje->id))->sortByDesc('exp')->keys()->first();
    }

    public function elegirPestana(string $pestana)
    {
        $this->pestana = isset(self::PESTANAS[$pestana]) ? $pestana : 'trabajos';
    }

    public function elegirProfesion(string $profesion)
    {
        $this->profesion = isset(Reglas::PROFESIONES[$profesion]) ? $profesion : 'herrero';
        $this->pestana = 'trabajos';
    }

    public function empezar(string $trabajo)
    {
        if ($error = Reglas::empezar($this->personajeId, $this->profesion, $trabajo)) {
            $this->dispatch('error', ['message' => $error]);
        }
    }

    public function dejar()
    {
        Reglas::cancelar($this->personajeId);
    }

    public function cobrar()
    {
        if ($this->resultado = Reglas::cobrar($this->personajeId)) {
            $this->dispatch('statsActualizados');
        }
    }

    public function cerrar()
    {
        $this->resultado = null;
    }

    public function render()
    {
        $personaje = Personaje::where('user_id', auth()->id())->findOrFail($this->personajeId);

        return view('livewire.actividades', [
            'personaje'   => $personaje,
            'profesiones' => Reglas::profesiones($personaje->id),
            'actual'      => Reglas::actual($personaje->id),
            'usado'       => Reglas::usado($personaje->id),
            'mascota'     => Reglas::bonusMascota($personaje, $this->profesion),
        ]);
    }
}
