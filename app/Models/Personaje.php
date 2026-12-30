<?php

namespace App\Models;

use Carbon\Carbon;
use App\Models\Buff;
use App\Models\Clan;
use App\Models\Post;
use App\Models\User;
use App\Models\Poder;
use App\Models\Ciudad;
use App\Models\Objeto;
use App\Models\Mensaje;
use App\Models\EstadoTemporal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Personaje extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'nombre',
        'titulo',
        'tipo',
        'nivel',
        'imagen',
        'gif',
        'ciudad_id',
        'stats',
        'oro',
        'diamante',
        'experiencia',
        'exploracion_inicio',
        'exploracion_duracion',
        'enemigo_id',
        'enemigo_actual_id',
        'exploracion_finaliza_en',
        'post_id',
        'orientacion_gif',
        'stats_base',
        'tipo',
        'fin_exploracion',
        'pvp_puntos',
        'pve_puntos',
        'clan_id',
        'fin_recuperacion',
        'tiempo_recuperacion',
        'pocion_equipada',
        'stats_modificados',
        'stats_guardados',
        'minutos_originales',
        
        

    ];
protected $casts = [
    'foto_chat_post_id' => 'integer', // 0 = imagen subida; otro valor = la del set que lleva puesto
    'stats' => 'array',
    'expedicion' => 'array', // lo que va a encontrar o encontró en la expedición (ver App\Support\Exploracion)
    'comida' => 'array', // la que está haciendo efecto (ver App\Support\Cocina)
    'peces' => 'array', // los peces de la bolsa, sin cortar: {clave: cantidad}
    'comerciante_oferta' => 'array', // lo que le está ofreciendo el comerciante (ver App\Support\Comerciante)
    'skin_oculta' => 'boolean',
    'elegir_set' => 'boolean', // hubo un reset: tiene que elegir otra vez su set inicial (ver App\Livewire\ElegirPersonaje)
    'comerciante_reciente' => 'boolean', // el comerciante salió en la última exploración (no sale dos veces seguidas)
    'stats_base' => 'array',
    'stats_modificados' => 'array',
    'stats_guardados' => 'boolean',
    'fin_exploracion' => 'datetime',
    'entreno_fin' => 'datetime', // entrenamiento con el maestro (ver App\Livewire\Entrenar)
    'fin_recuperacion' => 'datetime',
    'viajando_hasta' => 'datetime',
    'minutos_originales' => 'integer',
    'poder_entrenado' => 'integer', // Poder de Batalla comprado con oro (ver App\Support\PoderBatalla)
    'fusion_nivel' => 'integer', // sets que fusionó con su personaje, y lo que le dejaron (ver App\Support\Herreria::fusionarPersonaje)
    'poder_fusion' => 'integer',
    'poderes_propios' => 'array',
    'casino_vidas' => 'integer',
    'casino_vidas_desde' => 'datetime',
    'caza_cargas' => 'integer',
    'caza_cargas_desde' => 'datetime',
    'recarga_esmeraldas_en' => 'datetime', // última recarga diaria de esmeraldas (ver recargarEsmeraldasDiarias)
];

  

    // Lo que todavía no pasó en la expedición no puede llegar al navegador
    protected $hidden = ['expedicion'];

    // Relación vieja con los poderes del set base: la pelea la reemplaza por los que valen (ver Explorar::poderesDePelea)
    public function poderes()
    {
        return $this->belongsToMany(Poder::class, 'poder_post', 'post_id', 'poder_id', 'post_id', 'id');
    }

    // Inventario: 100 lugares; se compran de a 3 con oro (5000 la primera y 1000 más cada vez) hasta 200.
    // Lleno: no se puede comprar ni recibir objetos y los drops se pierden.
    const SLOTS_BASE = 100;
    const SLOTS_MAX = 200;
    const SLOTS_POR_COMPRA = 3;
    const SLOTS_PRECIO_INICIAL = 5000;
    const SLOTS_PRECIO_AUMENTO = 1000;
    const MENSAJE_INVENTARIO_LLENO = 'Tu inventario está lleno. Hacé lugar o comprá más lugares en el Inventario.';

    public function capacidadInventario(): int
    {
        return min(self::SLOTS_MAX, self::SLOTS_BASE + (int) $this->slots_extra);
    }

    // Los lugares donde se equipa algo que suma poder: las partes del set, los 2 anillos y el botín. La columna es {lugar}_id
    const LUGARES_EQUIPO = ['equipo', 'entrenamiento', 'accesorio', 'joya', 'joya2', 'arma', 'casco', 'armadura', 'guantes', 'botas', 'reliquia', 'mascota'];

    // Ids de todo lo que lleva puesto, con las pociones: no ocupa lugar ni se puede vender, cambiar o tirar en grupo
    public function idsEquipados(): array
    {
        $columnas = [...array_map(fn ($lugar) => "{$lugar}_id", self::LUGARES_EQUIPO), 'objeto_consumible_id', 'pocion_recurso_id'];

        return array_values(array_filter(array_map(fn ($columna) => $this->$columna, $columnas)));
    }

    // Lo que suma el botín puesto (App\Support\Botin)
    public function poderBotin(): int
    {
        return collect(array_keys(\App\Support\Botin::LUGARES))->sum(fn ($lugar) => $this->$lugar ? \App\Support\PoderBatalla::total($this->$lugar->stats) : 0);
    }

    // Objetos que ocupan lugar: todo lo que tiene menos lo equipado
    public function objetosEnInventario(): int
    {
        // Las pociones, las comidas y los cofres iguales ocupan un solo lugar entre todos
        $guardados = Objeto::where('personaje_id', $this->id)->whereNotIn('id', $this->idsEquipados());

        return (clone $guardados)->whereNotIn('tipo', Objeto::APILABLES)->count()
            + $guardados->whereIn('tipo', Objeto::APILABLES)->get()->unique(fn ($objeto) => $objeto->pila())->count()
            + count($this->peces ?? []); // un lugar por cada clase de pez
    }

    public function lugaresLibres(): int
    {
        return max(0, $this->capacidadInventario() - $this->objetosEnInventario());
    }

    // ¿Entran $cantidad objetos más?
    public function tieneLugar(int $cantidad = 1): bool
    {
        return $this->lugaresLibres() >= $cantidad;
    }

    // Precio de la próxima compra de lugares (null si ya tiene el máximo)
    public function precioProximosSlots(): ?int
    {
        if ($this->capacidadInventario() >= self::SLOTS_MAX) {
            return null;
        }
        $comprasHechas = (int) ceil((int) $this->slots_extra / self::SLOTS_POR_COMPRA);

        return self::SLOTS_PRECIO_INICIAL + $comprasHechas * self::SLOTS_PRECIO_AUMENTO;
    }

    // Entrenamiento con el maestro (App\Livewire\Entrenar): mientras dura no puede explorar, atacar,
    // hacer misiones, torre ni caza, ni viajar (pero sí lo pueden atacar, y puede aceptar duelos e intercambios)
    const MENSAJE_ENTRENANDO = 'Estás entrenando: no podés hacer esto hasta que termine el entrenamiento.';

    public function estaEntrenando(): bool
    {
        return $this->entreno_fin && now()->lt($this->entreno_fin);
    }

    public function segundosEntreno(): int
    {
        return $this->estaEntrenando() ? max(0, $this->entreno_fin->timestamp - now()->timestamp) : 0;
    }

    // Segundos que le quedan de recuperación después de una pelea (0 si no se está recuperando).
    // Normalmente es fin_exploracion (sin exploración en curso); si lo atacaron en PvP mientras exploraba,
    // la recuperación va aparte en fin_recuperacion para no cortarle la exploración
    public function segundosRecuperacion(): int
    {
        $segundos = 0;
        if ($this->fin_exploracion && ! ($this->exploracion_duracion > 0)) {
            $segundos = \Carbon\Carbon::parse($this->fin_exploracion)->timestamp - now()->timestamp;
        }
        if ($this->fin_recuperacion) {
            $segundos = max($segundos, \Carbon\Carbon::parse($this->fin_recuperacion)->timestamp - now()->timestamp);
        }
        return max(0, $segundos);
    }

    // Todavía está afuera. Una expedición que ya terminó y espera que la cobre no cuenta: se puede hacer lo demás y sigue
    // esperando (tampoco la que solo se estira por una recuperación: ver Explorar::generarYGuardarEnemigo)
    public function estaDeExpedicion(): bool
    {
        return $this->exploracion_duracion > 0 && $this->fin_exploracion && now()->lt($this->fin_exploracion)
            && ! $this->fin_recuperacion?->eq($this->fin_exploracion);
    }

    // La expedición terminó y todavía no apareció su rival
    public function expedicionPorCobrar(): bool
    {
        return $this->exploracion_duracion > 0 && $this->fin_exploracion && ! $this->estaDeExpedicion();
    }

    // Termina la recuperación ya (con oro). La expedición, en curso o por cobrar, no se toca. No guarda
    public function recuperarse(): void
    {
        if (! ($this->exploracion_duracion > 0)) {
            $this->fin_exploracion = null;
        } elseif ($this->fin_recuperacion && $this->fin_exploracion?->eq($this->fin_recuperacion)) {
            $this->fin_exploracion = now(); // solo se estiraba por la recuperación: el rival aparece ya
        }
        $this->fin_recuperacion = null;
    }

    // Qué impide cada estado (los que no están en ninguna lista, como Envenenado, Desangrado y Quemado, no impiden nada):
    //  - pelear: explorar, misiones, torre, caza y atacar a otro jugador → Aturdido y Paralizado
    //  - viajar: viajar y teletransportarse → Congelado y Paralizado
    const ESTADOS_QUE_BLOQUEAN = [
        'pelear' => ['Aturdido', 'Paralizado'],
        'viajar' => ['Congelado', 'Paralizado'],
    ];

    // Estado activo que le impide hacer esa acción ('pelear' o 'viajar'), o null si puede
    public function estadoQueBloquea(string $accion): ?string
    {
        $bloquean = self::ESTADOS_QUE_BLOQUEAN[$accion] ?? [];
        return $this->estadosTemporales
            ->filter(fn ($e) => $e->estaActivo() && in_array($e->estado, $bloquean, true))
            ->first()?->estado;
    }

    // Recarga diaria: cada 24 horas, si tiene menos de 100 esmeraldas, se le completan hasta 100
    // (con 99 recibe 1, no 100 más). Con 100 o más no recibe nada y la recarga queda disponible para
    // cuando baje de 100. Se hace sola al entrar al juego (ver JuegoInterfaz). Devuelve cuántas recibió
    const ESMERALDAS_DIARIAS = 100;
    const HORAS_RECARGA_ESMERALDAS = 24;

    public function recargarEsmeraldasDiarias(): int
    {
        if ((int) $this->diamante >= self::ESMERALDAS_DIARIAS || $this->proximaRecargaEsmeraldas()?->isFuture()) {
            return 0;
        }

        $recibe = self::ESMERALDAS_DIARIAS - (int) $this->diamante;
        $ahora = now();
        // Con las condiciones en la consulta: si llegan dos pedidos juntos, solo uno la cobra
        $actualizado = static::whereKey($this->id)
            ->where('diamante', '<', self::ESMERALDAS_DIARIAS)
            ->where(fn ($q) => $q->whereNull('recarga_esmeraldas_en')
                ->orWhere('recarga_esmeraldas_en', '<=', $ahora->copy()->subHours(self::HORAS_RECARGA_ESMERALDAS)))
            ->update(['diamante' => self::ESMERALDAS_DIARIAS, 'recarga_esmeraldas_en' => $ahora]);
        if (! $actualizado) {
            return 0;
        }

        $this->diamante = self::ESMERALDAS_DIARIAS;
        $this->recarga_esmeraldas_en = $ahora;
        $this->syncOriginalAttributes(['diamante', 'recarga_esmeraldas_en']);

        NotificacionJuego::avisar($this->id, '💚', "Recarga diaria: recibiste {$recibe} " . ($recibe === 1 ? 'esmeralda' : 'esmeraldas') . ' (ahora tenés ' . self::ESMERALDAS_DIARIAS . ').');

        return $recibe;
    }

    // Desde cuándo se puede volver a recargar (null = ya se puede)
    public function proximaRecargaEsmeraldas(): ?\Carbon\Carbon
    {
        return $this->recarga_esmeraldas_en?->copy()->addHours(self::HORAS_RECARGA_ESMERALDAS);
    }

    // Set con el que pelea (sus gifs y apariencia): el del set completo equipado, o su set base.
    // Sus poderes son los que le salieron en la fusión al set completo, más los que le quedaron al personaje por fusionarse
    // con sets (ver App\Support\Herreria). En el Torneo valen solo los del set del torneo
    public function postDeCombate(): ?Post
    {
        $propios = $this->statsFijos ? [] : ($this->poderes_propios ?? []);
        $equipo = $this->equipo;
        $entrenamiento = $this->entrenamiento;
        $accesorio = $this->accesorio;
        if ($equipo && $entrenamiento && $accesorio && $equipo->origen_post_id
            && $equipo->origen_post_id === $entrenamiento->origen_post_id
            && $equipo->origen_post_id === $accesorio->origen_post_id) {
            $completo = $equipo->post;
            if ($completo) {
                return (clone $completo)->setRelation('poderes', \App\Support\Herreria::poderesDelSet([$equipo, $entrenamiento, $accesorio], $propios));
            }
        }
        // Sin set completo quedan los propios (una copia, para no cambiarle los poderes a la relación)
        return $this->post ? (clone $this->post)->setRelation('poderes', \App\Support\Herreria::poderesPorId($propios)) : null;
    }

    // Torneo: el personaje pelea con los stats del set del torneo y no con los de su poder (ver Torneo::personajeDeTorneo).
    // Solo en memoria, no se guarda
    public ?array $statsFijos = null;

    // Poder de Batalla propio, sin nada equipado: el de su nivel, el entrenado, el que ganó completando zonas, el de los sets que fusionó y el de su bestiario (ver App\Support\PoderBatalla, Exploracion, Herreria y Cazador)
    public function poderBase(): int
    {
        return \App\Support\PoderBatalla::porNivel((int) $this->nivel) + (int) $this->poder_entrenado + (int) $this->poder_explorador + (int) $this->poder_fusion + (int) $this->poder_cazador;
    }

    // Las 3 partes que lleva puestas, si son del mismo set; si no, null
    public function partesSetCompleto(): ?\Illuminate\Support\Collection
    {
        $partes = collect([$this->equipo, $this->entrenamiento, $this->accesorio])->filter();

        return $partes->count() === 3 && $partes[0]->origen_post_id && $partes->pluck('origen_post_id')->unique()->count() === 1 ? $partes : null;
    }

    // Bonus por llevar el set completo: ['porcentaje' => 10, 'poder' => 25], o null (ver App\Support\PoderBatalla::BONUS_SET)
    public function bonusSet(): ?array
    {
        $partes = $this->partesSetCompleto();

        return $partes ? [
            'porcentaje' => \App\Support\PoderBatalla::porcentajeSet((int) $partes->min('forja')),
            'poder'      => \App\Support\PoderBatalla::bonusSet($partes),
        ] : null;
    }

    // Lo que suma de más por llevar piezas del mismo equipamiento (App\Support\Equipamiento)
    public function bonusEquipamiento(): int
    {
        return array_sum(array_column(\App\Support\Equipamiento::puestos($this), 'poder'));
    }

    // Lo que suman sus partes (con la forja), el bonus del set completo, sus anillos, su botín y el bonus del equipamiento
    public function poderEquipado(): int
    {
        return collect(self::LUGARES_EQUIPO)
            ->sum(fn ($parte) => $this->$parte ? \App\Support\PoderBatalla::total($this->$parte->stats) : 0) + ($this->bonusSet()['poder'] ?? 0) + $this->bonusEquipamiento();
    }

    // Su poder (el propio más lo equipado) repartido en los 6 atributos que usa la pelea, según el tipo de daño del set con el que pelea
    public function statsDelPoder(): array
    {
        // Torneo: los stats fijos y, repartido, lo que suman los anillos (sin su forja, que tampoco cuenta la de las partes)
        $tipo = $this->postDeCombate()?->tipo;
        if ($this->statsFijos) {
            $stats = $this->statsFijos;
            foreach (\App\Support\PoderBatalla::repartir($this->poderEquipado() - (int) $this->joya?->forja - (int) $this->joya2?->forja, $tipo) as $stat => $valor) {
                $stats[$stat] = ($stats[$stat] ?? 0) + $valor;
            }
            return $stats;
        }
        return \App\Support\PoderBatalla::repartir($this->poderBase() + $this->poderEquipado(), $tipo);
    }

    // Stats para pelear: los de su poder, más la Poción de Poder y los poderes que suben stats
    // del set con el que pelea (igual que el panel de atributos, ver App\Support\PoderesStats)
    // $poderes: los que valen en la pelea (sin los anulados por el rival); si no se pasan, los del set con el que pelea
    public function statsDeCombate($poderes = null): array
    {
        $stats = $this->statsDelPoder();
        // Poción de Poder equipada (+10%, +20% o +30% a todo): también cuenta cuando lo atacan en PvP (igual que en el panel)
        // y se suma lo de la comida (App\Support\Cocina), menos en el Torneo
        $multiplicador = ($this->pocionDePoder()['multiplicador'] ?? 1) + ($this->statsFijos ? 0 : \App\Support\Cocina::bonus($this, 'poder') / 100);
        if ($multiplicador != 1) {
            $stats = array_map(fn ($v) => (int) round($v * $multiplicador), $stats);
        }
        return \App\Support\PoderesStats::aplicar($stats, $poderes ?? $this->postDeCombate()?->poderes ?? collect());
    }

    // La poción equipada si es de poder (no recuperación, búsqueda, oro...): [objeto, multiplicador]
    public function pocionDePoder(): ?array
    {
        if (! $this->objeto_consumible_id) {
            return null;
        }
        $objeto = Objeto::find($this->objeto_consumible_id);
        $stats  = $objeto ? self::decodificarStats($objeto->stats) : [];
        if (($stats['afecta'] ?? null) !== \App\Support\PocionPoder::AFECTA
            || ! is_numeric($stats['multiplicador'] ?? null)) {
            return null;
        }
        return ['objeto' => $objeto, 'multiplicador' => (float) $stats['multiplicador']];
    }

    // Gasta un uso de la Poción de Poder equipada (con el último se termina y se desequipa)
    public function gastarUsoPocionDePoder(): void
    {
        if (! $pocion = $this->pocionDePoder()) {
            return;
        }
        $objeto = $pocion['objeto'];
        $stats  = self::decodificarStats($objeto->stats);
        $usos   = (int) ($stats['usos_restantes'] ?? 1);
        if ($usos <= 1) {
            $objeto->delete();
            // Solo esa columna, para no pisar nada de lo que el otro esté haciendo
            static::whereKey($this->id)->update(['objeto_consumible_id' => null]);
            $this->objeto_consumible_id = null;
        } else {
            $stats['usos_restantes'] = $usos - 1;
            $objeto->stats = $stats;
            $objeto->save();
        }
    }

    // Stats como array: los personajes creados desde el juego los guardan como texto JSON y otros
    // (ej. los bots) como array. Acepta las dos formas.
    public static function decodificarStats($stats): array
    {
        if (is_array($stats)) {
            return $stats;
        }
        if (is_string($stats) && $stats !== '') {
            $decodificado = json_decode($stats, true);
            // Algunos quedaron codificados dos veces ("{\"fuerza\":5,...}")
            if (is_string($decodificado)) {
                $decodificado = json_decode($decodificado, true);
            }
            return is_array($decodificado) ? $decodificado : [];
        }
        return [];
    }

    protected static function booted()
{
    static::creating(function ($personaje) {
        if (empty($personaje->stats_base) && !empty($personaje->stats)) {
            $personaje->stats_base = $personaje->stats;
        }
    });

    // Campeones: al llegar al nivel máximo queda anotado, sea por peleas, misiones o admin. El reset no los borra:
    // si vuelve a llegar, queda la fecha nueva
    static::saved(function ($personaje) {
        if ($personaje->wasChanged('nivel') || $personaje->wasRecentlyCreated) {
            if ((int) $personaje->nivel >= 100) {
                \Illuminate\Support\Facades\DB::table('campeones')->upsert([
                    'personaje_id' => $personaje->id,
                    'alcanzado_en' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ], ['personaje_id'], ['alcanzado_en', 'updated_at']);
            }
        }
    });
}

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Novato: todavía le toca el enemigo especial de bienvenida (nivel 1 y 2). No puede atacar ni ser atacado en PvP
    public function esNovato(): bool
    {
        return ($this->nivel ?? 1) <= \App\Livewire\Explorar::NIVEL_MAX_ENEMIGO_ESPECIAL;
    }

    // Ranking de poder: [id => Poder de Batalla], de mayor a menor. Es el mismo número que muestra su ficha. Se calcula con lo que
    // lleva puesto cada uno, así que se guarda un minuto
    public static function rankingPoder(): array
    {
        return \Illuminate\Support\Facades\Cache::remember('ranking_poder', 60, fn () => static::sinAdmins()->sinBots()
            ->with([...self::LUGARES_EQUIPO, 'equipo.post', 'post'])->orderByDesc('nivel')->orderByDesc('experiencia')->get()
            ->mapWithKeys(fn ($pj) => [$pj->id => \App\Support\PoderBatalla::total($pj->statsDeCombate())])->sortDesc()->all());
    }

    // Excluye a los personajes de cuentas admin (no aparecen en los rankings)
    public function scopeSinAdmins($query)
    {
        return $query->whereDoesntHave('user', fn ($q) => $q->where('role', 'admin'));
    }

    // Excluye a los bots: en los rankings solo compiten jugadores
    public function scopeSinBots($query)
    {
        return $query->whereDoesntHave('user', fn ($q) => $q->withTrashed()->where('email', 'like', '%@' . \Database\Seeders\BotsSeeder::DOMINIO));
    }

    public function ciudadActual()
    {
        return $this->belongsTo(Ciudad::class, 'ciudad_id'); // o el campo que uses
    }

    public function clan()
{
    return $this->belongsTo(Clan::class, 'clan_id');
}

