<?php

namespace App\Livewire;

use App\Support\ReinicioJuego;
use Livewire\Component;

// Administración → Reset: todos vuelven al nivel 1 y conservan sus esmeraldas y cosméticos (ver App\Support\ReinicioJuego)
class AdminReset extends Component
{
    // Hay que escribirla para que ande el botón
    const PALABRA = 'RESETEAR';

    public string $confirmacion = '';

    public function mount()
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
    }

    private function confirmado(): bool
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
        $escrita = mb_strtoupper(trim($this->confirmacion));
        $this->confirmacion = '';
        if ($escrita !== self::PALABRA) {
            $this->addError('confirmacion', 'Escribí ' . self::PALABRA . ' para confirmar.');
            return false;
        }

        return true;
    }

    public function resetear()
    {
        if ($this->confirmado()) {
            $cantidad = ReinicioJuego::reiniciar();
            session()->flash('mensaje', "Juego reseteado: {$cantidad} " . ($cantidad === 1 ? 'personaje volvió' : 'personajes volvieron') . ' al nivel 1 con sus esmeraldas.');
        }
    }

    public function restaurar(string $respaldo)
    {
        if ($this->confirmado() && ReinicioJuego::restaurar($respaldo)) {
            session()->flash('mensaje', 'Listo: los jugadores volvieron a estar como en ese respaldo.');
        }
    }

    public function render()
    {
        $jugadores = ReinicioJuego::jugadores();

        return view('livewire.admin-reset', [
            'cantidad'   => (clone $jugadores)->count(),
            'nivelMax'   => (int) (clone $jugadores)->max('nivel'),
            'esmeraldas' => (int) (clone $jugadores)->sum('diamante'),
            'respaldos'  => ReinicioJuego::respaldos(),
        ])->layout('layouts.app');
    }
}
