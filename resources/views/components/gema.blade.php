{{-- Ícono de una gema de la Herrería (App\Support\Gemas). tipo: equipo, entrenamiento o accesorio --}}
@props(['tipo'])
@php $datosGema = \App\Support\Gemas::TIPOS[$tipo]; @endphp
<img src="{{ asset("images/iconos/{$datosGema['imagen']}.png?v=2") }}" alt="{{ $datosGema['nombre'] }}" title="{{ $datosGema['nombre'] }}" {{ $attributes->merge(['class' => 'icono-pixel inline-block w-4 h-4']) }}>
