{{-- Lo que tiene una parte de la Herrería: su + de forja y los poderes de la fusión (cuentan con las 3 partes puestas) --}}
@props(['objeto'])
@php $poderesParte = \App\Support\Herreria::poderesDelSet([$objeto]); @endphp
@if ($objeto->forja > 0 || $poderesParte->isNotEmpty())
    <div {{ $attributes->merge(['class' => 'flex flex-wrap items-center justify-center gap-1.5']) }}>
        @if ($objeto->forja > 0)
            <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded border border-black bg-black/60 text-yellow-300 text-xs font-bold"><x-icono-seccion nombre="forja" class="!w-4 !h-4" />+{{ $objeto->forja }}</span>
        @endif
        @foreach ($poderesParte as $poder)
            <x-icono-poder :poder="$poder" tam="w-7 h-7" class="cursor-pointer" />
        @endforeach
    </div>
@endif
