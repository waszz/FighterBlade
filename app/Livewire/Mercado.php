<?php
namespace App\Livewire;

use Carbon\Carbon;
use App\Models\Post;
use App\Models\Objeto;
use Livewire\Component;
use App\Models\Personaje;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

// Mercado: sets completos, pociones (MercadoPociones), Objetos de la Semana (App\Support\ObjetosSemana) y lo que venden los jugadores
class Mercado extends Component
{
    public $personaje;
    public $postsDisponibles = [];
    public $reloadMercado = 0;
    public $esAdmin = false;

    // Lo que se tocó para ver su descripción: ['semana', clave] o ['jugador', id]
    public ?array $viendo = null;

public function mount(Personaje $personaje)
{
    $this->personaje = $personaje->load('user');
    $this->esAdmin = $this->personaje->user && $this->personaje->user->role === 'admin';

    $postsIds = Cache::remember($this->claveCacheMercado(), self::proximaRotacion(), fn () => self::sortearSets());
    $this->postsDisponibles = Post::whereIn('id', $postsIds)->orderByDesc('nivel')->get();
}

private static function sortearSets(): array
{
    return Post::where('nivel', '<=', self::nivelMaximoMercado())->inRandomOrder()->take(4)->pluck('id')->toArray();
}

// Lo que cuesta un set completo, en esmeraldas
public static function costoSet(int $nivel): int
{
    return 250 + (max(5, $nivel) - 5) * 20;
}

public function forzarActualizacion()
{
    if (optional($this->personaje->user)->role !== 'admin') {
        $this->dispatch('error', ['message' => '❌ No tienes permisos para actualizar el mercado']);
        return;
    }

    $postsIds = self::sortearSets();
    Cache::put($this->claveCacheMercado(), $postsIds, self::proximaRotacion());
    $this->postsDisponibles = Post::whereIn('id', $postsIds)->orderByDesc('nivel')->get();
    \App\Support\ObjetosSemana::renovar();
    $this->viendo = null;

    $this->dispatch('success', ['message' => '✅ Mercado y Objetos de la Semana actualizados']);

    $this->reloadMercado++;
}



// Nivel máximo de lo que se vende: el del mejor jugador (sin contar admins ni bots) menos 5
public static function nivelMaximoMercado(): int
{
    $nivelTop = Personaje::sinAdmins()->sinBots()->max('nivel') ?? 1;
    return max(5, $nivelTop - 5);
}

// El mercado se renueva los lunes y los sábados a las HORA_ROTACION en hora local del juego (la misma zona que la Caza)
const HORA_ROTACION = 20;

// Renovaciones (lunes y sábados a las 20:00 locales) de una semana antes a una semana después de ahora
private static function rotacionesCercanas()
{
    $hoy = now()->setTimezone(\App\Models\Caza::ZONA_HORARIA)->startOfDay();
    return collect(range(-8, 8))
        ->map(fn ($d) => $hoy->copy()->addDays($d)->setTime(self::HORA_ROTACION, 0))
        ->filter(fn ($dia) => $dia->isMonday() || $dia->isSaturday());
}

public static function ultimaRotacion(): Carbon
{
    return self::rotacionesCercanas()->filter(fn ($r) => $r->lte(now()))->sort()->last();
}

public static function proximaRotacion(): Carbon
{
    return self::rotacionesCercanas()->filter(fn ($r) => $r->gt(now()))->sort()->first();
}

private function claveCacheMercado(): string
{
    return 'mercado_posts_' . self::ultimaRotacion()->toDateString();
}

public function ver(string $de, string $cual)
{
    $this->viendo = [$de, $cual];
}

public function cerrarObjeto()
{
    $this->viendo = null;
}

public function comprarDeLaSemana(string $clave)
{
    if ($error = \App\Support\ObjetosSemana::comprar($this->personaje->id, $clave)) {
        $this->dispatch('error', ['message' => $error]);
        return;
    }
    $this->trasCompra();
}

private function trasCompra(): void
{
    $this->viendo = null;
    $this->personaje->refresh();
    session()->flash('mensaje', '¡Compra Realizada!');
    $this->dispatch('statsActualizados');
    $this->reloadMercado++;
}

public function comprarPersonaje($postId)
{
    $post = Post::find($postId);

    if (!$post) {
        $this->dispatch('error', ['message' => 'Personaje no encontrado']);
        return;
    }

    $costo = self::costoSet((int) $post->nivel);

    $this->personaje->refresh();
    if ($this->personaje->diamante < $costo) {
        $this->dispatch('error', ['message' => 'No tienes suficientes esmeraldas']);
        return;
    }

    // El set completo son 3 partes
    if (! $this->personaje->tieneLugar(3)) {
        $this->dispatch('error', ['message' => '🎒 Necesitás 3 lugares libres en el inventario para el set completo.']);
        return;
    }

    $this->personaje->diamante -= $costo;
    $this->personaje->save();

    $objetos = [
        [
            'tipo' => 'equipo',
            'nombre' => $post->equipo_nombre,
            'imagen' => $post->equipo_imagen,
            'stats' => $post->stats_equipo,
            'ajustes' => $post->ajustes_manuales_equipo,
            'requisitos' => $post->requisitos_equipo,
        ],
        [
            'tipo' => 'entrenamiento',
            'nombre' => $post->entrenamiento_nombre,
            'imagen' => $post->entrenamiento_imagen,
            'stats' => $post->stats_entrenamiento,
            'ajustes' => $post->ajustes_manuales_entrenamiento,
            'requisitos' => $post->requisitos_entrenamiento,
        ],
        [
            'tipo' => 'accesorio',
            'nombre' => $post->accesorio_nombre,
            'imagen' => $post->accesorio_imagen,
            'stats' => $post->stats_accesorio,
            'ajustes' => $post->ajustes_manuales_accesorio,
            'requisitos' => $post->requisitos_accesorio,
        ],
    ];

    foreach ($objetos as $obj) {
        if (!$obj['nombre']) continue;

        $requisitosDecodificados = is_array($obj['requisitos']) ? $obj['requisitos'] : (json_decode($obj['requisitos'] ?? '{}', true) ?: []);
        $requisitosEquipo = $obj['tipo'] === 'equipo' ? $requisitosDecodificados : [];
        $requisitosEntrenamiento = $obj['tipo'] === 'entrenamiento' ? $requisitosDecodificados : [];
        $requisitosAccesorio = $obj['tipo'] === 'accesorio' ? $requisitosDecodificados : [];

        $stats = [];
        if (!empty($obj['ajustes'])) {
            $stats = is_array($obj['ajustes']) ? $obj['ajustes'] : json_decode($obj['ajustes'], true);
            if (!is_array($stats)) {
                $stats = [];
            }
        }

        Objeto::create([
            'personaje_id' => $this->personaje->id,
            'nombre' => $obj['nombre'],
            'tipo' => $obj['tipo'],
            'imagen' => $obj['imagen'] ?? null,
            'nivel' => $post->nivel ?? 1,
            'stats' => $stats,
            'origen_post_id' => $post->id,
            'requisitos_equipo' => $requisitosEquipo,
            'requisitos_entrenamiento' => $requisitosEntrenamiento,
            'requisitos_accesorio' => $requisitosAccesorio,
            'precio_venta' => null,
        ]);
    }

    session()->flash('mensaje', "¡Compra Realizada!");
    $this->mount($this->personaje);
    $this->reloadMercado++;
}

// Compra lo que vende otro jugador. $precio y $moneda: los que vio; si el vendedor los cambió mientras tanto, no se compra
public function comprarObjeto(int $objetoId, int $precio, string $moneda)
{
    $error = DB::transaction(function () use ($objetoId, $precio, $moneda) {
        $comprador = Personaje::whereKey($this->personaje->id)->where('user_id', auth()->id())->lockForUpdate()->first();
        $objeto = Objeto::whereKey($objetoId)->lockForUpdate()->first();
        if (! $comprador || ! $objeto?->precio_venta || $objeto->personaje_id == $comprador->id) {
            return 'Ese objeto ya no está en venta.';
        }
        if ($objeto->precio_venta !== $precio || $objeto->moneda_venta !== $moneda || ! isset(Objeto::MONEDAS[$moneda])) {
            return "El vendedor le cambió el precio: ahora cuesta {$objeto->textoPrecio()}.";
        }
        if ($comprador->$moneda < $precio) {
            return Objeto::MONEDAS[$moneda]['falta'];
        }
        if (! $comprador->tieneLugar()) {
            return '🎒 ' . Personaje::MENSAJE_INVENTARIO_LLENO;
        }

        $vendedor = $objeto->personaje;
        $textoPrecio = $objeto->textoPrecio();
        $comprador->decrement($moneda, $precio);
        $vendedor?->increment($moneda, $precio);
        $objeto->personaje_id = $comprador->id;
        $objeto->precio_venta = null;
        $objeto->moneda_venta = 'oro';
        $objeto->save();

        // Registro de la compra y aviso al vendedor (campanita de arriba)
        \App\Models\Transaccion::create([
            'tipo'              => 'mercado',
            'de_personaje_id'   => $vendedor?->id,
            'para_personaje_id' => $comprador->id,
            'detalle'           => ['de' => \App\Models\Transaccion::lado([$objeto->nombre]),
                'para' => \App\Models\Transaccion::lado([], $moneda === 'oro' ? $precio : 0, $moneda === 'diamante' ? $precio : 0)],
        ]);
        \App\Models\NotificacionJuego::avisar($vendedor?->id, '💰', "{$comprador->nombre} te compró {$objeto->nombre} en el mercado por {$textoPrecio}.");

        return null;
    });
    if ($error) {
        $this->dispatch('error', ['message' => $error]);
        return;
    }
    $this->trasCompra();
}

public function render()
{
    $semana = \App\Support\ObjetosSemana::para($this->personaje);
    $enVenta = Objeto::with('personaje:id,nombre')->whereNotNull('precio_venta')->latest('updated_at')->get();
    [$de, $cual] = array_pad(array_values($this->viendo ?? []), 2, null);

    return view('livewire.mercado', [
        'semana'  => $semana,
        'enVenta' => $enVenta,
        'viendoObjeto' => match ($de) {
            'semana'  => collect($semana)->firstWhere('clave', $cual)['objeto'] ?? null,
            'jugador' => $enVenta->firstWhere('id', (int) $cual),
            default   => null,
        },
    ]);
}
}
