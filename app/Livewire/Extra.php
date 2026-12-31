<?php

namespace App\Livewire;

use App\Models\Buff;
use App\Models\Objeto;
use Livewire\Component;
use App\Models\Personaje;
use App\Models\MercadoPocion;
use App\Models\ExploracionRapida;
use Illuminate\Support\Facades\Artisan;

class Extra extends Component
{
    public $personaje;
    public $fraseBuff;
    public $costos = [];
    public $tipoBuff;
    public $porcentajeBuff;
    public $costoBuff = 0;
    public $superPociones = [];
    const ORIGEN_MERCADO_POCIONES = 0;
    public $reloadExtra = 0;
    public int $buffExperiencia = 0;
    public ?int $buffExpFinTimestamp = null;
    public $buffsExperienciaActivos = [];
    public $buffsOroActivos = [];
    public $buffsDropActivos = [];
    // El nivel elegido para las mascotas: de 5 en 5, hasta 100
    public $nivelMascota = 5;
    

    public function mount()
{
    
    $this->costos = [
        500 => 50,
        1000 => 100,
        3000 => 150,
    ];

      $this->nivelMascota = \App\Support\Botin::nivelDeZona((int) $this->personaje->nivel);
      $this->cargarSuperPociones();
      $this->cargarBuffs();

      // Buff seleccionado por defecto: Experiencia +5%
      $this->tipoBuff = 'xp';
      $this->porcentajeBuff = 5;
      $this->updatedPorcentajeBuff($this->porcentajeBuff);
         
}


public function comprarOro($cantidad)
{
    $costo = $this->costos[$cantidad] ?? null;

    if (!$costo || $this->personaje->diamante < $costo) {
        $this->dispatch('error', ['message' => 'No tenés suficientes esmeraldas.']);
        return;
    }

    $this->personaje->diamante -= $costo;
    $this->personaje->oro += $cantidad;
    $this->personaje->save();

     session()->flash('mensaje', '¡Compra realizada!');
     
}


// Gemas de la Herrería: los precios están en App\Support\Gemas
public function comprarGemas($tipo, $cantidad)
{
    $gema  = \App\Support\Gemas::TIPOS[$tipo] ?? null;
    $costo = \App\Support\Gemas::PAQUETES[(int) $cantidad] ?? null;
    if (! $gema || ! $costo) {
        return;
    }

    // Cobra y entrega en una sola consulta: si no le alcanza no cambia nada
    $comprado = Personaje::whereKey($this->personaje->id)->where('user_id', auth()->id())->where('diamante', '>=', $costo)
        ->incrementEach([$gema['columna'] => (int) $cantidad, 'diamante' => -$costo]);
    $this->personaje->refresh();

    session()->flash('mensaje', $comprado ? "¡Compraste {$cantidad} gemas! ({$gema['nombre']})" : 'No tenés suficientes esmeraldas.');
    session()->flash('error', ! $comprado);
    $this->dispatch('statsActualizados');
}

public function updatedNivelMascota($nivel)
{
    $this->nivelMascota = \App\Support\Botin::nivelDeZona(is_numeric($nivel) ? (int) $nivel : (int) $this->personaje->nivel);
}

// Mascotas por esmeraldas (App\Support\Mascota::EXTRAS), del nivel que elija: cuestan lo mismo. Si es más alto que el suyo, la guarda hasta llegar
public function comprarMascota($clave, $nivel = null)
{
    $oferta = \App\Support\Mascota::enVenta()[$clave] ?? null;
    $personaje = Personaje::where('user_id', auth()->id())->find($this->personaje->id);
    if (! $oferta || ! $personaje) {
        return;
    }

    $mascota = \App\Support\Mascota::objeto($clave, is_numeric($nivel) ? (int) $nivel : (int) $personaje->nivel, $oferta['rareza']);
    if ($mascota['nivel'] === 5) {
        $mascota['nivel'] = min(5, (int) $personaje->nivel); // las de nivel 5 se pueden usar desde el principio
    }
    $error = \Illuminate\Support\Facades\DB::transaction(function () use ($personaje, $oferta, $mascota) {
        if (! $personaje->tieneLugar()) {
            return Personaje::MENSAJE_INVENTARIO_LLENO;
        }
        if (! Personaje::whereKey($personaje->id)->where('diamante', '>=', $oferta['precio'])->decrement('diamante', $oferta['precio'])) {
            return 'No tenés suficientes esmeraldas.';
        }
        \App\Support\Botin::dar($personaje, $mascota);
        return null;
    });
    $this->personaje->refresh();

    session()->flash('mensaje', $error ?? "¡Compraste {$mascota['nombre']}! Está en tu inventario." . ($mascota['nivel'] > $personaje->nivel ? " Te la podés poner desde el nivel {$mascota['nivel']}." : ''));
    session()->flash('error', (bool) $error);
    $this->dispatch('statsActualizados');
}

public function cargarSuperPociones()
{
    $this->superPociones = MercadoPocion::whereIn('nombre', \App\Support\PocionPoder::nombres())->orderBy('precio')->get();
}

public function cargarBuffs()
{
    // Borrar buffs vencidos
    Buff::where('fin', '<', now())->delete();

    $tipos = ['xp', 'oro', 'drop'];

    foreach ($tipos as $tipo) {
        $buffsActivos = Buff::with('personaje') // 👈 importante
            ->where('tipo', $tipo)
            ->where('inicio', '<=', now())
            ->where('fin', '>=', now())
            ->where(function ($q) {
                $q->where('personaje_id', $this->personaje->id)
                  ->orWhereNull('personaje_id'); // Buff global
            })
            ->orderByDesc('fin')
            ->get()
            ->map(function ($buff) {
                return [
                    'id' => $buff->id,
                    'porcentaje' => $buff->porcentaje,
                    'finTimestamp' => $buff->fin->timestamp,
                    'global' => $buff->personaje_id === null,
                    'frase' => $buff->frase,
                    'personaje' => $buff->personaje ? [  // 👈 agregado
                        'id' => $buff->personaje->id,
                        'nombre' => $buff->personaje->nombre,
                    ] : null,
                ];
            })
            ->toArray();

        // Guardar en la propiedad correspondiente
        match ($tipo) {
            'xp'   => $this->buffsExperienciaActivos = $buffsActivos,
            'oro'  => $this->buffsOroActivos = $buffsActivos,
            'drop' => $this->buffsDropActivos = $buffsActivos,
        };

        // Lanzar eventos para cada buff activo
        foreach ($buffsActivos as $buff) {
            $this->dispatch("iniciar-timer-buff-{$tipo}-{$buff['id']}", [
                'finTimestamp' => $buff['finTimestamp'],
            ]);
        }
    }
}


public function comprarSuperPocion($pocionId)
{
    $pocion = MercadoPocion::find($pocionId);

    if (!$pocion) {
        $this->dispatch('error', ['message' => '❌ Poción no encontrada.']);
        return;
    }

    if ($this->personaje->diamante < $pocion->precio) {
        $this->dispatch('error', ['message' => '💚 No tenés suficientes esmeraldas.']);
        return;
    }

    if (! $this->personaje->tieneLugar()) {
        $this->dispatch('error', ['message' => '🎒 ' . \App\Models\Personaje::MENSAJE_INVENTARIO_LLENO]);
        return;
    }

    // Descontar diamantes
    $this->personaje->diamante -= $pocion->precio;
    $this->personaje->save();

    // Crear objeto en el inventario del personaje
    Objeto::create([
        'personaje_id' => $this->personaje->id,
        'tipo' => $pocion->tipo,
        'nombre' => $pocion->nombre,
        'imagen' => $pocion->imagen,
        'nivel' => $pocion->nivel,
        'requisitos' => $pocion->requisitos,
        'stats' => $pocion->stats,
        'origen_post_id' => self::ORIGEN_MERCADO_POCIONES,
        'pocion' => $pocion->tipo === 'pocion',
        'descripcion' => $pocion->descripcion,
    ]);


     
    $this->cargarSuperPociones();
    $this->reloadExtra++;
   session()->flash('mensaje', '¡✅ Compra realizada!');
   session()->flash('error', false);
   
}



public function comprarExploracionRapida($dias)
{
    $costos = [
        3 => 300, // <- Cambialo después si querés
        5 => 600,
        7 => 900,
    ];

    if (!isset($costos[$dias])) return;

    $costo = $costos[$dias];

    if ($this->personaje->diamante < $costo) {
        session()->flash('mensaje', 'No tenés suficientes esmeraldas..');
        session()->flash('error', true);
        return;
    }

    // Verificar si ya tiene activa
    $actual = ExploracionRapida::activaPara($this->personaje->id);
    if ($actual) {
        session()->flash('mensaje', 'Ya tenés una expedición rápida activa.');
        session()->flash('error', true);
        return;
    }

    ExploracionRapida::create([
        'personaje_id' => $this->personaje->id,
        'inicio' => now(),
        'fin' => now()->addDays($dias),
    ]);

    $this->personaje->diamante -= $costo;
    $this->personaje->save();

    session()->flash('mensaje', "¡Expedición rápida activada por $dias días!");
}
public function comprarBuff()
{
    if (!isset(self::COSTO_BUFF_POR_5[$this->tipoBuff]) || !$this->porcentajeBuff) {
        session()->flash('mensaje', '⚠️ Seleccioná el tipo y cantidad del buff.');
        session()->flash('error', true);
        return;
    }

    // Los buffs comprados siempre son para todos: el tope es sobre los globales activos
    $buffActual = Buff::where('tipo', $this->tipoBuff)
        ->where('fin', '>=', now())
        ->whereNull('personaje_id')
        ->sum('porcentaje');
    $buffFaltante = 100 - $buffActual;

    if ($buffFaltante <= 0) {
        session()->flash('mensaje', 'El buff para todos de este tipo ya está al 100%.');
        session()->flash('error', true);
        return;
    }

    if ($this->porcentajeBuff > $buffFaltante) {
        $this->porcentajeBuff = $buffFaltante;
        session()->flash('mensaje', "Solo necesitás {$buffFaltante}% para llegar al 100%. Compra ajustada automáticamente.");
    }

    $costoFinal = $this->calcularCostoBuff($this->tipoBuff, $this->porcentajeBuff);

    if ($this->personaje->diamante < $costoFinal) {
        session()->flash('mensaje', 'No tenés suficientes esmeraldas.');
        session()->flash('error', true);
        return;
    }

    Buff::create([
        'personaje_id' => null,
        'tipo' => $this->tipoBuff,
        'frase' => $this->fraseBuff,
        'global' => true,
        'costo' => $costoFinal,
        'inicio' => now(),
        'fin' => now()->addHours(24),
        'porcentaje' => $this->porcentajeBuff,
        
    ]);

    $this->personaje->diamante -= $costoFinal;
    $this->personaje->save();

    session()->flash('mensaje', '¡✅ Compra realizada!');
    session()->flash('error', false);

    // Actualizar diamantes del sidebar
    $this->dispatch('statsActualizados');

    $this->cargarBuffs();
    $this->reloadExtra++;
}



// Diamantes por cada 5% según el tipo (drop más caro que oro, exp el más caro)
const COSTO_BUFF_POR_5 = ['xp' => 100, 'drop' => 75, 'oro' => 50];

private function calcularCostoBuff($tipo, $porcentaje): int
{
    $porcentaje = intval($porcentaje);
    $costo = self::COSTO_BUFF_POR_5[$tipo] ?? 0;

    return $porcentaje > 0 ? intval($porcentaje / 5 * $costo) : 0;
}

public function updatedPorcentajeBuff($valor)
{
    $this->costoBuff = $this->calcularCostoBuff($this->tipoBuff, $valor);
}

public function seleccionarTipoBuff($tipo)
{
    if (! isset(self::COSTO_BUFF_POR_5[$tipo])) {
        return;
    }

    $this->tipoBuff = $tipo;
    $this->updatedPorcentajeBuff($this->porcentajeBuff);
}

// Sube o baja el porcentaje de a 5%, entre 5% y 100%
public function cambiarPorcentajeBuff($delta)
{
    $this->porcentajeBuff = max(5, min(100, intval($this->porcentajeBuff) + (intval($delta) > 0 ? 5 : -5)));
    $this->updatedPorcentajeBuff($this->porcentajeBuff);
}

public function updatedTipoBuff()
{
    $this->updatedPorcentajeBuff($this->porcentajeBuff);
}

