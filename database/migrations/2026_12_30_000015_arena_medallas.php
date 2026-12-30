<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// La Arena, segunda parte: medallas, revancha y cierre de los lunes (App\Models\ArenaSemana)
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('arenas', 'medallas')) {
            Schema::table('arenas', function (Blueprint $table) {
                $table->unsignedInteger('medallas')->default(0);
            });
        }
        if (! Schema::hasColumn('arena_peleas', 'es_revancha')) {
            Schema::table('arena_peleas', function (Blueprint $table) {
                $table->boolean('es_revancha')->default(false);
                $table->boolean('revancha_usada')->default(false); // el que defendió ya se la tomó
            });
        }
        if (! Schema::hasTable('arena_semanas')) {
            Schema::create('arena_semanas', function (Blueprint $table) {
                $table->id();
                $table->date('semana')->unique(); // el lunes en que empieza
                $table->unsignedBigInteger('campeon_id')->nullable();
                $table->string('titulo_anterior')->nullable(); // el que tenía puesto el campeón, para devolvérselo
                $table->timestamp('pagada_en')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('arena_semanas');
        Schema::table('arena_peleas', fn (Blueprint $table) => $table->dropColumn(['es_revancha', 'revancha_usada']));
        Schema::table('arenas', fn (Blueprint $table) => $table->dropColumn('medallas'));
    }
};
