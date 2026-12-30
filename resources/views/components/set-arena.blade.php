{{-- Un set de la Arena en su marco, con el nivel del set, el + y la rareza de su parte más floja, y su poder abajo. set: Arena::resumen --}}
@props(['set', 'tam' => 'w-16 h-16'])
<div {{ $attributes->merge(['class' => 'flex min-w-0 flex-col items-center']) }} title="{{ $set['nombre'] }} · Nivel {{ $set['nivel'] }}{{ $set['prestado'] ? ' · Prestado' : '' }}">
    <x-marco-parte tipo="equipo" :nivel="$set['nivel']" :forja="$set['forja']" :rareza="$set['rareza']" class="{{ $tam }} {{ $set['prestado'] ? 'opacity-60 grayscale' : '' }}">
        <img src="{{ asset('storage/' . $set['imagen']) }}" alt="{{ $set['nombre'] }}" loading="lazy">
    </x-marco-parte>
    <span class="mt-2 text-xs font-bold text-yellow-300">{{ number_format($set['poder'], 0, ',', '.') }}</span>
</div>
