<div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
    @forelse ($ciudades as $ciudad)
        <div wire:key="ciudad-{{ $ciudad->id }}" class="metal-caja rounded-lg p-2">
            <img src="{{ asset('storage/posts/' . $ciudad->gif) }}" alt="" loading="lazy" class="h-32 w-full rounded border border-black bg-black/60 object-cover">
            <div class="mt-2 flex items-center gap-2">
                <div class="min-w-0 flex-1">
                    <p class="truncate font-bold" title="{{ $ciudad->nombre }}">{{ $ciudad->nombre }}</p>
                    <p class="text-xs font-bold text-sky-300">Nivel {{ $ciudad->nivel }}</p>
                </div>
                <a href="{{ route('news.edit', $ciudad->id) }}" class="boton-metal boton-azul !px-2 !text-xs">Editar</a>
                <x-confirmar titulo="¿Eliminar la ciudad?" :texto="'<b>' . e($ciudad->nombre) . '</b> no se puede recuperar.'" accion="eliminarCiudad" :parametros="[$ciudad->id]" boton="Eliminar">
                    <button type="button" class="boton-metal boton-rojo !px-2 !text-xs">Eliminar</button>
                </x-confirmar>
            </div>
        </div>
    @empty
        <p class="col-span-full p-6 text-center text-sm text-gray-400">No hay ciudades creadas.</p>
    @endforelse
</div>
