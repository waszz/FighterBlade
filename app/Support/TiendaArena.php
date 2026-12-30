<?php

namespace App\Support;

use App\Models\Arena;
use App\Models\Objeto;
use App\Models\Personaje;
use Illuminate\Support\Facades\DB;

// Por qué se cambian las medallas de la Arena. Los cosméticos exclusivos están en el catálogo, con su precio en 'medallas'
class TiendaArena
{
    const GEMAS_CADA_TIPO = 3;
    const PREMIOS = [
        'gemas'  => ['nombre' => 'Bolsa de gemas', 'medallas' => 15],
        'piedra' => ['nombre' => 'Piedra protectora', 'medallas' => 20],
        'cofre'  => ['nombre' => 'Cofre', 'medallas' => 30],
    ];

    public static function cosmeticos(): array
    {
        return array_filter(Cosmeticos::CATALOGO, fn ($c) => isset($c['medallas']));
    }

    // Devuelve ['error'] o ['mensaje']. $que: una clave de PREMIOS o de cosmeticos()
    public static function canjear(int $personajeId, string $que): array
    {
        return DB::transaction(function () use ($personajeId, $que) {
            $personaje = Personaje::where('user_id', auth()->id())->lockForUpdate()->find($personajeId);
            $cosmetico = self::cosmeticos()[$que] ?? null;
            $premio = self::PREMIOS[$que] ?? $cosmetico;
            if (! $personaje || ! $premio) {
                return ['error' => 'Ese canje no existe.'];
            }
            if ($cosmetico && in_array($que, $personaje->cosmeticosComprados(), true)) {
                return ['error' => 'Ya lo tenés.'];
            }
            if ($que === 'cofre' && ! $personaje->tieneLugar()) {
                return ['error' => '🎒 ' . Personaje::MENSAJE_INVENTARIO_LLENO];
            }
            if (! Arena::where('personaje_id', $personaje->id)->where('medallas', '>=', $premio['medallas'])->decrement('medallas', $premio['medallas'])) {
                return ['error' => 'No te alcanzan las medallas.'];
            }

            if ($cosmetico) {
                DB::table('personaje_cosmeticos')->insert(['personaje_id' => $personaje->id, 'clave' => $que, 'created_at' => now(), 'updated_at' => now()]);

                return ['mensaje' => "¡Conseguiste {$premio['nombre']}! Ponételo en Extras → Cosméticos."];
            }
            if ($que === 'gemas') {
                Gemas::dar($personaje, array_fill_keys(array_keys(Gemas::TIPOS), self::GEMAS_CADA_TIPO));

                return ['mensaje' => 'Recibiste ' . self::GEMAS_CADA_TIPO . ' gemas de cada tipo.'];
            }
            if ($que === 'piedra') {
                $personaje->increment('piedras_protectoras');

                return ['mensaje' => 'Recibiste una piedra protectora.'];
            }
            $cofre = collect(RecompensasTorre::cofre(max(1, (int) $personaje->nivel)))->except('requisitos')->all();
            Objeto::create($cofre + ['personaje_id' => $personaje->id]);

            return ['mensaje' => "Recibiste {$cofre['nombre']}. Está en tu bolsa."];
        }, 3);
    }
}
