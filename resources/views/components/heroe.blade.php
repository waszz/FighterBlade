{{-- Quien representa al jugador: la skin que lleva o, si no, su muñeco con lo que tiene puesto. Si no hay dibujo no muestra nada.
     sinSkin: su muñeco aunque lleve una skin. Con su aura puesta (los dibujos de x-con-aura), una capa detrás y otra delante.
     Con sus alas puestas, detrás. alas: probarle otras (la vista previa de Extras), y va sin aura.
     clave: para mostrar una skin de App\Support\Cosmeticos sin jugador. suelto: sin la tarjeta. El tamaño va en la clase --}}
@props(['jugador' => null, 'clave' => null, 'suelto' => false, 'sinSkin' => false, 'alas' => null])
@php
    $skin = \App\Support\Cosmeticos::heroes()[$sinSkin ? '' : ($clave ?? $jugador?->skin() ?? '')] ?? null;
    $fondo = fn ($rutas) => 'background-image:' . collect(array_reverse($rutas))->map(fn ($ruta) => "url('" . asset("storage/{$ruta}") . "')")->join(',');
    $aura = $alas ? null : $jugador?->dibujoAura();
    $alas ??= $jugador?->dibujoAlas();
    $tramos = ! $skin && $jugador && \App\Support\Muneco::hay() ? \App\Support\Muneco::tramos($jugador, $alas) : null;
    $nombre = $skin['nombre'] ?? $jugador?->nombre;
@endphp
@if ($skin || $tramos)
<span {{ $attributes->merge(['class' => ($suelto ? 'heroe-suelto' : 'heroe-tarjeta') . ($aura ? ' con-su-aura' : ''), 'title' => $nombre, 'style' => '--heroe: ' . ($skin['color'] ?? \App\Support\Muneco::ROPA[\App\Support\Muneco::colores($jugador)[2]])]) }}>
    @foreach ($aura ? ['atras', 'adelante'] : ['adelante'] as $capa)
    @if ($capa === 'adelante')
    {{-- Lo mismo sin alas ni reflejos, para la silueta del aura --}}
    <x-aura-silueta :aura="$aura" :mini="! $suelto" :clase="($suelto ? 'heroe-suelto' : 'heroe-tarjeta') . ' con-su-aura'">
        @if ($skin)<img src="{{ asset("storage/heroes/{$skin['dibujo']}.webp") }}" alt="" loading="lazy">
        @else<span class="muneco"><span class="muneco-capas"><span class="muneco-tramo" style="{{ $fondo(collect($tramos)->pluck('capas')->flatten()->all()) }}"></span></span></span>
        @endif
    </x-aura-silueta>
    @if ($skin)
    {{-- Dos skins ya traen sus alas --}}
    @if ($alas && empty($skin['alada']))<span class="muneco"><x-alas :dibujo="$alas" :mini="! $suelto" /></span>@endif
    <img src="{{ asset("storage/heroes/{$skin['dibujo']}.webp") }}" alt="{{ $nombre }}" loading="lazy">
    @else
    <span class="muneco" role="img" aria-label="{{ $nombre }}">@if ($alas)<x-alas :dibujo="$alas" :mini="! $suelto" />@endif<span class="muneco-capas">
        @foreach ($tramos as $tramo)
        <span class="muneco-tramo" style="{{ $fondo($tramo['capas']) }}"></span>
        @if ($tramo['brillo'])<span class="muneco-reflejo {{ $tramo['brillo'] }}" style="--silueta:url('{{ asset('storage/' . end($tramo['capas'])) }}')"></span>@endif
        @endforeach
    </span>
    @if ($flota = \App\Support\Muneco::flota($jugador))
    <span class="muneco-flota"><span class="muneco-tramo" style="{{ $fondo([$flota['ruta']]) }}"></span>@if ($flota['brillo'])<span class="muneco-reflejo {{ $flota['brillo'] }}" style="--silueta:url('{{ asset('storage/' . $flota['ruta']) }}')"></span>@endif</span>
    @endif
    </span>
    @endif
    @endif
    @if ($aura)
    <picture class="contents">
        <source media="(prefers-reduced-motion: reduce)" srcset="{{ asset("images/auras/{$aura}-{$capa}-quieta.webp") }}">
        <img src="{{ asset("images/auras/{$aura}-{$capa}" . ($suelto ? '' : '-mini') . '.webp') }}" alt="" aria-hidden="true" loading="lazy" class="heroe-aura">
    </picture>
    @endif
    @endforeach
</span>
@endif
