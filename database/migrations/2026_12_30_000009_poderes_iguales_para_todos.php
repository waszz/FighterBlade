<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Poderes que daban distinto (o nada) según el tipo de daño, ahora iguales para todos:
//  - El daño directo es un % de todo el daño hecho en la batalla y se suma al final (Explorar::porcentajeDanioDirecto)
//  - SUPER ENERGÍA y SUPER FUERZA cambian de nombre y suben el Poder de Batalla entero (App\Support\PoderesStats)
// Se actualizan los mismos poderes: los sets fusionados con ellos los conservan
return new class extends Migration
{
    const DIRECTOS = [
        'DIRECT DAMAGE' => 'Al final de la batalla suma daño directo: un 35% de todo el daño que hiciste.',
        'CONGELAR' => 'Al final de la batalla suma daño directo: un 15% de todo el daño que hiciste. 10% de chances de dejar Congelado al contrincante en pelea.',
        'HEMORRAGIA' => 'Al final de la batalla suma daño directo: un 15% de todo el daño que hiciste. 10% de chances de dejar Desangrado al contrincante en pelea.',
        'SANGRADO' => 'Al final de la batalla suma daño directo: un 15% de todo el daño que hiciste. 10% de chances de dejar Desangrado al contrincante en pelea.',
        'QUEMAR' => 'Al final de la batalla suma daño directo: un 15% de todo el daño que hiciste. 10% de chances de dejar Quemado al contrincante en pelea.',
    ];
    const NUEVOS = [
        'SUPER ENERGÍA' => ['PODER INTERIOR', 'super_energia.png'],
        'SUPER FUERZA'  => ['PODER TITÁNICO', 'super_fuerza.png'],
    ];

    public function up(): void
    {
        foreach (self::DIRECTOS as $nombre => $texto) {
            foreach (DB::table('poderes')->where('nombre', $nombre)->get(['id', 'modificadores']) as $poder) {
                $mods = array_map(fn ($mod) => ($mod['tipo'] ?? '') === 'daño_directo' ? ['stat_base' => 'danio_hecho'] + $mod : $mod, json_decode($poder->modificadores, true) ?: []);
                DB::table('poderes')->where('id', $poder->id)->update(['descripcion' => $texto, 'modificadores' => json_encode($mods, JSON_UNESCAPED_UNICODE)]);
            }
        }
        foreach (self::NUEVOS as $antes => [$nombre, $imagen]) {
            DB::table('poderes')->where('nombre', $antes)->update([
                'nombre' => $nombre, 'imagen' => $imagen, 'descripcion' => 'Sube un 19% tu Poder de Batalla.',
                'modificadores' => json_encode([['tipo' => 'multiplicador_poder', 'factor' => 1.19]]),
            ]);
        }
        // Los que anula ANULACIÓN DE PODER van por nombre
        $nombres = array_map(fn ($nuevo) => $nuevo[0], self::NUEVOS);
        foreach (DB::table('poderes')->where('nombre', 'ANULACIÓN DE PODER')->get(['id', 'modificadores']) as $poder) {
            $mods = array_map(fn ($mod) => isset($mod['poderes']) ? ['poderes' => array_map(fn ($n) => $nombres[$n] ?? $n, $mod['poderes'])] + $mod : $mod, json_decode($poder->modificadores, true) ?: []);
            DB::table('poderes')->where('id', $poder->id)->update(['modificadores' => json_encode($mods, JSON_UNESCAPED_UNICODE)]);
        }
    }

    public function down(): void
    {
    }
};