public function buffs()
{
    return $this->hasMany(Buff::class);
}

    // Relación con el enemigo (que es un Post)
    public function enemigo()
    {
        return $this->belongsTo(Post::class, 'enemigo_id');
    }
    
    public function mensajes()
    {
        return $this->hasMany(Mensaje::class);
    }

    public function equipo()
    {
        return $this->belongsTo(Objeto::class, 'equipo_id');
    }

    public function entrenamiento()
    {
        return $this->belongsTo(Objeto::class, 'entrenamiento_id');
    }
    

    public function accesorio()
    {
        return $this->belongsTo(Objeto::class, 'accesorio_id');
    }

    // Lo que lleva puesto se trae todo junto la primera vez que se pide una parte: una consulta en vez de una por lugar
    protected function getRelationshipFromMethod($method)
    {
        if (! in_array($method, self::LUGARES_EQUIPO, true)) {
            return parent::getRelationshipFromMethod($method);
        }

        $faltan = array_filter(self::LUGARES_EQUIPO, fn ($lugar) => ! $this->relationLoaded($lugar));
        $ids = array_filter(array_map(fn ($lugar) => $this->getAttribute("{$lugar}_id"), $faltan));
        $objetos = $ids ? Objeto::whereIn('id', $ids)->get()->keyBy('id') : collect();
        foreach ($faltan as $lugar) {
            $this->setRelation($lugar, $objetos->get($this->getAttribute("{$lugar}_id")));
        }

        return $this->relations[$method];
    }

    // Si se cambió la parte (el id) después de traerla, se vuelve a buscar
    public function getRelationValue($key)
    {
        if (in_array($key, self::LUGARES_EQUIPO, true) && $this->relationLoaded($key)
            && (int) $this->relations[$key]?->id !== (int) $this->getAttribute("{$key}_id")) {
            $this->unsetRelation($key);
        }

        return parent::getRelationValue($key);
    }

    // Botín de las expediciones (App\Support\Botin)
    public function arma()
    {
        return $this->belongsTo(Objeto::class, 'arma_id');
    }

    public function casco()
    {
        return $this->belongsTo(Objeto::class, 'casco_id');
    }

    public function armadura()
    {
        return $this->belongsTo(Objeto::class, 'armadura_id');
    }

    public function guantes()
    {
        return $this->belongsTo(Objeto::class, 'guantes_id');
    }

    public function botas()
    {
        return $this->belongsTo(Objeto::class, 'botas_id');
    }

    public function reliquia()
    {
        return $this->belongsTo(Objeto::class, 'reliquia_id');
    }

    public function mascota()
    {
        return $this->belongsTo(Objeto::class, 'mascota_id');
    }

    // Joya (anillo de la Torre): suma sus 2 stats
    public function joya()
    {
        return $this->belongsTo(Objeto::class, 'joya_id');
    }

    public function joya2()
    {
        return $this->belongsTo(Objeto::class, 'joya2_id');
    }

    // Dónde va un anillo al equiparlo: en el lugar libre; con los dos ocupados, en el del que suma menos
    public function lugarParaAnillo(): string
    {
        return match (true) {
            ! $this->joya  => 'joya',
            ! $this->joya2 => 'joya2',
            default        => \App\Support\PoderBatalla::total($this->joya2->stats) < \App\Support\PoderBatalla::total($this->joya->stats) ? 'joya2' : 'joya',
        };
    }

  public function objetos()
{
    return $this->belongsToMany(Objeto::class)->withPivot(['cantidad'])->withTimestamps();
}
    public function post()
    {
        return $this->belongsTo(Post::class, 'post_id');
    }

    // Método para cargar un personaje con su post relacionado (con gifs)
    public static function findWithPost($id)
    {
        return self::with('post')->find($id);
    }

   public function agregarExperiencia(int $exp)
{
    $nivelAntes = $this->nivel;
    $this->experiencia += $exp;

    $nivelNuevo = $this->calcularNivelDesdeExperiencia($this->experiencia);

    if ($nivelNuevo > $nivelAntes) {
        $nivelesGanados = $nivelNuevo - $nivelAntes;

        $this->nivel = $nivelNuevo;

        // Asegurate de tener la columna 'puntos_stats' en tu tabla personajes
        if (!isset($this->puntos_stats)) {
            $this->puntos_stats = 0;
        }

        $this->puntos_stats += 5 * $nivelesGanados;
    }

    // Tope: nivel 100
    if ($this->nivel >= 100) {
        $this->nivel       = 100;
        $this->experiencia = 10000 * pow(100, 2);
    }

    $this->save();
}

   public function calcularNivelDesdeExperiencia(int $exp): int
{
    $nivel = 1;

    // Se incrementa el nivel mientras la experiencia acumulada alcance la necesaria
    while ($exp >= 10000 * pow($nivel, 2)) {
        $nivel++;
    }

    return $nivel;
}

