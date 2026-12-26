{{-- Las gemas de la Herrería que tiene el personaje (panel lateral e inventario) --}}
@props(['personaje'])
<div {{ $attributes->merge(['class' => 'grid grid-cols-3 gap-1 font-mono text-sm select-none']) }}>
    @foreach (\App\Support\Gemas::TIPOS as $tipo => $datos)
        <div title="{{ $datos['nombre'] }}" class="metal-etiqueta flex items-center justify-center gap-1 px-1 py-1 rounded-md bg-[#07090d]">
            <x-gema :tipo="$tipo" />
            <span class="font-semibold truncate {{ $datos['texto'] }}">{{ number_format(\App\Support\Gemas::tiene($personaje, $tipo), 0, ',', '.') }}</span>
        </div>
    @endforeach
</div>
