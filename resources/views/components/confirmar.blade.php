{{-- Confirmación con el estilo del juego (en vez del confirm() del navegador).
     El contenido (un botón) abre el cartel; "Confirmar" llama al método de Livewire $accion del componente.
     Uso: <x-confirmar titulo="¿Abandonar?" texto="..." accion="abandonar"><button type="button">Abandonar</button></x-confirmar>
     <x-slot:arriba> (opcional) va entre el título y el texto, ej. la imagen de la parte que se forja.
     Con :parametros="[...]" se le pasan datos al método (ej. accion="borrarEvento" :parametros="[$id]") --}}
@props(['titulo', 'texto' => null, 'accion', 'parametros' => [], 'boton' => 'Confirmar', 'color' => 'from-red-500 to-red-800'])
<span class="contents" x-data="{ abierto: false, confirmar() { this.abierto = false; this.$wire.call(@js($accion), ...@js(array_values($parametros))) } }">
    <span class="contents" x-on:click="abierto = true">{{ $slot }}</span>

    <template x-teleport="body">
        <div x-show="abierto" x-cloak x-transition.opacity x-on:click.self="abierto = false" x-on:keydown.escape.window="abierto = false"
             class="fixed inset-0 z-[60] flex items-center justify-center bg-black/80 px-3">
            <div class="panel-metal w-full max-w-xs p-4 text-center text-white">
                <h3 class="text-lg font-extrabold text-yellow-300 [text-shadow:0_2px_0_#000]">{{ $titulo }}</h3>
                {{ $arriba ?? '' }}
                @if ($texto)
                    <p class="mt-1 text-sm text-gray-300">{!! $texto !!}</p>
                @endif
                <div class="mt-4 grid grid-cols-2 gap-2">
                    <button type="button" x-on:click="confirmar()"
                            class="metal-boton py-2 rounded-lg font-bold text-white bg-gradient-to-b {{ $color }}">{{ $boton }}</button>
                    <button type="button" x-on:click="abierto = false"
                            class="metal-boton py-2 rounded-lg font-bold text-white bg-gradient-to-b from-gray-600 to-gray-800">Cancelar</button>
                </div>
            </div>
        </div>
    </template>
</span>
