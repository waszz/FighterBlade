<?php

use App\Support\Equipamiento;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

// Los cinco equipos de zona que faltaban (80 a 100): copia sus íconos y suma las piezas que ya tienen los jugadores. La armadura del 90 era un escudo.
// Los dibujos del muñeco se suben a mano (storage/app/public/heroes/muneco)
return new class extends Migration
{
    public function up(): void
    {
        foreach (array_intersect_key(Equipamiento::zonas(), array_flip(['z80', 'z85', 'z90', 'z95', 'z100'])) as $clave => $zona) {
            foreach ($zona['objetos'] as $tipo => $nombre) {
                $imagen = Equipamiento::imagen($clave, $tipo);
                Storage::disk('public')->put("posts/{$imagen}", file_get_contents(public_path("images/{$imagen}")));
                DB::table('objetos')->where('imagen', $imagen)->update(['equipamiento' => $clave, 'nombre' => $nombre]);
            }
        }
        // Las caras guardadas con estas piezas se arman otra vez
        Storage::disk('public')->delete(preg_grep('/-z(80|85|90|95|100)-/', Storage::disk('public')->files('heroes/muneco/caras')));
    }

    public function down(): void
    {
    }
};
