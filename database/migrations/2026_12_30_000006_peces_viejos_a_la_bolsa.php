<?php

use App\Support\Actividades;
use App\Support\Cocina;
use App\Support\Exploracion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Los peces de antes de que se guardaran en la bolsa: están anotados en la colección (descubrimientos, p-1 a p-12).
// Se devuelven enteros y se descuentan los cortes que habían dado, si todavía los tiene
return new class extends Migration
{
    public function up(): void
    {
        DB::table('descubrimientos')->where('clave', 'like', 'p-%')->get(['personaje_id', 'clave', 'veces'])->groupBy('personaje_id')
            ->each(fn ($filas, $id) => DB::transaction(function () use ($filas, $id) {
                $personaje = DB::table('personajes')->where('id', $id)->lockForUpdate()->first(['peces', 'cortes']);
                $peces = json_decode($personaje->peces ?? '[]', true) ?: [];
                $rango = Actividades::profesiones($id)['pescador']['rango'];
                $cortes = 0;
                foreach ($filas as $fila) {
                    $faltan = $fila->veces - ($peces[$fila->clave] ?? 0);
                    if ($faltan > 0 && $pez = Exploracion::dato($fila->clave)) {
                        $peces[$fila->clave] = (int) $fila->veces;
                        $cortes += $faltan * Cocina::cortes($pez['rareza'], $rango);
                    }
                }
                DB::table('personajes')->where('id', $id)->update(['peces' => $peces ? json_encode($peces) : null, 'cortes' => max(0, $personaje->cortes - $cortes)]);
            }));
    }

    public function down(): void
    {
        //
    }
};
