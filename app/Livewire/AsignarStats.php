<?php
namespace App\Livewire;

use App\Models\Personaje;
use App\Support\PoderBatalla;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

// Panel del Poder de Batalla (antes se repartían puntos en 6 atributos)
class AsignarStats extends Component
{
    public $personaje;
    public $estadosTemporalesActivos = [];
    public $tiempoRestanteCongelado = null;
    public $tiempoRestanteAturdido = null;
    public $tiempoRestanteEnvenenado = null;
    public $tiempoRestanteDesangrado = null;
    public $tiempoRestanteParalizado = null;
    public $tiempoRestanteQuemado = null;

    // El panel se actualiza cuando cambia algo del personaje (equipo, poción, nivel)
    protected $listeners = ['statsActualizados' => 'recargarPoder'];

    public function recargarPoder()
    {
        $this->personaje = $this->personaje->fresh();
    }

    public function mount($personaje)
    {
        $this->personaje = $personaje;

         // --- Agregar estados temporales activos para la vista (antes de calcular, para aplicar sus reducciones) ---
        $this->estadosTemporalesActivos = $this->personaje->estadosTemporales
        ->filter(fn($estado) => $estado->estaActivo());

        $estadoCongelado = $this->estadosTemporalesActivos->firstWhere('estado', 'Congelado');
        $this->tiempoRestanteCongelado = $estadoCongelado ? $estadoCongelado->expira_en->timestamp : null;

        // Estado: Aturdido
        $estadoAturdido = $this->estadosTemporalesActivos->firstWhere('estado', 'Aturdido');
        $this->tiempoRestanteAturdido = $estadoAturdido ? $estadoAturdido->expira_en->timestamp : null;

        // Estado: Envenenado
        $estadoEnvenenado = $this->estadosTemporalesActivos->firstWhere('estado', 'Envenenado');
        $this->tiempoRestanteEnvenenado = $estadoEnvenenado ? $estadoEnvenenado->expira_en->timestamp : null;

        // Estado: Desangrado
        $estadoDesangrado = $this->estadosTemporalesActivos->firstWhere('estado', 'Desangrado');
        $this->tiempoRestanteDesangrado = $estadoDesangrado ? $estadoDesangrado->expira_en->timestamp : null;

        // Estado: Paralizado
        $estadoParalizado = $this->estadosTemporalesActivos->firstWhere('estado', 'Paralizado');
        $this->tiempoRestanteParalizado = $estadoParalizado ? $estadoParalizado->expira_en->timestamp : null;

        // Estado: Quemado
        $estadoQuemado = $this->estadosTemporalesActivos->firstWhere('estado', 'Quemado');
        $this->tiempoRestanteQuemado = $estadoQuemado ? $estadoQuemado->expira_en->timestamp : null;

    }

public function quitarEstado($nombreEstado)
{
    // Buscar el estado temporal activo por nombre y personaje
    $estado = $this->personaje->estadosTemporales()
        ->where('estado', $nombreEstado)
        ->where(function($query) {
            $query->whereNull('expira_en')
                  ->orWhere('expira_en', '>', now());
        })
        ->first();

    if (!$estado) {
        $this->dispatch('error', ['message' => 'El estado no está activo.']);
        return;
    }

    // Verificar si el usuario tiene 25 diamantes
    if ($this->personaje->diamante < 25) {
        $this->dispatch('error', ['message' => 'No tienes suficientes esmeraldas.']);
        return;
    }

    // Quitar los diamantes y eliminar el estado
    $this->personaje->diamante -= 25;
    $this->personaje->save();

    $estado->delete();

    // Recargar los estados temporales activos para actualizar la vista
    $this->personaje->unsetRelation('estadosTemporales');
    $this->estadosTemporalesActivos = $this->personaje->estadosTemporales
        ->filter(fn($e) => $e->estaActivo());

    $this->dispatch('success', ['message' => 'Estado ' . mb_strtolower($nombreEstado) . ' quitado correctamente.']);
}

