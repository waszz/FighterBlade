<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Lo que un jugador pone en venta se puede cobrar en oro o en esmeraldas ('diamante'); precio_venta es la cantidad
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('objetos', function (Blueprint $table) {
            $table->string('moneda_venta', 10)->default('oro')->after('precio_venta');
        });
    }

    public function down(): void
    {
        Schema::table('objetos', function (Blueprint $table) {
            $table->dropColumn('moneda_venta');
        });
    }
};
