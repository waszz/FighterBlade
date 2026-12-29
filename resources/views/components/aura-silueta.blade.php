@props(['aura' => null, 'mini' => false, 'clase' => ''])
{{-- Lo que sigue la silueta del personaje en las auras de Cosmeticos::SILUETAS: copias suyas detrás, pintadas por los filtros de
     x-aura-filtros. Una es el resplandor con su contorno; las otras, las llamas, que suben con una máscara. Con las demás auras no muestra nada.
     mini: más liviana (la tienda y las tarjetas). clase: para la copia, si su lugar depende de quien la envuelve (x-heroe) --}}
@if (isset(\App\Support\Cosmeticos::SILUETAS[$aura ?? '']))
@php $copia = preg_replace('/\s(wire:key|role|aria-label|alt|title)="[^"]*"/', '', $slot->toHtml()); $talla = $mini ? '-mini' : ($clase ? '-grande' : ''); @endphp
@foreach ($mini ? ['luz', 'llama'] : ['luz', 'fuera', 'llama'] as $parte)
<span class="aura-silueta aura-s-{{ $parte }} {{ $mini ? 'aura-s-mini' : '' }} {{ $clase ? '' : 'aura-s-gif' }} {{ $aura === 'prisma' ? 'aura-s-prisma' : '' }}" style="--lenguas:url('{{ asset('images/auras/lenguas.webp') }}')" aria-hidden="true"><span class="aura-copia {{ $clase }}" style="--pinta:url(#aura-{{ $aura }}-{{ $parte }}{{ $talla }})">{!! $copia !!}</span></span>
@endforeach
@endif
