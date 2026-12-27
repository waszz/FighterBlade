<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

// La ranura de mascota (App\Support\Mascota) y los íconos de las mascotas
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('personajes', fn (Blueprint $table) => $table->unsignedBigInteger('mascota_id')->nullable());

        foreach (glob(public_path('images/botin/mascota-*.webp')) as $archivo) {
            Storage::disk('public')->put('posts/botin/' . basename($archivo), file_get_contents($archivo));
        }
    }

    public function down(): void
    {
        Schema::table('personajes', fn (Blueprint $table) => $table->dropColumn('mascota_id'));
    }
};
