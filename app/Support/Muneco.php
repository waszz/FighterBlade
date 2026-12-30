<?php

namespace App\Support;

use App\Models\Objeto;
use App\Models\Personaje;
use Illuminate\Support\Facades\DB;

// El muñeco que representa a cada jugador: todos tienen el mismo cuerpo y eligen el color del pelo, de los ojos y de la ropa.
// Encima se le ven los equipamientos que lleva puestos. No da poder ni pelea. Una skin (Cosmeticos, tipo "heroe") lo reemplaza.
// Los dibujos están en storage/app/public/heroes/muneco y no van al repo (resources/heroes/muneco.py): sin ellos no se muestra
class Muneco
{
    const ORO_CAMBIAR = 500; // elegir los colores la primera vez es gratis

    // El color es el de la muestra para elegir; los del dibujo están en muneco.py
    const PELO = [
        'negro' => '#36323d', 'castano' => '#6b4226', 'rubio' => '#dba63a', 'pelirrojo' => '#c2441a', 'rojo' => '#bd1a2c',
        'blanco' => '#e3e8f0', 'azul' => '#2f62d6', 'verde' => '#2a9150', 'violeta' => '#7a3cc4', 'rosa' => '#e0609f',
    ];

    const OJOS = [
        'marron' => '#8a4f24', 'azul' => '#2f7df0', 'celeste' => '#45d0f5', 'verde' => '#2fb457', 'dorado' => '#f0b41e', 'rojo' => '#ea2b2b',
        'violeta' => '#a045ee', 'rosa' => '#f25ba6',
    ];

    const ROPA = [
        'blanca' => '#f0ede6', 'gris' => '#838b99', 'negra' => '#34343e', 'marron' => '#75502e', 'roja' => '#d8383c', 'naranja' => '#ec8238',
        'amarilla' => '#ecc04a', 'verde' => '#4aa85c', 'celeste' => '#5cc4da', 'azul' => '#4a7ad8', 'violeta' => '#8c58cc', 'rosa' => '#e880b0',
    ];

    // Lo que tapa el casco: con estos se ve toda la cabeza
    const CASCOS_ABIERTOS = ['ninja', 'dorado', 'karateka', 'z30', 'z55'];
    // Y estos tapan la cara entera: la cabeza no se dibuja
    const CASCOS_CERRADOS = ['z25', 'z35', 'z40', 'z60', 'z70', 'z75', 'z80', 'z85', 'z90', 'z100', 'jinete', 'marcado', 'elegido'];

    // Armas sin un mango como el de las demás: traen su propia mano o tapan la del muñeco. Con otros guantes, la mano queda como está
    const SIN_MANGO = ['garras', 'hierro', 'karateka', 'patriota', 'sol', 'espectral', 'z30', 'jinete'];

    const CARPETA = 'heroes/muneco/';

    private static function esta(string $archivo): bool
    {
        return is_file(storage_path('app/public/' . self::CARPETA . $archivo . '.webp'));
    }

    // Con qué nombre está dibujada una pieza: su equipamiento o, si es de una zona, z y el nivel
    private static function clave(?Objeto $pieza): ?string
    {
        if (! $pieza) {
            return null;
        }

        return $pieza->equipamiento ?: (preg_match('~botin/[a-z]+-(\d+)\.~', (string) $pieza->imagen, $partes) ? "z{$partes[1]}" : null);
    }

    public static function hay(): bool
    {
        return self::esta('cabeza');
    }

    public static function vale(?string $pelo, ?string $ojos, ?string $ropa): bool
    {
        return isset(self::PELO[$pelo ?? ''], self::OJOS[$ojos ?? ''], self::ROPA[$ropa ?? '']);
    }

    public static function alAzar(): array
    {
        return ['pelo' => array_rand(self::PELO), 'ojos' => array_rand(self::OJOS), 'ropa' => array_rand(self::ROPA)];
    }

    // Guarda los colores: la primera vez y al empezar una ronda ($gratis) no se cobra; después cuesta oro. Devuelve el motivo si no se pudo, o null
    public static function guardar(Personaje $personaje, ?string $pelo, ?string $ojos, ?string $ropa, bool $gratis = false): ?string
    {
        if (! self::vale($pelo, $ojos, $ropa)) {
            return 'Elegí el color del pelo, de los ojos y de la ropa.';
        }
        $antes = $personaje->only(['pelo', 'ojos', 'ropa']);
        $nuevo = compact('pelo', 'ojos', 'ropa');
        if ($antes === $nuevo) {
            return null;
        }
        // Cobra y cambia junto, y solo si nadie lo cambió recién (dos toques seguidos no cobran dos veces)
        $precio = $personaje->pelo && ! $gratis ? self::ORO_CAMBIAR : 0;
        $cambio = Personaje::whereKey($personaje->id)->where($antes)->when($precio, fn ($q) => $q->where('oro', '>=', $precio))
            ->update($nuevo + ($precio ? ['oro' => DB::raw("oro - {$precio}")] : []));
        if (! $cambio) {
            return "Cambiar los colores cuesta {$precio} de oro y no te alcanza.";
        }
        $personaje->refresh();

        return null;
    }

