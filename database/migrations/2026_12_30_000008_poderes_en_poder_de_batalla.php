<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Las descripciones de los poderes hablan de Poder de Batalla y no de los atributos de antes (ATA, FUE, VEL...). Lo que hacen no cambia (los que sí, en la migración siguiente):
// cada % sale de cuánto pesa ese atributo en App\Support\PoderBatalla::REPARTO. Solo toca las que todavía nombran un atributo
return new class extends Migration
{
    const TEXTOS = [
        'COMBO VELOZ' => 'Sube un 15% tu Poder de Batalla durante los primeros 3 rounds.',
        'CONTROL CLIMATICO' => 'El rival pelea con 7,5% menos de Poder de Batalla.',
        'ENEMISTAD' => 'Sube tu Poder de Batalla durante los primeros 5 rounds, según tu tipo de daño: 17,5% con físico, 11% con elemental y 14% con híbrido.',
        'ENERGIZADO' => 'Sube tu Poder de Batalla según tu tipo de daño: 12% con físico, 20% con elemental y 12% con híbrido.',
        'FRENESÍ' => '20% de chance de entrar en Frenesí, un estado que sube tu Poder de Batalla según tu tipo de daño: 24,5% con físico, 16% con elemental y 19% con híbrido.',
        'FURIA CIEGA' => '20% de chance de entrar en Furia Ciega, un estado que sube un 14% tu Poder de Batalla para atacar y lo baja un 7,5% para defender.',
        'GOLPES VELOCES' => 'Sube tu Poder de Batalla según tu tipo de daño: 24% con físico, 24% con elemental y 20% con híbrido.',
        'INSTINTO MEJORADO' => 'Sube tu Poder de Batalla durante el primer round, según tu tipo de daño: 45% con físico, 70% con elemental y 55% con híbrido. Anula los siguientes poderes: Camuflaje.',
        'INTIMIDAR' => 'El rival pelea con 11% menos de Poder de Batalla: se defiende peor.',
        'MOLE' => 'Sube tu Poder de Batalla según tu tipo de daño: 20% con físico, 12% con elemental y 12% con híbrido.',
        'OFENSIVO EXPERTO' => 'Sube tu Poder de Batalla según tu tipo de daño: 24% con físico, 24% con elemental y 20% con híbrido.',
        'SUPER ATAQUE' => 'Sube tu Poder de Batalla según tu tipo de daño: 22,5% con físico, 22,5% con elemental y 19% con híbrido.',
        'SUPER CARGA' => '30% de chance de entrar en Super Carga, un estado que sube tu Poder de Batalla según tu tipo de daño: 4% con físico, 10% con elemental y 7,5% con híbrido.',
        'SUPER DEFENSA' => 'Sube un 11% tu Poder de Batalla.',
        'SUPER NOVA' => '20% de chance de entrar en Super Nova, un estado que sube tu Poder de Batalla según tu tipo de daño: 7,5% con físico, 20% con elemental y 15% con híbrido.',
        'SUPER RESISTENCIA' => 'Sube un 11% tu Poder de Batalla.',
        'SUPER SENTIDOS' => 'Sube tu Poder de Batalla durante los primeros 3 rounds, según tu tipo de daño: 35% con físico, 22,5% con elemental y 27,5% con híbrido. Anula los siguientes poderes: Camuflaje.',
        'SUPER VELOCIDAD' => 'Reduce en un 50% el tiempo de viaje y sube un 11% tu Poder de Batalla.',
        'TÉCNICAS CERTERAS' => 'Sube tu Poder de Batalla según tu tipo de daño: 20% con físico, 12% con elemental y 12% con híbrido.',
        'TRANCE' => '20% de chance de entrar en Trance, un estado que sube tu Poder de Batalla según tu tipo de daño: 16% con físico, 16% con elemental y 14% con híbrido.',
    ];

    public function up(): void
    {
        foreach (DB::table('poderes')->whereIn('nombre', array_keys(self::TEXTOS))->get(['id', 'nombre', 'descripcion']) as $poder) {
            if (preg_match('/\b(ATA|FUE|VEL|ENE|DEF|RES)\b/', (string) $poder->descripcion)) {
                DB::table('poderes')->where('id', $poder->id)->update(['descripcion' => self::TEXTOS[$poder->nombre]]);
            }
        }
    }

    public function down(): void
    {
    }
};