public function enemigoActual()
{
    return $this->belongsTo(Post::class, 'enemigo_actual_id');
}

public function objeto_consumible()
{
    return $this->belongsTo(Objeto::class, 'objeto_consumible_id');
}


public function isAdmin()
{
    return $this->role === 'admin';
}

public function postsUsados()
{
    return $this->belongsToMany(Post::class, 'personaje_post_historial');
}

// Cosméticos (Extras): claves que tiene (compradas y ganadas) y clases CSS de lo que tiene puesto
public function cosmeticosComprados(): array
{
    return \Illuminate\Support\Facades\DB::table('personaje_cosmeticos')->where('personaje_id', $this->id)->pluck('clave')->all();
}

public function claseChat(): string
{
    return \App\Support\Cosmeticos::clase($this->efecto_chat);
}

// Nombre: el efecto comprado en Extras; si no tiene y está conectado, dorado (lo ven los demás, no uno mismo)
public function claseNombre(): string
{
    $cosmetico = \App\Support\Cosmeticos::clase($this->efecto_nombre);
    if ($cosmetico) {
        return $cosmetico;
    }
    return $this->user_id !== auth()->id() && $this->estaConectado() ? 'nombre-conectado' : '';
}

// Nivel al lado del nombre: con el mismo efecto que el nombre comprado en Extras ('' si no tiene; el dorado de
// conectado es solo para el nombre)
public function claseNivel(): string
{
    return \App\Support\Cosmeticos::clase($this->efecto_nombre);
}

