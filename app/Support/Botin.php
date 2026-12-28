<?php

namespace App\Support;

use App\Models\Mazmorra;
use App\Models\Objeto;
use App\Models\Personaje;

// Botín: armas, cascos, armaduras, guantes, botas y reliquias que se equipan aparte del set. Cada nivel de zona (5, 10, ..., 100)
// tiene sus 4 objetos propios (los guantes y las botas salen solo de los equipamientos, ver App\Support\Equipamiento), y suman su nivel de Poder de Batalla (más si son raros). Caen en las expediciones, los cofres,
// la Mazmorra y el jefe de la semana. No son de ningún set ni se fusionan, pero se forjan (cada + suma 1), y en el Torneo no cuentan.
// Imágenes: storage/app/public/posts/botin/{tipo}-{nivel}.webp (las migraciones las copian desde public/images/botin). Íconos de
// ParkEusung (CC0) y Subeen Studio (uso comercial permitido); el resto, generados para el juego con la IA de imágenes de Canva
class Botin
{
    // tipo del objeto = relación en Personaje; columna en personajes: {tipo}_id. Ranura vacía: images/botin/ranura-{tipo}.webp
    const LUGARES = [
        'arma'     => ['nombre' => 'Arma'],
        'casco'    => ['nombre' => 'Casco'],
        'armadura' => ['nombre' => 'Armadura'],
        'guantes'  => ['nombre' => 'Guantes'],
        'botas'    => ['nombre' => 'Botas'],
        'reliquia' => ['nombre' => 'Reliquia'],
        'mascota'  => ['nombre' => 'Mascota'], // App\Support\Mascota
    ];

    // nivel de la zona => sus 4 objetos
    const OBJETOS = [
        5   => ['arma' => 'Espada de Práctica', 'casco' => 'Casco de Recluta', 'armadura' => 'Peto de Cuero', 'reliquia' => 'Talismán de Runa'],
        10  => ['arma' => 'Daga de Contrabando', 'casco' => 'Capucha de Pirata', 'armadura' => 'Chaleco de Bandido', 'reliquia' => 'Llave Maestra'],
        15  => ['arma' => 'Hacha del Bosque', 'casco' => 'Casco de Astas', 'armadura' => 'Coraza de Hojas', 'reliquia' => 'Semilla Viva'],
        20  => ['arma' => 'Espada de Escarcha', 'casco' => 'Casco Glacial', 'armadura' => 'Armadura de Hielo', 'reliquia' => 'Corazón de Hielo'],
        25  => ['arma' => 'Garrote de Púas', 'casco' => 'Casco del Verdugo', 'armadura' => 'Coraza de Púas', 'reliquia' => 'Collar de Colmillos'],
        30  => ['arma' => 'Arco del Desierto', 'casco' => 'Turbante del Sultán', 'armadura' => 'Túnica de Arena', 'reliquia' => 'Reloj de Arena'],
        35  => ['arma' => 'Lanza de Jade', 'casco' => 'Kabuto de Jade', 'armadura' => 'Armadura Samurái', 'reliquia' => 'Disco de Jade'],
        40  => ['arma' => 'Katana Sombría', 'casco' => 'Capucha Espectral', 'armadura' => 'Manto de Sombras', 'reliquia' => 'Orbe Oscuro'],
        45  => ['arma' => 'Hacha del Berserker', 'casco' => 'Casco de Gladiador', 'armadura' => 'Coraza de Gladiador', 'reliquia' => 'Cáliz de Rubíes'],
        50  => ['arma' => 'Martillo de la Tormenta', 'casco' => 'Yelmo de Valquiria', 'armadura' => 'Armadura del Trueno', 'reliquia' => 'Rayo Embotellado'],
        55  => ['arma' => 'Espada Rúnica', 'casco' => 'Corona Real', 'armadura' => 'Escudo del León', 'reliquia' => 'Tomo Arcano'],
        60  => ['arma' => 'Hacha del Sol', 'casco' => 'Casco Solar', 'armadura' => 'Coraza del Paladín', 'reliquia' => 'Disco Solar'],
        65  => ['arma' => 'Cetro de Esmeralda', 'casco' => 'Yelmo Élfico', 'armadura' => 'Escamas de Esmeralda', 'reliquia' => 'Corazón de Esmeralda'],
        70  => ['arma' => 'Bastón Ígneo', 'casco' => 'Yelmo del Vampiro', 'armadura' => 'Capa de Sombras', 'reliquia' => 'Corazón Maldito'],
        75  => ['arma' => 'Mandoble de Brasas', 'casco' => 'Yelmo Volcánico', 'armadura' => 'Guanteletes del Demonio', 'reliquia' => 'Núcleo de Lava'],
        80  => ['arma' => 'Katana de las Mareas', 'casco' => 'Casco Abisal', 'armadura' => 'Escamas del Abismo', 'reliquia' => 'Anillo de Zafiro'],
        85  => ['arma' => 'Maza de la Plaga', 'casco' => 'Máscara de la Plaga', 'armadura' => 'Armadura de Huesos', 'reliquia' => 'Cráneo Encendido'],
        90  => ['arma' => 'Dagas Gemelas', 'casco' => 'Cráneo del Demonio', 'armadura' => 'Escudo Carmesí', 'reliquia' => 'Anillo de Sello'],
        95  => ['arma' => 'Hacha del Conquistador', 'casco' => 'Casco Bárbaro', 'armadura' => 'Coraza de Dragón', 'reliquia' => 'Cuerno de Guerra'],
        100 => ['arma' => 'Mandoble Sangriento', 'casco' => 'Yelmo del Campeón', 'armadura' => 'Coraza Oscura', 'reliquia' => 'Amuleto de Calavera'],
    ];

