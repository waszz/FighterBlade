{{-- Marco 3D de una parte o de un anillo (joya): acero con relieve, nivel en un círculo con el color de la
     ranura o la rareza y, si se forja, el +, 4 rombos y una estrella que cambia en +25, +50, +75 y +100. Los dibujos del botín se salen del marco.
     El metal, el aura y los reflejos mejoran con la forja en +25, +50, +75 y +100 (ver App\Support\Herreria::brillo y
     .marco-parte en app.css). Se inclina siguiendo al mouse (resources/js/app.js).
     El tamaño lo da la clase (w-16 h-16...): todo lo de adentro se ajusta solo.
     Lo demás (pociones, cofres) queda sin marco, salvo que se pida con marco: el dibujo de joyas, pociones y cofres
     entra completo sobre un fondo del color de su tipo. vacio: el lugar sin nada, con lo que venga adentro (un +)
     rareza: la del botín (App\Support\Botin), que siempre lleva marco y arranca con el metal de su rareza
     vitrina: además se mueve solo, para la imagen grande --}}
@props(['tipo' => null, 'forja' => 0, 'rareza' => null, 'nivel' => null, 'vitrina' => false, 'marco' => false, 'vacio' => false])
@php
    $forja   = (int) $forja;
    $nivel   = $tipo === 'comida' ? null : $nivel; // las comidas no tienen nivel
    $forjable = in_array($tipo, \App\Support\Herreria::FORJABLES, true);
    $esBotin = \App\Support\Botin::es($tipo);
    $brillo  = trim(($rareza ? "rareza-{$rareza} " : '') . \App\Support\Herreria::brillo($forja, $rareza));
    $entero  = $esBotin || in_array($tipo, ['joya', 'pocion', 'recurso', 'comida', 'cofre'], true);
    $calidad = count(array_filter(\App\Support\Herreria::BRILLOS, fn ($desde) => $forja >= $desde));
@endphp
@if ($forjable || $marco)
<div {{ $attributes->merge(['class' => trim("marco-parte marco-{$tipo} " . $brillo . ($vitrina ? ' marco-vitrina' : '') . ($vacio ? ' marco-vacio' : ($entero ? ' marco-entero' : '')))]) }}>
    <div class="marco-cuerpo">
        <div class="marco-foto">{{ $slot }}</div>
        @if ($nivel)<span class="marco-nivel">{{ $nivel }}</span>@endif
        @if ($forjable && ! $vacio)
        <span class="marco-calidad" aria-hidden="true">@for ($i = 1; $i <= 4; $i++)<i @class(['lleno' => $i <= $calidad])></i>@endfor</span>
        @if ($calidad)<img src="{{ asset('images/forja/estrella-' . $calidad * 25 . '.svg') }}" alt="" class="marco-estrella estrella-{{ $calidad * 25 }}">@endif
        @if ($forja > 0)<span class="marco-mas">+{{ $forja }}</span>@endif
        @endif
    </div>
</div>
@else
<div {{ $attributes }}>{{ $slot }}</div>
@endif
