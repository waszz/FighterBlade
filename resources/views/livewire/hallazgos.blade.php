<div class="contents">
    @if ($enCurso)
    {{-- Solo llega lo que ya pasó. La expedición sigue igual aunque se cierre el juego --}}
    <section wire:poll.15s.visible class="metal-panel mx-auto mt-3 w-full max-w-md rounded-xl p-3 text-left text-white">
        <h3 class="text-center font-bold text-yellow-300 [text-shadow:0_2px_0_#000]">En el camino</h3>
        @if ($relato)
        <ol class="mt-2 space-y-1.5">
            @foreach (array_reverse($relato) as $paso)
            <li class="flex items-center gap-2 text-sm">
                @if ($paso['algo'])
                <img src="{{ asset($paso['imagen']) }}" alt="" class="h-8 w-8 shrink-0 object-contain">
                @else
                <span class="flex h-8 w-8 shrink-0 items-center justify-center text-gray-400"><i class="fa-solid fa-shoe-prints text-sm"></i></span>
                @endif
                <span class="min-w-0 flex-1 {{ $paso['algo'] ? 'font-bold' : 'text-gray-300' }}">{{ $paso['texto'] }}</span>
                <span class="shrink-0 text-xs text-gray-400">{{ $paso['minuto'] ? "min {$paso['minuto']}" : 'recién' }}</span>
            </li>
            @endforeach
        </ol>
        @else
        <p class="mt-1 text-center text-sm text-gray-300">Todavía no pasó nada.</p>
        @endif
        <p class="mt-2 text-center text-xs text-gray-400">Lo que encuentres es tuyo al terminar, ganes o pierdas la pelea.</p>
    </section>
    @elseif ($hallazgos)
    <section class="metal-panel relative mx-auto mt-3 w-full max-w-md rounded-xl border-yellow-500 p-3 text-left text-white">
        <button type="button" wire:click="cerrar" aria-label="Cerrar" class="metal-boton absolute right-2 top-2 flex h-7 w-7 items-center justify-center rounded-md bg-gradient-to-b from-red-500 to-red-800 font-bold">&times;</button>
        <h3 class="px-8 text-center font-bold text-yellow-300 [text-shadow:0_2px_0_#000]">Lo que encontraste en el camino</h3>
        <ul class="mt-3 space-y-3">
            @foreach ($hallazgos as $hallazgo)
            <li class="flex items-center gap-3">
                <x-marco-parte marco tipo="recurso" :rareza="$hallazgo['rareza']" class="h-14 w-14 shrink-0" :style="str_contains($hallazgo['imagen'], '/gema-') ? '--sale: .88' : null">
                    <img src="{{ asset($hallazgo['imagen']) }}" alt="">
                </x-marco-parte>
                <div class="min-w-0 flex-1 leading-tight">
                    <p class="font-bold">{{ $hallazgo['nombre'] }}
                        @if ($hallazgo['nuevo'])<span class="metal-etiqueta ml-1 inline-block rounded bg-gradient-to-b from-green-600 to-green-900 px-1.5 text-[11px]">¡Nuevo!</span>@endif
                    </p>
                    @if ($hallazgo['tipo'])<p class="text-xs font-bold {{ \App\Support\Botin::RAREZAS[$hallazgo['rareza']]['texto'] }}">{{ $hallazgo['tipo'] }}</p>@endif
                    <p class="text-sm text-yellow-300">@if (preg_match('/piedras? protectora/', $hallazgo['da']))<img src="{{ asset('images/hallazgos/piedra.webp?v=2') }}" alt="" class="mr-0.5 inline-block h-6 w-6 align-middle"> @endif{{ $hallazgo['da'] }}</p>
                </div>
            </li>
            @endforeach
        </ul>
        <button type="button" x-on:click="Livewire.dispatch('cambiarSeccion', { nuevaSeccion: 'descubrimientos' })" class="boton-metal mt-3 w-full">Ver todos mis hallazgos</button>
    </section>
    @endif
</div>
