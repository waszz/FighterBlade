<?php

use App\Models\Caza;
use App\Models\Post;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

// La Caza pasa a ser la Cacería de Bestias (App\Models\Caza). Las cazas viejas que quedaron a medias se cierran y devuelven su carga
return new class extends Migration
{
    // Alto del dibujo y px vacíos debajo de los pies, y cuánto más grandes que un personaje se ven
    const MEDIDAS = [350, 26];
    const ESCALA = 1.1;

    public function up(): void
    {
        if (! Schema::hasTable('cacerias')) {
            Schema::create('cacerias', function (Blueprint $table) {
                $table->id();
                $table->foreignId('personaje_id')->constrained('personajes')->cascadeOnDelete();
                $table->foreignId('post_id')->constrained('posts')->cascadeOnDelete();
                $table->string('bestia', 20);
                $table->string('rareza', 20);
                $table->unsignedSmallInteger('nivel');
                $table->string('estado', 20)->default('rastro'); // rastro, encontrada, lista (peleando), ganada, perdida
                $table->boolean('carnada')->default(false);
                $table->boolean('trampa')->default(false);
                $table->json('pasos');
                $table->json('elegidas')->nullable();
                $table->unsignedTinyInteger('paso')->default(0);
                $table->unsignedTinyInteger('heridas')->default(0);
                $table->unsignedTinyInteger('ruidos')->default(0);
                $table->json('trofeos')->nullable();
                $table->timestamps();
                $table->index(['personaje_id', 'estado']);
            });
        }
        foreach (Caza::TROFEOS as $trofeo) {
            if (! Schema::hasColumn('personajes', $trofeo['columna'])) {
                Schema::table('personajes', fn (Blueprint $table) => $table->unsignedInteger($trofeo['columna'])->default(0));
            }
        }

        // Las cazas viejas a medias
        foreach (DB::table('cazas')->whereIn('estado', ['rastreando', 'lista'])->get() as $vieja) {
            DB::table('cazas')->where('id', $vieja->id)->update(['estado' => 'perdida']);
            DB::table('personajes')->where('id', $vieja->personaje_id)->increment('caza_cargas');
            if ($vieja->estado === 'lista') {
                DB::table('personajes')->where('id', $vieja->personaje_id)->where('enemigo_actual_id', $vieja->post_id)->update(['enemigo_actual_id' => null]);
            }
        }

        $poderes = DB::table('poderes')->pluck('id', 'nombre');
        $medidas = [];
        foreach (Post::CAMPOS_GIF as $campo) {
            $medidas[$campo] = self::MEDIDAS;
        }
        foreach (Caza::BESTIAS as $clave => $bestia) {
            $gif = fn ($cual) => "../images/bestias/{$clave}-{$cual}.webp";
            if (DB::table('posts')->where('es_enemigo', Post::BESTIA)->where('gif', $gif('quieta'))->exists()) {
                continue;
            }
            $id = DB::table('posts')->insertGetId([
                'titulo'       => $bestia['nombre'],
                'tipo'         => $bestia['tipo'],
                'publicado'    => 0,
                'user_id'      => DB::table('posts')->orderBy('id')->value('user_id') ?? DB::table('users')->orderBy('id')->value('id'),
                'nivel'        => 1,
                'costo'        => 0,
                'es_enemigo'   => Post::BESTIA,
                'stats'        => json_encode($bestia['stats']),
                'imagen'       => "../images/bestias/{$clave}.webp",
                'gif'          => $gif('quieta'),
                'gif_ataque'   => $gif('ataque'),
                'gif_critico'  => $gif('critico'),
                'gif_especial' => $gif('critico'),
                'gif_defensa'  => $gif('golpe'),
                'gif_derrota'  => $gif('derrota'),
                'gif_victoria' => $gif('quieta'),
                'gif_medidas'  => json_encode($medidas),
                'gif_escala'   => self::ESCALA,
                'created_at'   => now(),
                'updated_at'   => now(),
            ]);
            foreach ($bestia['poderes'] as $poder) {
                if (isset($poderes[$poder])) {
                    DB::table('poder_post')->insert(['post_id' => $id, 'poder_id' => $poderes[$poder]]);
                }
            }
        }
        Cache::forget(Post::CACHE_ESTILOS_GIF);

        // El ícono de la mascota de la cacería, a donde el juego guarda las imágenes de los objetos
        Storage::disk('public')->put('posts/botin/mascota-ojito.webp', file_get_contents(public_path('images/botin/mascota-ojito.webp')));
    }

    public function down(): void
    {
        DB::table('posts')->where('es_enemigo', Post::BESTIA)->delete();
        Schema::dropIfExists('cacerias');
        Schema::table('personajes', fn (Blueprint $table) => $table->dropColumn(array_column(Caza::TROFEOS, 'columna')));
    }
};
