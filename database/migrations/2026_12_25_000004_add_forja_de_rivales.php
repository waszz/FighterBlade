<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// El + con el que salió el enemigo de la expedición y la presa de caza (ver App\Support\PoderRival)
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('personajes', fn (Blueprint $t) => $t->unsignedTinyInteger('enemigo_forja')->nullable());
        Schema::table('cazas', fn (Blueprint $t) => $t->unsignedTinyInteger('forja')->nullable());
    }

    public function down(): void
    {
        Schema::table('personajes', fn (Blueprint $t) => $t->dropColumn('enemigo_forja'));
        Schema::table('cazas', fn (Blueprint $t) => $t->dropColumn('forja'));
    }
};
