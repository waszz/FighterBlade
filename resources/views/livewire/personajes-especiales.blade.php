<x-admin titulo="Personajes especiales" icono="jefe" descripcion="No aparecen en Personajes ni en el juego como sets: el enemigo de bienvenida, el comerciante y los rivales de Misiones.">
    {{-- Búsqueda y filtro --}}
    <div class="metal-panel flex flex-wrap items-center gap-2 rounded-xl p-3">
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Buscar por nombre"
               class="admin-campo sm:!w-72">
        <select wire:model.live="filtro" class="admin-campo sm:!w-56">
            <option value="todos">Todos</option>
            <option value="sin_gifs">Les faltan gifs</option>
            <option value="completos">Con todos los gifs</option>
        </select>
        <p class="ml-auto text-sm font-bold text-gray-300">{{ $especiales->count() }} personajes</p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        @forelse ($especiales as $post)
            @php
                $completo = $post->gifs_cargados === $totalGifs;
                $esBienvenida = $post->es_enemigo == \App\Models\Post::ENEMIGO_ESPECIAL;
                $esComerciante = $post->es_enemigo == \App\Models\Post::COMERCIANTE;
            @endphp
            <div wire:key="especial-{{ $post->id }}" class="metal-caja flex gap-3 rounded-lg p-2">
                <div class="w-24 h-24 shrink-0 rounded-md bg-black/60 flex items-end justify-center overflow-hidden">
                    <img src="{{ asset('storage/' . ($post->gif ?: $post->imagen)) }}" alt="{{ $post->titulo }}"
                         class="max-h-full max-w-full object-contain" loading="lazy">
                </div>
                <div class="flex-1 min-w-0 flex flex-col">
                    <p class="text-xs font-semibold {{ $esBienvenida ? 'text-emerald-300' : ($esComerciante ? 'text-amber-300' : 'text-indigo-300') }}">
                        {{ $esBienvenida ? '⭐ Enemigo de bienvenida' : ($esComerciante ? 'Comerciante · aparece al salir de expedición: ' . ($post->chance_aparicion ?? \App\Support\Comerciante::CHANCE) . '%' : '📜 Misión ' . $post->orden_mision) }}
                    </p>
                    <a href="{{ route('posts.show', $post->id) }}" class="text-lg font-bold text-white hover:underline truncate">{{ $post->titulo }}</a>
                    <p class="text-xs text-gray-300 flex items-center gap-2">
                        Nv {{ $post->nivel }} · <x-icono-tipo :tipo="$post->tipo" tam="w-4 h-4" :con-nombre="true" />
                    </p>
                    <p class="mt-1 text-xs font-semibold {{ $completo ? 'text-green-400' : 'text-amber-300' }}">
                        {{ $completo ? '✔' : '⚠' }} Gifs: {{ $post->gifs_cargados }} / {{ $totalGifs }}
                    </p>
                    <div class="mt-auto pt-2 flex gap-2">
                        <a href="{{ route('posts.show', $post->id) }}" class="boton-metal flex-1 !px-2 !text-xs">Ver</a>
                        <a href="{{ route('personajes.especiales.editar', $post->id) }}" class="boton-metal boton-azul flex-1 !px-2 !text-xs">Editar / Gifs</a>
                    </div>
                </div>
            </div>
        @empty
            <p class="col-span-full p-3 text-center text-sm text-gray-300">No hay personajes especiales con ese filtro.</p>
        @endforelse
    </div>
</x-admin>
