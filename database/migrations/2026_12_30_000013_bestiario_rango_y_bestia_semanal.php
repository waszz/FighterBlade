<?php

use App\Support\Cazador;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Segunda parte de la Cacería: el bestiario y el rango (App\Support\Cazador) y la bestia ancestral de la semana (App\Models\BestiaSemanal)
return new class extends Migration
{
    public function up(): void
    {
        foreach (['poder_cazador', 'puntos_cazador'] as $columna) {
            if (! Schema::hasColumn('personajes', $columna)) {
                Schema::table('personajes', fn (Blueprint $table) => $table->unsignedInteger($columna)->default(0));
            }
        }
        if (! Schema::hasTable('bestias_semanales')) {
            Schema::create('bestias_semanales', function (Blueprint $table) {
                $table->id();
                $table->date('semana')->unique();
                $table->string('bestia', 20);
                $table->timestamp('pagada_en')->nullable();
                $table->timestamps();
            });
        }
        if (! Schema::hasColumn('cacerias', 'semanal_id')) {
            Schema::table('cacerias', function (Blueprint $table) {
                $table->unsignedBigInteger('semanal_id')->nullable();
                $table->unsignedInteger('puntos')->nullable(); // los que hizo contra la de la semana
                $table->index(['semanal_id', 'puntos']);
            });
        }

        // Las bestias que ya vencieron también cuentan
        foreach (DB::table('cacerias')->where('estado', 'ganada')->distinct()->pluck('personaje_id') as $id) {
            $cuentas = Cazador::cuentas((int) $id);
            DB::table('personajes')->where('id', $id)->update(['poder_cazador' => $cuentas['poder'], 'puntos_cazador' => $cuentas['puntos']]);
        }
    }

    public function down(): void
    {
        Schema::table('cacerias', function (Blueprint $table) {
            $table->dropIndex(['semanal_id', 'puntos']);
            $table->dropColumn(['semanal_id', 'puntos']);
        });
        Schema::dropIfExists('bestias_semanales');
        Schema::table('personajes', fn (Blueprint $table) => $table->dropColumn(['poder_cazador', 'puntos_cazador']));
    }
};