    // Los colores que eligió [pelo, ojos, ropa]. El que todavía no eligió tiene unos que salen de su número, siempre los mismos:
    // así todos muestran su muñeco en la ficha, aunque no hayan vuelto a entrar
    public static function colores(Personaje $jugador): array
    {
        if (self::vale($jugador->pelo, $jugador->ojos, $jugador->ropa)) {
            return [$jugador->pelo, $jugador->ojos, $jugador->ropa];
        }
        $elegir = fn (array $de, string $cual) => array_keys($de)[crc32($cual . $jugador->id) % count($de)];

        return [$elegir(self::PELO, 'pelo'), $elegir(self::OJOS, 'ojos'), $elegir(self::ROPA, 'ropa')];
    }

    // Los dibujos que lo forman, de atrás hacia adelante.
    // Con $jugador, lo que lleva puesto (en $lugares) y tiene dibujo
    public static function capas(string $pelo, string $ojos, string $ropa, ?Personaje $jugador = null, array $lugares = ['casco', 'armadura', 'guantes', 'botas', 'arma', 'reliquia']): array
    {
        $puesto = [];
        foreach ($jugador ? $lugares : [] as $lugar) {
            $clave = self::clave($jugador->$lugar);
            $puesto[$lugar] = $clave && self::esta("{$clave}-{$lugar}") ? "{$clave}-{$lugar}" : null;
        }
        $puesto += array_fill_keys(['casco', 'armadura', 'guantes', 'botas', 'arma', 'reliquia'], null);
        // Con un arma, la mano va cerrada sobre el mango: la del dibujo de ese equipamiento (-puno), la que sirve para las demás armas
        // (-agarre) o, sin guantes, la de piel. El cuerpo va sin esa mano, que es más grande
        $puno = '';
        if ($puesto['arma']) {
            [$guantes, $arma] = [$puesto['guantes'] ? self::clave($jugador->guantes) : 'mano', self::clave($jugador->arma)];
            $mano = $guantes === $arma ? "{$guantes}-puno" : "{$guantes}-agarre";
            if (($guantes === $arma || ! in_array($arma, self::SIN_MANGO, true)) && self::esta($mano)) {
                $puesto['guantes'] = $mano;
                $puno = '-puno';
                // El arma que en su dibujo se agarra en otro lugar, corrida hasta esta mano
                if ($guantes !== $arma && self::esta("{$arma}-suelta")) {
                    $puesto['arma'] = "{$arma}-suelta";
                }
            }
        }
        // Con casco, de la cabeza queda lo que se ve por la abertura; con armadura, la ropa que asoma va oscura y más angosta
        $casco = $puesto['casco'] ? self::clave($jugador->casco) : null;
        $corte = $casco && ! in_array($casco, self::CASCOS_ABIERTOS, true) ? '-casco' : '';
        $cabeza = in_array($casco, self::CASCOS_CERRADOS, true) ? [] : ["cabeza{$corte}", "ojos-{$ojos}", "pelo-{$pelo}{$corte}"];
        [$cuerpo, $ropa] = $puesto['armadura'] ? ['cuerpo-armadura', 'armadura'] : ['cuerpo', $ropa];
        $ruta = fn (array $capas) => array_map(fn ($capa) => self::CARPETA . $capa . '.webp', array_values(array_filter($capas)));

        return $ruta(['piernas', $cuerpo . $puno, "ropa-{$ropa}", $puesto['botas'], $puesto['armadura'], $puesto['guantes'], $puesto['reliquia'], ...$cabeza, $puesto['casco'], $puesto['arma']]);
    }

