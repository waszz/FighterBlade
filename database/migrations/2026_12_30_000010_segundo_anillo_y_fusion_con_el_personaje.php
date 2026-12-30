<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// El segundo anillo y lo que ganó el personaje fusionándose con sets (App\Support\Herreria::fusionarPersonaje)
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('personajes', function (Blueprint $table) {
            $table->unsignedBigInteger('joya2_id')->nullable();
            $table->unsignedInteger('fusion_nivel')->default(0); // cuántos sets fusionó
            $table->unsignedInteger('poder_fusion')->default(0); // el Poder de Batalla que le dejaron
            $table->json('poderes_propios')->nullable();         // ids de los poderes que le quedaron
        });
    }

    public function down(): void
    {
        Schema::table('personajes', fn (Blueprint $table) => $table->dropColumn(['joya2_id', 'fusion_nivel', 'poder_fusion', 'poderes_propios']));
    }
};
