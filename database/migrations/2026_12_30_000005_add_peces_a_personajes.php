<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Los peces guardados en la bolsa, sin cortar (App\Support\Cocina::cortarPeces)
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('personajes', fn (Blueprint $t) => $t->json('peces')->nullable()); // {clave: cantidad}
    }

    public function down(): void
    {
        Schema::table('personajes', fn (Blueprint $t) => $t->dropColumn('peces'));
    }
};
