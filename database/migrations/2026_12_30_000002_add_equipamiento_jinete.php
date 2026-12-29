<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Storage;

// Los dibujos del equipamiento Jinete en Llamas (App\Support\Equipamiento) van donde el juego guarda las imágenes de los objetos
return new class extends Migration
{
    public function up(): void
    {
        foreach (glob(public_path('images/botin/jinete-*.webp')) as $archivo) {
            Storage::disk('public')->put('posts/botin/' . basename($archivo), file_get_contents($archivo));
        }
    }

    public function down(): void
    {
    }
};
