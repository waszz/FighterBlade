@php use App\Support\Equipamiento; @endphp
<div class="mx-auto max-w-6xl p-2 text-white">
    <div class="metal-panel mx-auto mb-4 max-w-2xl rounded-xl p-3 text-center">
        <h2 class="text-lg font-bold text-yellow-300 [text-shadow:0_2px_0_#000]">Equipos</h2>
        <p class="mt-1 text-sm text-gray-300">Hay {{ count($equipos) }}, de 6 piezas cada uno. Caen todos en cualquier zona desde la de nivel {{ \App\Support\Botin::NIVEL_MINIMO_ZONA }}, con el nivel de la zona y en cualquier rareza.</p>
        <div class="mt-2 flex flex-wrap justify-center gap-1.5">
            @foreach (array_reverse(Equipamiento::BONUS, true) as $piezas => $porcentaje)
                <span class="metal-etiqueta rounded bg-gradient-to-b from-green-600 to-green-900 px-2 py-0.5 text-xs font-bold">{{ $piezas }} puestas: +{{ $porcentaje }}%</span>
            @endforeach
        </div>
        <p class="mt-1.5 text-xs text-gray-400">El % es sobre el poder que dan esas piezas.</p>
        <p class="mt-3 border-t border-white/10 pt-3 text-sm font-bold">Mirá cómo quedan forjados</p>
        @include('livewire.partials.equipos-forja')
        <p class="mt-2 text-xs text-gray-400">Tocá una pieza para verla en grande.</p>
    </div>

    <div class="grid gap-3 [grid-template-columns:repeat(auto-fill,minmax(min(100%,270px),1fr))]">
        @foreach ($equipos as $clave => $equipo)
            @php $mias = $tiene[$clave] ?? []; @endphp
            {{-- content-visibility: los reflejos de los que no están en pantalla no se dibujan --}}
            <section wire:key="equipo-{{ $clave }}" class="metal-panel rounded-xl p-3 [content-visibility:auto] [contain-intrinsic-size:auto_300px]">
                <div class="mb-3 flex items-center justify-between gap-2">
                    <h3 class="min-w-0 truncate text-base font-bold {{ $equipo['texto'] }} [text-shadow:0_2px_0_#000]">{{ $equipo['nombre'] }}</h3>
                    <span class="shrink-0 text-xs font-bold {{ count($mias) === 6 ? 'text-green-400' : 'text-gray-400' }}">Tenés {{ count($mias) }} de 6</span>
                </div>
                <div class="grid grid-cols-3 gap-x-1.5 gap-y-3">
                    @foreach ($equipo['objetos'] as $tipo => $nombre)
                        <button type="button" wire:click="ver('{{ $clave }}', '{{ $tipo }}')" title="Ver {{ $nombre }}" class="casilla !justify-start !gap-2">
                            <x-marco-parte marco :tipo="$tipo" :forja="$forja" rareza="comun" class="h-[4.5rem] w-[4.5rem]">
                                <img src="{{ asset('storage/posts/' . Equipamiento::imagen($clave, $tipo)) }}" alt="" loading="lazy">
                            </x-marco-parte>
                            <span class="text-[11px] font-semibold leading-tight">@if (in_array($tipo, $mias, true))<span title="Ya la tenés" class="text-green-400">✓<span class="sr-only"> Ya la tenés:</span></span> @endif{{ $nombre }}</span>
                        </button>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>

    {{-- La pieza tocada, en grande, y abajo las 6 de su equipo para pasar de una a otra --}}
    @if ($viendo)
        @php
            [$clave, $tipo] = $viendo;
            $equipo = Equipamiento::buscar($clave);
        @endphp
        <div class="fixed inset-0 z-50 flex justify-center overflow-y-auto bg-black/70 p-3" wire:click.self="cerrar" wire:keydown.escape.window="cerrar">
            <div class="tarjeta-objeto panel-metal marco-{{ $tipo }} rareza-comun {{ \App\Support\Herreria::brillo($forja) }} text-center" role="dialog" aria-label="{{ $equipo['objetos'][$tipo] }}">
                <button type="button" wire:click="cerrar" aria-label="Cerrar"
                    class="metal-boton absolute right-2 top-2 z-10 flex h-7 w-7 items-center justify-center rounded-md bg-gradient-to-b from-red-500 to-red-800 font-bold text-white">&times;</button>
                <p class="px-8 text-lg font-extrabold leading-tight [text-shadow:0_1px_0_#000]">{{ $equipo['objetos'][$tipo] }}</p>
                <p class="mt-1 text-xs font-bold {{ $equipo['texto'] }}">{{ $equipo['nombre'] }} · {{ \App\Support\Botin::LUGARES[$tipo]['nombre'] }}</p>
                <div class="flex justify-center py-8">
                    <x-marco-parte marco vitrina :tipo="$tipo" :forja="$forja" rareza="comun" class="h-44 w-44" wire:key="grande-{{ $clave }}-{{ $tipo }}">
                        <img src="{{ asset('storage/posts/' . Equipamiento::imagen($clave, $tipo)) }}" alt="">
                    </x-marco-parte>
                </div>
                @include('livewire.partials.equipos-forja')
                <div class="mt-4 grid grid-cols-6 gap-2 border-t border-white/10 pt-4">
                    @foreach ($equipo['objetos'] as $otra => $nombre)
                        <button type="button" wire:key="chica-{{ $clave }}-{{ $otra }}" wire:click="ver('{{ $clave }}', '{{ $otra }}')" title="{{ $nombre }}" aria-label="{{ $nombre }}"
                            class="casilla rounded-md {{ $otra === $tipo ? 'outline outline-2 outline-offset-4 outline-yellow-400' : '' }}">
                            <x-marco-parte marco :tipo="$otra" :forja="$forja" rareza="comun" class="aspect-square w-full">
                                <img src="{{ asset('storage/posts/' . Equipamiento::imagen($clave, $otra)) }}" alt="">
                            </x-marco-parte>
                        </button>
                    @endforeach
                </div>
            </div>
        </div>
    @endif
</div>
