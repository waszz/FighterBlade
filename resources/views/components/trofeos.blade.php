{{-- Trofeos de la cacería, con su dibujo y cuántos. de: [clave de Caza::TROFEOS => cantidad]. tengo: el personaje, para pintar de rojo lo que no le alcanza --}}
@props(['de' => [], 'tengo' => null])
@if ($de)
<span {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-x-3 gap-y-1 font-bold']) }}>
    @foreach ($de as $clave => $cantidad)
        @php $trofeo = \App\Models\Caza::TROFEOS[$clave]; @endphp
        <span title="{{ $trofeo['plural'] }}: {{ $trofeo['de'] }}" class="inline-flex items-center gap-1 {{ $tengo && $tengo->{$trofeo['columna']} < $cantidad ? 'text-red-400' : $trofeo['texto'] }}">
            <img src="{{ \App\Models\Caza::icono($clave) }}" alt="{{ $trofeo['plural'] }}" class="h-7 w-7 [filter:drop-shadow(0_2px_0_#000)]">{{ $cantidad }}
        </span>
    @endforeach
</span>
@endif
