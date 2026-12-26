<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\MercadoPocion;

class MercadoPocionesSeeder extends Seeder
{
    public function run()
    {
        MercadoPocion::create([
        'nombre' => 'Poción de Recuperación',
        'tipo' => 'pocion',
        'imagen' => 'pocion-recuperacion.png',
        'nivel' => 1,
        'requisitos' => [],
        'stats' => [
            'usos_restantes' => 5,
            'usos_totales' => 5,
            'multiplicador' => 15,
            'afecta' => 'recuperacion',
        ],
        'descripcion' => 'Recuperación de 15 segundos',
        'precio' => 150,
        'moneda' => 'oro',
    ]);

    MercadoPocion::create([
        'nombre' => 'Poción de Búsqueda',
        'tipo' => 'pocion',
        'imagen' => 'pocion-busqueda.png',
        'nivel' => 1,
        'requisitos' => [],
        'stats' => [
            'usos_restantes' => 1,
            'usos_totales' => 1,
            'multiplicador' => 1,
            'afecta' => 'drop_partes',
        ],
        'descripcion' => '100% de probabilidad de drop',
        'precio' => 250,
        'moneda' => 'diamante',
    ]);

        // Pociones de Poder: común, rara y legendaria
        foreach (\App\Support\PocionPoder::RAREZAS as $rareza => $pocion) {
            MercadoPocion::create([
                'nombre' => $pocion['nombre'],
                'tipo' => 'pocion',
                'imagen' => $pocion['imagen'],
                'nivel' => 1,
                'requisitos' => [],
                'stats' => \App\Support\PocionPoder::stats($rareza),
                'descripcion' => $pocion['descripcion'],
                'precio' => $pocion['precio'],
                'moneda' => 'diamante',
            ]);
        }

        // Agregá más pociones si querés acá
    }
}
