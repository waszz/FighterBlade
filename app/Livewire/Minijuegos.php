<?php

namespace App\Livewire;

use App\Models\Personaje;
use App\Support\Minijuegos as Reglas;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;
use Livewire\Component;

// Los minijuegos de la sección Actividades. Cada jugada la resuelve App\Support\Minijuegos y vuelve a la pantalla (resources/js/minijuegos.js)
// sin redibujar el componente. La solución nunca va en las propiedades: se verían desde el navegador
class Minijuegos extends Component
{
    #[Locked]
    public int $personajeId;

    #[Locked]
    public ?string $jugando = null;

    #[Locked]
    public int $partida = 0; // cambia con cada partida nueva, para que la pantalla arranque de cero

    public function mount(Personaje $personaje)
    {
        $this->personajeId = $personaje->id;
    }

    public function empezar(string $juego, int $nivel, bool $conPremio = true, ?string $profesion = null)
    {
        if ($error = Reglas::empezar($this->personajeId, $juego, $nivel, $conPremio, $profesion)) {
            $this->jugando = null; // vuelve a la lista: lo que quería jugar no se puede

            return $this->dispatch('error', ['message' => $error]);
        }
        $this->jugando = $juego;
        $this->partida++;
    }

    public function seguir(string $juego)
    {
        $this->jugando = isset(Reglas::JUEGOS[$juego]) ? $juego : null;
        $this->partida++;
    }

    public function dejar(string $juego)
    {
        Reglas::dejar($this->personajeId, $juego);
    }

    public function salir()
    {
        $this->jugando = null;
    }

    #[Renderless]
    public function jugar(mixed $valor): ?array
    {
        $jugada = $this->jugando ? Reglas::jugar($this->personajeId, $this->jugando, $valor) : null;
        if ($jugada['final']['premios'] ?? false) {
            $this->dispatch('statsActualizados');
        }

        return $jugada;
    }

    public function render()
    {
        $personaje = Personaje::where('user_id', auth()->id())->findOrFail($this->personajeId);
        $vista = $this->jugando ? Reglas::vista($personaje->id, $this->jugando) : null;

        return view('livewire.minijuegos', ['personaje' => $personaje, 'avance' => Reglas::avance($personaje->id), 'vista' => $vista]);
    }
}