    // ===== Cosméticos: efectos de chat, efectos de nombre y auras (catálogo en App\Support\Cosmeticos) =====
    public string $tipoCosmetico = 'chat';

    public function comprarCosmetico(string $clave)
    {
        $item = \App\Support\Cosmeticos::CATALOGO[$clave] ?? null;
        // Los títulos y los marcos no tienen precio: se ganan explorando
        if (! isset($item['precio'])) {
            return;
        }
        if ($item['tipo'] === 'alas' && ! isset(\App\Support\Cosmeticos::alas()[$clave])) {
            return; // falta el dibujo
        }
        $personaje = Personaje::find($this->personaje->id);
        if (in_array($clave, $personaje->cosmeticosComprados(), true)) {
            session()->flash('mensaje', 'Ya tenés ese cosmético.');
            session()->flash('error', true);
            return;
        }
        if ($personaje->diamante < $item['precio']) {
            session()->flash('mensaje', 'No tenés suficientes esmeraldas.');
            session()->flash('error', true);
            return;
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($personaje, $clave, $item) {
            $personaje->diamante -= $item['precio'];
            // Se equipa solo al comprarlo
            $this->ponerCosmetico($personaje, $clave);
            \Illuminate\Support\Facades\DB::table('personaje_cosmeticos')->insert([
                'personaje_id' => $personaje->id, 'clave' => $clave, 'created_at' => now(), 'updated_at' => now(),
            ]);
        });

        $this->personaje = $personaje->fresh();
        $this->dispatch('statsActualizados');
        session()->flash('mensaje', "¡Compraste {$item['nombre']}! Ya lo tenés puesto.");
    }