    // poder: × el nivel del objeto. brillo: el metal del marco (.brillo-X en app.css)
    const RAREZAS = [
        'comun'      => ['nombre' => 'Común',      'poder' => 1.0,  'brillo' => '',           'texto' => 'text-gray-300'],
        'raro'       => ['nombre' => 'Raro',       'poder' => 1.15, 'brillo' => 'brillo-25',  'texto' => 'text-sky-300'],
        'epico'      => ['nombre' => 'Épico',      'poder' => 1.3,  'brillo' => 'brillo-50',  'texto' => 'text-purple-300'],
        'legendario' => ['nombre' => 'Legendario', 'poder' => 1.5,  'brillo' => 'brillo-100', 'texto' => 'text-yellow-300'],
    ];

    // % de cada rareza (en el orden de RAREZAS) según de dónde sale
    const CHANCE_RAREZA = [
        'expedicion' => [62, 27, 9, 2],
        'cofre'      => [45, 35, 15, 5],
        'normal'     => [45, 35, 15, 5],   // jefe de la Mazmorra, por dificultad
        'dificil'    => [30, 40, 22, 8],
        'pesadilla'  => [15, 40, 32, 13],
        'jefe'       => [15, 40, 32, 13],  // jefe de la semana
    ];

    // Mazmorra: % de que caiga algo en cada pelea. El jefe de la semana siempre tira uno
    const CHANCE_MAZMORRA = 8;
    const CHANCE_JEFE_MAZMORRA = ['normal' => 50, 'dificil' => 70, 'pesadilla' => 100];

    // % de que caiga algo al ganar una expedición: [desde cuántos minutos => %]. Cuentan los minutos elegidos: con Exploración
    // Rápida tarda menos pero la chance es la misma. En las zonas más bajas que NIVEL_MINIMO_ZONA no cae
    const CHANCE = [15 => 20, 10 => 15, 0 => 10];
    const NIVEL_MINIMO_ZONA = 5;

    public static function es(?string $tipo): bool
    {
        return isset(self::LUGARES[$tipo ?? '']);
    }

