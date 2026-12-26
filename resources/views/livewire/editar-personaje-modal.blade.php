<div>
    {{-- Botón para abrir modal --}}
    <button wire:click="openModal" class="metal-boton bg-gradient-to-b from-blue-500 to-blue-800 text-white font-bold py-1.5 px-4 rounded-lg">
        Editar poder y recursos
    </button>

    {{-- Modal --}}
    @if($modalOpen)
        <div class="fixed inset-0 flex items-center justify-center bg-black/80 px-3 z-50" wire:click.self="closeModal">
            <div class="panel-metal w-full max-w-sm p-5 text-white">
                <h2 class="mb-4 text-center text-xl font-extrabold text-yellow-300 [text-shadow:0_2px_0_#000]">Editar Personaje</h2>

                <form wire:submit.prevent="save" class="space-y-4">

                    <div>
                        <label class="admin-etiqueta" for="poder_entrenado">Poder entrenado (se suma al de su nivel)</label>
                        <input type="number" id="poder_entrenado" min="0" wire:model.defer="poder_entrenado"
                               class="admin-campo" />
                        @error('poder_entrenado') <span class="text-red-400 text-sm">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="admin-etiqueta" for="oro">Oro</label>
                        <input type="number" id="oro" min="0" wire:model.defer="oro"
                               class="admin-campo" />
                        @error('oro') <span class="text-red-400 text-sm">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="admin-etiqueta" for="diamante">Esmeraldas</label>
                        <input type="number" id="diamante" min="0" wire:model.defer="diamante"
                               class="admin-campo" />
                        @error('diamante') <span class="text-red-400 text-sm">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="admin-etiqueta" for="nivel">Nivel</label>
                        <input type="number" id="nivel" min="1" wire:model.defer="nivel"
                               class="admin-campo" />
                        @error('nivel') <span class="text-red-400 text-sm">{{ $message }}</span> @enderror
                    </div>

                    <div class="flex justify-end gap-2 mt-4">
                        <button type="button" wire:click="closeModal" class="boton-metal">Cancelar</button>
                        <button type="submit" class="boton-metal boton-verde">Guardar</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>