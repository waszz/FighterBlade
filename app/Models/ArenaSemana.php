<?php

namespace App\Models;

use App\Support\Cosmeticos;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

// La semana de la Arena, de lunes a lunes. Se cierra sola cuando alguien entra al juego: paga los premios, le pasa el título al
// campeón nuevo y acerca los puntos de los jugadores a los iniciales. Los bots siguen con los suyos
class ArenaSemana extends Model
{
    protected $table = 'arena_semanas';
    protected $guarded = [];
    protected $casts = ['semana' => 'date', 'pagada_en' => 'datetime'];

    // Hasta qué puesto => qué le toca. Los demás, si pelearon PELEAS_RESTO veces, PREMIO_RESTO
    const PREMIOS = [
        1  => ['esmeraldas' => 400, 'medallas' => 30],
        2  => ['esmeraldas' => 250, 'medallas' => 20],
        3  => ['esmeraldas' => 150, 'medallas' => 15],
        10 => ['esmeraldas' => 75, 'medallas' => 10],
    ];
    const PREMIO_RESTO = ['esmeraldas' => 0, 'medallas' => 5];
    const PELEAS_RESTO = 5;
    const ACERCA = 25; // qué porcentaje de lo que los separa de los puntos iniciales pierden (o recuperan) los jugadores
    const TITULO = 'titulo_campeon_arena';

    // Deja abierta la de esta semana y cierra las anteriores
    public static function actualizar(): void
    {
        $lunes = JefeSemanal::lunesActual()->toDateString();
        if (! self::whereDate('semana', $lunes)->exists()) {
            self::createOrFirst(['semana' => $lunes]);
        }
        foreach (self::whereNull('pagada_en')->whereDate('semana', '<', $lunes)->orderBy('semana')->pluck('id') as $id) {
            DB::transaction(fn () => self::cerrar($id), 3);
        }
    }

    // Los que atacaron alguna vez esa semana, del puesto 1 en adelante: [['puesto', 'peleas', 'arena'], ...]. Sin bots ni admins
    public function ranking(): Collection
    {
        $desde = \Carbon\Carbon::parse($this->semana->toDateString(), Caza::ZONA_HORARIA);
        $peleas = ArenaPelea::where('created_at', '>=', $desde->copy()->setTimezone(config('app.timezone')))
            ->where('created_at', '<', $desde->copy()->addWeek()->setTimezone(config('app.timezone')))
            ->groupBy('atacante_id')->selectRaw('atacante_id, COUNT(*) as cuantas')->pluck('cuantas', 'atacante_id');

        return Arena::with('personaje')->whereIn('personaje_id', $peleas->keys())->whereHas('personaje', fn ($q) => $q->sinAdmins()->sinBots())
            ->orderByDesc('puntos')->orderByDesc('ganadas')->orderBy('id')->get()
            ->map(fn ($arena, $i) => ['puesto' => $i + 1, 'peleas' => (int) $peleas[$arena->personaje_id], 'arena' => $arena]);
    }

    public static function premio(int $puesto, int $peleas): ?array
    {
        foreach (self::PREMIOS as $hasta => $premio) {
            if ($puesto <= $hasta) {
                return $premio;
            }
        }

        return $peleas >= self::PELEAS_RESTO ? self::PREMIO_RESTO : null;
    }

    // El campeón de la última semana cerrada, o null
    public static function campeonActual(): ?self
    {
        return self::whereNotNull('pagada_en')->orderByDesc('semana')->first();
    }

    private static function cerrar(int $id): void
    {
        $semana = self::lockForUpdate()->find($id);
        if (! $semana || $semana->pagada_en) {
            return; // la cerró otro pedido
        }
        $ranking = $semana->ranking();
        self::quitarTitulo();
        foreach ($ranking as $lugar) {
            $premio = self::premio($lugar['puesto'], $lugar['peleas']);
            if (! $premio) {
                continue;
            }
            $personajeId = $lugar['arena']->personaje_id;
            if ($premio['esmeraldas']) {
                Personaje::whereKey($personajeId)->increment('diamante', $premio['esmeraldas']);
            }
            Arena::whereKey($lugar['arena']->id)->increment('medallas', $premio['medallas']);
            $gano = ($premio['esmeraldas'] ? "{$premio['esmeraldas']} esmeraldas y " : '') . "{$premio['medallas']} medallas";
            NotificacionJuego::avisar($personajeId, '🏟️', "Terminaste la semana de la Arena en el puesto {$lugar['puesto']}. Ganaste {$gano}."
                . ($lugar['puesto'] === 1 ? ' Hasta el lunes llevás el título «Campeón de la Arena».' : ''));
        }
        if ($campeon = $ranking->first()) {
            $semana->campeon_id = $campeon['arena']->personaje_id;
            $semana->titulo_anterior = Personaje::whereKey($semana->campeon_id)->value('titulo_puesto');
            DB::table('personaje_cosmeticos')->insertOrIgnore(['personaje_id' => $semana->campeon_id, 'clave' => self::TITULO, 'created_at' => now(), 'updated_at' => now()]);
            Personaje::whereKey($semana->campeon_id)->update(['titulo_puesto' => self::TITULO]);
        }
        // Los bots no: si no, cada semana quedarían todos amontonados
        $jugadores = Arena::whereHas('personaje', fn ($q) => $q->sinBots())->pluck('id');
        Arena::whereIn('id', $jugadores)->update(['puntos' => DB::raw('ROUND(puntos + (' . Arena::PUNTOS . ' - puntos) * ' . self::ACERCA . ' / 100)')]);
        $semana->pagada_en = now();
        $semana->save();
    }

    // El campeón que termina su semana vuelve al título que tenía antes, si todavía llevaba este puesto
    private static function quitarTitulo(): void
    {
        $quienes = DB::table('personaje_cosmeticos')->where('clave', self::TITULO)->pluck('personaje_id');
        foreach ($quienes as $personajeId) {
            $anterior = self::where('campeon_id', $personajeId)->orderByDesc('semana')->value('titulo_anterior');
            $loTiene = $anterior && isset(Cosmeticos::CATALOGO[$anterior])
                && DB::table('personaje_cosmeticos')->where('personaje_id', $personajeId)->where('clave', $anterior)->where('clave', '<>', self::TITULO)->exists();
            Personaje::whereKey($personajeId)->where('titulo_puesto', self::TITULO)->update(['titulo_puesto' => $loTiene ? $anterior : null]);
        }
        DB::table('personaje_cosmeticos')->where('clave', self::TITULO)->delete();
    }
}