    public function equiparCosmetico(string $clave)
    {
        $item = \App\Support\Cosmeticos::CATALOGO[$clave] ?? null;
        $personaje = Personaje::find($this->personaje->id);
        if (! $item || ! in_array($clave, $personaje->cosmeticosComprados(), true)) {
            return;
        }
        $this->ponerCosmetico($personaje, $clave);
        $this->personaje = $personaje->fresh();
        $this->dispatch('statsActualizados');
    }

    private function ponerCosmetico(Personaje $personaje, string $clave): void
    {
        $tipo = \App\Support\Cosmeticos::CATALOGO[$clave]['tipo'];
        $personaje->{\App\Support\Cosmeticos::TIPOS[$tipo]['columna']} = $clave;
        if ($tipo === 'heroe') {
            $personaje->skin_oculta = false; // si la acaba de poner, que se vea
        }
        $personaje->save();
    }

    public function quitarCosmetico(string $tipo)
    {
        $columna = \App\Support\Cosmeticos::TIPOS[$tipo]['columna'] ?? null;
        if (! $columna) {
            return;
        }
        $personaje = Personaje::find($this->personaje->id);
        $personaje->$columna = null;
        $personaje->save();
        $this->personaje = $personaje->fresh();
        $this->dispatch('statsActualizados');
    }

    public function render()
    {
        return view('livewire.extra', [
            'cosmeticosComprados' => Personaje::find($this->personaje->id)?->cosmeticosComprados() ?? [],
        ]);
    }
}
