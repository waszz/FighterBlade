{{-- El gif de un personaje con el equipamiento que lleva puesto (App\Support\Equipamiento), si ese personaje tiene los dibujos;
     si no, su gif de siempre. Ocupa lo mismo en los dos casos. Las piezas en +25 o más llevan su reflejo (.puesto-brillo en app.css).
     gif: el del set con el que se muestra. $factor: el de Post::estiloGif --}}
@props(['jugador' => null, 'gif', 'factor' => 1])
@php
    $estiloGif = \App\Models\Post::estiloGif($gif, $factor);
    $puesto = \App\Support\Equipamiento::visual($jugador, $gif);
@endphp
@if ($puesto)
@php [$x, $y, $ancho, $alto] = $puesto['dibujo']; @endphp
<div {{ $attributes->except('alt')->merge(['class' => 'gif-puesto']) }} style="{{ $estiloGif }};width:{{ $puesto['ancho'] }}px;height:{{ $puesto['alto'] }}px;--x:{{ $x }}px;--y:{{ $y }}px;--ancho:{{ $ancho }}px;--alto:{{ $alto }}px">
    @foreach ($puesto['reflejos'] as $silueta => $brillo)
    <span class="puesto-aura {{ $brillo }}" style="--silueta:url('{{ asset($silueta) }}')" aria-hidden="true"></span>
    @endforeach
    <img src="{{ asset($puesto['gif']) }}" alt="{{ $attributes->get('alt') }}">
    @foreach ($puesto['reflejos'] as $silueta => $brillo)
    <span class="puesto-brillo {{ $brillo }}" style="--silueta:url('{{ asset($silueta) }}')" aria-hidden="true"></span>
    @endforeach
    @if ($puesto['chispas'])<span class="puesto-chispas {{ $puesto['chispas'] }}" aria-hidden="true"></span>@endif
</div>
@else
<img src="{{ asset('storage/' . $gif) }}" style="{{ $estiloGif }}" {{ $attributes }}>
@endif
