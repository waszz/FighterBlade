<?php

use App\Support\Cocina;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Las comidas guardadas pasan de la despensa a ser objetos del inventario: así se comen, se venden, se comparten y se guardan como los demás
return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('personajes')->whereNotNull('despensa')->pluck('id') as $id) {
            DB::transaction(function () use ($id) {
                $despensa = json_decode(DB::table('personajes')->where('id', $id)->lockForUpdate()->value('despensa') ?? '[]', true) ?: [];
                foreach (array_intersect_key($despensa, Cocina::COMIDAS) as $clave => $cantidad) {
                    $comida = Cocina::objeto($clave);
                    $fila = ['personaje_id' => $id, 'pocion' => false, 'stats' => json_encode($comida['stats']), 'created_at' => now(), 'updated_at' => now()] + $comida;
                    DB::table('objetos')->insert(array_fill(0, max(0, (int) $cantidad), $fila));
                }
                DB::table('personajes')->where('id', $id)->update(['despensa' => null]);
            });
        }
    }

    public function down(): void
    {
        // Las comidas siguen siendo objetos: no hay nada que deshacer
    }
};
