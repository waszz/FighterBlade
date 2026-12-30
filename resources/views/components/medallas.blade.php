{{-- Una cantidad de medallas de la Arena. tengo: si se pasa y no alcanza, va en rojo --}}
@props(['cuantas', 'tengo' => null])
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 font-bold']) }} title="Medallas de la Arena"><img src="{{ asset('images/iconos/medalla-arena.webp') }}" alt="Medallas" class="h-5 w-5 shrink-0"><span class="{{ $tengo !== null && $tengo < $cuantas ? 'text-red-300' : 'text-amber-200' }}">{{ number_format($cuantas, 0, ',', '.') }}</span></span>
