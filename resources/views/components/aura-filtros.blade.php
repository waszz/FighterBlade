{{-- Los filtros de x-aura-silueta, una sola vez por página (en el layout: dentro de algo escondido el navegador no los aplica) --}}
<svg width="0" height="0" class="absolute" aria-hidden="true" focusable="false">
@foreach (\App\Support\Cosmeticos::SILUETAS as $aura => [$afuera, $adentro, $retuerce, $sube])
{{-- Cada talla con su fuerza y con lo que el dibujo sobresale de la caja: cuanto más justo, menos trabaja el celular --}}
@foreach (['' => [1, 'x="-60%" y="-70%" width="220%" height="200%"'], '-mini' => [.6, 'x="-40%" y="-45%" width="180%" height="165%"'], '-grande' => [1, 'x="-16%" y="-26%" width="132%" height="138%"']] as $talla => [$k, $caja])
<filter id="aura-{{ $aura }}-luz{{ $talla }}" {!! $caja !!} color-interpolation-filters="sRGB">
<feMorphology in="SourceAlpha" operator="dilate" radius="{{ 2 * $k }}"/><feGaussianBlur stdDeviation="{{ $k }}" result="a"/><feFlood flood-color="{{ $adentro }}"/><feComposite in2="a" operator="in" result="linea"/>
<feMorphology in="SourceAlpha" operator="dilate" radius="{{ 5 * $k }}"/><feGaussianBlur stdDeviation="{{ 8 * $k }}" result="b"/><feFlood flood-color="{{ $afuera }}"/><feComposite in2="b" operator="in" result="luz"/>
<feMerge><feMergeNode in="luz"/><feMergeNode in="luz"/><feMergeNode in="linea"/></feMerge>
</filter>
@foreach (['fuera' => [9, 16, 15, $retuerce, '.035 .018', 4, $afuera], 'llama' => [5, 9, 8, $retuerce * .7, '.05 .025', 9, $adentro]] as $parte => [$ancho, $alto, $arriba, $fuerza, $trama, $semilla, $color])
@continue($talla === '-mini' && $parte === 'fuera')
<filter id="aura-{{ $aura }}-{{ $parte }}{{ $talla }}" {!! $caja !!} color-interpolation-filters="sRGB">
<feMorphology in="SourceAlpha" operator="dilate" radius="{{ $ancho * $k }} {{ $alto * $k * $sube }}"/><feOffset dy="{{ -$arriba * $k * $sube }}"/><feGaussianBlur stdDeviation="{{ 1.8 * $k }}" result="s"/>
<feTurbulence type="fractalNoise" baseFrequency="{{ $trama }}" numOctaves="2" seed="{{ $semilla }}" result="t"/><feDisplacementMap in="s" in2="t" scale="{{ $fuerza * $k }}" xChannelSelector="R" yChannelSelector="G" result="d"/>
<feFlood flood-color="{{ $color }}"/><feComposite in2="d" operator="in"/>
</filter>
@endforeach
@endforeach
@endforeach
</svg>
