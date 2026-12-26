<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Un piso de la Torre: su rival (set normal o especial) y la zona donde se pelea
class TorrePiso extends Model
{
    protected $table = 'torre_pisos';

    protected $fillable = ['piso', 'post_id', 'escenario', 'nivel'];

    // Nivel mínimo del personaje para entrar a la Torre
    const NIVEL_MINIMO = 1;

    public function rival()
    {
        return $this->belongsTo(Post::class, 'post_id')->withoutGlobalScope(Post::SCOPE_SIN_RIVALES);
    }

    // El + con el que sale el rival para ese personaje: siempre el mismo hasta que lo vence (en cada vuelta cambia)
    public function forjaRival(Personaje $personaje, int $nivel): int
    {
        return \App\Support\PoderRival::fija('torre', $nivel, "{$personaje->id}-" . (int) $personaje->torre_vuelta . "-{$this->piso}");
    }

    // Piso que le toca pelear (el siguiente al más alto superado), o null si ya terminó la torre.
    // Si falta alguno (se borró el set de su rival) pasa al que sigue
    public static function siguientePara(Personaje $personaje): ?self
    {
        return self::where('piso', '>', (int) $personaje->torre_piso)->orderBy('piso')->first();
    }
}
