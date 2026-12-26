<x-admin titulo="Anuncios" icono="avisos" :descripcion="'Se muestran en el panel Anuncios de la ciudad: los ' . \App\Models\Anuncio::MAXIMO_EN_PANEL . ' activos más nuevos, con la foto del admin que publicó el último.'">
    {{-- Formulario: nuevo o editando --}}
    <form wire:submit="guardar" class="metal-panel rounded-xl p-4 space-y-3">
        <h2 class="font-bold text-yellow-300">{{ $editandoId ? 'Editar anuncio' : 'Nuevo anuncio' }}</h2>
        <div>
            <label class="admin-etiqueta">Título</label>
            <input type="text" wire:model="titulo" maxlength="120" placeholder="Ej: ¡Nuevo evento de fin de semana!"
                   class="admin-campo">
            @error('titulo') <p class="text-sm text-red-400 mt-1">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="admin-etiqueta">Detalle <span class="font-normal normal-case text-gray-400">(opcional, se ve destacado: fecha u hora del evento)</span></label>
            <input type="text" wire:model="detalle" maxlength="120" placeholder="Ej: Martes 29/09 16:00"
                   class="admin-campo">
            @error('detalle') <p class="text-sm text-red-400 mt-1">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="admin-etiqueta">Texto</label>
            <textarea wire:model="texto" rows="3" maxlength="1000" placeholder="Qué querés contarles a los jugadores"
                      class="admin-campo"></textarea>
            @error('texto') <p class="text-sm text-red-400 mt-1">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="admin-etiqueta">Llamado <span class="font-normal normal-case text-gray-400">(opcional, en naranja al final)</span></label>
            <input type="text" wire:model="llamado" maxlength="80" placeholder="Ej: ¡Anotate YA!"
                   class="admin-campo">
            @error('llamado') <p class="text-sm text-red-400 mt-1">{{ $message }}</p> @enderror
        </div>
        <div class="flex gap-2">
            <button type="submit" class="boton-metal boton-verde">
                {{ $editandoId ? 'Guardar cambios' : 'Publicar' }}
            </button>
            @if ($editandoId)
                <button type="button" wire:click="cancelar" class="boton-metal">Cancelar</button>
            @endif
        </div>
    </form>

    {{-- Lista --}}
    <div class="space-y-3">
        @forelse ($anuncios as $anuncio)
            <div wire:key="anuncio-{{ $anuncio->id }}"
                 class="metal-caja rounded-lg p-3 {{ $anuncio->activo ? '' : 'opacity-60' }} {{ $editandoId === $anuncio->id ? 'border-yellow-500' : '' }}">
                <div class="flex items-start gap-3">
                    @if ($foto = $anuncio->fotoAutor())
                        <img src="{{ asset('storage/' . $foto) }}" alt="" class="w-10 h-10 shrink-0 rounded-full object-cover border border-gray-300">
                    @endif
                    <div class="flex-1 min-w-0">
                        <p class="font-semibold text-white">{{ $anuncio->titulo }}
                            @unless ($anuncio->activo)
                                <span class="ml-1 px-1.5 py-0.5 rounded bg-gray-700 text-gray-200 text-xs font-medium">Oculto</span>
                            @endunless
                        </p>
                        @if ($anuncio->detalle)<p class="text-sm font-semibold text-white">{{ $anuncio->detalle }}</p>@endif
                        <p class="text-sm text-gray-200 whitespace-pre-line">{{ $anuncio->texto }}</p>
                        @if ($anuncio->llamado)<p class="text-sm font-semibold text-orange-400">{{ $anuncio->llamado }}</p>@endif
                        <p class="mt-1 text-xs text-gray-400">{{ $anuncio->autor?->name ?? 'Sin autor' }} · {{ $anuncio->created_at->format('d/m/Y H:i') }} · ♥ {{ $anuncio->likes_count }}</p>
                    </div>
                </div>
                <div class="mt-3 flex flex-wrap gap-2 text-sm">
                    <button wire:click="editar({{ $anuncio->id }})" class="boton-metal !text-xs">Editar</button>
                    <button wire:click="alternarActivo({{ $anuncio->id }})" class="boton-metal !text-xs">
                        {{ $anuncio->activo ? 'Ocultar' : 'Mostrar' }}
                    </button>
                    <x-confirmar titulo="¿Borrar el anuncio?" :texto="e($anuncio->titulo)" accion="borrar" :parametros="[$anuncio->id]" boton="Borrar">
                    <button type="button"
                            class="boton-metal boton-rojo !text-xs">Borrar</button>
                    </x-confirmar>
                </div>
            </div>
        @empty
            <p class="text-sm text-gray-400 italic">Todavía no hay anuncios.</p>
        @endforelse
    </div>
</x-admin>
