<?php

namespace App\Livewire;

use App\Models\Personaje;
use App\Models\Post;
use Livewire\Component;
use Illuminate\Support\Facades\Auth;

class ElegirPersonaje extends Component
{
    use EligeAspecto;

    // Esmeraldas con las que arranca cada personaje nuevo
    const ESMERALDAS_INICIALES = 100;

    public $personajesBase;       // personajes oficiales base (Post)
    public $personajesUsuario;    // personajes del usuario actual (Personaje)
    public $personajeSeleccionado = null;

    public $mostrarFormularioNombre = false;
    public $personajeBaseSeleccionado = null;

    public $mostrarModalPost = false;
    public $gifPost = null;
    public $statsPost = null;
    public $nombrePost = null;
    public $poderesPersonaje;

    // Personaje que tiene que elegir otra vez su set inicial porque hubo un reset (null = ninguno)
    #[\Livewire\Attributes\Locked]
    public $rondaPersonajeId = null;

public function mount()
{
    $userId = Auth::id();
    $user = Auth::user();

    // Traer personajes base (los 5 iniciales, iguales para todos)
    $this->personajesBase = Post::personajesBase()->with('poderes')->limit(5)->get()->keyBy('id');

    // Personajes ya creados por el usuario
    $this->personajesUsuario = Personaje::where('user_id', $userId)->get();

    // Con ?personaje= se elige para ese; si no, para el primero que falte
    $pendientes = $this->personajesUsuario->where('elegir_set', true);
    $this->rondaPersonajeId = ($pendientes->firstWhere('id', request()->integer('personaje')) ?? $pendientes->first())?->id;

    // Si el usuario NO es admin y ya tiene al menos 1 personaje, ocultar personajes base
    if (!$this->rondaPersonajeId && !$user->isAdmin() && $this->personajesUsuario->count() > 0) {
        $this->personajesBase = collect();
    }
}


    // Modal para ver un personaje inicial antes de elegirlo
    public $inicialModalId = null;

    public function verInicial($postId)
    {
        $this->inicialModalId = $this->personajesBase->has($postId) ? (int) $postId : null;
    }

    public function cerrarInicial()
    {
        $this->inicialModalId = null;
    }

    public function seleccionarPersonajeBase($personajeBaseId)
    {
        $this->inicialModalId = null;
        $this->personajeBaseSeleccionado = $personajeBaseId;
        $deRonda = $this->rondaPersonajeId ? $this->personajesUsuario->firstWhere('id', $this->rondaPersonajeId) : null;
        if (! $this->pelo) {
            $this->prepararAspecto($deRonda);
        }
        $this->resetErrorBag();
        $this->nuevoNombre = $deRonda?->nombre ?? '';
        $this->mostrarFormularioNombre = true;
    }

    public function cancelarCrearPersonaje()
    {
        $this->mostrarFormularioNombre = false;
        $this->nuevoNombre = '';
        $this->personajeBaseSeleccionado = null;
    }

    // Nueva ronda: el mismo personaje (esmeraldas y cofre de bienvenida) con el set inicial que eligió; puede cambiarle el nombre y los colores
    public function confirmarSetInicial()
    {
        $personaje = Personaje::where('user_id', Auth::id())->where('elegir_set', true)->find($this->rondaPersonajeId);
        $set = Post::personajesBase()->limit(5)->get()->firstWhere('id', (int) $this->personajeBaseSeleccionado);
        if (! $personaje || ! $set) {
            return redirect()->route('personajes.elegir');
        }
        $this->validarNombre($personaje);
        \App\Support\Muneco::guardar($personaje, $this->pelo, $this->ojos, $this->ropa, gratis: true);
        $personaje->forceFill([
            'nombre'     => $this->nuevoNombre,
            'post_id'    => $set->id,
            'tipo'       => in_array($set->tipo, ['fisico', 'elemental', 'hibrido']) ? $set->tipo : 'fisico',
            'imagen'     => $set->imagen,
            'gif'        => $set->gif,
            'elegir_set' => false,
        ])->save();

        return redirect()->route('juego.mostrar', ['personajeId' => $personaje->id]);
    }

