<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Storage;

// Los dibujos de los cofres y las joyas están en storage (fuera de git): se copian los nuevos desde public/images/torre.
// Los anteriores quedan guardados en posts/torre-anterior
return new class extends Migration
{
    public function up(): void
    {
        $disco = Storage::disk('public');
        foreach (glob(public_path('images/torre/*.png')) as $archivo) {
            $nombre = basename($archivo);
            if ($disco->exists("posts/torre/$nombre") && ! $disco->exists("posts/torre-anterior/$nombre")) {
                $disco->copy("posts/torre/$nombre", "posts/torre-anterior/$nombre");
            }
            $disco->put("posts/torre/$nombre", file_get_contents($archivo));
        }
    }

    public function down(): void
    {
        $disco = Storage::disk('public');
        foreach ($disco->files('posts/torre-anterior') as $archivo) {
            $disco->put('posts/torre/' . basename($archivo), $disco->get($archivo));
        }
    }
};
