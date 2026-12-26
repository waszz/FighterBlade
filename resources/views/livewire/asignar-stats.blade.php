<div class="p-2 rounded-md w-full max-w-sm sm:max-w-[320px] mx-auto text-white text-xs ">
@if($estadosTemporalesActivos->contains('estado', 'Congelado'))
      <div class="text-center text-blue-300 text-xs font-semibold bg-blue-900 bg-opacity-30 p-1.5 rounded mb-2 border border-blue-400">
        <div class="text-blue-200 font-bold text-sm mb-1">❄️ Congelado</div>
        <div class="text-[11px] text-blue-100 mb-0.5">No podés viajar. Sí podés salir de expedición y pelear.</div>
        
        <div class="text-[11px] text-blue-300">
            Tiempo restante: <span id="contador-congelado">--:--</span>
        </div>

        <button wire:click="quitarEstado('Congelado')" class="mt-1 text-yellow-400 underline hover:text-yellow-300 text-[11px]">
            Quitar por 25 esmeraldas
        </button>
    </div>
    @endif

    @if($estadosTemporalesActivos->contains('estado', 'Aturdido'))
    <div class="text-center text-red-200 text-xs font-semibold bg-red-900 bg-opacity-30 p-1.5 rounded mb-2 border border-red-400">
        <div class="text-red-100 font-bold text-sm mb-1">💫 Aturdido</div>
        <div class="text-[11px] text-red-100 mb-0.5">No podés salir de expedición ni pelear. Sí podés viajar.</div>

        <div class="text-[11px] text-red-200">
            Tiempo restante: <span id="contador-aturdido">--:--</span>
        </div>

        <button wire:click="quitarEstado('Aturdido')" class="mt-1 text-yellow-300 underline hover:text-yellow-200 text-[11px]">
            Quitar por 25 esmeraldas
        </button>
    </div>
@endif

@if($estadosTemporalesActivos->contains('estado', 'Envenenado'))
    <div class="text-center text-green-300 text-xs font-semibold bg-green-900 bg-opacity-30 p-1.5 rounded mb-2 border border-green-400">
        <div class="text-green-200 font-bold text-sm mb-1">☠️ Envenenado</div>
        <div class="text-[11px] text-green-100 mb-0.5">Podés hacer todo normalmente.</div>
        
        <div class="text-[11px] text-green-300">
            Tiempo restante: <span id="contador-envenenado">--:--</span>
        </div>

        <button wire:click="quitarEstado('Envenenado')" class="mt-1 text-yellow-400 underline hover:text-yellow-300 text-[11px]">
            Quitar por 25 esmeraldas
        </button>
    </div>
@endif

@if($estadosTemporalesActivos->contains('estado', 'Desangrado'))
    <div class="text-center text-purple-300 text-xs font-semibold bg-purple-900 bg-opacity-30 p-1.5 rounded mb-2 border border-purple-400">
        <div class="text-purple-200 font-bold text-sm mb-1">🩸 Desangrado</div>
        <div class="text-[11px] text-purple-100 mb-0.5">Podés hacer todo normalmente.</div>
        
        <div class="text-[11px] text-purple-300">
            Tiempo restante: <span id="contador-desangrado">--:--</span>
        </div>

        <button wire:click="quitarEstado('Desangrado')" class="mt-1 text-yellow-400 underline hover:text-yellow-300 text-[11px]">
            Quitar por 25 esmeraldas
        </button>
    </div>
@endif

@if($estadosTemporalesActivos->contains('estado', 'Paralizado'))
    <div class="text-center text-yellow-300 text-xs font-semibold bg-yellow-900 bg-opacity-30 p-1.5 rounded mb-2 border border-yellow-400">
        <div class="text-yellow-200 font-bold text-sm mb-1">⚡ Paralizado</div>
        <div class="text-[11px] text-yellow-100 mb-0.5">No podés salir de expedición, pelear ni viajar.</div>
        
        <div class="text-[11px] text-yellow-300">
            Tiempo restante: <span id="contador-paralizado">--:--</span>
        </div>

        <button wire:click="quitarEstado('Paralizado')" class="mt-1 text-yellow-400 underline hover:text-yellow-300 text-[11px]">
            Quitar por 25 esmeraldas
        </button>
    </div>
@endif

