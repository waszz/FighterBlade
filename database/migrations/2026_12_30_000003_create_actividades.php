<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Actividades: trabajos, profesiones (App\Support\Actividades) y minijuegos (App\Support\Minijuegos).
// Van en tablas propias: no tocan el entrenamiento ni nada de lo que el personaje tenga en curso
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profesiones', function (Blueprint $t) {
            $t->id();
            $t->foreignId('personaje_id')->constrained('personajes')->cascadeOnDelete();
            $t->string('clave', 20);
            $t->unsignedInteger('exp')->default(0);
            $t->unsignedInteger('trabajos')->default(0); // los que terminó
            $t->timestamps();
            $t->unique(['personaje_id', 'clave']);
        });

        Schema::create('trabajos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('personaje_id')->constrained('personajes')->cascadeOnDelete();
            $t->string('profesion', 20);
            $t->string('trabajo', 10); // el número en Actividades::TRABAJOS, o encargo
            $t->unsignedSmallInteger('minutos'); // los que cuentan para el día
            $t->unsignedTinyInteger('bonus')->default(0); // % de la mascota que llevaba al empezar
            $t->dateTime('inicio');
            $t->dateTime('fin');
            $t->dateTime('cobrado_en')->nullable();
            $t->boolean('cancelado')->default(false);
            $t->timestamps();
            $t->index(['personaje_id', 'inicio']);
        });

        // Una fila por juego
        Schema::create('minijuegos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('personaje_id')->constrained('personajes')->cascadeOnDelete();
            $t->string('juego', 20);
            $t->unsignedTinyInteger('nivel')->default(1); // el más alto que puede jugar
            $t->unsignedInteger('ganadas')->default(0);
            $t->date('dia')->nullable(); // el día de $jugadas
            $t->unsignedTinyInteger('jugadas')->default(0); // con premio, ese día
            $t->json('partida')->nullable(); // la que está jugando, con la solución: no sale del servidor
            $t->timestamps();
            $t->unique(['personaje_id', 'juego']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('minijuegos');
        Schema::dropIfExists('trabajos');
        Schema::dropIfExists('profesiones');
    }
};
