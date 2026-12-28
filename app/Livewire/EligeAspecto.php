<?php

namespace App\Livewire;

use App\Support\Muneco;

// El nombre y los colores que se están eligiendo para el muñeco (components/elegir-aspecto): al crear el personaje, al empezar una ronda y desde el panel
trait EligeAspecto
{
    public ?string $pelo = null;
    public ?string $ojos = null;
    public ?string $ropa = null;
    public $nuevoNombre = '';

    // Los que ya tiene o, si no eligió, unos al azar
    protected function prepararAspecto(?\App\Models\Personaje $personaje = null): void
    {
        $colores = $personaje?->pelo ? $personaje->only(['pelo', 'ojos', 'ropa']) : Muneco::alAzar();
        [$this->pelo, $this->ojos, $this->ropa] = array_values($colores);
    }

    // Que el nombre no lo tenga otro. $personaje es quien lo cambia: puede quedarse con el suyo
    protected function validarNombre(?\App\Models\Personaje $personaje = null): void
    {
        $this->nuevoNombre = trim((string) $this->nuevoNombre);
        $this->validate(
            ['nuevoNombre' => ['required', 'string', 'max:255', \Illuminate\Validation\Rule::unique('personajes', 'nombre')->ignore($personaje?->id)]],
            ['nuevoNombre.required' => 'Escribí un nombre.', 'nuevoNombre.max' => 'Ese nombre es muy largo.', 'nuevoNombre.unique' => 'Ese nombre ya está en uso. Elige otro.'],
        );
    }
}
