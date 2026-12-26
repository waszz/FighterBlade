<div class="space-y-4">
    <div class="metal-panel flex flex-wrap items-center gap-2 rounded-xl p-3">
        <input type="search" wire:model.live.debounce.300ms="search" placeholder="Buscar por nombre" aria-label="Buscar por nombre" class="admin-campo sm:!w-72">
        <select wire:model.live="nivelSeleccionado" aria-label="Nivel" class="admin-campo sm:!w-48">
            <option value="">Todos los niveles</option>
            @for ($i = 5; $i <= 100; $i += 5)
                <option value="{{ $i }}">Nivel {{ $i }}</option>
            @endfor
        </select>
        <span class="ml-auto text-sm font-bold text-gray-300">{{ $posts->total() }} personajes</span>
    </div>

    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
        @forelse ($posts as $post)
            <div wire:key="post-{{ $post->id }}" class="metal-caja flex flex-col rounded-lg p-2">
                <a href="{{ route('posts.show', $post->id) }}" class="group block">
                    <span class="flex h-32 items-end justify-center overflow-hidden rounded border border-black bg-black/60">
                        <img src="{{ asset('storage/' . ($post->gif ?: $post->imagen)) }}" alt="" loading="lazy" class="max-h-full max-w-full object-contain">
                    </span>
                    <span class="mt-2 block truncate font-bold group-hover:underline" title="{{ $post->titulo }}">{{ $post->titulo }}</span>
                </a>
                <p class="mb-2 flex items-center gap-2 text-xs text-gray-300"><b class="text-sky-300">Nv {{ $post->nivel }}</b> <x-icono-tipo :tipo="$post->tipo" tam="w-4 h-4" :con-nombre="true" /></p>
                <div class="mt-auto flex gap-2">
                    <a href="{{ route('posts.edit', $post->id) }}" class="boton-metal boton-azul flex-1 !px-2 !text-xs">Editar</a>
                    <x-confirmar titulo="¿Eliminar el personaje?" :texto="'<b>' . e($post->titulo) . '</b> no se puede recuperar.'" accion="eliminarPost" :parametros="[$post->id]" boton="Eliminar">
                        <button type="button" class="boton-metal boton-rojo !px-2 !text-xs">Eliminar</button>
                    </x-confirmar>
                </div>
            </div>
        @empty
            <p class="col-span-full p-6 text-center text-sm text-gray-400">No hay personajes con esa búsqueda.</p>
        @endforelse
    </div>

    {{ $posts->links('livewire.partials.admin-paginas') }}
</div>
