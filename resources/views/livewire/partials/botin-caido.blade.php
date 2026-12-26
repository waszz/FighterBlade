{{-- Objeto del botín que cayó en la pelea (App\Support\Botin), en el resultado de la pelea y en Mis Peleas --}}
@php $rarezaBotin = \App\Support\Botin::RAREZAS[$botin['rareza']]; @endphp
<div class="metal-caja mx-auto mt-2 flex w-fit max-w-full items-center gap-3 rounded-lg p-2 pr-4 text-left">
    <x-marco-parte :tipo="$botin['tipo']" :rareza="$botin['rareza']" :nivel="$botin['nivel']" vitrina class="mb-1 h-16 w-16 shrink-0">
        <img src="{{ asset('storage/posts/' . $botin['imagen']) }}" alt="{{ $botin['nombre'] }}">
    </x-marco-parte>
    <div class="min-w-0 leading-tight">
        <p class="text-[11px] font-bold uppercase {{ $rarezaBotin['texto'] }}">{{ \App\Support\Botin::LUGARES[$botin['tipo']]['nombre'] }} · {{ $rarezaBotin['nombre'] }}</p>
        <p class="font-bold text-white">{{ $botin['nombre'] }}</p>
        <p class="text-sm font-bold text-yellow-300">Poder +{{ $botin['stats']['poder'] }}</p>
    </div>
</div>
