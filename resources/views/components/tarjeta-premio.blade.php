{{-- Un premio que se tocó (Pase, Mazmorra): si va al inventario, su tarjeta como se vería ahí; si no (oro, gemas...), qué es y para qué
     sirve. premio: nombre, imagen, texto y objeto (sin guardar) o null. cerrar: la acción de Livewire --}}
@props(['premio', 'personaje', 'cerrar', 'detalle' => null])
@if ($premio['objeto'])
<x-tarjeta-objeto :objeto="$premio['objeto']" :personaje="$personaje" :cerrar="$cerrar" :compartir="false" {{ $attributes }} />
@else
<div {{ $attributes->merge(['class' => 'fixed inset-0 z-50 flex justify-center overflow-y-auto bg-black/60 p-3']) }} wire:click.self="{{ $cerrar }}">
    <div class="tarjeta-objeto panel-metal" role="dialog" aria-label="{{ $premio['nombre'] }}">
        <button type="button" wire:click="{{ $cerrar }}" aria-label="Cerrar" class="metal-boton absolute right-2 top-2 z-10 flex h-7 w-7 items-center justify-center rounded-md bg-gradient-to-b from-red-500 to-red-800 font-bold text-white">&times;</button>
        <div class="tarjeta-cabeza">
            <img src="{{ asset($premio['imagen']) }}" alt="" class="icono-pixel h-20 w-20 shrink-0 object-contain">
            <div class="min-w-0 pr-7">
                <p class="text-base font-extrabold leading-tight text-white [text-shadow:0_1px_0_#000]">{{ $premio['nombre'] }}</p>
                @if ($detalle)<p class="mt-1 text-xs font-bold text-gray-300">{{ $detalle }}</p>@endif
            </div>
        </div>
        <p class="tarjeta-texto">{{ $premio['texto'] }}</p>
    </div>
</div>
@endif
