<?php

namespace App\Support;

use App\Models\Personaje;

// Gemas de la Herrería: cada intento de forja gasta gemas del tipo de la parte (casco, armadura, guantes y botas usan las de Equipo; el arma, las de
// Entrenamiento; los anillos y las reliquias, las de Accesorio).
// No ocupan lugar en el inventario: son un contador del personaje, como el oro. Caen en las expediciones, las da el jefe de la
// semana y se compran en Extras con esmeraldas
class Gemas
{
    // columna: en personajes. imagen: public/images/iconos. borde y texto: los colores con los que se muestra
    const TIPOS = [
        'equipo'        => ['nombre' => 'Gema de Equipo',        'columna' => 'gemas_equipo',        'imagen' => 'gema-equipo',        'borde' => 'border-sky-500',    'texto' => 'text-sky-300'],
        'entrenamiento' => ['nombre' => 'Gema de Entrenamiento', 'columna' => 'gemas_entrenamiento', 'imagen' => 'gema-entrenamiento', 'borde' => 'border-yellow-400', 'texto' => 'text-yellow-300'],
        'accesorio'     => ['nombre' => 'Gema de Accesorio',     'columna' => 'gemas_accesorio',     'imagen' => 'gema-accesorio',     'borde' => 'border-purple-500', 'texto' => 'text-purple-300'],
    ];

    // Un intento gasta 1 gema hasta +10, 2 hasta +20... 10 hasta +100
    const FORJA_POR_GEMA = 10;

    // Expedición: % de que caigan al ganar, y cuántas: 1, más 1 cada ZONA_POR_GEMA niveles de la zona, por la duración
    const CHANCE_EXPEDICION = 40;
    const CHANCE_ZONA_INICIAL = 15; // El Comienzo: expediciones de 2 minutos, 1 gema de cualquier tipo
    const ZONA_POR_GEMA = 25;

    // Jefe de la semana: de cada tipo, JEFE_BASE más 1 cada 2 niveles del jugador (nivel 26 → 23, nivel 100 → 60)
    const JEFE_BASE = 10;

    // Extras: cantidad => esmeraldas
    const PAQUETES = [5 => 100, 25 => 450, 100 => 1600];

    // La gema que usa un objeto de la Herrería
    public static function tipoDe(string $tipoObjeto): string
    {
        return match ($tipoObjeto) {
            'casco', 'armadura', 'guantes', 'botas' => 'equipo',
            'arma'              => 'entrenamiento',
            default             => isset(self::TIPOS[$tipoObjeto]) ? $tipoObjeto : 'accesorio',
        };
    }

    // Cuántas gasta un intento de llegar a ese +
    public static function costo(int $objetivo): int
    {
        return intdiv(max(1, $objetivo) - 1, self::FORJA_POR_GEMA) + 1;
    }

    public static function tiene(Personaje $personaje, string $tipo): int
    {
        return (int) $personaje->{self::TIPOS[$tipo]['columna']};
    }

    // La duración elige el tipo, igual que con las partes: 5 minutos equipo, 10 entrenamiento y 15 accesorio
    public static function tipoPorMinutos(int $minutos): string
    {
        return match (true) {
            $minutos >= 15 => 'accesorio',
            $minutos >= 10 => 'entrenamiento',
            default        => 'equipo',
        };
    }

    // Las más largas dan más: ×1, ×2 y ×3
    public static function cantidadExpedicion(int $minutos, int $nivelZona): int
    {
        return (1 + intdiv(max(0, $nivelZona), self::ZONA_POR_GEMA)) * max(1, min(3, intdiv($minutos, 5)));
    }

    // Lo que cae al ganar una expedición: [tipo => cantidad], vacío si no cae nada
    public static function deExpedicion(int $minutos, int $nivelZona, bool $zonaInicial): array
    {
        if (random_int(1, 100) > ($zonaInicial ? self::CHANCE_ZONA_INICIAL : self::CHANCE_EXPEDICION)) {
            return [];
        }

        return $zonaInicial
            ? [array_rand(self::TIPOS) => 1]
            : [self::tipoPorMinutos($minutos) => self::cantidadExpedicion($minutos, $nivelZona)];
    }

    public static function cantidadJefe(int $nivel): int
    {
        return self::JEFE_BASE + intdiv($nivel, 2);
    }

    // [tipo => cantidad]
    public static function dar(Personaje $personaje, array $gemas): void
    {
        foreach ($gemas as $tipo => $cantidad) {
            $personaje->increment(self::TIPOS[$tipo]['columna'], $cantidad);
        }
    }
}
