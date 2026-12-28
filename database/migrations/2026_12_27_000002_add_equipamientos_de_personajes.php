<?php

use App\Support\Equipamiento;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Storage;

// Los dibujos de los equipamientos que imitan trajes de los personajes (App\Support\Equipamiento) van donde el juego guarda las imágenes de los objetos
return new class extends Migration
{
    public function up(): void
    {
        foreach (array_keys(array_filter(Equipamiento::TODOS, fn ($e) => isset($e['desde']))) as $clave) {
            foreach (glob(public_path("images/botin/{$clave}-*.webp")) as $archivo) {
                Storage::disk('public')->put('posts/botin/' . basename($archivo), file_get_contents($archivo));
            }
        }
    }

    public function down(): void
    {
    }
};
