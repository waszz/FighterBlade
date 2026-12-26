<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// El premio de oro de las misiones, otra vez a la mitad (12,5 por nivel del rival)
return new class extends Migration
{
    public function up(): void
    {
        DB::table('misiones')->update(['recompensa_oro' => DB::raw('ROUND(recompensa_oro / 2)')]);
    }

    public function down(): void
    {
        DB::table('misiones')->update(['recompensa_oro' => DB::raw('recompensa_oro * 2')]);
    }
};
