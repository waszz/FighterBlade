<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Storage;

// Ocho mascotas más (App\Support\Mascota): copia sus íconos a donde el juego guarda las imágenes de los objetos
return new class extends Migration
{
    public function up(): void
    {
        foreach (['cocodrilo', 'gorila', 'escorpion', 'mecanico', 'titan', 'centauro', 'aguila', 'rex'] as $clave) {
            Storage::disk('public')->put("posts/botin/mascota-{$clave}.webp", file_get_contents(public_path("images/botin/mascota-{$clave}.webp")));
        }
    }

    public function down(): void
    {
    }
};
