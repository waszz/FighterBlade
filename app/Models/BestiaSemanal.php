<?php

namespace App\Models;

use App\Support\PoderBatalla;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

// Bestia ancestral de la semana: cada lunes, la misma para todos y del nivel de cada uno. Se le pelea sin seguir el rastro, INTENTOS veces.
// Cada pelea da puntos: cuánto daño se le hizo comparado con su Poder de Batalla (así no gana siempre el de más nivel). Vale la mejor.
// Cada pelea es una fila de cacerias, de rareza "ancestral", con semanal_id. Los premios del ranking se pagan solos al empezar la semana siguiente
class BestiaSemanal extends Model
{
    protected $table = 'bestias_semanales';
    protected $guarded = [];
    protected $casts = ['semana' => 'date', 'pagada_en' => 'datetime'];

    const INTENTOS = 3;
    // Hasta qué puesto => qué le toca. Los demás que pelearon, PREMIO_RESTO
    const PREMIOS = [
        1  => ['esmeraldas' => 400, 'trofeos' => ['colmillo' => 12, 'piel' => 3]],
        2  => ['esmeraldas' => 250, 'trofeos' => ['colmillo' => 9, 'piel' => 2]],
        3  => ['esmeraldas' => 150, 'trofeos' => ['colmillo' => 6, 'piel' => 1]],
        10 => ['esmeraldas' => 75, 'trofeos' => ['colmillo' => 4]],
    ];
    const PREMIO_RESTO = ['esmeraldas' => 0, 'trofeos' => ['garra' => 8]];

    // La de esta semana. La primera vez que alguien la necesita se elige, y se pagan los premios de las anteriores
    public static function actual(): self
    {
        $lunes = JefeSemanal::lunesActual();
        self::pagarPendientes($lunes->toDateString());
        $bestias = array_keys(Caza::BESTIAS);

        // Se turnan: no se repite hasta que pasan todas
        return self::whereDate('semana', $lunes->toDateString())->first()
            ?? self::createOrFirst(['semana' => $lunes->toDateString()], ['bestia' => $bestias[intdiv((int) $lunes->copy()->setTimezone('UTC')->timestamp, 7 * 86400) % count($bestias)]]);
    }

    public function info(): array
    {
        return Caza::BESTIAS[$this->bestia] ?? Caza::BESTIAS['kraken'];
    }

    // Las peleas de esa semana que ya terminaron y las que están en curso: todas gastan intento
    public function intentosDe(int $personajeId): Collection
    {
        return Caza::where('semanal_id', $this->id)->where('personaje_id', $personajeId)->orderBy('id')->get();
    }

    public static function puntos(int $danio, Caza $caza): int
    {
        return (int) round(1000 * max(0, $danio) / max(1, PoderBatalla::total($caza->stats())));
    }

    // La mejor pelea terminada de cada uno, de mayor a menor (en un empate, el que la hizo primero): [['puesto', 'puntos', 'personaje'], ...]
    public function ranking(): Collection
    {
        return Caza::with('personaje')->where('semanal_id', $this->id)->whereNotNull('puntos')->orderByDesc('puntos')->orderBy('updated_at')->orderBy('id')->get()
            ->unique('personaje_id')->filter(fn ($caza) => $caza->personaje)->values()
            ->map(fn ($caza, $i) => ['puesto' => $i + 1, 'puntos' => (int) $caza->puntos, 'personaje' => $caza->personaje]);
    }

    public static function premio(int $puesto): array
    {
        foreach (self::PREMIOS as $hasta => $premio) {
            if ($puesto <= $hasta) {
                return $premio;
            }
        }

        return self::PREMIO_RESTO;
    }

    private static function pagarPendientes(string $lunes): void
    {
        foreach (self::whereNull('pagada_en')->whereDate('semana', '<', $lunes)->pluck('id') as $id) {
            DB::transaction(function () use ($id) {
                $semana = self::lockForUpdate()->find($id);
                if (! $semana || $semana->pagada_en) {
                    return; // la pagó otro pedido
                }
                foreach ($semana->ranking() as $lugar) {
                    $premio = self::premio($lugar['puesto']);
                    if ($premio['esmeraldas']) {
                        $lugar['personaje']->increment('diamante', $premio['esmeraldas']);
                    }
                    Caza::darTrofeos($lugar['personaje'], $premio['trofeos']);
                    $dio = collect($premio['trofeos'])->map(fn ($n, $clave) => $n . ' ' . mb_strtolower(Caza::TROFEOS[$clave][$n === 1 ? 'nombre' : 'plural']))->values()
                        ->when($premio['esmeraldas'], fn ($lista) => $lista->prepend("{$premio['esmeraldas']} esmeraldas"))->join(', ', ' y ');
                    NotificacionJuego::avisar($lugar['personaje']->id, '🏹', "Quedaste {$lugar['puesto']}.º contra {$semana->info()['nombre']} Ancestral, con {$lugar['puntos']} puntos. Ganaste {$dio}.");
                }
                $semana->update(['pagada_en' => now()]);
            }, 3);
        }
    }
}
