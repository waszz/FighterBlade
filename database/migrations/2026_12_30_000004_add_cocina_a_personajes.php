<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Cocina (App\Support\Cocina): los cortes que dejan los peces, las comidas guardadas y la que está haciendo efecto
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('personajes', function (Blueprint $t) {
            $t->unsignedInteger('cortes')->default(0);
            $t->json('despensa')->nullable(); // {clave: cantidad}
            $t->json('comida')->nullable();   // {clave, fin}
        });
    }

    public function down(): void
    {
        Schema::table('personajes', fn (Blueprint $t) => $t->dropColumn(['cortes', 'despensa', 'comida']));
    }
};