// Conectado: su cuenta tuvo actividad en los últimos minutos (misma regla que "Conectados" del chat)
public function estaConectado(): bool
{
    return in_array($this->user_id, self::usuariosConectados());
}

// Ids de las cuentas conectadas (se consulta una vez por pedido)
public static function usuariosConectados(): array
{
    static $ids = null;
    if ($ids === null) {
        $ids = config('session.driver') === 'database'
            ? \Illuminate\Support\Facades\DB::table(config('session.table', 'sessions'))
                ->whereNotNull('user_id')
                ->where('last_activity', '>=', now()->subMinutes(\App\Livewire\ChatComponent::MINUTOS_ONLINE)->timestamp)
                ->distinct()->pluck('user_id')->all()
            : [];
    }
    return $ids;
}

public function dibujoAura(): ?string
{
    return \App\Support\Cosmeticos::dibujoAura($this->aura);
}

// Las alas puestas (storage/app/public/alas/{dibujo}.webp), o null si no lleva o falta el dibujo
public function dibujoAlas(): ?string
{
    return \App\Support\Cosmeticos::alas()[$this->alas ?? '']['dibujo'] ?? null;
}

public function claseRanking(): string
{
    return \App\Support\Cosmeticos::clase($this->efecto_ranking);
}

// Título y marco de la foto: se ganan explorando (App\Support\Exploracion::darLogros)
public function tituloPuesto(): ?string
{
    return \App\Support\Cosmeticos::CATALOGO[$this->titulo_puesto]['nombre'] ?? null;
}

