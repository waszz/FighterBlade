<?php

namespace App\Support;

use App\Livewire\Mercado;
use App\Models\Objeto;
use App\Models\Personaje;
use App\Models\Post;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

// Objetos de la Semana del Mercado: OFERTA dice qué se vende y a cuánto. Son los mismos para todos, del nivel del mejor jugador
// menos 5. Todo (también el nivel) se decide una sola vez y no cambia hasta la próxima vuelta del mercado (Mercado::proximaRotacion)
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

    private static function clave(): string
    {
        return 'objetos_semana_fijos_' . Mercado::ultimaRotacion()->toDateString();
    }

    // Lo sorteado para esta vuelta: OFERTA con 'cual' (el objeto elegido) y 'nivel'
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
        $nivel = Botin::nivelDeZona(Mercado::nivelMaximoMercado()); // de 5 en 5, como todo el botín
        // Las partes, de los sets de ese nivel; si no hay, de los más altos que no lo pasen
        $sets = Post::where('nivel', '<=', $nivel)->whereNotNull('equipo_nombre')->get(['id', 'nivel']);
        $sets = $sets->where('nivel', $sets->max('nivel'))->pluck('id');
        $opciones = [
            'parte'        => $sets->crossJoin(Herreria::PARTES)->map(fn ($parte) => implode('-', $parte)),
            'botin'        => collect(array_keys(array_intersect_key(...array_values(Botin::OBJETOS)))),
            'equipamiento' => collect(Equipamiento::disponibles())->flatMap(fn ($e, $clave) => array_map(fn ($tipo) => "{$clave}-{$tipo}", array_keys($e['objetos'])))->values(),
            'mascota'      => collect(Mascota::enVenta())->where('rareza', 'raro')->keys(),
        ];
        $opciones = array_map(fn ($lista) => $lista->shuffle(), $opciones);

        return collect(self::OFERTA)
            ->map(fn ($oferta) => $oferta + ['cual' => $opciones[$oferta['que']]->shift(), 'nivel' => $nivel]) // sin repetir
            ->whereNotNull('cual')->values()->all();
    }

    // Lo que se vende: [['objeto' => Objeto sin guardar, 'precio', 'moneda', 'clave'], ...]
    public static function ofertas(): array
    {
        $sorteo = collect(self::sorteo());
        $posts = Post::conRivales()->whereIn('id', $sorteo->where('que', 'parte')->map(fn ($o) => (int) $o['cual']))->get()->keyBy('id');

        return $sorteo->map(function ($oferta) use ($posts) {
            $nivel = $oferta['nivel'];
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
                // Si cambia el mercado mientras lo mira, no compra otra cosa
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
            $oferta = $personaje ? collect(self::ofertas())->firstWhere('clave', $clave) : null;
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
