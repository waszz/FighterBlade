{{-- La descripción de un objeto del inventario (guardado o puesto): ventana con su ícono y nombre arriba, sus datos en filas, para qué
     sirve (Objeto::explicacion) y, en el slot, los botones. cerrar: la acción de Livewire que la cierra; sin ella, la variable detalle
     del panel (las pociones puestas, la ficha de otro jugador). $aviso: en venta, errores al equipar. :compartir="false": sin botones --}}
@props(['objeto', 'personaje', 'cerrar' => null, 'aviso' => null, 'compartir' => true, 'cantidad' => 1])
@php
    $esPocion = $objeto->pocion || $objeto->tipo === 'pocion';
    $stats = \App\Models\Personaje::decodificarStats($objeto->stats);
    $equipable = in_array($objeto->tipo, \App\Models\Personaje::LUGARES_EQUIPO, true);
    $equipamiento = \App\Support\Equipamiento::buscar($objeto->equipamiento);
    $puestas = $equipamiento ? (collect(\App\Support\Equipamiento::puestos($personaje))->firstWhere('clave', $objeto->equipamiento)['piezas'] ?? 0) : 0;
    $rareza = \App\Support\Botin::RAREZAS[$objeto->rareza ?? ''] ?? null;
    $tipoDanio = $equipable ? $objeto->post?->tipo : null;
    $poderes = $equipable ? \App\Support\Herreria::poderesDelSet([$objeto]) : collect();
    $comida = \App\Support\Cocina::deObjeto($objeto);
    $tipoMarco = $esPocion ? 'pocion' : $objeto->tipo;
@endphp
<div {{ $attributes->merge(['class' => 'fixed inset-0 z-50 flex justify-center overflow-y-auto bg-black/60 p-3']) }} @if ($cerrar) wire:click.self="{{ $cerrar }}" @else x-on:click.self="detalle = null" @endif>
    <div class="tarjeta-objeto panel-metal marco-{{ $tipoMarco }} {{ $rareza ? "rareza-{$objeto->rareza}" : '' }} {{ $esPocion ? '' : $objeto->brillo() }}" role="dialog" aria-label="{{ $objeto->nombre }}">
        <button type="button" @if ($cerrar) wire:click="{{ $cerrar }}" @else x-on:click="detalle = null" @endif aria-label="Cerrar"
                class="metal-boton absolute right-2 top-2 z-10 flex h-7 w-7 items-center justify-center rounded-md bg-gradient-to-b from-red-500 to-red-800 font-bold text-white">&times;</button>

        <div class="tarjeta-cabeza">
            <x-marco-parte marco vitrina :tipo="$tipoMarco" :forja="$objeto->forja" :rareza="$objeto->rareza" :nivel="$esPocion ? null : $objeto->nivel" class="h-20 w-20 shrink-0">
                <img src="{{ asset($objeto->rutaImagen()) }}" alt="">
            </x-marco-parte>
            <div class="min-w-0 pr-7">
                <p class="text-base font-extrabold leading-tight text-white [text-shadow:0_1px_0_#000]">{{ $objeto->nombre }}</p>
                <p class="mt-1 text-xs font-bold {{ $rareza['texto'] ?? 'text-gray-300' }}">{{ $esPocion ? 'Poción' : $objeto->etiqueta() }}</p>
            </div>
        </div>

        {{-- Las mascotas se ven volando sobre la zona donde está --}}
        @if ($objeto->tipo === 'mascota')
        <div class="mascota-escena">
            @if ($personaje->ciudadActual?->gif)
            <img src="{{ asset('storage/posts/' . $personaje->ciudadActual->gif) }}" alt="" class="absolute inset-0 h-full w-full object-cover object-bottom">
            @endif
            <x-mascota :objeto="$objeto" />
        </div>
        @endif

        <dl class="tarjeta-datos">
            @if ($equipable)
            <div><dt>Poder</dt><dd class="text-yellow-300">+{{ number_format(\App\Support\PoderBatalla::total($stats), 0, ',', '.') }}</dd></div>
            <div><dt>Forja</dt><dd>+{{ (int) $objeto->forja }} <span class="text-gray-500">de {{ \App\Support\Herreria::FORJA_MAX }}</span></dd></div>
            <div><dt>Requiere</dt><dd class="{{ $personaje->nivel >= ($objeto->nivel ?? 1) ? 'text-green-400' : 'text-red-400' }}">Nivel {{ $objeto->nivel ?? 1 }}</dd></div>
            @endif
            @if ($cantidad > 1)
            <div><dt>Tenés</dt><dd class="text-yellow-300">{{ $cantidad }} iguales</dd></div>
            @endif
            @if ($esPocion && isset($stats['usos_totales']))
            <div><dt>Usos</dt><dd class="text-pink-300">{{ $stats['usos_restantes'] ?? $stats['usos_totales'] }} de {{ $stats['usos_totales'] }}</dd></div>
            @endif
            @if ($comida)
            <div><dt>Dura</dt><dd>{{ \App\Support\Cocina::duracion($comida['minutos']) }}</dd></div>
            @endif
            @if ($equipamiento)
            <div><dt>Equipamiento</dt><dd class="{{ $equipamiento['texto'] }}">{{ $equipamiento['nombre'] }} <span class="text-gray-400">{{ $puestas }}/6 puestas</span></dd></div>
            @endif
            @if (in_array(strtolower((string) $tipoDanio), ['fisico', 'elemental', 'hibrido'], true))
            <div><dt>Tipo de daño</dt><dd><x-icono-tipo :tipo="$tipoDanio" tam="w-7 h-7" class="cursor-pointer" /></dd></div>
            @endif
            @if ($poderes->isNotEmpty())
            <div><dt>Poderes</dt><dd class="flex gap-1">@foreach ($poderes as $poder)<x-icono-poder :poder="$poder" tam="w-7 h-7" class="cursor-pointer" />@endforeach</dd></div>
            @endif
        </dl>

        @if ($comida)<x-bonus-comida :bonus="$comida['bonus']" class="mt-3 justify-center" />@endif

        <p class="tarjeta-texto">{{ $objeto->explicacion() }}</p>

        @if ($objeto->precio_venta)
        <p class="mt-2 text-center text-xs font-semibold text-red-400">Está en venta por {{ $objeto->textoPrecio() }}{{ $compartir ? ': no se puede ' . ($comida ? 'comer' : 'equipar') : '' }}.</p>
        @endif
        @if ($aviso)<p class="mt-2 text-center text-xs font-semibold text-red-400">{{ $aviso }}</p>@endif

        @if ($compartir)
        <div class="tarjeta-botones">
            {{ $slot }}
            <button type="button" wire:click="compartirEnChat({{ $objeto->id }})" wire:loading.attr="disabled" wire:target="compartirEnChat" class="boton-metal boton-azul"><i class="fa-solid fa-share-nodes"></i> Compartir</button>
        </div>
        @endif
    </div>
</div>
