<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Después de un reset el jugador tiene que elegir otra vez su set inicial (ver App\Support\ReinicioJuego)
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('personajes', fn (Blueprint $t) => $t->boolean('elegir_set')->default(false));
    }

    public function down(): void
    {
        Schema::table('personajes', fn (Blueprint $t) => $t->dropColumn('elegir_set'));
    }
};
