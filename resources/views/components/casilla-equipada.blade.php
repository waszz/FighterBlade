{{-- Lugar de lo equipado en el inventario, a los costados del personaje (.casilla en app.css): foto, nombre y un dato.
     tipo da el color (equipo, entrenamiento, accesorio, joya, pocion, recurso) y la forja, el metal. Se toca para abrirla:
     abrir es el lugar a desequipar; sin abrir, muestra su detalle (la variable detalle del panel).
     Sin objeto muestra el lugar vacío, con $vacio como ayuda --}}
@props(['titulo', 'tipo', 'objeto' => null, 'carpeta' => 'storage/posts/', 'abrir' => null, 'vacio' => null])
@php
    $forja = (int) ($objeto?->forja ?? 0);
@endphp
<button type="button" @disabled(! $objeto)
        @if ($objeto && $abrir) wire:click="abrirModalDesequipar('{{ $abrir }}')" @elseif ($objeto) x-on:click="detalle = detalle === '{{ $tipo }}' ? null : '{{ $tipo }}'" @endif
        title="{{ $objeto?->nombre ?? $titulo . ': vacío' }}"
        {{ $attributes->merge(['class' => trim("casilla marco-{$tipo} " . ($objeto?->rareza ? "rareza-{$objeto->rareza} " : '') . $objeto?->brillo())]) }}>
    @if ($objeto)
        <x-marco-parte marco :tipo="$tipo" :forja="$forja" :rareza="$objeto->rareza" :nivel="in_array($tipo, ['pocion', 'recurso'], true) ? null : $objeto->nivel" class="casilla-foto">
            <img src="{{ asset($carpeta . $objeto->imagen) }}" alt="">
        </x-marco-parte>
    @else
        <x-marco-parte marco vacio :tipo="$tipo" class="casilla-foto">@if (\App\Support\Botin::es($tipo))<img src="{{ asset("images/botin/ranura-{$tipo}.webp") }}" alt="">@else+@endif</x-marco-parte>
    @endif
    <span class="casilla-datos">
        <span class="casilla-tipo">{{ $titulo }}</span>
        @if ($objeto)
            <span class="casilla-nombre">{{ $objeto->nombre }}</span>
            {{ $slot }}
        @else
            <span class="text-gray-400">Vacío</span>
            @if ($vacio)<span class="casilla-extra text-gray-500">{{ $vacio }}</span>@endif
        @endif
    </span>
</button>