    // De dónde sale el poder: [concepto => puntos], en el orden en que se muestra. La suma es el total con el que pelea
    // (la misma cuenta que Explorar::obtenerStatsCompletos)
    public function desglosePoder(): array
    {
        $pj = $this->personaje;
        $deObjeto = fn ($objeto) => $objeto ? PoderBatalla::total($objeto->stats) : 0;

        $nivel  = PoderBatalla::porNivel((int) $pj->nivel);
        $partes = collect([$pj->equipo, $pj->entrenamiento, $pj->accesorio])->filter();
        $equipo = $partes->sum($deObjeto);
        $joya   = $deObjeto($pj->joya);
        $forjaJoya = (int) $pj->joya?->forja;
        $forjaBotin = (int) collect(array_keys(\App\Support\Botin::LUGARES))->sum(fn ($lugar) => (int) $pj->$lugar?->forja);
        $botin  = $pj->poderBotin();
        $mascota = $deObjeto($pj->mascota);
        $forjaMascota = (int) $pj->mascota?->forja;
        $bonusSet = $pj->bonusSet()['poder'] ?? 0;
        $bonusEquipamiento = $pj->bonusEquipamiento();
        $forja  = $partes->sum('forja') + $forjaJoya + $forjaBotin;

        // Con la poción de stat y los poderes que suben stats
        $stats   = $pj->statsDeCombate();
        $conTodo = PoderBatalla::total($stats);

        // Estados (Aturdido, Desangrado...): lo que quitan
        foreach ($this->estadosTemporalesActivos as $estado) {
            if (! $estado->estaActivo() || ! $estado->porcentaje) {
                continue;
            }
            foreach (is_array($estado->stats_afectados) ? $estado->stats_afectados : [] as $stat) {
                if (isset($stats[$stat])) {
                    $stats[$stat] = round($stats[$stat] * (100 - $estado->porcentaje) / 100);
                }
            }
        }

        return [
            'Nivel'            => $nivel,
            'Entrenado'        => (int) $pj->poder_entrenado,
            'Partes del set'   => $equipo - $partes->sum('forja'),
            'Forja'            => $forja,
            'Set completo'     => $bonusSet,
            'Joya'             => $joya - $forjaJoya,
            'Arma y armadura'  => $botin - $forjaBotin - ($mascota - $forjaMascota),
            'Mascota'          => $mascota - $forjaMascota,
            'Bonus de equipamiento' => $bonusEquipamiento,
            'Poderes y poción' => $conTodo - $pj->poderBase() - $equipo - $bonusSet - $joya - $botin - $bonusEquipamiento,
            'Estados'          => PoderBatalla::total($stats) - $conTodo,
        ];
    }

    // Entrenar: +1 de poder pagando oro, hasta 1 punto por nivel
    public function entrenarPoder()
    {
        $pj = Personaje::where('user_id', auth()->id())->find($this->personaje->id);
        if (! $pj) {
            return;
        }

        $entrenado = (int) $pj->poder_entrenado;
        $costo     = PoderBatalla::costoEntrenar($entrenado);

        if ($entrenado >= PoderBatalla::topeEntrenar((int) $pj->nivel)) {
            $this->dispatch('error', ['message' => 'Ya entrenaste todo lo que permite tu nivel. Subí de nivel para seguir.']);
            return;
        }

        // Con las condiciones en la consulta: si llegan dos toques juntos, solo se cobra lo que se suma
        $pago = Personaje::whereKey($pj->id)
            ->where('poder_entrenado', $entrenado)
            ->where('oro', '>=', $costo)
            ->update(['oro' => DB::raw('oro - ' . $costo), 'poder_entrenado' => $entrenado + 1]);
        if (! $pago) {
            if ($pj->oro < $costo) {
                $this->dispatch('error', ['message' => 'No tenés suficiente oro para entrenar.']);
            }
            return;
        }

        $this->personaje = $pj->fresh();
        $this->dispatch('success', ['message' => '⚔️ ¡Entrenaste! +1 de Poder de Batalla.']);
        // El panel de al lado muestra el oro
        $this->dispatch('statsActualizados')->to(JuegoInterfaz::class);
    }

    public function render()
    {
        $entrenado = (int) $this->personaje->poder_entrenado;
        $desglose  = $this->desglosePoder();

        return view('livewire.asignar-stats', [
            'desglose'  => $desglose,
            'poder'     => array_sum($desglose),
            'entrenado' => $entrenado,
            'tope'      => PoderBatalla::topeEntrenar((int) $this->personaje->nivel),
            'costo'     => PoderBatalla::costoEntrenar($entrenado),
        ]);
    }

}
