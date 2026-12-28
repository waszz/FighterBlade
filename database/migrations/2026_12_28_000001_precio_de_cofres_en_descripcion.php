<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Los cofres guardaban en su descripción lo que costaba abrirlos. El precio cambió y ya se ve en el botón: se saca del texto
return new class extends Migration
{
    public function up(): void
    {
        DB::table('objetos')->where('tipo', 'cofre')->where('descripcion', 'like', '%pagando % de oro%')->orderBy('id')
            ->select('id', 'descripcion')->chunkById(500, function ($cofres) {
                foreach ($cofres as $cofre) {
                    DB::table('objetos')->where('id', $cofre->id)->update(['descripcion' => preg_replace('/pagando [\d.]+ de oro/u', 'pagando oro', $cofre->descripcion)]);
                }
            });
    }

    public function down(): void
    {
    }
};
