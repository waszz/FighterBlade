<?php
namespace App\Livewire;

use App\Models\Buff;
use Livewire\Component;
use App\Models\Personaje;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class JuegoInterfaz extends Component
{
    public $mostrarOpcionesExplorar = false;
    public $personaje;
    public $personajes;
    public $ciudadActual;
    public $seccion = 'inicio';
    public $ciudadSeleccionada;
    public $tiempoSeleccionado;
    public $stats = [];  // Aquí guardamos los stats decodificados
    public bool $sidebarVisible = false;
    public bool $chatVisible = false;
    public $modalGuardarOro = false;
    public $montoOro = 0;
    public $oroGuardado = 0;
   public $reloadCounters = [
    'inicio' => 0,
    'viajar' => 0,
    'inventario' => 0,
    'mercado' => 0,
    'ranking' => 0,
    'extra' => 0,
    'sets' => 0,
    'poderes' => 0,
    'galeria' => 0,
    'peleas' => 0,
    'drops' => 0,
    'casino' => 0,
    'caza' => 0,
];


    
   


public function toggleSidebar()
{
    $this->sidebarVisible = !$this->sidebarVisible;
}

public function toggleChat()
{
    $this->chatVisible = !$this->chatVisible;
}



 protected $listeners = [
    'statsActualizados' => 'recargarPersonaje',
    'irAViajar' => 'mostrarViajar',
    'abrirInventario' => 'mostrarInventario',
    'verMercado' => 'mostrarMercado',
    'cambiarSeccion' => 'cambiarSeccion', //Agregado
    'verPeleaCompartida' => 'verPeleaCompartida',
];

    // Pelea compartida en el chat que se abre en Mis peleas
    public ?int $peleaCompartidaId = null;

    public function verPeleaCompartida($peleaId)
    {
        $this->peleaCompartidaId = (int) $peleaId;
        $this->seccion = 'peleas';
        $this->reloadCounters['peleas']++;
    }

    // Si el reset lo agarra con el juego abierto, también va a elegir su set
    public function hydrate()
    {
        if ($this->personaje?->elegir_set) {
            $this->redirectRoute('personajes.elegir', ['personaje' => $this->personaje->id]);
        }
    }

    public function mount($personajeId)
    {
        // El torneo avanza cuando alguien entra al juego (no hay tareas programadas): cierra la inscripción,
        // juega las rondas vencidas y da el premio. Si algo falla, que no rompa la entrada al juego
        try {
            \App\Models\Torneo::actualizarHoy();
        } catch (\Throwable $e) {
            report($e);
        }
        // Guerra de clanes de los domingos: empieza y termina cuando alguien entra
        try {
            \App\Models\GuerraClanes::actualizar();
        } catch (\Throwable $e) {
            report($e);
        }
        // Energía de la Mazmorra: se recarga a la medianoche; al entrar se recarga y llega el aviso
        try {
            \App\Models\Mazmorra::recargarAlEntrar((int) $personajeId);
        } catch (\Throwable $e) {
            report($e);
        }

        $this->personajes = Personaje::where('user_id', Auth::id())->get();

        $this->personaje = $this->personajes->firstWhere('id', $personajeId);

        if (!$this->personaje) {
            abort(404, 'Personaje no encontrado o no pertenece al usuario.');
        }

        // Después de un reset, primero elige su set inicial
        if ($this->personaje->elegir_set) {
            abort(new \Illuminate\Http\RedirectResponse(route('personajes.elegir', ['personaje' => $this->personaje->id])));
        }

        $this->ciudadActual = $this->personaje->ciudadActual ?? null;

        // Skins que haya desbloqueado, y si todavía no eligió los colores de su muñeco, que los elija
        \App\Support\Exploracion::darLogros($this->personaje);
        if (! $this->personaje->pelo) {
            $this->abrirAspecto();
        }

        $this->darRecargaEsmeraldas();
        $this->cargarStatsDesdePersonaje();
        $this->oroGuardado = $this->personaje->oro_guardado ?? 0;
         $this->cargarBuffsExperiencia();
        
    }
    // ===== El muñeco que lo representa (App\Support\Muneco) =====
    use EligeAspecto;
    public bool $eligiendoAspecto = false;

    public function abrirAspecto()
    {
        $this->prepararAspecto($this->personaje);
        $this->nuevoNombre = $this->personaje->nombre;
        $this->eligiendoAspecto = \App\Support\Muneco::hay();
    }

    public function guardarAspecto()
    {
        $personaje = Personaje::find($this->personaje->id);
        // La primera vez también puede cambiarse el nombre
        $primera = ! $personaje->pelo;
        if ($primera) {
            $this->validarNombre($personaje);
        }
        if ($error = \App\Support\Muneco::guardar($personaje, $this->pelo, $this->ojos, $this->ropa)) {
            $this->dispatch('error', ['message' => $error]);
            return;
        }
        if ($primera) {
            $personaje->update(['nombre' => $this->nuevoNombre]);
        }
        $this->personaje = $personaje;
        $this->eligiendoAspecto = false;
        $this->dispatch('actualizarInventario');
        $this->dispatch('success', ['message' => '¡Listo! Así te ven los demás.']);
    }

public function cambiarSeccion(string $nuevaSeccion)
{
    $yaEstaba = $this->seccion === $nuevaSeccion;
    $this->seccion = $nuevaSeccion;
    $this->peleaCompartidaId = null;

    // Tocar Ciudad estando en la Ciudad recarga la página. Viniendo de otra sección no hace falta (se arma de nuevo),
    // y si recargara, lo que se toque mientras tanto se cruza y la pantalla queda vacía
    if ($yaEstaba && $nuevaSeccion === 'inicio') {
        $this->dispatch('recargar-pagina');
    }
}


public function calcularStatsTotales()
{
    return $this->personaje->statsDeCombate();
}


 public function cargarStatsDesdePersonaje()
{
     $this->stats = $this->calcularStatsTotales();
    
}
    // Cancelar la exploración en curso desde el panel lateral
    public function cancelarExploracion()
    {
        $personaje = Personaje::find($this->personaje->id);
        if ($personaje->exploracion_duracion > 0 && $personaje->fin_exploracion && now()->lt($personaje->fin_exploracion)) {
            $personaje->fin_exploracion = null;
            $personaje->exploracion_duracion = 0;
            $personaje->expedicion = null; // cancelar pierde los hallazgos
            $personaje->save();
            session()->forget(['enemigo', 'combate_activo']);
            $this->dispatch('success', ['message' => 'Cancelaste la expedición.']);
        }
        // Recarga para que la Ciudad vuelva a mostrar el botón Explorar
        $this->dispatch('recargar-pagina');
    }

    // Saltear la espera de recuperación pagando oro (nivel × 20)
    public function recuperarConOro()
    {
        $personaje = Personaje::find($this->personaje->id);
        $costo = $personaje->nivel * 20;

        if ($personaje->segundosRecuperacion() <= 0) {
            $this->recargarPersonaje();
            return;
        }
        if ($personaje->oro < $costo) {
            $this->dispatch('error', ['message' => 'No tenés suficiente oro para recuperarte.']);
            return;
        }

        $personaje->oro -= $costo;
        if ($personaje->exploracion_duracion > 0) {
            // Lo atacaron mientras exploraba: la exploración sigue. Si ya había terminado y solo se estiraba
            // por la recuperación (ver Explorar::generarYGuardarEnemigo), el enemigo aparece ya
            if ($personaje->fin_recuperacion && $personaje->fin_exploracion?->eq($personaje->fin_recuperacion)) {
                $personaje->fin_exploracion = now();
            }
        } else {
            $personaje->fin_exploracion = null;
        }
        $personaje->fin_recuperacion = null;
        $personaje->save();

        $this->dispatch('success', ['message' => "Te recuperaste pagando $costo de oro."]);
        // Recarga para que la Ciudad también quede lista para pelear
        $this->dispatch('recargar-pagina');
    }

    public function recargarPersonaje()
    {
        $this->personaje = Personaje::find($this->personaje->id);
        $this->darRecargaEsmeraldas();
        $this->cargarStatsDesdePersonaje();
    }

    // Recarga diaria de esmeraldas (hasta 100, cada 24 h): ver Personaje::recargarEsmeraldasDiarias
    protected function darRecargaEsmeraldas(): void
    {
        $recibe = $this->personaje->recargarEsmeraldasDiarias();
        if ($recibe > 0) {
            $this->dispatch('success', ['message' => "💚 Recarga diaria: recibiste {$recibe} " . ($recibe === 1 ? 'esmeralda' : 'esmeraldas') . ' (ahora tenés ' . Personaje::ESMERALDAS_DIARIAS . ').']);
        }
    }

    public function mostrarViajar()
    {
        $this->seccion = 'viajar';
    }

    public function mostrarInventario()
    {
        $this->seccion = 'inventario';
    }

    public function mostrarMercado()
    {
        $this->seccion = 'mercado';
    }

    public function cambiarDireccion()
    {
        if ($this->personaje->direccion === 'derecha') {
            $this->personaje->direccion = 'izquierda';
        } else {
            $this->personaje->direccion = 'derecha';
        }

        $this->personaje->save();
    }

    public function abrirModalGuardarOro()
{
    $this->modalGuardarOro = true;
    $this->montoOro = 0;
}

public function guardarOro()
{
    $monto = intval($this->montoOro);

    if ($monto <= 0) {
        $this->dispatch('error', ['message' => 'Debes ingresar un monto válido.']);
        return;
    }

    if ($this->personaje->oro < $monto) {
        $this->dispatch('error', ['message' => 'No tienes suficiente oro para guardar.']);
        return;
    }

    $this->personaje->oro -= $monto;
    $this->personaje->oro_guardado += $monto;
    $this->personaje->save();

    $this->oroGuardado = $this->personaje->oro_guardado;
    $this->montoOro = 0;

    $this->modalGuardarOro = false;  // Aquí cerramos el modal

    $this->dispatch('success', ['message' => 'Oro guardado correctamente.']);
}


public function retirarOro()
{
    $monto = intval($this->montoOro);

    if ($monto <= 0) {
        $this->dispatch('error', ['message' => 'Debes ingresar un monto válido.']);
        return;
    }

    if ($this->personaje->oro_guardado < $monto) {
        $this->dispatch('error', ['message' => 'No tienes suficiente oro guardado para retirar.']);
        return;
    }

    $this->personaje->oro += $monto;
    $this->personaje->oro_guardado -= $monto;
    $this->personaje->save();

    $this->oroGuardado = $this->personaje->oro_guardado;
    $this->montoOro = 0;

    $this->modalGuardarOro = false;  // <--- Cierra el modal aquí

    $this->dispatch('success', ['message' => 'Oro retirado correctamente.']);
}
public function verificarNivel()
{
    // ⚠️ Si ya es nivel 100, no hacer nada
    if ($this->personaje->nivel >= 100) {
        $this->personaje->nivel = 100;

        // Truncar la experiencia al máximo para ese nivel
        $this->personaje->exp = min(
            $this->personaje->exp,
            $this->expMaximaNivel(100)
        );

        $this->personaje->save();
        return;
    }

    // Acumulador de niveles ganados
    $nivelesGanados = 0;

    // Mientras tenga experiencia suficiente y no haya llegado a 100
    while ($this->personaje->nivel < 100 && $this->personaje->exp >= $this->expNecesaria()) {
        $this->personaje->exp -= $this->expNecesaria();
        $this->personaje->nivel += 1;
        $nivelesGanados++;
    }

    // 🧠 Asignar 5 puntos por nivel subido
    if ($nivelesGanados > 0) {
        $this->personaje->puntos_stats += $nivelesGanados * 5;
    }

    // ✅ Guardar cambios
    $this->personaje->save();
}


public function expNecesaria()
{
    $nivel = max(1, $this->personaje->nivel);
    $expNivelActual = 10000 * pow($nivel - 1, 2);
    $expSiguienteNivel = 10000 * pow($nivel, 2);

    return $expSiguienteNivel - $expNivelActual;
}

// 📏 Experiencia total acumulada máxima posible para un nivel dado
public function expMaximaNivel($nivel)
{
    return 10000 * pow($nivel, 2);
}

public function cargarBuffsExperiencia()
{
    $this->buffsExperienciaActivos = Buff::where('tipo', 'xp')
        ->where('inicio', '<=', now())
        ->where('fin', '>=', now())
        ->where(function ($q) {
            $q->where('personaje_id', $this->personaje->id)
              ->orWhereNull('personaje_id'); // global
        })
        ->orderByDesc('fin')
        ->get()
        ->map(function ($buff) {
            return [
                'id' => $buff->id,
                'porcentaje' => $buff->porcentaje,
                'finTimestamp' => $buff->fin->timestamp,
                'global' => $buff->global,
            ];
        })->toArray();

    $this->dispatch('iniciar-timers-buff-exp', [
        'buffs' => $this->buffsExperienciaActivos,
    ]);
}


    public function iniciarExploracion()
    {
        if (!$this->ciudadSeleccionada || !$this->tiempoSeleccionado) return;

        // Si el usuario es admin, mostrar enemigo directo sin temporizador
        if (auth()->user()->is_admin) {  // Cambia 'is_admin' por el campo que tengas para admin
            $this->generarEnemigo();
            return;
        }

        $this->tiempoRestante = $this->tiempoSeleccionado;
        Cache::put("explorar_tiempo_{$this->personaje->id}", $this->tiempoRestante, now()->addSeconds($this->tiempoSeleccionado));

        $this->dispatchBrowserEvent('iniciar-timer', ['segundos' => $this->tiempoRestante]);
    }

    public function render()
    {
        return view('livewire.juego-interfaz')->layout('layouts.app');
    }
}