public function claseMarco(): string
{
    return \App\Support\Cosmeticos::clase($this->marco_foto);
}

// La cara de quien lo representa: su skin o su muñeco con lo que lleva puesto. null solo si faltan los dibujos
public function cara(): ?string
{
    return \App\Support\Cosmeticos::caraHeroe($this->skin()) ?? \App\Support\Muneco::cara($this);
}

// La skin con la que se lo ve, o null si no lleva o la ocultó con el ojo del inventario para que se vea su armadura
public function skin(): ?string
{
    return $this->skin_oculta && \App\Support\Muneco::hay() ? null : $this->heroe;
}

// Su foto en los rankings, los desafíos y el final de la pelea: la del set completo que lleva puesto o, si no, la de su set base.
// No va la del muñeco ni la de la skin (lo pidió el usuario)
public function fotoRanking(): ?string
{
    static $fotos = [];
    $sets = array_unique([$this->equipo?->origen_post_id, $this->entrenamiento?->origen_post_id, $this->accesorio?->origen_post_id]);
    $set = count($sets) === 1 ? $sets[0] : null;
    if ($set && ! array_key_exists($set, $fotos)) {
        $fotos[$set] = Post::whereKey($set)->value('imagen');
    }
    return ($set ? $fotos[$set] : null) ?? $this->post?->imagen ?? $this->imagen;
}

