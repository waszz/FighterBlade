<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Exploración: lo que se encuentra durante las expediciones, las colecciones de cada zona y las misiones de explorador (App\Support\Exploracion)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('descubrimientos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('personaje_id')->constrained('personajes')->cascadeOnDelete();
            $t->string('clave', 20); // zona y número (config/hallazgos.php): 15-1-3
            $t->unsignedInteger('veces')->default(1);
            $t->timestamps();
            $t->unique(['personaje_id', 'clave']);
        });

        // Lo que lleva hecho y lo que ya cobró
        Schema::create('exploradores', function (Blueprint $t) {
            $t->id();
            $t->foreignId('personaje_id')->unique()->constrained('personajes')->cascadeOnDelete();
            $t->unsignedInteger('expediciones')->default(0);
            $t->unsignedInteger('cofres')->default(0);
            $t->unsignedInteger('materiales')->default(0);
            $t->json('cobrado')->nullable(); // {"zonas": ["5-0"], "misiones": {"cofres": 2}}
            $t->timestamps();
        });

        Schema::table('personajes', function (Blueprint $t) {
            $t->json('expedicion')->nullable(); // los hallazgos de la expedición en curso o de la última
            $t->unsignedInteger('hierbas')->default(0);
            $t->unsignedInteger('piedras_protectoras')->default(0);
            $t->unsignedInteger('poder_explorador')->default(0); // el que dan las zonas completas
            $t->string('titulo_puesto', 40)->nullable(); // cosméticos que se ganan explorando
            $t->string('marco_foto', 40)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('personajes', fn (Blueprint $t) => $t->dropColumn(['expedicion', 'hierbas', 'piedras_protectoras', 'poder_explorador', 'titulo_puesto', 'marco_foto']));
        Schema::dropIfExists('exploradores');
        Schema::dropIfExists('descubrimientos');
    }
};
