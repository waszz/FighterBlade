{{-- Puesto en un ranking: los 3 primeros en un escudo de oro, plata y bronce; del 4 en adelante solo el número (ver .puesto en app.css) --}}
@props(['numero'])
<span {{ $attributes->class(['puesto', "puesto-{$numero}" => $numero <= 3]) }}>{{ $numero }}</span>
