{{-- Ranura de lo equipado en el inventario, alrededor del personaje (.casilla en app.css): solo el ícono y qué es. Se toca para ver su
     descripción (x-tarjeta-objeto); con click derecho o arrastrándola a la bolsa se desequipa (app.js): abrir es el lugar a mostrar; sin abrir (las pociones), la variable detalle del panel.
     Con ver, solo se mira (la ficha de un jugador): sin arrastrar ni desequipar. Sin objeto, la ranura vacía, con $vacio como ayuda al pasar el mouse --}}
@props(['titulo', 'tipo', 'objeto' => null, 'carpeta' => 'storage/posts/', 'abrir' => null, 'vacio' => null, 'ver' => false])
@php
    $marco = $tipo === 'joya2' ? 'joya' : $tipo;
    $forja = (int) ($objeto?->forja ?? 0);
    $texto = $objeto ? "{$titulo}: {$objeto->nombre}" : "{$titulo}: vacío" . ($vacio ? " ({$vacio})" : '');
@endphp
<button type="button" @unless ($ver) data-ranura="{{ $tipo }}" @endunless @if ($objeto && ! $ver) draggable="true" @endif @disabled(! $objeto)
        @if ($objeto && $abrir) wire:click="abrirModalDesequipar('{{ $abrir }}')" @elseif ($objeto) x-on:click="detalle = '{{ $tipo }}'" @endif
        title="{{ $texto }}{{ $objeto && ! $ver ? "\nClick derecho: desequipar" : '' }}" aria-label="{{ $texto }}" {{ $attributes->merge(['class' => 'casilla']) }}>
    @if ($objeto)
        <x-marco-parte marco :tipo="$marco" :forja="$forja" :rareza="$objeto->rareza" :nivel="in_array($tipo, ['pocion', 'recurso'], true) ? null : $objeto->nivel" class="casilla-foto">
            <img src="{{ asset($carpeta . $objeto->imagen) }}" alt="">
        </x-marco-parte>
    @else
        <x-marco-parte marco vacio :tipo="$marco" class="casilla-foto">@if (\App\Support\Botin::es($tipo))<img src="{{ asset("images/botin/ranura-{$tipo}.webp") }}" alt="">@else+@endif</x-marco-parte>
    @endif
    <span class="casilla-nombre">{{ $titulo }}</span>
</button>
