{{-- Lugar de lo equipado en el inventario: panel del mismo metal que el marco de las partes (.panel-metal en app.css).
     tipo da el color (equipo, entrenamiento, accesorio, joya, pocion, recurso) y la forja, el metal.
     Sin objeto muestra el lugar vacío, con $vacio como ayuda --}}
@props(['titulo', 'tipo', 'objeto' => null, 'carpeta' => 'storage/posts/', 'abrir' => null, 'vacio' => null])
@php $forja = (int) ($objeto?->forja ?? 0); @endphp
<div {{ $attributes->merge(['class' => trim("panel-metal marco-{$tipo} " . \App\Support\Herreria::brillo($forja)) . ' px-2 pb-3 flex flex-col items-center text-center']) }}>
    <p class="panel-placa">{{ $titulo }}</p>
    @if ($objeto)
        <p class="mt-2 w-full truncate text-sm font-bold text-white [text-shadow:0_1px_0_#000]" title="{{ $objeto->nombre }}">{{ $objeto->nombre }}</p>
        <x-marco-parte marco :tipo="$tipo" :forja="$forja" :nivel="$tipo === 'pocion' || $tipo === 'recurso' ? null : $objeto->nivel" class="w-24 h-24 mt-3 mb-4">
            <img src="{{ asset($carpeta . $objeto->imagen) }}" alt="{{ $objeto->nombre }}"
                 @if ($abrir) wire:click="abrirModalDesequipar('{{ $abrir }}')" class="cursor-pointer" title="Tocá para desequipar" @endif>
        </x-marco-parte>
        {{ $slot }}
    @else
        <x-marco-parte marco vacio :tipo="$tipo" class="w-24 h-24 mt-9 mb-4">+</x-marco-parte>
        <p class="text-xs text-gray-400">Vacío</p>
        @if ($vacio)<p class="text-[10px] text-gray-500">{{ $vacio }}</p>@endif
    @endif
</div>
