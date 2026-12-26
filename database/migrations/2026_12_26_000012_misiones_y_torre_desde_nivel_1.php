<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Misiones y Torre empezaban en el nivel 5: se les suman 4 rivales al principio, de nivel 1 a 4 (sets normales de nivel 5 que pelean con ese
// nivel: ver Explorar::nivelRivalVuelta). El que ya había avanzado sigue donde estaba. También repone los pisos de la Torre que falten (se
// borran solos si se borra el set de su rival, y sin ellos no se podía seguir subiendo) y agrega las columnas del mini pase
return new class extends Migration
{
    const NUEVOS = 4;

    public function up(): void
    {
        Schema::hasColumn('personajes', 'premio_torre') || Schema::table('personajes', function (Blueprint $t) {
            // Hasta qué premio cobró en esta vuelta (ver App\Support\MiniPase)
            $t->unsignedInteger('premio_misiones')->default(0);
            $t->unsignedInteger('premio_torre')->default(0);
        });

        DB::transaction(function () {
            $usados = DB::table('torre_pisos')->pluck('post_id')->all();
            $rivales = $this->sets()->where('nivel', 5)->whereNotIn('id', $usados)->orderBy('id')->limit(self::NUEVOS * 2)->pluck('id');
            if ($rivales->isEmpty()) {
                $rivales = $this->sets()->orderBy('nivel')->orderBy('id')->limit(self::NUEVOS * 2)->pluck('id');
            }
            if ($rivales->isEmpty()) {
                return; // base vacía: todavía no hay sets
            }
            $this->misiones($rivales);
            $this->torre($rivales);
        });
    }

    private function sets()
    {
        return DB::table('posts')->where('publicado', true)->where('inicial', false)->where(fn ($q) => $q->whereNull('es_enemigo')->orWhere('es_enemigo', 0));
    }

    private function misiones($rivales): void
    {
        if (! DB::table('misiones')->exists()) {
            return;
        }
        $escenarios = DB::table('misiones')->orderByDesc('orden')->limit(self::NUEVOS)->pluck('escenario');
        // En dos pasos porque el orden no se puede repetir ni un momento
        DB::table('misiones')->update(['orden' => DB::raw('orden + 100000')]);
        DB::table('misiones')->update(['orden' => DB::raw('orden - ' . (100000 - self::NUEVOS))]);
        $nuevas = [];
        for ($n = 1; $n <= self::NUEVOS; $n++) {
            $nuevas[] = DB::table('misiones')->insertGetId([
                'orden' => $n, 'post_id' => $rivales[($n - 1) % count($rivales)], 'escenario' => $escenarios[($n - 1) % count($escenarios)],
                'recompensa_oro' => (int) round($n * 17.5), 'recompensa_diamantes' => 0, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        // El que ya había ganado alguna las tiene por hechas, con la fecha de la primera (para no cambiar el ranking)
        $avanzados = DB::table('mision_personaje')->groupBy('personaje_id')->selectRaw('personaje_id, MIN(completada_en) as desde')->get();
        foreach ($avanzados as $a) {
            DB::table('mision_personaje')->insert(array_map(fn ($id) => ['mision_id' => $id, 'personaje_id' => $a->personaje_id, 'completada_en' => $a->desde], $nuevas));
        }
    }

    private function torre($rivales): void
    {
        if (! DB::table('torre_pisos')->exists()) {
            return;
        }
        DB::table('torre_pisos')->update(['piso' => DB::raw('piso + 100000')]);
        DB::table('torre_pisos')->update(['piso' => DB::raw('piso - ' . (100000 - self::NUEVOS))]);
        DB::table('personajes')->where('torre_piso', '>', 0)->increment('torre_piso', self::NUEVOS);
        DB::table('personajes')->whereNotNull('torre_piso_activo')->increment('torre_piso_activo', self::NUEVOS);

        $pisos = DB::table('torre_pisos')->orderBy('piso')->get()->keyBy('piso');
        $escenarios = $pisos->pluck('escenario')->unique()->values();
        $usados = $pisos->pluck('post_id')->merge($rivales)->all();
        for ($piso = 1; $piso <= $pisos->keys()->max(); $piso++) {
            if ($pisos->has($piso)) {
                continue;
            }
            // Falta uno del medio: el set normal más cercano por debajo de su nivel que no esté en la Torre
            $rival = $piso <= self::NUEVOS
                ? $rivales[($piso - 1 + self::NUEVOS) % count($rivales)]
                : ($this->sets()->where('nivel', '<=', $piso)->whereNotIn('id', $usados)->orderByDesc('nivel')->orderBy('id')->value('id') ?? $rivales[0]);
            $usados[] = $rival;
            DB::table('torre_pisos')->insert([
                'piso' => $piso, 'post_id' => $rival, 'escenario' => $escenarios[$piso % count($escenarios)], 'nivel' => min(100, $piso), 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::transaction(function () {
            DB::table('misiones')->where('orden', '<=', self::NUEVOS)->delete();
            DB::table('misiones')->update(['orden' => DB::raw('orden + 100000')]);
            DB::table('misiones')->update(['orden' => DB::raw('orden - ' . (100000 + self::NUEVOS))]);
            DB::table('torre_pisos')->where('piso', '<=', self::NUEVOS)->delete();
            DB::table('torre_pisos')->update(['piso' => DB::raw('piso + 100000')]);
            DB::table('torre_pisos')->update(['piso' => DB::raw('piso - ' . (100000 + self::NUEVOS))]);
            DB::table('personajes')->update(['torre_piso' => DB::raw('GREATEST(' . self::NUEVOS . ', torre_piso) - ' . self::NUEVOS), 'torre_piso_activo' => null]);
        });
        Schema::table('personajes', fn (Blueprint $t) => $t->dropColumn(['premio_misiones', 'premio_torre']));
    }
};
