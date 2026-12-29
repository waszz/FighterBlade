<?php

use App\Support\Equipamiento;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

// Cada zona tiene su equipo completo (Equipamiento::zonas): copia los íconos nuevos y suma a su equipo las piezas que ya tienen los jugadores
return new class extends Migration
{
    public function up(): void
    {
        foreach (Equipamiento::zonas() as $clave => $zona) {
            foreach ($zona['objetos'] as $tipo => $nombre) {
                $imagen = Equipamiento::imagen($clave, $tipo);
                Storage::disk('public')->put("posts/{$imagen}", file_get_contents(public_path("images/{$imagen}")));
                // El nombre también: algunas armaduras eran un escudo, una capa o unos guanteletes
                DB::table('objetos')->where('imagen', $imagen)->update(['equipamiento' => $clave, 'nombre' => $nombre]);
            }
        }
        // Las armas sueltas que faltan y la cinta del Karateka, para el muñeco. Los equipos de zona se suben a mano (resources/heroes/instalar.py)
        foreach (glob(public_path('images/muneco/*.webp')) as $dibujo) {
            Storage::disk('public')->put('heroes/muneco/' . basename($dibujo), file_get_contents($dibujo));
        }
        Storage::disk('public')->put('posts/botin/mascota-gato.webp', file_get_contents(public_path('images/botin/mascota-gato.webp')));
        // Las caras guardadas con la cinta del Karateka o con piezas de zona se arman otra vez
        Storage::disk('public')->delete(preg_grep('/karateka|-z\d+-/', Storage::disk('public')->files('heroes/muneco/caras')));
    }

    public function down(): void
    {
    }
};
