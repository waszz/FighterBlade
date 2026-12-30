<?php

namespace App\Models;

use App\Models\Post;
use App\Models\Personaje;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Objeto extends Model
{
    use HasFactory;

    protected $fillable = [
        'personaje_id',
        'nombre',
        'tipo',
        'nivel',
        'rareza',
        'equipamiento',
        'stats',
        'imagen',
        'origen_post_id',
        'requisitos_equipo',
        'requisitos_entrenamiento',
        'requisitos_accesorio',
        'precio_venta',
        'moneda_venta',
        'estilo',
        'pocion',
        'descripcion',
        
    ];

    protected $casts = [
        'stats' => 'array',
        'requisitos_equipo' => 'array',
        'requisitos_entrenamiento' => 'array',
        'requisitos_accesorio' => 'array',
        'precio_venta' => 'integer',
        'pocion' => 'boolean',
        'forja' => 'integer',
        'poderes_fusion' => 'array', // ids de los poderes que salieron en la fusión (ver App\Support\Herreria)
    ];

    // En qué se puede cobrar lo que se vende: la columna del personaje => cómo se llama
    const MONEDAS = [
        'oro'      => ['titulo' => 'Oro', 'nombre' => 'de oro', 'falta' => 'No tenés suficiente oro.'],
        'diamante' => ['titulo' => 'Esmeraldas', 'nombre' => 'esmeraldas', 'falta' => 'No tenés suficientes esmeraldas.'],
    ];
    const PRECIO_MAXIMO = 1000000000;

    // Las pociones traen 5 usos (5/5), menos las de Oro, Esmeraldas y Búsqueda (drop), que se gastan de una
    const USOS_POCION = 5;
    // Las que van en su lugar aparte (personajes.pocion_recurso_id): se pueden usar junto con otra
    const POCIONES_RECURSO = ['oro', 'diamante', 'esmeraldas'];
    const POCIONES_DE_UN_USO = ['oro', 'diamante', 'drop_partes'];

    // De un equipo exclusivo del admin (con su anillo), o su mascota: no se vende ni va al clan
    public function esExclusivo(): bool
    {
        return \App\Support\Equipamiento::esExclusivo($this->equipamiento)
            || ($this->tipo === 'mascota' && ! empty(\App\Support\Mascota::TODAS[\App\Support\Mascota::de($this) ?? '']['exclusivo']));
    }

    // Stats de una poción con sus usos: si trae menos de 5 usos totales se completan (1/1 → 5/5; una a medio usar
    // de 3/5 que se vende en el mercado queda como está)
    public static function conUsosDePocion(array $stats): array
    {
        if (in_array($stats['afecta'] ?? '', self::POCIONES_DE_UN_USO, true)) {
            return $stats;
        }
        $totales = (int) ($stats['usos_totales'] ?? 1);
        if ($totales < self::USOS_POCION) {
            $stats['usos_restantes'] = (int) ($stats['usos_restantes'] ?? $totales) + (self::USOS_POCION - $totales);
            $stats['usos_totales']   = self::USOS_POCION;
        }
        return $stats;
    }

    // Las partes y las joyas suman Poder de Batalla: ['poder' => X] en vez de atributos sueltos
    //  - Parte: 1 por nivel del set (más el % de su rareza), más 1 por cada + de la forja
    //  - Joya y botín (App\Support\Botin): los puntos con los que salió, más 1 por cada + de la forja
    // Las pociones quedan con sus datos (usos, multiplicador...)
    public function getStatsAttribute($valor): array
    {
        $stats = Personaje::decodificarStats($valor);

        return match ($this->attributes['tipo'] ?? null) {
            'equipo', 'entrenamiento', 'accesorio' => ['poder' => \App\Support\Botin::poderDeParte((int) ($this->attributes['nivel'] ?? 1), $this->attributes['rareza'] ?? null) + (int) ($this->attributes['forja'] ?? 0)],
            'joya', 'arma', 'casco', 'armadura', 'guantes', 'botas', 'reliquia', 'mascota' => ['poder' => \App\Support\PoderBatalla::total($stats) + (int) ($this->attributes['forja'] ?? 0)],
            default => $stats,
        };
    }

    // Los anillos llevan la rareza en el nombre (App\Support\RecompensasTorre::RAREZAS_JOYA): con esto su marco se pinta como el de los demás
    public function getRarezaAttribute(?string $valor): ?string
    {
        return $valor ?? match (true) {
            ($this->attributes['tipo'] ?? null) !== 'joya'                   => null,
            str_contains($this->attributes['nombre'] ?? '', ' Legendaria (Nv') => 'legendario',
            str_contains($this->attributes['nombre'] ?? '', ' Rara (Nv')       => 'raro',
            default                                                          => null,
        };
    }

    // Para equipar una parte solo se pide el nivel
    public function getRequisitosEquipoAttribute(): array
    {
        return [];
    }

    public function getRequisitosEntrenamientoAttribute(): array
    {
        return [];
    }

    public function getRequisitosAccesorioAttribute(): array
    {
        return [];
    }

    // Qué es, para mostrar: "Equipo", "Joya", "Arma · Épico"...
    public function etiqueta(): string
    {
        return (\App\Support\Botin::LUGARES[$this->tipo]['nombre'] ?? ucfirst((string) $this->tipo))
            . ($this->rareza ? ' · ' . \App\Support\Botin::RAREZAS[$this->rareza]['nombre'] : '');
    }

    // Su dibujo, dentro de public/: las pociones y las comidas están en images/, lo demás en storage/posts/
    public function rutaImagen(): string
    {
        return ($this->pocion || in_array($this->tipo, ['pocion', 'comida'], true) ? 'images/' : 'storage/posts/') . $this->imagen;
    }

    // A cuánto está en venta: "500 de oro", "50 esmeraldas"
    public function textoPrecio(): string
    {
        return number_format((int) $this->precio_venta, 0, ',', '.') . ' ' . self::MONEDAS[$this->moneda_venta ?? 'oro']['nombre'];
    }

    // Lo que se junta en un solo lugar de la bolsa si es igual (mismos usos incluidos). Lo que está en venta va aparte
    const APILABLES = ['pocion', 'cofre', 'comida'];
    private const IGUALES = ['tipo', 'nombre', 'nivel', 'rareza', 'imagen', 'descripcion', 'origen_post_id'];

    // Los iguales tienen la misma pila. Lo que no se junta, la suya propia
    public function pila(): string
    {
        if (! in_array($this->tipo, self::APILABLES, true) || $this->precio_venta) {
            return (string) $this->id;
        }
        $stats = $this->stats;
        ksort($stats); // según la base, los datos vuelven en otro orden

        return json_encode([array_map(fn ($campo) => (string) $this->getRawOriginal($campo), self::IGUALES), $stats]);
    }

    // Todos los de su dueño iguales a este, con él incluido, menos los que lleva puestos
    public function iguales(): \Illuminate\Support\Collection
    {
        if (! in_array($this->tipo, self::APILABLES, true) || $this->precio_venta || ! $this->personaje) {
            return collect([$this]);
        }

        return self::where('personaje_id', $this->personaje_id)->where('tipo', $this->tipo)->where('nombre', $this->nombre)
            ->whereNotIn('id', array_diff($this->personaje->idsEquipados(), [$this->id]))->orderBy('id')->get()
            ->filter(fn ($otro) => $otro->pila() === $this->pila())->values();
    }

    // Para qué sirve y de dónde sale: la descripción de su tarjeta en el inventario
    public function explicacion(): string
    {
        $porcentajes = fn (array $bonus) => collect($bonus)->sort()->map(fn ($p) => "+{$p}%")->join(', ', ' o ');

        return match (true) {
            (bool) $this->descripcion => str_ireplace(['diamantes', 'diamante'], ['esmeraldas', 'esmeralda'], $this->descripcion),
            in_array($this->tipo, ['equipo', 'entrenamiento', 'accesorio'], true) => 'Parte del set' . ($this->post?->nombre ? " de {$this->post->nombre}" : '')
                . '. Con las 3 partes del mismo set peleás como ese personaje y sumás más poder.',
            $this->tipo === 'comida' => ($comida = \App\Support\Cocina::deObjeto($this)) ? \App\Support\Cocina::texto($comida) . ' Hace efecto una por vez; si comés otra igual, se suma el tiempo. En el Torneo no cuenta.' : '',
            $this->tipo === 'joya' => 'Anillo que suma Poder de Batalla. Se gana en la Torre y en las Misiones.',
            $this->tipo === 'mascota' => 'Tu compañero de aventuras: te acompaña en la ciudad y suma Poder de Batalla.' . (($habilidad = \App\Support\Exploracion::habilidad($this))
                ? " {$habilidad['nombre']}: puesta, da {$habilidad['porcentaje']}% más de chance de {$habilidad['texto']} en las expediciones." : ''),
            (bool) $this->equipamiento => 'Pieza de un equipamiento: con 2, 4 o 6 del mismo, esas piezas suman ' . $porcentajes(\App\Support\Equipamiento::BONUS) . ' más.',
            \App\Support\Botin::es($this->tipo) => 'Suma Poder de Batalla. Cae en expediciones, cofres, la Mazmorra y el jefe de la semana.',
            default => '',
        };
    }

    // El metal de su marco: por la forja y, si es del botín, por su rareza (.brillo-X en app.css)
    public function brillo(): string
    {
        return \App\Support\Herreria::brillo((int) $this->forja, $this->rareza);
    }

    protected static function booted()
    {
        // Los puntos con los que salió una joya o un objeto de botín no cambian nunca: el accesor de stats ya les suma la forja,
        // y si se guardaran así se sumaría otra vez en cada guardado
        static::updating(function (Objeto $objeto) {
            if (($objeto->tipo === 'joya' || \App\Support\Botin::es($objeto->tipo)) && $objeto->isDirty('stats')) {
                $objeto->attributes['stats'] = $objeto->getRawOriginal('stats');
            }
        });

        // Toda poción nueva (drop, mercado, casino, cofres, torre) sale con sus 5 usos
        static::creating(function (Objeto $objeto) {
            if ($objeto->pocion || $objeto->tipo === 'pocion') {
                $stats = is_array($objeto->stats) ? $objeto->stats : (json_decode($objeto->stats ?? '[]', true) ?: []);
                $objeto->stats = self::conUsosDePocion($stats);
            }
        });
    }

    public function personajes()
    {
        return $this->belongsToMany(Personaje::class)->withPivot(['cantidad'])->withTimestamps();
    }
    public function personaje()
{
    return $this->belongsTo(Personaje::class, 'personaje_id');
}
    public function post()
    {
        return $this->belongsTo(Post::class, 'origen_post_id');
    }

    public function getEstiloAttribute()
{
    return $this->post?->tipo ?? $this->tipo ?? 'desconocido';
}
}
