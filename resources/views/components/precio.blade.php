{{-- Un precio con el ícono de su moneda: oro o diamante (esmeraldas) --}}
@props(['cantidad', 'moneda' => 'oro'])
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 whitespace-nowrap font-bold']) }}><img src="{{ asset($moneda === 'diamante' ? 'images/diamante.png?v=3' : 'images/oro.png?v=3') }}" alt="{{ $moneda === 'diamante' ? 'Esmeraldas' : 'Oro' }}" class="h-4 w-4"><span class="{{ $moneda === 'diamante' ? 'num-esmeralda' : 'text-yellow-300' }}">{{ number_format((int) $cantidad, 0, ',', '.') }}</span></span>
