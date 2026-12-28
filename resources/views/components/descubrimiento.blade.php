{{-- Un descubrimiento de la colección (App\Support\Exploracion::dato). Los que todavía no encontró, en sombra y sin nombre. Al tocarlo se abre en grande --}}
@props(['dato', 'veces' => 0])
<button type="button" wire:click="ver('{{ $dato['clave'] }}')" title="{{ $veces ? $dato['nombre'] : 'Sin descubrir' }}" class="casilla w-full !justify-start !gap-2">
    <x-marco-parte marco tipo="recurso" :rareza="$dato['rareza']" class="h-[4.25rem] w-[4.25rem]">
        <img src="{{ asset($dato['imagen']) }}" alt="" loading="lazy" @class(['sin-descubrir' => ! $veces])>
    </x-marco-parte>
    <span class="text-[11px] font-semibold leading-tight {{ $veces ? '' : 'text-gray-400' }}">{{ $veces ? $dato['nombre'] : '???' }}</span>
</button>
