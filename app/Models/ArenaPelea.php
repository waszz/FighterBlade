<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Un enfrentamiento de la Arena (hasta 5 peleas de set contra set). Ver App\Models\Arena::pelear
class ArenaPelea extends Model
{
    protected $table = 'arena_peleas';
    protected $guarded = [];
    // duelos: [['a' => set del que atacó, 'b' => set del que defendió, 'gano' => 'a'|'b', 'danio' => [a, b], 'pelea_id' => repetición], ...]
    protected $casts = ['gano' => 'boolean', 'es_revancha' => 'boolean', 'revancha_usada' => 'boolean', 'duelos' => 'array'];

    public function atacante()
    {
        return $this->belongsTo(Personaje::class, 'atacante_id');
    }

    public function defensor()
    {
        return $this->belongsTo(Personaje::class, 'defensor_id');
    }

    // Si ese personaje perdió defendiendo y todavía puede tomarse la revancha
    public function daRevancha(int $personajeId): bool
    {
        return (int) $this->defensor_id === $personajeId && $this->gano && ! $this->es_revancha && ! $this->revancha_usada
            && $this->created_at->gt(now()->subDays(Arena::DIAS_GUARDADAS));
    }

    // Las medallas que le dio a ese personaje
    public function medallasDe(int $personajeId): int
    {
        return (int) $this->atacante_id === $personajeId
            ? Arena::MEDALLAS[$this->gano ? 'victoria' : 'derrota']
            : ($this->gano ? 0 : Arena::MEDALLAS['defensa']);
    }

    // Cuántas peleas ganó cada uno: [atacante, defensor]
    public function marcador(): array
    {
        $a = collect($this->duelos)->where('gano', 'a')->count();

        return [$a, count($this->duelos) - $a];
    }
}
