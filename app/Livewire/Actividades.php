<?php

namespace App\Livewire;

use App\Models\Personaje;
use App\Support\Actividades as Reglas;
use App\Support\Cocina;
use Livewire\Attributes\Locked;
use Livewire\Component;

// Sección Actividades: trabajos, cocina (App\Support\Cocina), minijuegos (App\Livewire\Minijuegos, adentro de esta) y profesiones. Se puede usar mientras se entrena.
// Las reglas y los premios están en App\Support\Actividades
class Actividades extends Component
{
    const PESTANAS = ['trabajos' => 'Trabajos', 'cocina' => 'Cocina', 'minijuegos' => 'Minijuegos', 'profesiones' => 'Profesiones'];

    #[Locked]
    public int $personajeId;

    #[Locked]
    public string $pestana = 'trabajos';

    #[Locked]
    public string $profesion = 'herrero';

    #[Locked]
    public string $recetas = 'comidas'; // en la Cocina: comidas, pociones o caza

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

    public function elegirRecetas(string $recetas)
    {
        $this->recetas = in_array($recetas, ['pociones', 'caza'], true) ? $recetas : 'comidas';
    }

    // Todos los de la bolsa
    public function cortarPeces()
    {
        $r = Cocina::usarPeces($this->personajeId, null, true);
        if (isset($r['error'])) {
            $this->dispatch('error', ['message' => $r['error']]);

            return;
        }
        $this->dispatch('success', ['message' => "Cortaste {$r['peces']} " . ($r['peces'] === 1 ? 'pez' : 'peces') . ": +{$r['cortes']} cortes de pescado."]);
    }

    public function cocinar(string $clave)
    {
        $this->avisar(Cocina::cocinar($this->personajeId, $clave), 'Preparaste: %s. Está en tu inventario.');
    }

    public function mezclar(string $clave)
    {
        $this->avisar(Cocina::mezclar($this->personajeId, $clave), 'Preparaste: %s. Está en tu inventario.');
    }

    public function comer(string $clave)
    {
        $this->avisar(Cocina::comer($this->personajeId, $clave), 'Comiste: %s. ¡Ya está haciendo efecto!');
    }

    private function avisar(array $resultado, string $texto): void
    {
        if (isset($resultado['error'])) {
            $this->dispatch('error', ['message' => $resultado['error']]);

            return;
        }
        $exp = $resultado['exp'] ?? null;
        $this->dispatch('success', ['message' => sprintf($texto, $resultado['nombre']) . ($exp ? " +{$exp['exp']} de experiencia." : '') . ($exp && $exp['subio'] ? " ¡Subiste al nivel {$exp['nivel']}!" : '')]);
        $this->dispatch('statsActualizados');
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
            'comida'      => Cocina::activa($personaje),
        ]);
    }
}
