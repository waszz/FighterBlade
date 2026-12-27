<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Storage;

// Los íconos de los otros dragones y de los osos (App\Support\Mascota), y el del dragón rojo más nítido
return new class extends Migration
{
    public function up(): void
    {
        foreach (glob(public_path('images/botin/mascota-*.webp')) as $archivo) {
            Storage::disk('public')->put('posts/botin/' . basename($archivo), file_get_contents($archivo));
        }
    }
};
