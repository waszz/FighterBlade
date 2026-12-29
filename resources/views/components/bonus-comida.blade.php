{{-- Los bonus de una comida (App\Support\Cocina::BONUS) --}}
@props(['bonus'])
<ul {{ $attributes->merge(['class' => 'flex flex-wrap gap-1.5 text-xs font-semibold']) }}>
    @foreach ($bonus as $que => $porcentaje)
    @php $datos = \App\Support\Cocina::BONUS[$que]; @endphp
    <li class="metal-etiqueta flex items-center gap-1.5 rounded-lg bg-[#07090d] px-2 py-1"><img src="{{ asset($datos['imagen']) }}" alt="" class="h-5 w-5 object-contain"><span><b class="text-green-400">{{ $que === 'recuperacion' ? '' : '+' }}{{ $porcentaje }}%</b> {{ $datos['nombre'] }}</span></li>
    @endforeach
</ul>
