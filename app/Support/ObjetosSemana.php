<?php

namespace App\Support;

use App\Livewire\Mercado;
use App\Models\Objeto;
use App\Models\Personaje;
use App\Models\Post;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

// Objetos de la Semana del Mercado: OFERTA dice qué se vende y a cuánto. Las cosas son las mismas para todos y cambian con el
// mercado (Mercado::proximaRotacion); el botín, el equipamiento y la mascota salen del nivel de cada jugador
class ObjetosSemana
{
    // precio: [base, por nivel del objeto]. Los de más rareza, en esmeraldas
    const OFERTA = [
        ['que' => 'parte', 'moneda' => 'oro', 'precio' => [0, 50]],
        ['que' => 'parte', 'moneda' => 'oro', 'precio' => [0, 50]],
        ['que' => 'botin', 'rareza' => 'raro', 'moneda' => 'oro', 'precio' => [0, 150]],
        ['que' => 'botin', 'rareza' => 'raro', 'moneda' => 'oro', 'precio' => [0, 150]],
        ['que' => 'equipamiento', 'rareza' => 'raro', 'moneda' => 'oro', 'precio' => [0, 200]],
        ['que' => 'equipamiento', 'rareza' => 'epico', 'moneda' => 'diamante', 'precio' => [100, 5]],
        ['que' => 'equipamiento', 'rareza' => 'epico', 'moneda' => 'diamante', 'precio' => [100, 5]],
        ['que' => 'mascota', 'rareza' => 'raro', 'moneda' => 'diamante', 'precio' => [800, 0]], // en Extras, 1.000
    ];

    // Los objetos salen como mínimo de este nivel (desde el que empieza a caer el botín)
    const NIVEL_MINIMO = Botin::NIVEL_MINIMO_ZONA;

    private static function clave(): string
    {
        return 'objetos_semana_' . Mercado::ultimaRotacion()->toDateString();
    }

    // Lo sorteado para esta vuelta: OFERTA con 'cual' (el objeto elegido)
    public static function sorteo(): array
    {
        return Cache::remember(self::clave(), Mercado::proximaRotacion(), fn () => self::sortear());
    }

    public static function renovar(): void
    {
        Cache::put(self::clave(), self::sortear(), Mercado::proximaRotacion());
    }

    private static function sortear(): array
    {
        // Las partes, de sets hasta 15 niveles menos que el máximo del mercado; si no hay, de cualquiera hasta ese nivel
        $maximo = Mercado::nivelMaximoMercado();
        $sets = fn (int $desde) => Post::whereBetween('nivel', [$desde, $maximo])->whereNotNull('equipo_nombre')->inRandomOrder()->limit(20)->pluck('id');
        $sets = $sets(max(5, $maximo - 15))->whenEmpty(fn () => $sets(0));
        $opciones = [
            'parte'        => $sets->map(fn ($id) => $id . '-' . Herreria::PARTES[array_rand(Herreria::PARTES)]),
            'botin'        => collect(array_keys(array_intersect_key(...array_values(Botin::OBJETOS)))),
            'equipamiento' => collect(Equipamiento::disponibles())->flatMap(fn ($e, $clave) => array_map(fn ($tipo) => "{$clave}-{$tipo}", array_keys($e['objetos'])))->values(),
            'mascota'      => collect(Mascota::enVenta())->where('rareza', 'raro')->keys(),
        ];
        $opciones = array_map(fn ($lista) => $lista->shuffle(), $opciones);

        return collect(self::OFERTA)
            ->map(fn ($oferta) => $oferta + ['cual' => $opciones[$oferta['que']]->shift()]) // sin repetir
            ->whereNotNull('cual')->values()->all();
    }

    // Lo que ve ese jugador: [['objeto' => Objeto sin guardar, 'precio', 'moneda', 'clave'], ...]
    public static function para(Personaje $personaje): array
    {
        $sorteo = collect(self::sorteo());
        $posts = Post::conRivales()->whereIn('id', $sorteo->where('que', 'parte')->map(fn ($o) => (int) $o['cual']))->get()->keyBy('id');
        $nivel = max(self::NIVEL_MINIMO, (int) $personaje->nivel);

        return $sorteo->map(function ($oferta) use ($posts, $nivel) {
            $partes = explode('-', $oferta['cual']);
            $datos = match ($oferta['que']) {
                'parte'        => ($post = $posts[(int) $partes[0]] ?? null) ? self::parte($post, $partes[1]) : null,
                'botin'        => Botin::objeto($nivel, $oferta['rareza'], $oferta['cual']),
                'equipamiento' => Equipamiento::pieza($partes[0], $partes[1], $nivel, $oferta['rareza']),
                'mascota'      => Mascota::objeto($oferta['cual'], $nivel, $oferta['rareza']),
            };
            if (! $datos) {
                return null;
            }

            return [
                'objeto' => new Objeto($datos),
                'precio' => $oferta['precio'][0] + $oferta['precio'][1] * $datos['nivel'],
                'moneda' => $oferta['moneda'],
                // Si cambia el mercado o su nivel mientras lo mira, no compra otra cosa
                'clave'  => "{$oferta['que']}-{$oferta['cual']}-{$datos['nivel']}",
            ];
        })->filter()->values()->all();
    }

    private static function parte(Post $post, string $tipo): array
    {
        return [
            'nombre'         => $post->{$tipo . '_nombre'} ?: ucfirst($tipo) . ' de ' . $post->titulo,
            'tipo'           => $tipo,
            'nivel'          => (int) ($post->nivel ?? 1),
            'stats'          => $post->statsDeParte(),
            'imagen'         => $post->{$tipo . '_imagen'} ?: preg_replace('#^posts/#', '', (string) $post->imagen),
            'origen_post_id' => $post->id,
            'requisitos_equipo' => [], 'requisitos_entrenamiento' => [], 'requisitos_accesorio' => [],
        ];
    }

    // Devuelve un mensaje de error, o null si salió bien
    public static function comprar(int $personajeId, string $clave): ?string
    {
        return DB::transaction(function () use ($personajeId, $clave) {
            $personaje = Personaje::whereKey($personajeId)->where('user_id', auth()->id())->lockForUpdate()->first();
            $oferta = $personaje ? collect(self::para($personaje))->firstWhere('clave', $clave) : null;
            if (! $oferta) {
                return 'Ese objeto ya no está en venta.';
            }
            if ($personaje->{$oferta['moneda']} < $oferta['precio']) {
                return Objeto::MONEDAS[$oferta['moneda']]['falta'];
            }
            if (! $personaje->tieneLugar()) {
                return '🎒 ' . Personaje::MENSAJE_INVENTARIO_LLENO;
            }
            $personaje->decrement($oferta['moneda'], $oferta['precio']);
            $oferta['objeto']->personaje_id = $personaje->id;
            $oferta['objeto']->save();

            return null;
        });
    }
}
