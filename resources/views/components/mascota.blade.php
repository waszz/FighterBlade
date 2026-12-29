{{-- Una mascota (el objeto; ver App\Support\Mascota), animada y con su sombra en el piso. Va sola en un recuadro que tiene que ser relative --}}
@props(['objeto'])
@php
    $mascota = \App\Support\Mascota::de($objeto);
    $url = fn ($final) => \App\Support\Mascota::dibujo($mascota, $final);
@endphp
@if ($mascota)
<span {{ $attributes->merge(['class' => 'mascota ' . \App\Support\Mascota::TODAS[$mascota]['clase'], 'style' => '--talla: ' . (\App\Support\Mascota::TODAS[$mascota]['talla'] ?? 1)]) }}>
    <picture>
        <source media="(prefers-reduced-motion: reduce)" srcset="{{ $url('-quieta') }}">
        <img src="{{ $url('') }}" alt="{{ $objeto->nombre }}" loading="lazy" decoding="async">
    </picture>
</span>
@endif
