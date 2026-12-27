{{-- Una mascota (el objeto; ver App\Support\Mascota), animada y con su sombra en el piso. Va sola en un recuadro que tiene que ser relative --}}
@props(['objeto'])
@php
    $mascota = \App\Support\Mascota::de($objeto);
    // ?v: el dibujo cambia de versión y el navegador no se queda con el viejo
    $url = fn ($final) => asset("images/mascotas/{$mascota}{$final}.webp") . '?v=' . @filemtime(public_path("images/mascotas/{$mascota}{$final}.webp"));
@endphp
@if ($mascota)
<span {{ $attributes->merge(['class' => 'mascota ' . \App\Support\Mascota::TODAS[$mascota]['clase'], 'style' => '--talla: ' . (\App\Support\Mascota::TODAS[$mascota]['talla'] ?? 1)]) }}>
    <picture>
        <source media="(prefers-reduced-motion: reduce)" srcset="{{ $url('-quieta') }}">
        <img src="{{ $url('') }}" alt="{{ $objeto->nombre }}" loading="lazy" decoding="async">
    </picture>
</span>
@endif
