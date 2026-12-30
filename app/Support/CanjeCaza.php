<?php

namespace App\Support;

use App\Models\Caza;
use App\Models\Objeto;
use App\Models\Personaje;
use App\Models\Post;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

// Por qué se cambian los trofeos de la Cacería (App\Models\Caza): la parte de set que uno elija, gemas, un cofre o la mascota
class CanjeCaza
{
    // La parte elegida, según la rareza con la que se la quiere
    const PARTES = [
        'comun'      => ['garra' => 6],
        'raro'       => ['garra' => 9, 'colmillo' => 3],
        'epico'      => ['garra' => 14, 'colmillo' => 8],
        'legendario' => ['garra' => 20, 'colmillo' => 14, 'piel' => 2],
    ];
    const GEMAS_CADA_TIPO = 3;
    const MASCOTA = 'ojito';
    const PREMIOS = [
        'gemas'   => ['nombre' => 'Bolsa de gemas', 'costo' => ['garra' => 12]],
        'cofre'   => ['nombre' => 'Cofre', 'costo' => ['garra' => 14, 'colmillo' => 2]],
        'mascota' => ['nombre' => 'Mascota', 'costo' => ['garra' => 60, 'colmillo' => 25, 'piel' => 3]],
    ];

    const TIPOS = ['equipo' => 'Equipo', 'entrenamiento' => 'Entrenamiento', 'accesorio' => 'Accesorio'];

    // Los sets de los que puede elegir una parte: los de su nivel para abajo
    public static function sets(Personaje $personaje): Builder
    {
        return Post::query()->where('publicado', true)->where('inicial', false)->where(fn ($q) => $q->whereNull('es_enemigo')->orWhereIn('es_enemigo', [0, 1]))
            ->whereNotNull('equipo_nombre')->where('nivel', '<=', max(5, (int) $personaje->nivel));
    }

    public static function parte(Post $set, string $tipo, string $rareza): array
    {
        $guardada = $rareza === 'comun' ? null : $rareza;

        return [
            'nombre'         => $set->{$tipo . '_nombre'} ?: (self::TIPOS[$tipo] . ' de ' . $set->titulo),
            'tipo'           => $tipo,
            'nivel'          => (int) $set->nivel,
            'rareza'         => $guardada,
            'stats'          => ['poder' => Botin::poderDeParte(max(1, (int) $set->nivel), $guardada)],
            'imagen'         => $set->{$tipo . '_imagen'} ?: preg_replace('#^posts/#', '', (string) $set->imagen),
            'origen_post_id' => $set->id,
            'pocion'         => false,
        ];
    }

    // Devuelve ['error'] o ['nombre'] de lo que recibió. $que: una clave de PREMIOS, o parte con su set, tipo y rareza
    public static function canjear(int $personajeId, string $que, ?int $setId = null, ?string $tipo = null, ?string $rareza = null): array
    {
        return DB::transaction(function () use ($personajeId, $que, $setId, $tipo, $rareza) {
            $personaje = Personaje::where('user_id', auth()->id())->lockForUpdate()->find($personajeId);
            if (! $personaje) {
                return ['error' => 'Personaje no encontrado.'];
            }
            $set = null;
            if ($que === 'parte') {
                $set = $setId && isset(self::TIPOS[$tipo ?? '']) && isset(self::PARTES[$rareza ?? '']) ? self::sets($personaje)->whereKey($setId)->first() : null;
                if (! $set) {
                    return ['error' => 'Elegí un set y una parte.'];
                }
            } elseif (! isset(self::PREMIOS[$que])) {
                return ['error' => 'Ese canje no existe.'];
            }
            $costo = $set ? self::PARTES[$rareza] : self::PREMIOS[$que]['costo'];
            if (! Caza::tieneTrofeos($personaje, $costo)) {
                return ['error' => 'No te alcanzan los trofeos.'];
            }
            if ($que !== 'gemas' && ! $personaje->tieneLugar()) {
                return ['error' => '🎒 ' . Personaje::MENSAJE_INVENTARIO_LLENO];
            }
            foreach ($costo as $clave => $cantidad) {
                $personaje->decrement(Caza::TROFEOS[$clave]['columna'], $cantidad);
            }

            if ($que === 'gemas') {
                Gemas::dar($personaje, array_fill_keys(array_keys(Gemas::TIPOS), self::GEMAS_CADA_TIPO));

                return ['nombre' => self::GEMAS_CADA_TIPO . ' gemas de cada tipo'];
            }
            $objeto = match ($que) {
                'parte'   => self::parte($set, $tipo, $rareza),
                'cofre'   => collect(RecompensasTorre::cofre(max(1, (int) $personaje->nivel)))->except('requisitos')->all(),
                'mascota' => Mascota::objeto(self::MASCOTA, (int) $personaje->nivel, 'epico'),
            };
            Objeto::create($objeto + ['personaje_id' => $personaje->id]);

            return ['nombre' => $objeto['nombre']];
        }, 3);
    }
}
