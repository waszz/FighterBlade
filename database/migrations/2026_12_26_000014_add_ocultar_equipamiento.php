<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// El ojo del inventario: con esto en true nadie ve el equipamiento puesto sobre el personaje (App\Support\Equipamiento::visual)
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('personajes', fn (Blueprint $table) => $table->boolean('ocultar_equipamiento')->default(false));
    }

    public function down(): void
    {
        Schema::table('personajes', fn (Blueprint $table) => $table->dropColumn('ocultar_equipamiento'));
    }
};
