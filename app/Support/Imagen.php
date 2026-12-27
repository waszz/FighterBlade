<?php

namespace App\Support;

// Achica las fotos pesadas que se suben (sets y personajes): en el juego se ven a unos 300 px como mucho.
// Los gifs no se tocan. Si algo falla, el archivo queda como estaba
class Imagen
{
    const LADO_MAX = 640;
    const PESO_MIN = 150 * 1024;

    // Devuelve cuántos bytes se ahorraron (0: no hacía falta o no se pudo). respaldo: carpeta donde dejar antes la original
    public static function achicar(string $archivo, ?string $respaldo = null, bool $simular = false): int
    {
        $antes = is_file($archivo) ? filesize($archivo) : 0;
        $datos = $antes > self::PESO_MIN && function_exists('imagecreatetruecolor') ? @getimagesize($archivo) : false;
        $esPng = ($datos[2] ?? null) === IMAGETYPE_PNG;
        if (! $datos || (! $esPng && $datos[2] !== IMAGETYPE_JPEG)) {
            return 0;
        }

        $original = $esPng ? @imagecreatefrompng($archivo) : @imagecreatefromjpeg($archivo);
        if (! $original) {
            return 0;
        }
        [$ancho, $alto] = $datos;
        $escala = min(1, self::LADO_MAX / max($ancho, $alto));
        $w = max(1, (int) round($ancho * $escala));
        $h = max(1, (int) round($alto * $escala));
        $nueva = imagecreatetruecolor($w, $h);
        imagealphablending($nueva, false);
        imagesavealpha($nueva, true);
        imagecopyresampled($nueva, $original, 0, 0, 0, 0, $w, $h, $ancho, $alto);

        $temporal = $archivo . '.tmp';
        $listo = $esPng ? imagepng($nueva, $temporal, 9) : imagejpeg($nueva, $temporal, 84);
        clearstatcache();
        $despues = $listo ? filesize($temporal) : 0;
        // Solo vale la pena si baja al menos un 15 %
        if (! $despues || $despues > $antes * .85 || $simular) {
            @unlink($temporal);

            return $despues && $despues <= $antes * .85 ? $antes - $despues : 0;
        }
        if ($respaldo) {
            @mkdir($respaldo, 0755, true);
            $copia = $respaldo . '/' . basename($archivo);
            if (! is_file($copia) && ! copy($archivo, $copia)) {
                @unlink($temporal);

                return 0;
            }
        }

        return rename($temporal, $archivo) ? $antes - $despues : 0;
    }
}
