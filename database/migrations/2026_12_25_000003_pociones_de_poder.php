<?php

use App\Support\PocionPoder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Las pociones de atributo pasan a ser Pociones de Poder: las comunes (×1.5) → Común y las super (×2) → Rara.
// Las que ya tienen los jugadores conservan sus usos. En la tienda, las 6 super se cambian por las 3 rarezas
return new class extends Migration
{
    const ATRIBUTOS = ['fuerza', 'ataque', 'velocidad', 'resistencia', 'defensa', 'energia'];

    public function up(): void
    {
        DB::table('objetos')->where('tipo', 'pocion')->orderBy('id')->select('id', 'stats')->chunkById(500, function ($pociones) {
            foreach ($pociones as $pocion) {
                $stats = $this->stats($pocion->stats);
                if (! in_array($stats['afecta'] ?? null, self::ATRIBUTOS, true)) {
                    continue;
                }
                $nueva = PocionPoder::RAREZAS[($stats['multiplicador'] ?? 1.5) >= 2 ? 'rara' : 'comun'];
                DB::table('objetos')->where('id', $pocion->id)->update([
                    'nombre'      => $nueva['nombre'],
                    'imagen'      => $nueva['imagen'],
                    'descripcion' => $nueva['descripcion'],
                    'stats'       => json_encode(['afecta' => PocionPoder::AFECTA, 'multiplicador' => $nueva['multiplicador']] + $stats),
                ]);
            }
        });

        // Base nueva: la tienda todavía está vacía y la llena el seeder
        if (! DB::table('mercado_pociones')->exists()) {
            return;
        }
        foreach (DB::table('mercado_pociones')->get(['id', 'stats']) as $pocion) {
            if (in_array($this->stats($pocion->stats)['afecta'] ?? null, self::ATRIBUTOS, true)) {
                DB::table('mercado_pociones')->where('id', $pocion->id)->delete();
            }
        }
        foreach (PocionPoder::RAREZAS as $rareza => $pocion) {
            DB::table('mercado_pociones')->updateOrInsert(['nombre' => $pocion['nombre']], [
                'tipo' => 'pocion', 'imagen' => $pocion['imagen'], 'nivel' => 1, 'requisitos' => '[]',
                'stats' => json_encode(PocionPoder::stats($rareza)), 'descripcion' => $pocion['descripcion'],
                'precio' => $pocion['precio'], 'moneda' => 'diamante', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    // No se puede saber de qué atributo era cada una
    public function down(): void
    {
    }

    private function stats($stats): array
    {
        $stats = json_decode((string) $stats, true);

        return (is_string($stats) ? json_decode($stats, true) : $stats) ?: [];
    }
};
