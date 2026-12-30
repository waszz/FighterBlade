<?php

namespace App\Livewire;

use Livewire\Component;
use App\Models\Personaje;
use App\Models\SolicitudClan;
use Illuminate\Support\Facades\DB;
use App\Models\Clan; // Importar modelo Clan

class Ranking extends Component
{
    public $pestana = 'nivel'; // clave de PESTANAS
    public $mostrarModal = false;
    public $clanSeleccionado;
    public $personajeSeleccionadoModal = null;

    public function setPestana($pestana)
    {
        $this->pestana = $pestana;
    }

    public function abrirModalIngreso($clanId)
{
    $this->clanSeleccionado = Clan::find($clanId);
    $this->mostrarModal = true;
}

public function mostrarModalPersonaje($id)
{
    $this->personajeSeleccionadoModal = Personaje::with(['user', 'equipo', 'entrenamiento', 'accesorio'])
        ->find($id);

    // Stats con los que pelea: base + partes + anillo + poción de stat + poderes (lo mismo que el panel y la pelea)
    $this->personajeSeleccionadoModalStats = $this->personajeSeleccionadoModal->statsDeCombate();

    // Mostrar el modal
    $this->mostrarModal = true;
}


public function enviarSolicitudIngreso()
{
    if (!$this->clanSeleccionado) return;

    SolicitudClan::firstOrCreate([
        'usuario_id' => auth()->id(),
        'clan_id' => $this->clanSeleccionado->id,
    ], [
        'estado' => 'pendiente'
    ]);

    $this->mostrarModal = false;
    session()->flash('mensaje', '✅ Solicitud enviada correctamente.');
}

// Pestañas del ranking: clave => [título, tipo que entiende ranking-list, ícono, qué muestra]
const PESTANAS = [
    'nivel'      => ['Nivel', 'Nivel', 'extra', 'Los de mayor nivel'],
    'poder'      => ['Poder', 'Poder', 'entrenar', 'Los de mayor Poder de Batalla, con todo lo que llevan puesto'],
    'pvp'        => ['PvP', 'PvP', 'guerra', 'Peleas contra jugadores: ganadas y perdidas'],
    'arena'      => ['Arena', 'Arena', 'arena', 'Los que más puntos tienen en la Arena, con su equipo de 5 sets. Tocá a uno para ver su equipo y atacarlo'],
    'pve'        => ['Expedición', 'PvE', 'expedicion', 'Peleas de expedición: ganadas y perdidas'],
    'misiones'   => ['Misiones', 'Misiones', 'misiones', 'Los que más misiones completaron'],
    'torre'      => ['Torre', 'Torre', 'torre', 'Los que más alto llegaron en la Torre'],
    'clanes'     => ['Clanes', 'Clanes', 'clan', 'Los clanes con más prestigio'],
    'campeones'  => ['Campeones', 'Campeones', 'ranking', 'Los últimos en llegar al nivel 100'],
];

public function render()
{
    $personajeActual = auth()->user()->personaje ?? null;
    $clanActual = $personajeActual ? $personajeActual->clan : null;

    if (! isset(self::PESTANAS[$this->pestana])) {
        $this->pestana = 'nivel';
    }

    // Solo se consulta la pestaña abierta (top 50; campeones, los últimos 20)
    $ranking = match ($this->pestana) {
        'pvp' => Personaje::select('personajes.*',
                DB::raw('COALESCE(pvp_ganadas,0) as ganadas'),
                DB::raw('(COALESCE(pvp_ganadas,0) - COALESCE(pvp_perdidas,0)) as puntaje'))
            ->sinAdmins()->sinBots()->orderByDesc('puntaje')->orderByDesc('ganadas')->take(50)->get(),

        'poder' => Personaje::whereIn('id', $primeros = array_keys(array_slice(Personaje::rankingPoder(), 0, 50, true)))->get()
            ->sortBy(fn ($pj) => array_search($pj->id, $primeros))->values(),

        'arena' => Personaje::whereIn('id', $primeros = \App\Models\Arena::ranking()->keys()->all())->get()
            ->sortBy(fn ($pj) => array_search($pj->id, $primeros))->values(),

        // PvE: solo exploraciones (misiones y torre tienen su pestaña)
        'pve' => Personaje::select('personajes.*',
                DB::raw('COALESCE(pve_ganadas,0) as ganadas'),
                DB::raw('(COALESCE(pve_ganadas,0) - COALESCE(pve_perdidas,0)) as puntaje'))
            ->sinAdmins()->sinBots()->orderByDesc('puntaje')->orderByDesc('ganadas')->take(50)->get(),

        // Misiones completadas (solo los que completaron al menos una)
        // (primero la vuelta en la que van; después las completadas en esa vuelta)
        'misiones' => Personaje::leftJoinSub(
                DB::table('mision_personaje')->select('personaje_id', DB::raw('COUNT(*) as misiones'), DB::raw('MAX(completada_en) as ultima'))->groupBy('personaje_id'),
                'mp', 'mp.personaje_id', '=', 'personajes.id')
            ->select('personajes.*')
            ->where(fn ($q) => $q->where('mp.misiones', '>', 0)->orWhere('personajes.misiones_vuelta', '>', 0))
            ->sinAdmins()->sinBots()->orderByDesc('personajes.misiones_vuelta')->orderByDesc('mp.misiones')->orderBy('mp.ultima')->take(50)->get(),

        // Piso más alto superado de la Torre
        'torre' => Personaje::sinAdmins()->sinBots()->where(fn ($q) => $q->where('torre_piso', '>', 0)->orWhere('torre_vuelta', '>', 0))
            ->orderByDesc('torre_vuelta')->orderByDesc('torre_piso')->orderByDesc('nivel')->take(50)->get(),

        'clanes' => Clan::orderBy('prestigio', 'desc')->take(50)->get(),

        // Últimos campeones: los últimos en llegar al nivel 100 (tabla campeones)
        'campeones' => Personaje::join('campeones', 'campeones.personaje_id', '=', 'personajes.id')
            ->select('personajes.*', 'campeones.alcanzado_en as campeon_desde')
            ->sinAdmins()->sinBots()->orderByDesc('campeones.alcanzado_en')->take(20)->get(),

        default => Personaje::sinAdmins()->sinBots()->orderBy('nivel', 'desc')->orderBy('experiencia', 'desc')->take(50)->get(),
    };

    // Lo que hace falta para la foto de cada uno
    if ($this->pestana !== 'clanes') {
        $ranking->load(['clan', 'post', 'equipo', 'entrenamiento', 'accesorio']);
    }

    return view('livewire.ranking', [
        'ranking'         => $ranking,
        'pestanas'        => self::PESTANAS,
        'tipo'            => self::PESTANAS[$this->pestana][1],
        'personajeActual' => $personajeActual,
        'clanActual'      => $clanActual,
    ]);
}

}
