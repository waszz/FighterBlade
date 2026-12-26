{{-- Duelo (pelea amistosa) e Intercambio con otro jugador: el pedido lo maneja App\Livewire\Desafios --}}
@props(['objetivoId'])
<div class="mt-2 grid grid-cols-2 gap-2">
    <button type="button" x-on:click="Livewire.dispatch('desafiar', { tipo: 'duelo', personajeId: {{ (int) $objetivoId }} })"
        title="Pelea amistosa: sin premio ni recuperación"
        class="metal-boton py-2 rounded-lg text-sm font-bold text-white bg-gradient-to-b from-orange-500 to-orange-800">
        ⚔️ Duelo
    </button>
    <button type="button" x-on:click="Livewire.dispatch('desafiar', { tipo: 'intercambio', personajeId: {{ (int) $objetivoId }} })"
        title="Pasarse hasta 3 objetos, oro y esmeraldas"
        class="metal-boton py-2 rounded-lg text-sm font-bold text-white bg-gradient-to-b from-sky-500 to-sky-800">
        🔁 Intercambiar
    </button>
</div>
