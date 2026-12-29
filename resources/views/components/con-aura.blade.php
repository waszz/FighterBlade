@props(['aura' => null, 'gif' => null, 'factor' => 1, 'mini' => false])
{{-- Envuelve el gif de un personaje con su aura: una capa animada detrás y otra delante (dibujos de public/images/auras,
     se generan con resources/auras/auras.py). Sin aura muestra solo el gif. $factor: el mismo que se le pasa a estiloGif --}}
@if ($aura)
@php $medida = \App\Models\Post::medidaAura($gif, $factor); @endphp
<div class="con-aura" style="--aura-alto:calc({{ $medida['alto'] }}px * var(--escala-gif, 1));--aura-x:{{ $medida['costado'] }}px">
    @foreach (['atras', 'adelante'] as $capa)
        @if ($capa === 'adelante')
        <x-aura-silueta :aura="$aura" :mini="$mini">{{ $slot }}</x-aura-silueta>
        {{ $slot }}
        @endif
        @php $ruta = "images/auras/{$aura}-{$capa}"; @endphp
        <picture class="contents">
            <source media="(prefers-reduced-motion: reduce)" srcset="{{ asset($ruta . '-quieta.webp') }}">
            <img src="{{ asset($ruta . ($mini ? '-mini' : '') . '.webp') }}" alt="" aria-hidden="true" @if ($mini) loading="lazy" @endif class="aura-capa aura-{{ $capa }}">
        </picture>
    @endforeach
</div>
@else
{{ $slot }}
@endif
