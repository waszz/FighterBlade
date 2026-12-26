{{-- Botón Atacar (PvP). Mientras el atacante explora o se recupera, o el atacado se está recuperando de una pelea,
     queda gris con la cuenta regresiva y se prende solo al terminar (el servidor igual lo vuelve a controlar al atacar) --}}
@props(['personaje', 'href', 'objetivo' => null])
@php
    $segundosEspera = $personaje->fin_exploracion
        ? max(0, \Carbon\Carbon::parse($personaje->fin_exploracion)->timestamp - now()->timestamp)
        : 0;
    $motivoEspera = $personaje->exploracion_duracion > 0 ? '🧭 Estás de expedición' : '⏳ Te estás recuperando';
    // Recuperación de un PvP que le llegó explorando (va aparte de la exploración)
    if ($personaje->segundosRecuperacion() > $segundosEspera) {
        $segundosEspera = $personaje->segundosRecuperacion();
        $motivoEspera = '⏳ Te estás recuperando';
    }
    // El entrenamiento también bloquea atacar (y suele durar más)
    if ($personaje->segundosEntreno() > $segundosEspera) {
        $segundosEspera = $personaje->segundosEntreno();
        $motivoEspera = '🏋️ Estás entrenando';
    }
    if ($objetivo && $objetivo->segundosRecuperacion() > $segundosEspera) {
        $segundosEspera = $objetivo->segundosRecuperacion();
        $motivoEspera = '⏳ ' . $objetivo->nombre . ' se está recuperando';
    }
    // Zonas donde ganarle a otro jugador no da exp (ver Explorar::asignarRecompensas): se avisa antes de atacar
    $avisoExp = match (true) {
        \App\Models\JefeSemanal::esCiudadDelJefe($personaje->ciudad_id) => 'Acá está el jefe de la semana: atacar a otros jugadores no da exp. Para ganar exp, viajá a otra ciudad.',
        \App\Models\GuerraClanes::estaEnLaGuerra($personaje) => 'Acá es la guerra de clanes: atacar da puntos para tu clan, pero no exp.',
        default => null,
    };
@endphp
@if ($avisoExp)
<p class="mb-2 rounded-lg border border-yellow-600 bg-yellow-950/60 px-3 py-1.5 text-center text-xs font-semibold text-yellow-200">⚠️ {{ $avisoExp }}</p>
@endif
<div wire:key="boton-atacar-{{ $segundosEspera }}"
     x-data="{ fin: Date.now() / 1000 + {{ $segundosEspera }}, s: {{ $segundosEspera }} }"
     x-init="if (s > 0) { const t = setInterval(() => { s = Math.max(0, Math.ceil(fin - Date.now() / 1000)); if (s <= 0) clearInterval(t); }, 250) }">
    <a href="{{ $href }}" x-show="s <= 0" @if ($segundosEspera > 0) x-cloak @endif
       class="metal-boton block w-full text-center py-2 rounded-lg font-bold text-white bg-gradient-to-b from-red-500 to-red-800">
        Atacar
    </a>
    <p x-show="s > 0" @if ($segundosEspera <= 0) x-cloak @endif title="No podés atacar hasta que termine"
       class="w-full text-center py-2 rounded-lg border border-black font-bold text-gray-300 bg-gradient-to-b from-gray-600 to-gray-800 shadow-[0_3px_0_#000] cursor-not-allowed select-none">
        Atacar
        <span class="block text-[11px] font-semibold">{{ $motivoEspera }} ·
            <span x-text="(s >= 3600 ? Math.floor(s / 3600) + ':' : '') + String(Math.floor(s % 3600 / 60)).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0')">{{ $segundosEspera >= 3600 ? gmdate('G:i:s', $segundosEspera) : gmdate('i:s', $segundosEspera) }}</span>
        </span>
    </p>
</div>
