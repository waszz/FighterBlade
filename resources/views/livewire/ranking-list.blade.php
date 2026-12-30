<div>
    @if($soloModal)
    {{-- Solo el modal del jugador (abierto desde los Conectados del chat) --}}
    @elseif($ranking && count($ranking) > 0)
    @php
        // Livewire relee los personajes en cada pedido, sin sus relaciones ni las columnas calculadas
        if ($tipo === 'Clanes') {
            $miId = $personajeActual?->clan_id ?? $clanActual?->id;
            $filas = $ranking->map(fn ($clan) => $clan->filaRanking($clan->id === $miId));
        } else {
            $ranking->loadMissing(['post', 'equipo', 'entrenamiento', 'accesorio', 'clan']);
            $miId = $personajeActual?->id;
            $misiones = $tipo === 'Misiones' ? \DB::table('mision_personaje')->selectRaw('personaje_id, COUNT(*) as c')->groupBy('personaje_id')->pluck('c', 'personaje_id') : [];
            $campeones = $tipo === 'Campeones' ? \DB::table('campeones')->pluck('alcanzado_en', 'personaje_id') : [];
            $poderes = $tipo === 'Poder' ? \App\Models\Personaje::rankingPoder() : [];
            $puntosArena = $tipo === 'Arena' ? \App\Models\Arena::whereIn('personaje_id', $ranking->pluck('id'))->pluck('puntos', 'personaje_id') : [];
            $color = fn ($clase, $texto) => new \Illuminate\Support\HtmlString('<span class="' . $clase . '">' . e($texto) . '</span>');
            // Torre y Misiones ordenan primero por vuelta: se muestra desde la segunda
            $vuelta = fn ($v) => $v > 0 ? ' · Vuelta ' . ($v + 1) : '';
            $filas = $ranking->map(fn ($pj) => $pj->filaRanking(match ($tipo) {
                'Nivel'     => $color($pj->claseNivel() ?: 'text-yellow-300', 'Nivel ' . $pj->nivel),
                'Poder'     => $color('text-yellow-300', '⚔️ ' . number_format($poderes[$pj->id] ?? \App\Support\PoderBatalla::total($pj->statsDeCombate()), 0, ',', '.')),
                'Campeones' => $color('text-yellow-300', \Carbon\Carbon::parse($campeones[$pj->id] ?? now())->locale('es')->isoFormat('D MMM YYYY')),
                'Misiones'  => $color('text-amber-300', ($n = $misiones[$pj->id] ?? 0) . ($n == 1 ? ' misión' : ' misiones') . $vuelta((int) $pj->misiones_vuelta)),
                'Torre'     => $color('text-violet-300', 'Piso ' . ($pj->torre_piso ?? 0) . $vuelta((int) $pj->torre_vuelta)),
                'Arena'     => \App\Livewire\Arena::datoRanking((int) ($puntosArena[$pj->id] ?? 0)),
                'PvP'       => \App\Models\Personaje::ganadasPerdidas($pj->pvp_ganadas, $pj->pvp_perdidas),
                default     => \App\Models\Personaje::ganadasPerdidas($pj->pve_ganadas, $pj->pve_perdidas),
            }, $pj->id === $miId));
        }
        $miPuesto = $filas->search(fn ($fila) => $fila['yo']);
    @endphp
    <x-ranking :filas="$filas" :accion="['Clanes' => 'abrirModalIngreso', 'Arena' => 'verEnArena'][$tipo] ?? 'mostrarModalPersonaje'" />
    @if ($miPuesto !== false)
    <p class="metal-caja mt-3 rounded-lg py-1.5 text-center text-sm font-bold">{{ $tipo === 'Clanes' ? 'Tu clan está' : 'Estás' }} en el puesto <span class="text-yellow-300">{{ $miPuesto + 1 }}</span></p>
    @endif
    @else
    <p class="text-center text-gray-400 italic">{{ $tipo === 'Campeones' ? 'Todavía nadie llegó al nivel 100.' : 'No hay datos para esta categoría.' }}</p>
    @endif

    @if($mostrarModal)

    @php
      // Estilos 3D del juego
      $modal3d = 'metal-panel relative w-full max-w-xs max-h-[85vh] overflow-auto p-4 rounded-xl text-white';
      $caja3d = 'metal-caja';
      $etiqueta3d = 'metal-etiqueta rounded bg-gradient-to-b from-[#2f5470] to-[#0a1a26]';
      $cerrar3d = 'metal-boton absolute top-2 right-2 w-7 h-7 flex items-center justify-center rounded-md text-white font-bold bg-gradient-to-b from-red-500 to-red-800';
    @endphp

    @if($tipo === 'Clanes' && $clanSeleccionado)
    {{-- Modal Clan (3D) --}}
    <div class="fixed inset-0 bg-black/80 flex items-center justify-center z-50 px-2" wire:click="$set('mostrarModal', false)">
        <div class="{{ $modal3d }}" wire:click.stop>
            <button wire:click="$set('mostrarModal', false)" class="{{ $cerrar3d }}">&times;</button>

            @if($clanSeleccionado->imagen)
            <div class="mx-auto mb-3 w-24 h-24 rounded-xl overflow-hidden border-2 border-black bg-black/50 shadow-[inset_0_4px_10px_rgba(0,0,0,0.9)]">
                <img src="{{ asset('storage/' . $clanSeleccionado->imagen) }}" alt="Clan" class="w-full h-full object-cover">
            </div>
            @endif

            <h2 class="text-xl font-bold text-center mb-1 truncate [text-shadow:0_2px_0_#000]">{{ $clanSeleccionado->nombre }}</h2>
            <p class="text-center mb-3">
                <span class="inline-block px-2 py-0.5 rounded-full text-xs font-bold text-sky-300 {{ $etiqueta3d }}">[{{ $clanSeleccionado->tag }}]</span>
            </p>

            <div class="py-2 mb-4 rounded-lg text-center text-sm font-bold {{ $caja3d }}">
                <span class="text-gray-300">Prestigio</span> <span class="text-yellow-300">{{ number_format($clanSeleccionado->prestigio) }}</span>
            </div>

            <button wire:click="enviarSolicitudIngreso"
                class="metal-boton w-full py-2 rounded-lg font-bold text-white bg-gradient-to-b from-yellow-500 to-yellow-700">
                Enviar solicitud
            </button>
        </div>
    </div>

    @elseif($tipo !== 'Clanes' && $personajeSeleccionadoModal)
    @php
        $esMiPersonajeRanking = $personajeSeleccionadoModal->user_id === auth()->id();
    @endphp

    {{-- Modal Personaje (3D, igual al de la Ciudad) --}}
    <div class="fixed inset-0 bg-black/80 flex items-center justify-center z-50 px-2" wire:click="$set('mostrarModal', false)">
        <div class="{{ $modal3d }} !max-w-sm" wire:click.stop>
            <button wire:click="$set('mostrarModal', false)" class="{{ $cerrar3d }}">&times;</button>

            <x-ficha-jugador :jugador="$personajeSeleccionadoModal" :gif="$gifPersonajeEquipado" :stats="$personajeSeleccionadoModalStats"
                :ver-datos="$esMiPersonajeRanking || auth()->user()?->puedeVerDatosDeOtros()" class="mb-4" />

            {{-- Atacar (no a uno mismo; los novatos no atacan ni son atacados) --}}
            @if (! $esMiPersonajeRanking && $personajeActual && ($personajeActual->esNovato() || $personajeSeleccionadoModal->esNovato()))
            <p class="w-full text-center py-2 rounded-lg border border-black text-xs font-bold text-gray-300 bg-gradient-to-b from-gray-600 to-gray-800 shadow-[0_3px_0_#000]">
                🛡️ {{ $personajeActual->esNovato() ? 'Podés atacar jugadores desde el nivel ' . (\App\Livewire\Explorar::NIVEL_MAX_ENEMIGO_ESPECIAL + 1) : 'Jugador nuevo: todavía no se lo puede atacar' }}
            </p>
            @elseif (! $esMiPersonajeRanking && $personajeActual && (int) $personajeActual->ciudad_id !== (int) $personajeSeleccionadoModal->ciudad_id)
            {{-- Solo se ataca a jugadores de la misma zona --}}
            <p class="w-full text-center py-2 rounded-lg border border-black text-xs font-bold text-gray-300 bg-gradient-to-b from-gray-600 to-gray-800 shadow-[0_3px_0_#000]">
                🧭 Está en {{ $personajeSeleccionadoModal->ciudadActual?->nombre ?? 'otra zona' }}: viajá ahí para atacarlo
            </p>
            @elseif (! $esMiPersonajeRanking && $personajeActual)
            <x-boton-atacar :personaje="$personajeActual" :objetivo="$personajeSeleccionadoModal"
                :href="route('atacar.personaje', ['personajeId' => $personajeActual->id, 'objetivoId' => $personajeSeleccionadoModal->id])" />
            @endif
            @if (! $esMiPersonajeRanking && $personajeActual)
                <x-botones-desafio :objetivo-id="$personajeSeleccionadoModal->id" />
            @endif
        </div>
    </div>
    @endif
        @endif

</div>