{{-- Modal del rival de una Misión o de un piso de la Torre (se abre tocando su card). Recibe $rivalModal (Post),
     $escenarioModal (fondo), $statsRivalModal (los stats con los que pelea) y $forjaRivalModal (el + con el que sale) --}}
@if ($rivalModal)
  <div class="fixed inset-0 bg-black/80 flex items-center justify-center z-50 px-2" wire:click="$set('rivalModalId', null)">
    <div class="metal-panel relative w-full max-w-xs max-h-[85vh] overflow-auto p-4 rounded-xl text-white"
         wire:click.stop>

      <button wire:click="$set('rivalModalId', null)"
              class="metal-boton absolute top-2 right-2 z-20 w-7 h-7 flex items-center justify-center rounded-md text-white font-bold bg-gradient-to-b from-red-500 to-red-800">&times;</button>

      {{-- Gif del rival sobre su escenario --}}
      <div class="relative mx-auto mt-5 mb-3 h-32 w-48 flex items-end justify-center overflow-hidden rounded-lg border-2 border-black bg-black/50
                  shadow-[inset_0_4px_10px_rgba(0,0,0,0.9)]">
        @if ($escenarioModal)
          <img src="{{ asset('storage/posts/' . $escenarioModal) }}" alt="" class="absolute inset-0 w-full h-full object-cover object-bottom">
        @endif
        @if ($rivalModal->gif)
          <img src="{{ asset('storage/' . $rivalModal->gif) }}" alt="{{ $rivalModal->titulo }}"
               style="{{ \App\Models\Post::estiloGif($rivalModal->gif, 0.8) }}" class="relative z-10 block max-w-none scale-x-[-1]">
        @endif
      </div>

      <h2 class="text-xl font-bold text-center mb-1 [text-shadow:0_2px_0_#000]">{{ $rivalModal->titulo }} <x-poder-rival :forja="$forjaRivalModal" class="!text-sm" /></h2>
      <p class="text-center mb-3">
        <span class="metal-etiqueta inline-block px-2 py-0.5 rounded-full text-xs font-bold text-yellow-300 bg-gradient-to-b from-[#2f5470] to-[#0a1a26]">
          Nivel {{ $nivelRivalModal ?? $rivalModal->nivel }}
        </span>
      </p>

      {{-- Poder con el que pelea --}}
      <div class="metal-caja font-mono rounded-lg p-2 space-y-1.5 mb-3">
        <x-poder-batalla :stats="$statsRivalModal" />
        @if ($forjaRivalModal)<p class="text-center text-xs font-bold text-green-400">Premio: {{ \App\Support\PoderRival::textoPremio($forjaRivalModal) }}</p>@endif
      </div>

      {{-- Tipo de daño y poderes: solo iconos (el nombre y la descripción al pasar el mouse o tocar) --}}
      @php $poderesModal = \App\Support\PoderRival::poderes($rivalModal, (int) ($nivelRivalModal ?? $rivalModal->nivel)); @endphp
      @if ($rivalModal->tipo || $poderesModal->isNotEmpty())
        <div class="metal-caja rounded-lg p-2">
          <div class="flex flex-wrap justify-center gap-2">
            @if ($rivalModal->tipo)
              <x-icono-tipo :tipo="$rivalModal->tipo" tam="w-11 h-11" class="cursor-pointer" />
            @endif
            @foreach ($poderesModal as $poder)
              <x-icono-poder :poder="$poder" tam="w-11 h-11" class="cursor-pointer" />
            @endforeach
          </div>
        </div>
      @endif
    </div>
  </div>
@endif
