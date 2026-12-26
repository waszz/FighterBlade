<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Pase de batalla: uno por personaje y temporada (ver App\Support\PaseBatalla)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pases', function (Blueprint $t) {
            $t->id();
            $t->foreignId('personaje_id')->constrained('personajes')->cascadeOnDelete();
            $t->char('temporada', 7); // año y mes: 2026-12
            $t->unsignedInteger('puntos')->default(0);
            $t->boolean('premium')->default(false);
            $t->json('reclamados')->nullable(); // {"normal": [1, 2], "premium": [1]}
            $t->timestamps();
            $t->unique(['personaje_id', 'temporada']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pases');
    }
};
