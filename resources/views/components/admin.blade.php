{{-- Marco de las pantallas de administración: pestañas de las secciones, título y contenido.
     <x-slot:acciones> (opcional) son los botones a la derecha del título. volver: [texto, dirección] --}}
@props(['titulo', 'icono', 'descripcion' => null, 'volver' => null])
@php
    $secciones = [
        ['Personajes', 'galeria', 'posts.index', ['posts.*']],
        ['Especiales', 'jefe', 'personajes.especiales', ['personajes.especiales*']],
        ['Ciudades', 'ciudad', 'news.index', ['news.*']],
        ['Anuncios', 'avisos', 'admin.anuncios', ['admin.anuncios']],
        ['Reset', 'forja', 'admin.reset', ['admin.reset']],
    ];
@endphp
<div class="admin mx-auto max-w-6xl space-y-4 px-3 py-4 text-white sm:px-6">
    @if (auth()->user()?->isAdmin())
        <nav class="metal-panel flex justify-center gap-1.5 rounded-xl p-2 max-sm:gap-1 max-sm:p-1" aria-label="Administración">
            @foreach ($secciones as [$nombre, $dibujo, $ruta, $activas])
                <a href="{{ route($ruta) }}" class="metal-boton boton-nav max-sm:!min-w-0 max-sm:flex-1 max-sm:!px-0 max-sm:!text-[8px] {{ request()->routeIs($activas) ? 'border-yellow-400 text-yellow-200' : 'text-gray-100' }}">
                    <x-icono-seccion :nombre="$dibujo" /> {{ $nombre }}
                </a>
            @endforeach
        </nav>
    @endif

    <div class="flex flex-wrap items-end justify-between gap-3">
        <div class="min-w-0">
            @if ($volver)
                <a href="{{ $volver[1] }}" class="text-sm font-bold text-sky-300 hover:underline">← {{ $volver[0] }}</a>
            @endif
            <h1 class="flex items-center gap-2 text-2xl font-extrabold text-yellow-300 [text-shadow:0_2px_0_#000]"><x-icono-seccion :nombre="$icono" class="shrink-0" /> <span class="min-w-0 break-words">{{ $titulo }}</span></h1>
            @if ($descripcion)
                <p class="mt-1 max-w-3xl text-sm text-gray-300">{{ $descripcion }}</p>
            @endif
        </div>
        {{ $acciones ?? '' }}
    </div>

    @if (session('mensaje') || session('message'))
        <p class="metal-caja rounded-lg border-green-500 p-3 text-center text-sm font-bold text-green-300" role="status">{{ session('mensaje') ?? session('message') }}</p>
    @endif

    {{ $slot }}
</div>
