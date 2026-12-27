{{-- El gif de un personaje con el equipamiento que lleva puesto (App\Support\Equipamiento), si ese personaje tiene los dibujos;
     si no, su gif de siempre. Ocupa lo mismo en los dos casos. Las piezas en +25 o más llevan su reflejo (.puesto-brillo en app.css).
     gif: el del set con el que se muestra. $factor: el de Post::estiloGif --}}
@props(['jugador' => null, 'gif', 'factor' => 1])
@php
    $estiloGif = \App\Models\Post::estiloGif($gif, $factor);
    $puesto = \App\Support\Equipamiento::visual($jugador, $gif);
@endphp
@if (isset($puesto['zonas']))
{{-- wire:key: si cambia lo que lleva se dibuja todo de nuevo, así las animaciones de todas las partes arrancan juntas --}}
@php
    $version = @filemtime(public_path($puesto['carpeta'] . '/pose.css'));
    $url = fn ($archivo) => asset($archivo) . '?v=' . $version;
@endphp
<div {{ $attributes->except('alt')->merge(['class' => 'gif-puesto gif-partes pj-' . basename($puesto['carpeta'])]) }} wire:key="puesto-{{ $jugador->id }}-{{ md5(json_encode($puesto)) }}"
     style="{{ $estiloGif }};width:{{ $puesto['ancho'] }}px;height:{{ $puesto['alto'] }}px" role="img" aria-label="{{ $attributes->get('alt') }}">
    <link rel="stylesheet" href="{{ $url($puesto['carpeta'] . '/pose.css') }}">
    @foreach ($puesto['zonas'] as $capa)
    @continue(! $capa['brillo'])
    @if (isset($capa['dibujo']))
    <span class="parte-aura {{ $capa['brillo'] }}"><span class="dibujo" style="--img:url('{{ $url($capa['dibujo']) }}')"></span></span>
    @elseif ($capa['zona'])
    <span class="ropa parte-aura {{ $capa['brillo'] }}" style="background-image:url('{{ $url($capa['zona']) }}')"></span>
    @else
    @foreach ($capa['partes'] as $parte => $archivo)
    <span class="parte parte-aura p-{{ $parte }} {{ $capa['brillo'] }}" style="--img:url('{{ $url($archivo) }}')"></span>
    @endforeach
    @endif
    @endforeach
    @if ($puesto['cuerpo'] === null)
    <span class="tira" style="background-image:url('{{ $url($puesto['carpeta'] . '/cuerpo.webp') }}')"></span>
    @else
    @foreach ($puesto['cuerpo'] as $archivo)
    <span class="color" style="background-image:url('{{ $url($archivo) }}')"></span>
    @endforeach
    @endif
    @if ($puesto['pelo'])<span class="tira" style="background-image:url('{{ $url($puesto['carpeta'] . '/pelo.webp') }}')"></span>@endif
    @foreach ($puesto['zonas'] as $capa)
    {{-- Con zona: las piezas recortadas con la forma de esa parte del cuerpo, y encima sus sombras --}}
    @if (isset($capa['dibujo']))
    <span class="dibujo {{ $capa['brillo'] }}" style="--img:url('{{ $url($capa['dibujo']) }}')"></span>
    @continue
    @endif
    @if ($capa['zona'])<span class="ropa zona" style="--zona:url('{{ $url($capa['zona']) }}');background-color:{{ $capa['tela'] }}">@endif
    @foreach ($capa['partes'] as $parte => $archivo)
    <span class="parte p-{{ $parte }} {{ $capa['brillo'] }}" style="--img:url('{{ $url($archivo) }}')"></span>
    @endforeach
    @if ($capa['zona'])<span class="ropa sombra"></span></span>@endif
    @endforeach
    @if ($puesto['chispas'])<span class="puesto-chispas {{ $puesto['chispas'] }}"></span>@endif
</div>
@elseif ($puesto)
@php [$x, $y, $ancho, $alto] = $puesto['dibujo']; @endphp
<div {{ $attributes->except('alt')->merge(['class' => 'gif-puesto']) }} style="{{ $estiloGif }};width:{{ $puesto['ancho'] }}px;height:{{ $puesto['alto'] }}px;--x:{{ $x }}px;--y:{{ $y }}px;--ancho:{{ $ancho }}px;--alto:{{ $alto }}px">
    @foreach ($puesto['reflejos'] as $silueta => $brillo)
    <span class="puesto-aura {{ $brillo }}" style="--silueta:url('{{ asset($silueta) }}')" aria-hidden="true"></span>
    @endforeach
    <span class="puesto-cuerpo" role="img" aria-label="{{ $attributes->get('alt') }}" style="background-image:{{ collect($puesto['capas'])->map(fn ($capa) => "url('" . asset($capa) . "')")->join(',') }}"></span>
    @foreach ($puesto['reflejos'] as $silueta => $brillo)
    <span class="puesto-brillo {{ $brillo }}" style="--silueta:url('{{ asset($silueta) }}')" aria-hidden="true"></span>
    @endforeach
    @if ($puesto['chispas'])<span class="puesto-chispas {{ $puesto['chispas'] }}" aria-hidden="true"></span>@endif
</div>
@else
<img src="{{ asset('storage/' . $gif) }}" style="{{ $estiloGif }}" {{ $attributes }}>
@endif
