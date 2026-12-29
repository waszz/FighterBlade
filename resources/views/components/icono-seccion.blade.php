{{-- Ícono pintado de una sección del juego: expedicion, caza, misiones, torre, mazmorra, jefe, guerra, entrenar (public/images/iconos, 128 px; se arman con resources/iconos/instalar.py).
     El ?v= es para que el navegador no muestre los viejos que tenía guardados: subirlo si se cambian los dibujos --}}
@props(['nombre'])
<img src="{{ asset("images/iconos/{$nombre}.png?v=3") }}" alt="" {{ $attributes->merge(['class' => 'icono-pixel inline-block w-8 h-8']) }}>
