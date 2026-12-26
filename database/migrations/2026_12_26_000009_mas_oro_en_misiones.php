<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// El premio de oro de las misiones sube un 40% (17,5 por nivel del rival), igual que la torre y la mazmorra
return new class extends Migration
{
    public function up(): void
    {
        DB::table('misiones')->update(['recompensa_oro' => DB::raw('ROUND(recompensa_oro * 1.4)')]);
    }

    public function down(): void
    {
        DB::table('misiones')->update(['recompensa_oro' => DB::raw('ROUND(recompensa_oro / 1.4)')]);
    }
};
