<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// El ojo de la mascota en la zona: si el jugador no la quiere ver al lado de su personaje (Explorar::alternarMascota)
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('personajes', fn (Blueprint $table) => $table->boolean('mascota_oculta')->default(false));
    }

    public function down(): void
    {
        Schema::table('personajes', fn (Blueprint $table) => $table->dropColumn('mascota_oculta'));
    }
};
