<?php

namespace App\Livewire;

use App\Models\Ciudad;
use Livewire\Component;

class NewsView extends Component
{
    protected $listeners = ['eliminarCiudad'];

    public function mount()
    {
        if (!auth()->check() || auth()->user()->role !== 'admin') {
            abort(403, 'Acceso no autorizado');
        }
    }
    
    public function eliminarCiudad(Ciudad $id)
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
        $id->delete();
        $this->dispatch('success', ['message' => "Eliminaste {$id->nombre}."]);
    }
   public function render()
{
    // Solo entran admins (ver mount) y ven todas las ciudades, las haya creado quien sea
    $ciudades = Ciudad::orderBy('nivel')->orderBy('nombre')->get();

    return view('livewire.news-view', [
        'ciudades' => $ciudades,
    ]);
}
}
