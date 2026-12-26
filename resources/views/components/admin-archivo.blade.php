{{-- Un archivo de un formulario de administración: la vista previa (el nuevo o el que ya está) y el botón para elegirlo.
     campo: la propiedad de Livewire. nuevo: el archivo recién elegido. actual: la dirección del que ya está guardado --}}
@props(['campo', 'etiqueta', 'nuevo' => null, 'actual' => null, 'accept' => 'image/*'])
<label class="metal-caja {{ $nuevo ? 'border-green-500' : '' }} flex cursor-pointer flex-col gap-1.5 rounded-lg p-2">
    <span class="text-center text-xs font-extrabold uppercase text-gray-200">{{ $etiqueta }}</span>
    <span class="flex h-28 items-end justify-center overflow-hidden rounded border border-black bg-black/60">
        @if ($nuevo)
            <img src="{{ $nuevo->vistaPrevia() }}" alt="" class="max-h-full max-w-full object-contain">
        @elseif ($actual)
            <img src="{{ $actual }}" alt="" loading="lazy" class="max-h-full max-w-full object-contain">
        @else
            <span class="self-center text-xs text-gray-500">Sin archivo</span>
        @endif
    </span>
    <input type="file" wire:model="{{ $campo }}" accept="{{ $accept }}" class="admin-archivo">
    <span wire:loading wire:target="{{ $campo }}" class="text-center text-xs font-bold text-yellow-300">Subiendo…</span>
    @if ($nuevo)<span wire:loading.remove wire:target="{{ $campo }}" class="text-center text-xs font-bold text-green-400">Nuevo, falta guardar</span>@endif
    @error($campo) <span class="text-xs text-red-400">{{ $message }}</span> @enderror
</label>