@if($estadosTemporalesActivos->contains('estado', 'Quemado'))
    <div class="text-center text-red-400 text-xs font-semibold bg-red-900 bg-opacity-30 p-1.5 rounded mb-2 border border-red-500">
        <div class="text-red-300 font-bold text-sm mb-1">🔥 Quemado</div>
        
        <div class="text-[11px] text-red-400">
            Tiempo restante: <span id="contador-quemado">--:--</span>
        </div>

        <button wire:click="quitarEstado('Quemado')" class="mt-1 text-yellow-400 underline hover:text-yellow-300 text-[11px]">
            Quitar por 25 esmeraldas
        </button>
    </div>
@endif

  @push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    console.log('DOMContentLoaded ejecutado');

    function iniciarContador(id, timestamp) {
        let elem = document.getElementById(id);
        if (!elem || !timestamp) return;

        if (window[`intervalo_${id}`]) clearInterval(window[`intervalo_${id}`]);

        function actualizar() {
            let ahora = Math.floor(Date.now() / 1000);
            let diff = timestamp - ahora;

            if (diff <= 0) {
                elem.textContent = '00:00';
                clearInterval(window[`intervalo_${id}`]);
                return;
            }

            let minutos = Math.floor(diff / 60);
            let segundos = diff % 60;
            elem.textContent = `${minutos.toString().padStart(2,'0')}:${segundos.toString().padStart(2,'0')}`;
        }

        actualizar();
        window[`intervalo_${id}`] = setInterval(actualizar, 1000);
    }

    iniciarContador('contador-congelado', @json($tiempoRestanteCongelado));
    iniciarContador('contador-aturdido', @json($tiempoRestanteAturdido));
    iniciarContador('contador-envenenado', @json($tiempoRestanteEnvenenado));
    iniciarContador('contador-desangrado', @json($tiempoRestanteDesangrado));
    iniciarContador('contador-paralizado', @json($tiempoRestanteParalizado));
    iniciarContador('contador-quemado', @json($tiempoRestanteQuemado));




    Livewire.hook('message.processed', () => {
        iniciarContador('contador-congelado', @json($tiempoRestanteCongelado));
        iniciarContador('contador-aturdido', @json($tiempoRestanteAturdido));
        iniciarContador('contador-envenenado', @json($tiempoRestanteEnvenenado));
        iniciarContador('contador-desangrado', @json($tiempoRestanteDesangrado));
        iniciarContador('contador-paralizado', @json($tiempoRestanteParalizado));
        iniciarContador('contador-quemado', @json($tiempoRestanteQuemado));



    });
});
</script>
@endpush

    {{-- Poder de Batalla: el total con el que pelea, de dónde sale y el entrenamiento con oro --}}
    <div class="font-mono text-center">
        <h3 class="text-sm font-bold uppercase tracking-wide text-yellow-300">⚔️ Poder de Batalla</h3>
        <p class="text-3xl font-bold text-white [text-shadow:0_2px_0_#000]">{{ number_format($poder, 0, ',', '.') }}</p>
    </div>

    <div class="mt-2 pt-1.5 border-t border-white/10 space-y-1 font-mono text-xs">
        @foreach ($desglose as $concepto => $puntos)
            @if ($puntos != 0)
                <div class="flex items-center justify-between">
                    <span class="text-gray-300">{{ $concepto }}</span>
                    <span class="font-bold {{ $puntos < 0 ? 'text-red-500' : ($loop->first ? 'text-white' : 'text-yellow-400') }}">{{ $puntos > 0 ? '+' : '' }}{{ number_format($puntos, 0, ',', '.') }}</span>
                </div>
            @endif
        @endforeach
    </div>

    @if ($entrenado < $tope)
        <button wire:click="entrenarPoder" wire:loading.attr="disabled" @disabled($personaje->oro < $costo)
                class="metal-boton mt-2 w-full flex items-center justify-center gap-1 py-1 rounded text-xs font-bold text-black bg-gradient-to-b from-yellow-300 to-yellow-600 disabled:opacity-50">
            Entrenar +1 ·
            <img src="{{ asset('images/oro.png?v=3') }}" alt="oro" class="h-3.5 w-3.5">
            {{ number_format($costo, 0, ',', '.') }}
        </button>
    @endif
    <p class="mt-1 text-center text-[11px] text-gray-400">Entrenado: {{ $entrenado }}/{{ max($tope, $entrenado) }}{{ $entrenado >= $tope ? ' · subí de nivel para seguir' : '' }}</p>

    @push('scripts')
        <script>
            Livewire.on('recargarPagina', () => {
                location.reload();
            });
        </script>
    @endpush
</div>
