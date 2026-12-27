<?php

use App\Support\Equipamiento;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Storage;

// Los dibujos de los equipamientos (App\Support\Equipamiento) van donde el juego guarda las imágenes de los objetos
return new class extends Migration
{
    public function up(): void
    {
        foreach (array_keys(Equipamiento::TODOS) as $clave) {
            foreach (glob(public_path("images/botin/{$clave}-*.webp")) as $archivo) {
                Storage::disk('public')->put('posts/botin/' . basename($archivo), file_get_contents($archivo));
            }
        }
    }

    public function down(): void
    {
    }
};
