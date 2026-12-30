<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Pelea extends Model
{
    use HasFactory;

    protected $fillable = [
        'personaje_id',
        'enemigo_id',
        'resultado',
        'exp_ganada',
        'oro_ganado',
        'realizada_en',
        'datos_combate',
        'ciudad_actual',
    ];

    protected $casts = [
        'realizada_en' => 'datetime',
        'datos_combate' => 'array',
    ];

    public function personaje()
    {
        return $this->belongsTo(Personaje::class);
    }

    public function enemigo()
    {
        // Incluye a los rivales de misión en el historial
        return $this->belongsTo(Post::class, 'enemigo_id')->withoutGlobalScope(Post::SCOPE_SIN_RIVALES);
    }

    public function esPvp(): bool
    {
        return ! empty(($this->datos_combate ?? [])['enemigo_es_personaje']);
    }

    // Guarda una pelea que se jugó sola con el motor del PvP (Torneo y Arena, ver Explorar::peleaDeTorneo): sin exp ni oro, para verla con la pantalla
    // de rondas de siempre. $ganador: 'a' o 'b'. $sets y $poderes de cada uno: si no se pasan, los del set con el que pelean
    public static function guardarSimulada(Personaje $a, Personaje $b, array $motor, string $ganador, ?Ciudad $ciudad, array $origen, ?string $marca = null, ?array $sets = null, ?array $poderes = null): self
    {
        [$setA, $setB] = $sets ?? [$a->postDeCombate(), $b->postDeCombate()];
        [$poderesA, $poderesB] = $poderes ?? [\App\Support\AnulacionPoder::filtrar($setA->poderes, $setB->poderes), \App\Support\AnulacionPoder::filtrar($setB->poderes, $setA->poderes)];

        return self::create([
            'personaje_id'  => $a->id,
            'enemigo_id'    => $b->id,
            'resultado'     => $ganador === 'a' ? 'victoria' : 'derrota',
            'exp_ganada'    => 0,
            'oro_ganado'    => 0,
            'realizada_en'  => now(),
            'ciudad_actual' => $marca ?? $ciudad?->nombre,
            'datos_combate' => $origen + [
                'enemigo_es_personaje' => true, 'rondas' => $motor['rondas'],
                'vista' => array_merge(array_fill_keys(\App\Livewire\Explorar::VISTA_PELEA, false), $motor['vista'] ?? [], ['recompensas' => []]),
                'nombre_personaje' => $a->nombre, 'nombre_enemigo' => $b->nombre,
                'danio_personaje' => $motor['danio']['a'], 'danio_enemigo' => $motor['danio']['b'],
                'gif_personaje' => $setA->gif, 'gif_enemigo' => $setB->gif,
                'post_personaje_id' => $setA->id, 'post_enemigo_id' => $setB->id,
                'tipo_personaje' => $setA->tipo ?: 'fisico', 'tipo_enemigo' => $setB->tipo ?: 'fisico',
                'poderes_personaje' => collect($poderesA)->pluck('nombre')->all(), 'poderes_enemigo' => collect($poderesB)->pluck('nombre')->all(),
                'ciudad_id' => $ciudad?->id, 'escenario_mision' => null,
                'exp_ganada' => 0, 'oro_ganado' => 0, 'diamante' => 0, 'drop' => null, 'minutos' => null,
            ],
        ]);
    }

    // Nombre del rival. En PvP el rival es un personaje: las peleas viejas guardaron "Enemigo" en vez de su nombre
    public function nombreRival(): string
    {
        $guardado = ($this->datos_combate ?? [])['nombre_enemigo'] ?? null;
        if ($this->esPvp()) {
            return ($guardado && $guardado !== 'Enemigo' ? $guardado : null)
                ?? Personaje::find($this->enemigo_id)?->nombre
                ?? 'Enemigo';
        }

        return $guardado ?? $this->enemigo?->titulo ?? 'Enemigo';
    }
}
