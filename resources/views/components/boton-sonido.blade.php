{{-- Parlante: prende y apaga los sonidos del juego (resources/js/sonido.js). Se guarda en el navegador --}}
<button type="button" wire:ignore x-data="{ activo: localStorage.getItem('sonido') !== '0' }"
        x-on:click="sonidoJuego.alternar()" x-on:sonido-cambio.window="activo = sonidoJuego.activo()"
        x-bind:title="activo ? 'Apagar el sonido' : 'Prender el sonido'" aria-label="Sonido" x-bind:aria-pressed="activo"
        {{ $attributes->merge(['class' => 'metal-boton shrink-0 flex items-center justify-center rounded-full text-white bg-gradient-to-b from-emerald-500 to-emerald-800']) }}
        x-bind:style="activo ? '' : 'filter: grayscale(1) brightness(.75)'">
    <i class="fa-solid fa-volume-high" x-show="activo"></i>
    <i class="fa-solid fa-volume-xmark" x-show="! activo" x-cloak></i>
</button>
