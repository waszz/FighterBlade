{{-- Con qué + se ven las piezas en Equipos --}}
<div class="mt-2 grid grid-cols-5 gap-1.5 mx-auto max-w-sm">
    @foreach (\App\Livewire\Equipos::FORJAS as $mas)
        <button type="button" wire:click="verForja({{ $mas }})" aria-pressed="{{ $forja === $mas ? 'true' : 'false' }}"
            class="boton-metal !px-1 {{ $forja === $mas ? 'boton-oro' : '' }}">+{{ $mas }}</button>
    @endforeach
</div>