    public static function chance(int $minutos, int $nivelZona): int
    {
        if ($nivelZona < self::NIVEL_MINIMO_ZONA) {
            return 0;
        }
        foreach (self::CHANCE as $desde => $chance) {
            if ($minutos >= $desde) {
                return $chance;
            }
        }
        return 0;
    }

    public static function poder(int $nivel, string $rareza): int
    {
        return (int) round($nivel * self::RAREZAS[$rareza]['poder']);
    }

    // El nivel de los objetos que tocan con ese nivel: 5, 10, ..., 100 (hacia abajo; El Comienzo, los de 5)
    public static function nivelDeZona(int $nivel): int
    {
        return max(5, min(100, intdiv($nivel, 5) * 5));
    }

    public static function rarezaAlAzar(string $fuente = 'expedicion'): string
    {
        $pesos = self::CHANCE_RAREZA[$fuente];
        $tirada = random_int(1, array_sum($pesos));
        foreach (array_keys(self::RAREZAS) as $i => $rareza) {
            if (($tirada -= $pesos[$i]) <= 0) {
                return $rareza;
            }
        }
        return 'comun';
    }

    // Uno de los 4 objetos de ese nivel, al azar. Con $personaje (para quién es) a veces sale una pieza de un equipamiento
    public static function objeto(int $nivel, ?string $rareza = null, ?string $tipo = null, ?Personaje $personaje = null): array
    {
        $nivel = self::nivelDeZona($nivel);
        $rareza ??= self::rarezaAlAzar();
        if ($personaje && ! $tipo && random_int(1, 100) <= Equipamiento::CHANCE) {
            return Equipamiento::objeto($personaje, $nivel, $rareza);
        }
        $tipo ??= array_rand(self::OBJETOS[$nivel]);

        return [
            'nombre' => self::OBJETOS[$nivel][$tipo],
            'tipo'   => $tipo,
            'nivel'  => $nivel,
            'rareza' => $rareza,
            'stats'  => ['poder' => self::poder($nivel, $rareza)],
            'imagen' => "botin/{$tipo}-{$nivel}.webp",
        ];
    }

    // Lo que cae al ganar una expedición, o null: uno de los 4 objetos de la zona donde está o, cada tanto, una mascota (App\Support\Mascota)
    public static function deExpedicion(Personaje $personaje, int $minutos, bool $zonaInicial): ?array
    {
        $nivel = (int) ($personaje->ciudadActual?->nivel ?? $personaje->nivel);
        if (random_int(1, 100) <= Mascota::chanceExpedicion($minutos, $zonaInicial)) {
            return Mascota::alAzar('expedicion', $nivel, self::rarezaAlAzar());
        }

        return random_int(1, 100) <= self::chance($minutos, $nivel)
            ? self::objeto($nivel, personaje: $personaje)
            : null;
    }

    // Lo que cae en la Mazmorra (llamar antes de avanzar al rival siguiente), o null
    public static function deMazmorra(Personaje $personaje, Mazmorra $mazmorra): ?array
    {
        $dificultad = isset(self::CHANCE_JEFE_MAZMORRA[$mazmorra->dificultad]) ? $mazmorra->dificultad : 'normal';
        $chance = $mazmorra->esJefe() ? self::CHANCE_JEFE_MAZMORRA[$dificultad] : self::CHANCE_MAZMORRA;

        return random_int(1, 100) <= $chance
            ? self::objeto((int) $personaje->nivel, self::rarezaAlAzar($mazmorra->esJefe() ? $dificultad : 'expedicion'), personaje: $personaje)
            : null;
    }

    public static function deJefeSemanal(Personaje $personaje): array
    {
        $rareza = self::rarezaAlAzar('jefe');

        return random_int(1, 100) <= Mascota::CHANCE_JEFE
            ? Mascota::alAzar('jefe', (int) $personaje->nivel, $rareza)
            : self::objeto((int) $personaje->nivel, $rareza, personaje: $personaje);
    }

    public static function dar(Personaje $personaje, array $objeto): Objeto
    {
        return Objeto::create($objeto + ['personaje_id' => $personaje->id]);
    }
}
