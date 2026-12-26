<?php

namespace App\Support;

use App\Models\Ciudad;
use App\Models\Objeto;
use App\Models\Personaje;
use App\Models\Post;
use App\Models\Torneo;
use App\Models\User;
use Database\Seeders\BotsSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

// Bots de las ciudades: rivales de PvP del nivel de cada una. En todas hay de fáciles a difíciles, según lo que llevan puesto.
// php artisan bots:ciudades   crea los que falten      php artisan bots:ciudades --quitar   los borra a todos
class BotsZona
{
    // [niveles por encima de la ciudad, lleva el set completo, + de cada parte (% de su nivel), poderes de fusión]
    const BOTS = [
        [0, false, 0, 0],
        [1, true, 0, 0],
        [2, true, 30, 0],
        [3, true, 70, 1], // en los sets de nivel 50 para arriba, 2 poderes
    ];

    const NOMBRES = [
        ['Shadow', 'Dark', 'Fire', 'Ice', 'Storm', 'Blood', 'Iron', 'Ghost', 'Night', 'Cyber', 'Turbo', 'Mega', 'Silver', 'Crazy'],
        ['Wolf', 'Dragon', 'Fist', 'Blade', 'Tiger', 'Hawk', 'Ninja', 'King', 'Viper', 'Demon', 'Samurai', 'Hunter', 'Monk', 'Fury'],
    ];

    public static function crear(): int
    {
        return DB::transaction(function () {
            $random   = new \Random\Randomizer();
            $clave    = Hash::make(Str::random(40)); // nadie entra con estas cuentas
            $iniciales = Post::personajesBase()->get();
            $sets     = Torneo::setsNormales()->get()->groupBy('nivel');
            $usados   = Personaje::pluck('nombre')->map(fn ($n) => mb_strtolower($n))->flip();
            $nombres  = collect(self::NOMBRES[0])->crossJoin(self::NOMBRES[1])->map(fn ($par) => implode('', $par))
                ->reject(fn ($n) => isset($usados[mb_strtolower($n)]))->shuffle();
            $existentes = self::usuarios()->pluck('email')->flip();
            $creados  = 0;

            foreach (Ciudad::orderBy('nivel')->orderBy('id')->get() as $ciudad) {
                foreach (self::BOTS as $i => [$suma, $conSet, $forja, $poderes]) {
                    $email = "zona{$ciudad->id}-{$i}@" . BotsSeeder::DOMINIO;
                    if (isset($existentes[$email])) {
                        continue;
                    }
                    // Desde el nivel 3: a los novatos no se los puede atacar
                    $nivel  = min(100, max(\App\Livewire\Explorar::NIVEL_MAX_ENEMIGO_ESPECIAL + 1, $ciudad->nivel + $suma));
                    $base   = $iniciales->random();
                    $nombre = $nombres->shift() ?? 'Bot' . $ciudad->id . $i;

                    $user = new User();
                    $user->forceFill(['name' => $nombre, 'email' => $email, 'password' => $clave, 'email_verified_at' => now()])->save();

                    $stats = BotsSeeder::statsParaNivel($base->tipo, $nivel);
                    $bot = Personaje::create([
                        'user_id' => $user->id, 'post_id' => $base->id, 'nombre' => $nombre, 'tipo' => $base->tipo, 'nivel' => $nivel,
                        'imagen' => $base->imagen, 'gif' => $base->gif, 'ciudad_id' => $ciudad->id, 'stats' => $stats, 'stats_base' => $stats,
                        'experiencia' => BotsSeeder::experienciaAlAzar($nivel, $random), 'oro' => $random->getInt(200, 900), 'diamante' => 0,
                    ]);

                    // El set de mayor nivel que puede llevar
                    $nivelSet = $conSet ? $sets->keys()->filter(fn ($n) => $n <= $nivel)->max() : null;
                    if ($nivelSet) {
                        self::equipar($bot, $sets[$nivelSet]->random(), (int) floor($nivel * $forja / 100), $poderes);
                    }
                    $bot->forceFill(['puntos_stats' => 0])->save();
                    $creados++;
                }
            }

            return $creados;
        });
    }

    private static function equipar(Personaje $bot, Post $set, int $forja, int $poderes): void
    {
        if ($poderes && $set->nivel >= Herreria::FUSION_NIVEL_DOS_PODERES) {
            $poderes = 2;
        }
        $ids = $poderes ? Herreria::poderesPosibles($set->tipo)->shuffle()->take($poderes)->pluck('id')->values()->all() : null;
        foreach (['equipo', 'entrenamiento', 'accesorio'] as $tipo) {
            $parte = new Objeto();
            $parte->forceFill([
                'personaje_id' => $bot->id, 'nombre' => $set->{$tipo . '_nombre'}, 'tipo' => $tipo, 'nivel' => $set->nivel, 'stats' => [],
                'imagen' => $set->{$tipo . '_imagen'}, 'origen_post_id' => $set->id, 'forja' => $forja, 'poderes_fusion' => $ids,
            ])->save();
            $bot->{$tipo . '_id'} = $parte->id;
        }
    }

    // Al borrar la cuenta se van también su personaje, sus partes y sus peleas
    public static function quitar(): int
    {
        return DB::transaction(fn () => self::usuarios()->get()->each->forceDelete()->count());
    }

    private static function usuarios()
    {
        return User::withTrashed()->where('email', 'like', 'zona%@' . BotsSeeder::DOMINIO);
    }
}
