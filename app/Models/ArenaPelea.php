<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Un enfrentamiento de la Arena (hasta 5 peleas de set contra set). Ver App\Models\Arena::pelear
class ArenaPelea extends Model
{
    protected $table = 'arena_peleas';
    protected $guarded = [];
    // duelos: [['a' => set del que atacó, 'b' => set del que defendió, 'gano' => 'a'|'b', 'danio' => [a, b], 'pelea_id' => repetición], ...]
    protected $casts = ['gano' => 'boolean', 'duelos' => 'array'];

    public function atacante()
    {
        return $this->belongsTo(Personaje::class, 'atacante_id');
    }

    public function defensor()
    {
        return $this->belongsTo(Personaje::class, 'defensor_id');
    }

    // Cuántas peleas ganó cada uno: [atacante, defensor]
    public function marcador(): array
    {
        $a = collect($this->duelos)->where('gano', 'a')->count();

        return [$a, count($this->duelos) - $a];
    }
}
