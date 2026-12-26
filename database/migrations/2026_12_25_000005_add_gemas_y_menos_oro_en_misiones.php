<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Gemas de la Herrería (ver App\Support\Gemas) y el premio de oro de las misiones a la mitad
return new class extends Migration
{
    const COLUMNAS = ['gemas_equipo', 'gemas_entrenamiento', 'gemas_accesorio'];

    public function up(): void
    {
        Schema::table('personajes', function (Blueprint $t) {
            foreach (self::COLUMNAS as $columna) {
                $t->unsignedInteger($columna)->default(0);
            }
        });
        DB::table('misiones')->update(['recompensa_oro' => DB::raw('ROUND(recompensa_oro / 2)')]);
    }

    public function down(): void
    {
        DB::table('misiones')->update(['recompensa_oro' => DB::raw('recompensa_oro * 2')]);
        Schema::table('personajes', fn (Blueprint $t) => $t->dropColumn(self::COLUMNAS));
    }
};
