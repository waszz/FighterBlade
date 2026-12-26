<?php

namespace App\Livewire;

use App\Models\Personaje;
use App\Support\PaseBatalla;
use Livewire\Component;

// Pase de batalla: los premios por nivel de las dos pistas, normal y premium (reglas en App\Support\PaseBatalla)
class Pase extends Component
{
    public int $personajeId;

    public function mount($personaje)
    {
        $this->personajeId = $personaje->id;
    }

    // Solo el dueño cobra o compra
    protected function miPersonaje(): ?Personaje
    {
        return Personaje::whereKey($this->personajeId)->where('user_id', auth()->id())->first();
    }

    public function reclamar(string $pista, int $nivel)
    {
        $this->cobrar(PaseBatalla::temporada(), [[$pista, $nivel]]);
    }

    public function reclamarTodo()
    {
        $this->cobrar(PaseBatalla::temporada());
    }

    public function reclamarAnterior()
    {
        $this->cobrar(PaseBatalla::temporadaAnterior());
    }

    protected function cobrar(string $temporada, ?array $pedidos = null): void
    {
        if (! $personaje = $this->miPersonaje()) {
            return;
        }
        ['cobrados' => $cobrados, 'sin_lugar' => $sinLugar] = PaseBatalla::reclamar($personaje, $temporada, $pedidos);
        if ($cobrados) {
            $texto = count($cobrados) > 4 ? count($cobrados) . ' premios' : implode(', ', $cobrados);
            $this->dispatch('success', ['message' => "⭐ Recibiste: {$texto}." . ($sinLugar ? ' Algunos no entraron en el inventario: hacé lugar y reclamalos después.' : '')]);
            $this->dispatch('statsActualizados');
        } elseif ($sinLugar) {
            $this->dispatch('error', ['message' => Personaje::MENSAJE_INVENTARIO_LLENO]);
        }
    }

    public function comprarPremium()
    {
        if (! $personaje = $this->miPersonaje()) {
            return;
        }
        if (PaseBatalla::comprar($personaje)) {
            $this->dispatch('success', ['message' => '⭐ ¡Pase Premium activado!']);
            $this->dispatch('statsActualizados');
        } elseif (! PaseBatalla::de($personaje)->premium) {
            $this->dispatch('error', ['message' => 'No tenés suficientes esmeraldas.']);
        }
    }

    public function render()
    {
        $personaje = Personaje::findOrFail($this->personajeId);

        return view('livewire.pase', [
            'personaje' => $personaje,
            'pase'      => PaseBatalla::de($personaje),
            'anterior'  => PaseBatalla::anterior($personaje),
            'dias'      => (int) ceil(now()->diffInHours(PaseBatalla::fin(), true) / 24),
        ]);
    }
}
