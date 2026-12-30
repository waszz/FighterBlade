<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// La Arena: equipos de 5 sets con ranking (App\Models\Arena)
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('arenas')) {
            Schema::create('arenas', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('personaje_id')->unique();
                $table->integer('puntos')->default(1000)->index();
                $table->json('equipo')->nullable();   // 5 ids de sets en orden (null = lugar vacío). Todo null = los mejores que tenga
                $table->unsignedInteger('poder')->default(0); // el del equipo la última vez que se calculó: para buscar rivales parejos
                $table->unsignedInteger('ganadas')->default(0);
                $table->unsignedInteger('perdidas')->default(0);
                $table->json('rivales')->nullable();  // ids de los 3 ofrecidos
                $table->unsignedBigInteger('ultimo_rival_id')->nullable();
                $table->date('dia')->nullable();
                $table->unsignedTinyInteger('peleas_hoy')->default(0);
                $table->timestamps();
            });
        }
        if (! Schema::hasTable('arena_peleas')) {
            Schema::create('arena_peleas', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('atacante_id')->index();
                $table->unsignedBigInteger('defensor_id')->index();
                $table->boolean('gano'); // el que atacó
                $table->integer('cambio_atacante');
                $table->integer('cambio_defensor');
                $table->json('duelos');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('arena_peleas');
        Schema::dropIfExists('arenas');
    }
};
