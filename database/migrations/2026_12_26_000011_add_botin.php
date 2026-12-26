<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

// Botín (App\Support\Botin): 4 lugares nuevos para equipar, la rareza de los objetos y sus dibujos
return new class extends Migration
{
    const COLUMNAS = ['arma_id', 'casco_id', 'armadura_id', 'reliquia_id'];

    public function up(): void
    {
        Schema::table('personajes', function (Blueprint $table) {
            foreach (self::COLUMNAS as $columna) {
                $table->unsignedBigInteger($columna)->nullable();
            }
        });
        Schema::table('objetos', function (Blueprint $table) {
            $table->string('rareza', 12)->nullable();
        });

        foreach (glob(public_path('images/botin/*.webp')) as $archivo) {
            Storage::disk('public')->put('posts/botin/' . basename($archivo), file_get_contents($archivo));
        }
    }

    public function down(): void
    {
        Schema::table('personajes', fn (Blueprint $table) => $table->dropColumn(self::COLUMNAS));
        Schema::table('objetos', fn (Blueprint $table) => $table->dropColumn('rareza'));
    }
};
