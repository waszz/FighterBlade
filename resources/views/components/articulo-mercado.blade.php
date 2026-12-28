{{-- Algo en venta en el Mercado: tocándolo se ve su descripción. ver y comprar: acciones de Livewire (comprar con :parametros).
     vendedor: el nombre, si lo vende un jugador. propio: es del que mira --}}
@props(['objeto', 'precio', 'moneda', 'personaje', 'ver', 'comprar', 'parametros' => [], 'vendedor' => null, 'propio' => false])
@php
    $esPocion = $objeto->pocion || $objeto->tipo === 'pocion';
    $rareza = \App\Support\Botin::RAREZAS[$objeto->rareza ?? ''] ?? null;
    $texto = $rareza['texto'] ?? ['equipo' => 'text-indigo-300', 'entrenamiento' => 'text-yellow-300', 'accesorio' => 'text-pink-300'][$objeto->tipo] ?? 'text-gray-300';
    $poder = $esPocion ? 0 : \App\Support\PoderBatalla::total(\App\Models\Personaje::decodificarStats($objeto->stats));
    $alcanza = $personaje->{$moneda} >= $precio;
    $nombrePrecio = number_format($precio, 0, ',', '.') . ' ' . \App\Models\Objeto::MONEDAS[$moneda]['nombre'];
@endphp
<div {{ $attributes->merge(['class' => 'metal-caja flex min-w-0 flex-col items-center rounded-lg p-2.5 text-center']) }}>
    <button type="button" wire:click="{{ $ver }}" title="Ver {{ $objeto->nombre }}" class="pase-ver flex w-full min-w-0 flex-col items-center">
        <x-marco-parte marco :tipo="$esPocion ? 'pocion' : $objeto->tipo" :forja="$objeto->forja" :rareza="$objeto->rareza" :nivel="$esPocion ? null : $objeto->nivel" class="mb-2 mt-1 h-16 w-16">
            <img src="{{ asset(($esPocion ? 'images/' : 'storage/posts/') . $objeto->imagen) }}" alt="" loading="lazy">
        </x-marco-parte>
        <span class="w-full truncate text-sm font-bold text-white">{{ $objeto->nombre }}</span>
        <span class="text-[11px] font-bold {{ $texto }}">{{ $esPocion ? 'Poción' : $objeto->etiqueta() }}</span>
        @if ($poder)<span class="text-xs text-gray-300">Poder <b class="text-yellow-300">+{{ number_format($poder, 0, ',', '.') }}</b></span>@endif
    </button>
    @if ($vendedor)<p class="w-full truncate text-[11px] text-gray-400">Vende {{ $vendedor }}</p>@endif
    <div class="mt-auto w-full pt-2">
        <x-precio :cantidad="$precio" :moneda="$moneda" class="mb-1.5 text-sm" />
        @if ($propio)
            <p class="py-1 text-xs font-bold text-gray-400">Es tuyo</p>
        @elseif (! $alcanza)
            <button type="button" disabled class="boton-metal w-full !py-1 !text-xs">{{ $moneda === 'diamante' ? 'Te faltan esmeraldas' : 'Te falta oro' }}</button>
        @else
            <x-confirmar :titulo="'¿Comprar ' . $objeto->nombre . '?'" :texto="'Cuesta ' . $nombrePrecio . '.'" :accion="$comprar" :parametros="$parametros" boton="Comprar" color="from-green-500 to-green-800">
                <button type="button" class="boton-metal boton-verde w-full !py-1 !text-xs">Comprar</button>
            </x-confirmar>
        @endif
    </div>
</div>
