<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

// Equipamientos (App\Support\Equipamiento): las ranuras de guantes y botas, de qué equipamiento es cada objeto y sus dibujos
return new class extends Migration
{
    const COLUMNAS = ['guantes_id', 'botas_id'];

    public function up(): void
    {
        Schema::table('personajes', function (Blueprint $table) {
            foreach (self::COLUMNAS as $columna) {
                $table->unsignedBigInteger($columna)->nullable();
            }
        });
        Schema::table('objetos', function (Blueprint $table) {
            $table->string('equipamiento', 20)->nullable();
        });

        foreach (glob(public_path('images/botin/demoniaco-*.webp')) as $archivo) {
            Storage::disk('public')->put('posts/botin/' . basename($archivo), file_get_contents($archivo));
        }
    }

    public function down(): void
    {
        Schema::table('personajes', fn (Blueprint $table) => $table->dropColumn(self::COLUMNAS));
        Schema::table('objetos', fn (Blueprint $table) => $table->dropColumn('equipamiento'));
    }
};
