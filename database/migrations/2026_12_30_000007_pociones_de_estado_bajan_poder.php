<?php

use App\Support\PocionEstado;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Las pociones de veneno, fuego, hielo... ya preparadas dicen los atributos viejos: ahora le bajan el Poder de Batalla al rival
return new class extends Migration
{
    public function up(): void
    {
        foreach (array_keys(PocionEstado::TIPOS) as $clave) {
            DB::table('objetos')->where('tipo', 'pocion')->where('stats->afecta', PocionEstado::AFECTA . $clave)
                ->update(['descripcion' => PocionEstado::descripcion($clave)]);
        }
    }

    public function down(): void
    {
        //
    }
};