    // Los mismos dibujos en tramos, cortados en cada pieza que tiene +25 o más: [['capas' => [...], 'brillo' => 'brillo-25'|null], ...].
    // El reflejo va encima de la última capa de su tramo, así lo tapa lo que esa pieza tiene adelante
    // $alas: las que lleva (Cosmeticos, tipo "alas"); una capa cae sobre los hombros, delante de la armadura y debajo de la cabeza
    public static function tramos(Personaje $jugador, ?string $alas = null): array
    {
        $tramos = [];
        $capas = [];
        $hombros = $alas && is_file(storage_path("app/public/alas/{$alas}-hombros.webp")) ? "alas/{$alas}-hombros.webp" : null;
        foreach (self::capas(...self::colores($jugador), jugador: $jugador) as $ruta) {
            // Un casco cerrado va sin cabeza: caen antes del casco. El collar (resources/heroes/collares.py) va por encima
            if ($hombros && preg_match('/^cabeza|-(casco|reliquia)\.webp$/', basename($ruta))) {
                $capas[] = $hombros;
                $hombros = null;
            }
            $capas[] = $ruta;
            $ruta = str_replace(['-puno.webp', '-agarre.webp', '-suelta.webp'], ['-guantes.webp', '-guantes.webp', '-arma.webp'], $ruta);
            $lugar = substr(strrchr(basename($ruta, '.webp'), '-') ?: '', 1);
            $pieza = in_array($lugar, ['casco', 'armadura', 'guantes', 'botas', 'arma', 'reliquia'], true) ? $jugador->$lugar : null;
            // Solo la pieza puesta: cuerpo-armadura y pelo-rubio-casco son partes del cuerpo
            if ($pieza && basename($ruta) === self::clave($pieza) . "-{$lugar}.webp" && ($brillo = Herreria::brillo((int) $pieza->forja))) {
                $tramos[] = ['capas' => $capas, 'brillo' => $brillo];
                $capas = [];
            }
        }

        return $capas ? [...$tramos, ['capas' => $capas, 'brillo' => null]] : $tramos;
    }

    // La reliquia que flota al lado (las mágicas que no se cuelgan): ['ruta' => ..., 'brillo' => 'brillo-25'|null], o null
    public static function flota(Personaje $jugador): ?array
    {
        $clave = self::clave($jugador->reliquia);

        return $clave && self::esta("{$clave}-flota")
            ? ['ruta' => self::CARPETA . "{$clave}-flota.webp", 'brillo' => Herreria::brillo((int) $jugador->reliquia->forja) ?: null] : null;
    }

    // Su cara con el casco y la armadura que lleva puestos, para asset('storage/' . ...), o null. Se arma la primera vez que hace falta
    // y queda guardada. En una lista, traer antes las relaciones casco y armadura
    public static function cara(Personaje $jugador): ?string
    {
        if (! self::hay()) {
            return null;
        }
        [$pelo, $ojos, $ropa] = self::colores($jugador);
        $capas = self::capas($pelo, $ojos, $ropa, $jugador, ['casco', 'armadura']);
        $puesto = array_values(preg_grep('/-(casco|armadura)\.webp$/', preg_grep('~/(cabeza|pelo|cuerpo|ropa)-~', $capas, PREG_GREP_INVERT)));
        $nombre = "caras/{$pelo}-{$ojos}-{$ropa}" . implode('', array_map(fn ($capa) => '-' . basename($capa, '.webp'), $puesto));
        $ruta = self::CARPETA . $nombre . '.webp';
        if (self::esta($nombre)) {
            return $ruta;
        }
        // Lo que se recorta del dibujo: con casco, de más lejos para que entre
        [$x, $y, $lado] = str_contains($nombre, '-casco') ? [136, 6, 220] : [155, 67, 182];
        $cara = imagecreatetruecolor($lado, $lado);
        // Fondo del color de la ropa, más oscuro hacia abajo
        [$r, $g, $b] = sscanf(self::ROPA[$ropa], '#%02x%02x%02x');
        for ($fila = 0; $fila < $lado; $fila++) {
            $luz = 0.5 - 0.34 * $fila / $lado;
            imageline($cara, 0, $fila, $lado, $fila, imagecolorallocate($cara, (int) ($r * $luz), (int) ($g * $luz), (int) ($b * $luz)));
        }
        foreach ($capas as $capa) {
            $dibujo = @imagecreatefromwebp(storage_path('app/public/' . $capa));
            if (! $dibujo) {
                return null;
            }
            imagecopy($cara, $dibujo, 0, 0, $x, $y, $lado, $lado);
        }
        $archivo = storage_path('app/public/' . $ruta);
        @mkdir(dirname($archivo), 0775, true);
        // Se escribe aparte y se renombra: si la piden dos a la vez, nadie ve una imagen a medias
        $temporal = $archivo . '.' . uniqid();
        if (! @imagewebp($cara, $temporal, 95) || ! @rename($temporal, $archivo)) {
            @unlink($temporal);

            return null;
        }

        return $ruta;
    }
}
