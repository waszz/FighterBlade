<?php

namespace App\Livewire;

use App\Models\Ciudad;
use App\Models\Personaje;
use App\Support\Exploracion;
use Livewire\Attributes\Locked;
use Livewire\Component;

// Lo que se descubre en las expediciones: las colecciones de cada zona, el bestiario, las misiones de explorador y las pociones
// que se preparan con hierbas. Las reglas y los premios están en App\Support\Exploracion
class Descubrimientos extends Component
{
    #[Locked]
    public int $personajeId;

    const PESTANAS = ['zonas' => 'Zonas', 'coleccion' => 'Colección', 'misiones' => 'Misiones', 'pociones' => 'Pociones'];
    // Los números de cada zona (Exploracion::TIPOS) que entran en cada parte de la colección
    const COLECCIONES = ['criaturas' => ['Bestiario', [1, 2, 3]], 'materiales' => ['Materiales', [4]], 'reliquias' => ['Reliquias', [5]], 'tesoros' => ['Tesoros', [6]], 'extraordinarios' => ['Extraordinarios', []], 'peces' => ['Peces', []]];

    #[Locked]
    public string $pestana = 'zonas';

    #[Locked]
    public string $coleccion = 'criaturas';

    #[Locked]
    public ?string $viendo = null; // la clave del que está abierto en grande

    public function mount(Personaje $personaje)
    {
        $this->personajeId = $personaje->id;
    }

    public function elegirPestana(string $pestana)
    {
        $this->pestana = isset(self::PESTANAS[$pestana]) ? $pestana : 'zonas';
    }

    public function elegirColeccion(string $coleccion)
    {
        $this->coleccion = isset(self::COLECCIONES[$coleccion]) ? $coleccion : 'criaturas';
    }

    public function ver(string $clave)
    {
        $this->viendo = Exploracion::dato($clave) ? $clave : null;
    }

    public function cerrar()
    {
        $this->viendo = null;
    }

    public function cobrarZona(string $zona)
    {
        $this->avisar(Exploracion::cobrarZona($this->personajeId, $zona));
    }

    public function cobrarMision(string $mision)
    {
        $this->avisar(Exploracion::cobrarMision($this->personajeId, $mision));
    }

    private function avisar(?string $premio): void
    {
        if ($premio) {
            $this->dispatch('success', ['message' => "¡Recibiste {$premio}!"]);
            $this->dispatch('statsActualizados');
        }
    }

    public function prepararPocion(string $clave)
    {
        $resultado = Exploracion::hacerPocion($this->personajeId, $clave);
        isset($resultado['error'])
            ? $this->dispatch('error', ['message' => $resultado['error']])
            : $this->dispatch('success', ['message' => "Preparaste una {$resultado['nombre']}. Está en tu inventario."]);
    }

    public function render()
    {
        $personaje = Personaje::where('user_id', auth()->id())->findOrFail($this->personajeId);
        $descubiertos = Exploracion::descubiertos($personaje);
        $cuenta = Exploracion::cuenta($descubiertos);
        $explorador = Exploracion::explorador($personaje);

        // La zona de cada ciudad: 5-0 => [nombre, nivel]. Primero donde está, después de menor a mayor nivel
        $aca = Exploracion::zona($personaje->ciudadActual);
        $zonas = Ciudad::orderBy('nivel')->orderBy('variante')->get(['id', 'nombre', 'nivel', 'variante'])
            ->groupBy(fn ($ciudad) => Exploracion::zona($ciudad))->map(fn ($ciudades) => $ciudades->first())
            ->sortBy(fn ($ciudad, $zona) => $zona === $aca ? -1 : $ciudad->nivel);

        return view('livewire.descubrimientos', compact('personaje', 'descubiertos', 'cuenta', 'explorador', 'aca', 'zonas') + [
            'misiones'  => Exploracion::misiones($explorador, $cuenta),
            'porCobrar' => array_diff($cuenta['zonas'], $explorador->cobrado['zonas'] ?? []),
        ]);
    }
}
