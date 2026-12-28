<?php

use App\Support\Muneco;
use Database\Seeders\BotsSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// El muñeco de cada jugador (App\Support\Muneco) y la skin que lleva en su lugar (App\Support\Cosmeticos, tipo "heroe").
// Los jugadores eligen los colores al entrar; a los bots, que no entran nunca, se les reparten
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('personajes', function (Blueprint $t) {
            $t->string('pelo', 20)->nullable();
            $t->string('ojos', 20)->nullable();
            $t->string('ropa', 20)->nullable();
            $t->string('heroe', 40)->nullable();
        });

        $bots = DB::table('users')->where('email', 'like', '%@' . BotsSeeder::DOMINIO)->select('id');
        foreach (DB::table('personajes')->whereIn('user_id', $bots)->pluck('id') as $id) {
            DB::table('personajes')->where('id', $id)->update(Muneco::alAzar());
        }
    }

    public function down(): void
    {
        Schema::table('personajes', fn (Blueprint $t) => $t->dropColumn(['pelo', 'ojos', 'ropa', 'heroe']));
    }
};
