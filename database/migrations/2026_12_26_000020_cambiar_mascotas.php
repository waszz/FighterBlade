<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

// Las mascotas pasan a ser de pixel art (App\Support\Mascota): copia sus íconos y convierte las que ya había,
// con su forja y su poder: los dragones en Dragoncito y las demás en Gato Ninja
return new class extends Migration
{
    public function up(): void
    {
        foreach (glob(public_path('images/botin/mascota-*.webp')) as $archivo) {
            Storage::disk('public')->put('posts/botin/' . basename($archivo), file_get_contents($archivo));
        }

        $gato = ['Gato Ninja', 'gato'];
        foreach (['dragon' => ['Dragoncito', 'dragoncito'], 'oso' => $gato, 'zorro' => $gato, 'rana' => $gato, 'ardilla' => $gato] as $antes => [$nombre, $clave]) {
            DB::table('objetos')->where('tipo', 'mascota')
                ->where(fn ($q) => $q->where('imagen', "botin/mascota-{$antes}.webp")->orWhere('imagen', 'like', "botin/mascota-{$antes}-%"))
                ->update(['nombre' => $nombre, 'imagen' => "botin/mascota-{$clave}.webp"]);
        }
    }
};
