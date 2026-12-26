{{-- Ícono de pixel de una sección del juego: expedicion, caza, misiones, torre, mazmorra, jefe, guerra, entrenar (public/images/iconos, pack Raven Fantasy Icons).
     Usar tamaños pares (w-8 = 32 px, el doble del dibujo): así los píxeles quedan nítidos --}}
@props(['nombre'])
<img src="{{ asset("images/iconos/{$nombre}.png") }}" alt="" {{ $attributes->merge(['class' => 'icono-pixel inline-block w-8 h-8']) }}>
