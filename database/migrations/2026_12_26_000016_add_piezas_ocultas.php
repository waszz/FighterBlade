<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Un ojo por pieza en vez de uno solo: las que nadie ve puestas, separadas por comas (App\Support\Equipamiento::ocultas)
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('personajes', fn (Blueprint $table) => $table->string('piezas_ocultas', 40)->nullable());
        DB::table('personajes')->where('ocultar_equipamiento', true)->update(['piezas_ocultas' => 'guantes,armadura,casco,botas']);
        Schema::table('personajes', fn (Blueprint $table) => $table->dropColumn('ocultar_equipamiento'));
    }

    public function down(): void
    {
        Schema::table('personajes', fn (Blueprint $table) => $table->boolean('ocultar_equipamiento')->default(false));
        DB::table('personajes')->whereNotNull('piezas_ocultas')->update(['ocultar_equipamiento' => true]);
        Schema::table('personajes', fn (Blueprint $table) => $table->dropColumn('piezas_ocultas'));
    }
};
