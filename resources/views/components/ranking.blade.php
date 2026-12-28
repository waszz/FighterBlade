{{-- Lista de un ranking (Ranking, usuarios de la zona, portada y guerra): los 3 primeros en el podio y los demás en filas.
     filas: Personaje::filaRanking() o Clan::filaRanking(). accion: método de Livewire al tocar una fila (recibe el id).
     Con menos de 3 no hay podio: van todos en filas. Estilos: .podio, .puesto y .fila-ranking en app.css --}}
@props(['filas', 'accion' => null])
@php
    $filas = collect($filas)->values();
    $podio = $filas->count() >= 3 ? 3 : 0;
@endphp
<div {{ $attributes }}>
    @if ($podio)
    <ol class="podio">
        @foreach ($filas->take(3) as $fila)
        <li class="podio-lugar puesto-{{ $loop->iteration }}">
            <{{ $accion ? 'button type=button' : 'div' }} @if ($accion) wire:click="{{ $accion }}({{ $fila['id'] }})" @endif class="podio-luchador">
                <span class="marco-parte {{ $loop->first ? 'brillo-100' : '' }} {{ $fila['marco'] ?? '' }}">
                    <span class="marco-cuerpo"><span class="marco-foto">@if ($fila['foto'])<img src="{{ asset('storage/' . $fila['foto']) }}" alt="" loading="lazy">@else<x-icono-seccion nombre="clan" class="!w-full !h-full p-[18%] bg-slate-800" />@endif</span></span>
                </span>
                <span class="mt-3 block w-full truncate font-bold {{ $loop->first ? 'text-base' : 'text-sm' }} {{ $fila['yo'] ? 'text-yellow-300' : 'text-white' }}" title="{{ $fila['nombre'] }}"><span class="{{ $fila['clase'] }}">{{ $fila['nombre'] }}</span></span>
                <span class="block w-full truncate text-xs font-bold text-sky-300">{{ $fila['tag'] ? "[{$fila['tag']}]" : '' }}&nbsp;</span>
                <span class="block text-xs font-bold leading-tight">{{ $fila['dato'] }}</span>
            </{{ $accion ? 'button' : 'div' }}>
            <div class="podio-base {{ $fila['marca'] }}">{{ $loop->iteration }}</div>
        </li>
        @endforeach
    </ol>
    @endif

    @if ($filas->count() > $podio)
    <ol class="{{ $podio ? 'border-t-4 border-[#575e6a] pt-1.5' : '' }} space-y-1" start="{{ $podio + 1 }}">
        @foreach ($filas->slice($podio) as $fila)
        <li>
            <{{ $accion ? 'button type=button' : 'div' }} @if ($accion) wire:click="{{ $accion }}({{ $fila['id'] }})" @endif
                class="fila-ranking {{ $accion ? 'fila-ranking-boton' : '' }} {{ $fila['yo'] ? 'fila-ranking-yo' : '' }} {{ $fila['marca'] }}">
                <x-puesto :numero="$loop->iteration + $podio" />
                @if ($fila['foto'])<img src="{{ asset('storage/' . $fila['foto']) }}" alt="" loading="lazy" class="fila-ranking-foto {{ $fila['marco'] ?? '' }}">@else<x-icono-seccion nombre="clan" class="fila-ranking-foto p-1 bg-slate-800" />@endif
                <span class="flex-1 min-w-0 sm:flex sm:items-center sm:gap-2">
                    <span class="flex flex-1 min-w-0 items-baseline gap-1">
                        <span class="min-w-0 truncate text-sm font-bold {{ $fila['yo'] ? 'text-yellow-300' : 'text-white' }}" title="{{ $fila['nombre'] }}"><span class="{{ $fila['clase'] }}">{{ $fila['nombre'] }}</span></span>
                        @if ($fila['tag'])<span class="shrink-0 text-xs font-bold text-sky-300">[{{ $fila['tag'] }}]</span>@endif
                    </span>
                    <span class="block shrink-0 text-xs font-bold sm:text-right">{{ $fila['dato'] }}</span>
                </span>
            </{{ $accion ? 'button' : 'div' }}>
        </li>
        @endforeach
    </ol>
    @endif
</div>
