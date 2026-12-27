<?php

namespace App\Console\Commands;

use App\Support\Imagen;
use Illuminate\Console\Command;

// Achica las fotos pesadas ya subidas (App\Support\Imagen). Las originales quedan en storage/app/imagenes-originales.
// Uso: php artisan imagenes:achicar --simular   (muestra cuánto se ahorra, sin cambiar nada)
class AchicarImagenes extends Command
{
    protected $signature = 'imagenes:achicar {--simular}';
    protected $description = 'Achica las fotos pesadas de los sets y personajes (guarda las originales)';

    public function handle(): int
    {
        $simular = (bool) $this->option('simular');
        $cuantas = $ahorro = 0;
        foreach (glob(storage_path('app/public/posts/*.{png,jpg,jpeg,PNG,JPG,JPEG}'), GLOB_BRACE) as $archivo) {
            if ($menos = Imagen::achicar($archivo, storage_path('app/imagenes-originales'), $simular)) {
                $cuantas++;
                $ahorro += $menos;
            }
        }
        $this->info(($simular ? 'Se achicarían ' : 'Se achicaron ') . "{$cuantas} imágenes: " . round($ahorro / 1048576, 1) . ' MB menos.');

        return self::SUCCESS;
    }
}
