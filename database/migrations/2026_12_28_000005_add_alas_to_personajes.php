<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Las alas puestas (App\Support\Cosmeticos, tipo "alas")
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('personajes', fn (Blueprint $t) => $t->string('alas', 40)->nullable());
    }

    public function down(): void
    {
        Schema::table('personajes', fn (Blueprint $t) => $t->dropColumn('alas'));
    }
};
