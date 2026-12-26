<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Herrería (ver App\Support\Herreria): nivel de forja de cada parte (+0 a +100) y los poderes que salieron en la fusión
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('objetos', function (Blueprint $table) {
            $table->unsignedTinyInteger('forja')->default(0);
            $table->json('poderes_fusion')->nullable(); // ids de poderes
        });
    }

    public function down(): void
    {
        Schema::table('objetos', function (Blueprint $table) {
            $table->dropColumn(['forja', 'poderes_fusion']);
        });
    }
};
