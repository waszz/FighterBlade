<x-admin :titulo="'Editar ' . $post->titulo" icono="jefe" :volver="['Personajes especiales', route('personajes.especiales')]">
    <p>
        <span class="text-sm font-semibold text-indigo-300">
            @if ($post->es_enemigo == \App\Models\Post::COMERCIANTE)
                Comerciante: no pelea, aparece a veces al terminar una expedición y vende partes
            @elseif ($post->es_enemigo == \App\Models\Post::ENEMIGO_ESPECIAL)
                ⭐ Enemigo de bienvenida
            @elseif ($mision)
                📜 Misión {{ $mision->orden }} · premio {{ number_format($mision->recompensa_oro, 0, ',', '.') }} oro + exp
            @endif
        </span>
    </p>

    <form wire:submit="guardar" class="space-y-4">
        {{-- Datos --}}
        @if ($post->es_enemigo == \App\Models\Post::COMERCIANTE)
        {{-- Comerciante: cada cuánto aparece --}}
        <section class="metal-panel rounded-xl border-amber-500 p-4">
            <h2 class="text-lg font-bold text-yellow-300 mb-1">Probabilidad de aparecer</h2>
            <p class="text-sm text-gray-300 mb-3">Chance de que aparezca en vez del enemigo al terminar una expedición. 0 = no aparece nunca.</p>
            <label class="flex items-center gap-2 text-sm font-medium text-gray-200">
                <input type="number" min="0" max="100" wire:model="chance" class="admin-campo !w-24">
                %
            </label>
            @error('chance') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
        </section>
        @endif

        <section class="p-4 metal-panel rounded-xl">
            <h2 class="text-lg font-bold text-yellow-300 mb-3">Datos</h2>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <label class="block text-sm">
                    <span class="font-semibold text-gray-200">Nombre</span>
                    <input type="text" wire:model="titulo" class="admin-campo">
                    @error('titulo') <span class="text-xs text-red-400">{{ $message }}</span> @enderror
                </label>
                <label class="block text-sm">
                    <span class="font-semibold text-gray-200">Nivel (1 a 100, libre)</span>
                    <input type="number" min="1" max="100" wire:model="nivel" class="admin-campo">
                    @error('nivel') <span class="text-xs text-red-400">{{ $message }}</span> @enderror
                </label>
                <label class="block text-sm">
                    <span class="font-semibold text-gray-200">Tipo de daño</span>
                    <select wire:model.live="tipo" class="admin-campo">
                        <option value="fisico">Físico</option>
                        <option value="elemental">Elemental</option>
                        <option value="hibrido">Híbrido</option>
                    </select>
                    <x-icono-tipo :tipo="$tipo" tam="w-6 h-6" class="mt-1" />
                </label>
            </div>
        </section>

        {{-- Stats: se cargan directo, sin reparto de puntos --}}
        <section class="p-4 metal-panel rounded-xl">
            <h2 class="text-lg font-bold text-yellow-300 mb-1">Stats</h2>
            <p class="text-xs text-gray-400 mb-3">Valores finales del rival. No hace falta repartir puntos.</p>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                @foreach (\App\Livewire\EditarEspecial::STATS as $stat)
                    <label class="block text-sm">
                        <span class="font-semibold text-gray-200 capitalize">{{ $stat }}</span>
                        <input type="number" min="0" wire:model="stats.{{ $stat }}" class="admin-campo">
                        @error("stats.$stat") <span class="text-xs text-red-400">{{ $message }}</span> @enderror
                    </label>
                @endforeach
            </div>
        </section>

        {{-- Gifs --}}
        <section class="p-4 metal-panel rounded-xl">
            <h2 class="text-lg font-bold text-yellow-300 mb-1">Foto y gifs</h2>
            <p class="text-xs text-gray-400 mb-3">Elegí solo los que quieras cambiar; el resto queda como está. El tamaño en pantalla se ajusta solo al guardar.</p>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                @foreach (\App\Livewire\EditarEspecial::ARCHIVOS as $campo => [$columna, $etiqueta])
                    @php
                        $actual = $post->$columna;
                        $esGif = str_ends_with(strtolower((string) $actual), '.gif');
                        $nuevo = $archivos[$campo] ?? null;
                    @endphp
                    <div wire:key="archivo-{{ $campo }}" class="metal-caja {{ $nuevo ? 'border-green-500' : '' }} rounded-lg p-2 flex flex-col">
                        <p class="text-sm font-semibold text-gray-200 flex justify-between">
                            {{ $etiqueta }}
                            @if ($campo !== 'imagen')
                                <span class="text-xs {{ $esGif ? 'text-green-400' : 'text-amber-300' }}">{{ $esGif ? '✔ gif' : '⚠ sin gif' }}</span>
                            @endif
                        </p>
                        <div class="my-2 h-32 rounded bg-black/60 flex items-end justify-center overflow-hidden">
                            @if ($nuevo)
                                <img src="{{ $nuevo->vistaPrevia() }}" alt="" class="max-h-full max-w-full object-contain">
                            @elseif ($actual)
                                <img src="{{ asset('storage/' . $actual) }}" alt="" class="max-h-full max-w-full object-contain" loading="lazy">
                            @endif
                        </div>
                        @if ($nuevo)
                            <p class="text-xs text-sky-300 font-semibold truncate">Nuevo: {{ $nuevo->getClientOriginalName() }}</p>
                            <button type="button" wire:click="quitarArchivo('{{ $campo }}')" class="text-xs text-red-400 hover:underline self-start">Quitar</button>
                        @else
                            <input type="file" wire:model="archivos.{{ $campo }}" accept=".gif,.png,.jpg,.jpeg,.webp" class="admin-archivo">
                        @endif
                        <div wire:loading wire:target="archivos.{{ $campo }}" class="text-xs text-gray-400">Subiendo…</div>
                        @error("archivos.$campo") <span class="text-xs text-red-400">{{ $message }}</span> @enderror
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Poderes --}}
        <section class="p-4 metal-panel rounded-xl">
            <h2 class="text-lg font-bold text-yellow-300 mb-3">Poderes</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
                @foreach ($poderesDisponibles as $poder)
                    <label wire:key="poder-{{ $poder->id }}" class="admin-opcion items-center text-sm">
                        <input type="checkbox" value="{{ $poder->id }}" wire:model="poderesSeleccionados" class="h-4 w-4 shrink-0 accent-yellow-400">
                        <x-icono-poder :poder="$poder" tam="w-8 h-8" />
                        <span class="font-semibold text-white">{{ $poder->nombre }}</span>
                    </label>
                @endforeach
            </div>
        </section>

        <div class="metal-panel sticky bottom-2 z-10 flex flex-wrap items-center justify-center gap-3 rounded-xl p-2">
            <button type="submit" wire:loading.attr="disabled"
                    class="boton-metal boton-verde !px-8">
                Guardar
            </button>
            <span wire:loading wire:target="guardar" class="text-sm text-gray-400">Guardando…</span>
            <a href="{{ route('posts.show', $post->id) }}" class="text-sm text-sky-300 hover:underline">Ver cómo queda (Girar / Tamaño)</a>
        </div>
    </form>
</x-admin>
