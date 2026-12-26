<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Evento del calendario cargado por el admin (ver App\Livewire\Calendario)
class Evento extends Model
{
    protected $table = 'eventos';
    protected $fillable = ['titulo', 'tipo', 'descripcion', 'inicio', 'fin'];
    protected $casts = ['inicio' => 'datetime', 'fin' => 'datetime'];

    // Tipos: ícono (Font Awesome) y color. Los primeros dos también los usan los eventos automáticos
    const TIPOS = [
        'mercado'       => ['nombre' => 'Mercado',       'icono' => '🛒',            'color' => 'text-amber-400'],
        'buff'          => ['nombre' => 'Buff global',   'icono' => '⏫',             'color' => 'text-emerald-400'],
        'torneo'        => ['nombre' => 'Torneo',        'icono' => '🥇',           'color' => 'text-yellow-300'],
        'jefe'          => ['nombre' => 'Jefe / evento', 'icono' => '💀',            'color' => 'text-rose-400'],
        'doble'         => ['nombre' => 'Doble premio',  'icono' => '🎁',             'color' => 'text-fuchsia-400'],
        'mantenimiento' => ['nombre' => 'Mantenimiento', 'icono' => '🔨', 'color' => 'text-sky-400'],
        'otro'          => ['nombre' => 'Otro',          'icono' => '⭐',             'color' => 'text-violet-300'],
    ];
}