    public function confirmarCrearPersonaje()
    {
        if ($this->rondaPersonajeId) {
            return $this->confirmarSetInicial();
        }

            $userId = Auth::id();
            $user = Auth::user();

            // Solo bloqueamos creación si NO es admin y ya tiene un personaje
        if (!$user->isAdmin() && Personaje::where('user_id', $userId)->exists()) {
            $this->dispatch('error', ['message' => 'Ya tienes un personaje creado.']);
            return;
        }


        // Validar nombre único
        $this->validarNombre();

        $personajeBase = Post::with('poderes')->findOrFail($this->personajeBaseSeleccionado);

        // Stats base fijos
        $statsBase = [
            'fuerza' => 5,
            'ataque' => 5,
            'velocidad' => 5,
            'resistencia' => 5,
            'defensa' => 5,
            'energia' => 5,
        ];

        // // Aplicar modificadores de poderes
        // $poderes = $personajeBase->poderes ?? collect();

        // foreach ($poderes as $poder) {
        //     $modificadores = $poder->modificadores ?? [];

        //     if (is_string($modificadores)) {
        //         $modificadores = json_decode($modificadores, true) ?? [];
        //     }

        //     foreach ($modificadores as $mod) {
        //         if (!is_array($mod)) continue;

        //         $tipo = $mod['tipo'] ?? 'incremento_stat';
        //         $stat = strtolower($mod['stat'] ?? '');

        //         if (!isset($statsBase[$stat])) continue;

        //         if ($tipo === 'incremento_stat') {
        //             $valor = $mod['valor'] ?? 0;
        //             $statsBase[$stat] += $valor;

        //         } elseif ($tipo === 'multiplicador_stat') {
        //             $factor = $mod['factor'] ?? 1;
        //             $statsBase[$stat] *= $factor;
        //         }
        //     }
        // }


        // Redondear y evitar valores negativos
        foreach ($statsBase as $stat => $valor) {
            $statsBase[$stat] = max(1, round($valor));
        }

        // Ciudad inicial: la de menor nivel disponible (por defecto, la ciudad de partida)
        $ciudadInicial = \App\Models\Ciudad::orderBy('nivel')->first();

        // Primer personaje de la cuenta: se lleva el cofre de bienvenida
        $esPrimerPersonaje = ! Personaje::where('user_id', $userId)->exists();

        // Crear el nuevo personaje
        $nuevoPersonaje = Personaje::create([
            'user_id' => $userId,
            'post_id' => $personajeBase->id,
            'nombre' => $this->nuevoNombre,
            'tipo' => in_array($personajeBase->tipo, ['fisico', 'elemental', 'hibrido']) 
                ? $personajeBase->tipo 
                : 'fisico',
            'nivel' => 1,
            'imagen' => $personajeBase->imagen,
            'gif' => $personajeBase->gif,
            'ciudad_id' => $ciudadInicial?->id,
            'stats' => json_encode($statsBase),
            'diamante' => self::ESMERALDAS_INICIALES,
        ]);

        // Con colores que no existen no se guarda nada: los elige al entrar
        \App\Support\Muneco::guardar($nuevoPersonaje, $this->pelo, $this->ojos, $this->ropa);

        if ($esPrimerPersonaje) {
            \App\Support\RecompensasTorre::darCofreBienvenida($nuevoPersonaje);
        }

        // Recargar lista del usuario
        $this->personajesUsuario = Personaje::where('user_id', $userId)->get();

        // Reset
        $this->mostrarFormularioNombre = false;
        $this->nuevoNombre = '';
        $this->personajeBaseSeleccionado = null;

        return redirect()->route('juego.mostrar', ['personajeId' => $nuevoPersonaje->id]);
    }

    public function entrarConPersonaje($personajeId)
    {
        $this->personajeSeleccionado = $this->personajesUsuario->firstWhere('id', $personajeId);
    }

    public function confirmarSeleccion($personajeId)
    {
        session(['personaje_id' => $personajeId]);
        return redirect()->route('juego.mostrar', ['personajeId' => $personajeId]);
    }

    public function cancelarSeleccion()
    {
        $this->personajeSeleccionado = null;
    }

public function verPostOriginal($id, $tipo = 'personaje')
{
    if ($tipo === 'personaje') {
        $personaje = Personaje::with(['equipo', 'entrenamiento', 'accesorio'])->find($id);

        if ($personaje) {
            $origenEquipo = $personaje->equipo->origen_post_id ?? null;
            $origenEntrenamiento = $personaje->entrenamiento->origen_post_id ?? null;
            $origenAccesorio = $personaje->accesorio->origen_post_id ?? null;

            // Verifico si equipo, entrenamiento y accesorio tienen el mismo origen_post_id
            if ($origenEquipo && $origenEquipo === $origenEntrenamiento && $origenEquipo === $origenAccesorio) {
                $postOrigen = Post::with('poderes')->find($origenEquipo);

                if ($postOrigen) {
                    $this->gifPost = $postOrigen->gif ?? null;
                    $this->statsPost = is_string($postOrigen->stats)
                        ? json_decode($postOrigen->stats, true)
                        : ($postOrigen->stats ?? []);
                    $this->nombrePost = $postOrigen->nombre ?? 'Personaje Equipado';
                    $this->poderesPersonaje = $postOrigen->poderes ?? collect();

                    $this->mostrarModalPost = true;
                    return;
                }
            }

            // Si no coinciden o no existe post común, uso el post base del personaje
            $postBase = Post::with('poderes')->find($personaje->post_id);

            $this->gifPost = $personaje->gif ?? ($postBase->gif ?? null);

            if ($postBase && $postBase->stats) {
                $this->statsPost = is_string($postBase->stats)
                    ? json_decode($postBase->stats, true)
                    : $postBase->stats;
            } elseif ($personaje->stats) {
                $this->statsPost = is_string($personaje->stats)
                    ? json_decode($personaje->stats, true)
                    : $personaje->stats;
            } else {
                $this->statsPost = [];
            }

            $this->nombrePost = $personaje->nombre ?? ($postBase->nombre ?? 'Personaje');
            $this->poderesPersonaje = $postBase->poderes ?? collect();

            $this->mostrarModalPost = true;
            return;
        }
    }

    // Cuando es tipo post o no se encuentra personaje
    $post = Post::with('poderes')->find($id);

    if ($post) {
        $this->gifPost = $post->gif ?? null;
        $this->statsPost = is_string($post->stats)
            ? json_decode($post->stats, true)
            : ($post->stats ?? []);
        $this->nombrePost = $post->nombre ?? 'Personaje Base';
        $this->poderesPersonaje = $post->poderes ?? collect();
        $this->mostrarModalPost = true;
    }
}







    public function cerrarModalPost()
    {
        $this->mostrarModalPost = false;
        $this->gifPost = null;
        $this->statsPost = null;
    }

    public function render()
    {
        return view('livewire.elegir-personaje')->layout('layouts.app');
    }
}
