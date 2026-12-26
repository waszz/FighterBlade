<?php

use App\Models\Personaje;
use App\Support\PoderBatalla;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Poder de Batalla: los puntos entrenados con oro. El resto del poder sale del nivel (ver App\Support\PoderBatalla).
// Las columnas de atributos (stats, puntos_stats) quedan como estaban
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('personajes', function (Blueprint $table) {
            $table->unsignedInteger('poder_entrenado')->default(0);
        });

        // Si alguien tenía más puntos que los de su nivel, la diferencia le queda como poder entrenado: nadie pierde nada
        foreach (DB::table('personajes')->get(['id', 'nivel', 'stats', 'puntos_stats']) as $pj) {
            $puntos = PoderBatalla::total(Personaje::decodificarStats($pj->stats)) + (int) $pj->puntos_stats;
            $sobra = $puntos - PoderBatalla::porNivel((int) $pj->nivel);
            if ($sobra > 0) {
                DB::table('personajes')->where('id', $pj->id)->update(['poder_entrenado' => $sobra]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('personajes', function (Blueprint $table) {
            $table->dropColumn('poder_entrenado');
        });
    }
};
