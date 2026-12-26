{{-- Crear y editar ciudad. guardar: el método. boton: su texto. actual: el gif que ya tiene (al editar) --}}
<form wire:submit="{{ $guardar }}" class="metal-panel mx-auto max-w-xl space-y-4 rounded-xl p-4">
    <label class="block">
        <span class="admin-etiqueta">Nombre</span>
        <input type="text" wire:model="titulo" class="admin-campo">
        @error('titulo') <span class="text-xs text-red-400">{{ $message }}</span> @enderror
    </label>
    <label class="block">
        <span class="admin-etiqueta">Nivel para entrar</span>
        <select wire:model="nivel" class="admin-campo">
            <option value="">Elegí un nivel</option>
            @for ($i = 0; $i <= 100; $i += 5)
                <option value="{{ $i }}">Nivel {{ $i }}</option>
            @endfor
        </select>
        @error('nivel') <span class="text-xs text-red-400">{{ $message }}</span> @enderror
    </label>
    <x-admin-archivo campo="gif" etiqueta="Gif de la zona" :nuevo="$gif" :actual="$actual ?? null" accept="image/gif" />
    <div class="text-center"><button type="submit" wire:loading.attr="disabled" class="boton-metal boton-verde !px-8">{{ $boton }}</button></div>
</form>
