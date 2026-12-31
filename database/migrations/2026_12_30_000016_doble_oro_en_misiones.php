<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// El doble de oro en las misiones, igual que en el resto del juego (nivel 25: de 438 a 876)
return new class extends Migration
{
    public function up(): void
    {
        DB::table('misiones')->update(['recompensa_oro' => DB::raw('recompensa_oro * 2')]);
    }

    public function down(): void
    {
        DB::table('misiones')->update(['recompensa_oro' => DB::raw('ROUND(recompensa_oro / 2)')]);
    }
};
