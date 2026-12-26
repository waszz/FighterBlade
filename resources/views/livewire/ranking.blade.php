<div class="w-full max-w-xl mx-auto max-sm:px-10 text-white">
  <div class="metal-panel rounded-xl p-2 sm:p-5">
    <h2 class="mb-3 flex items-center justify-center gap-2 text-2xl font-bold text-yellow-300 [text-shadow:0_2px_0_#000]"><x-icono-seccion nombre="ranking" /> Ranking</h2>

    {{-- Pestañas: se ve una sola tabla a la vez --}}
    <div class="mb-4 flex flex-wrap justify-center gap-1.5">
      @foreach ($pestanas as $clave => [$titulo, , $icono])
        <button type="button" wire:click="setPestana('{{ $clave }}')" @if ($pestana === $clave) aria-current="true" @endif
          class="metal-boton boton-nav {{ $pestana === $clave ? 'border-yellow-400 text-yellow-200' : 'text-gray-100' }}">
          <x-icono-seccion :nombre="$icono" />
          {{ $titulo }}
        </button>
      @endforeach
    </div>

    <p class="mb-3 text-center text-sm text-gray-300">{{ $pestanas[$pestana][3] }}</p>
    @if ($tipo === 'Clanes')
      <livewire:ranking-list :ranking="$ranking" :tipo="$tipo" :key="'ranking-' . $pestana" />
    @else
      <livewire:ranking-list :ranking="$ranking" :tipo="$tipo" :personaje="auth()->user()->personaje" :key="'ranking-' . $pestana" />
    @endif
  </div>
</div>