// Sus datos para una fila de x-ranking. $dato: lo que se compara en esa lista (nivel, piso, peleas...)
public function filaRanking($dato, bool $yo = false): array
{
    return [
        'id' => $this->id, 'nombre' => $this->nombre, 'foto' => $this->fotoRanking(), 'tag' => $this->clan ? ($this->clan->tag ?: $this->clan->nombre) : null,
        'clase' => $this->claseNombre(), 'marca' => $this->claseRanking(), 'marco' => $this->claseMarco(), 'dato' => $dato, 'yo' => $yo,
    ];
}

// "3/1" con las ganadas en verde y las perdidas en rojo
public static function ganadasPerdidas($ganadas, $perdidas): \Illuminate\Support\HtmlString
{
    return new \Illuminate\Support\HtmlString('<span class="text-green-400">' . (int) $ganadas . '</span><span class="text-white">/</span><span class="text-red-400">' . (int) $perdidas . '</span>');
}

// Foto del chat: la imagen que subió (foto_chat_post_id = 0) o la del set que lleva puesto
public function fotoChat(): ?string
{
    return $this->foto_chat_post_id === 0 && $this->foto_chat_propia ? $this->foto_chat_propia : $this->fotoRanking();
}

public function estadosTemporales()
{
    return $this->hasMany(EstadoTemporal::class);
}

}