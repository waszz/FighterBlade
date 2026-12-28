<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// El ojo de la skin (inventario): oculta, todos ven su muñeco con la armadura puesta, sin sacarle la skin
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('personajes', fn (Blueprint $t) => $t->boolean('skin_oculta')->default(false));
    }

    public function down(): void
    {
        Schema::table('personajes', fn (Blueprint $t) => $t->dropColumn('skin_oculta'));
    }
};
