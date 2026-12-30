{{-- Ficha de un jugador (Ciudad, Ranking y Conectados del chat): igual que el inventario, el personaje en su zona con sus ranuras alrededor.
     Tocando una parte se abre su descripción (x-tarjeta-objeto). El Poder de Batalla total lo ven todos; el oro y las esmeraldas, solo con $verDatos --}}
@props(['jugador', 'gif' => null, 'stats' => [], 'verDatos' => false])
@php
    $combate = $jugador->postDeCombate();
    $gif ??= $combate?->gif ?? $jugador->post?->gif;
    $zona = $jugador->ciudadActual?->gif;
    $tipoDanio = $combate?->tipo ?? $jugador->post?->tipo;

    $puestas = array_filter(collect(\App\Models\Personaje::LUGARES_EQUIPO)->mapWithKeys(fn ($lugar) => [$lugar => $jugador->$lugar])->all());
    $pocion = $jugador->objeto_consumible;
    $usos = \App\Models\Personaje::decodificarStats($pocion?->stats)['usos_restantes'] ?? 1;
    $pociones = array_filter([
        'pocion' => $pocion?->pocion && $usos > 0 ? $pocion : null,
        'recurso' => $jugador->pocion_recurso_id ? \App\Models\Objeto::find($jugador->pocion_recurso_id) : null,
    ]);

    // Las 3 partes del mismo personaje: pelea como ese set
    $origenes = array_filter([$jugador->equipo?->origen_post_id, $jugador->entrenamiento?->origen_post_id, $jugador->accesorio?->origen_post_id]);
    $bonusSet = $jugador->bonusSet();
    $setCompleto = count($origenes) === 3 && count(array_unique($origenes)) === 1;
@endphp
<div wire:key="ficha-{{ $jugador->id }}" x-data="{ detalle: null, sinSkin: false }" x-on:keydown.escape.window="detalle = null" {{ $attributes }}>
    {{-- Con quien lo representa al lado del nombre: su muñeco o su skin --}}
    @php $conHeroe = (bool) $jugador->cara(); @endphp
    <div class="{{ $conHeroe ? 'flex items-center justify-center gap-3 pr-6' : '' }}">
    {{-- Con skin, el ojo deja mirar la armadura: solo cambia lo que ve quien lo toca --}}
    @if (isset(\App\Support\Cosmeticos::heroes()[$jugador->skin() ?? '']) && \App\Support\Muneco::hay())
    <div class="relative shrink-0">
        <x-heroe :jugador="$jugador" class="h-28 w-24" x-show="! sinSkin" />
        <x-heroe :jugador="$jugador" sin-skin class="h-28 w-24" x-show="sinSkin" x-cloak />
        <button type="button" @click="sinSkin = ! sinSkin" :title="sinSkin ? 'Ver su skin' : 'Ver su armadura'" :aria-label="sinSkin ? 'Ver su skin' : 'Ver su armadura'"
                class="metal-boton absolute top-1 right-1 z-20 flex h-7 w-7 items-center justify-center rounded-full bg-gradient-to-b text-xs text-white" :class="sinSkin ? 'from-gray-600 to-gray-800' : 'from-sky-500 to-sky-800'">
            <i class="fa-solid" :class="sinSkin ? 'fa-eye-slash' : 'fa-eye'"></i>
        </button>
    </div>
    @else
    <x-heroe :jugador="$jugador" class="h-28 w-24" />
    @endif
    <div class="min-w-0">
    <h2 class="{{ $conHeroe ? '' : 'px-8' }} text-xl font-bold text-center truncate [text-shadow:0_2px_0_#000]"><span class="{{ $jugador->claseNombre() }}">{{ $jugador->nombre }}</span></h2>
    @if ($titulo = $jugador->tituloPuesto())<p class="titulo-puesto text-center text-sm">{{ $titulo }}</p>@endif
    <p class="mt-1 flex justify-center items-center gap-2 text-xs font-bold">
        <span class="metal-etiqueta px-2 py-0.5 rounded-full text-yellow-300 bg-gradient-to-b from-[#2f5470] to-[#0a1a26]"><span class="{{ $jugador->claseNivel() }}">Nivel {{ $jugador->nivel }}</span></span>
        @if ($jugador->clan)
            <span class="text-sky-300" title="Clan {{ $jugador->clan->nombre }}">[{{ $jugador->clan->tag ?? $jugador->clan->nombre }}]</span>
        @endif
    </p>
    </div>
    </div>

    {{-- Con cuánto pelea, su tipo de daño y sus poderes: los iconos dicen qué hacen al pasar el mouse o tocarlos --}}
    <div class="my-3 flex flex-wrap items-center justify-center gap-2 text-xs text-gray-300">
        @if ($tipoDanio)
            <x-icono-tipo :tipo="$tipoDanio" tam="w-10 h-10" class="cursor-pointer" />
        @endif
        @foreach ($combate?->poderes ?? [] as $poder)
            <x-icono-poder :poder="$poder" tam="w-10 h-10" class="cursor-pointer" />
        @endforeach
        <p class="equipo-cifra">Poder de<br>Batalla <b class="text-orange-400">{{ number_format(\App\Support\PoderBatalla::total($stats ?: $jugador->statsDeCombate()), 0, ',', '.') }}</b></p>
        <p class="equipo-cifra">Set<br>completo <b class="{{ $bonusSet ? 'text-yellow-300' : 'text-gray-500' }}">{{ $bonusSet ? '+' . $bonusSet['porcentaje'] . '%' : 'No' }}</b></p>
    </div>

    <div class="equipamiento">
        <div class="equipo-grilla">
            {{-- El personaje sobre la zona en la que está --}}
            <div class="equipo-escena">
                @if ($zona)
                    <img src="{{ asset('storage/posts/' . $zona) }}" alt="{{ $jugador->ciudadActual->nombre }}" class="absolute inset-0 w-full h-full object-cover object-bottom">
                @endif
                @if ($gif)
                    <x-con-aura :aura="$jugador->dibujoAura()" :gif="$gif"><x-gif-personaje :jugador="$jugador" :gif="$gif" :alt="$jugador->nombre" class="relative z-10 block max-w-none scale-x-[-1]" /></x-con-aura>
                @endif
            </div>
            @foreach (\App\Support\Equipamiento::RANURAS as $lado => $lugares)
            <div class="equipo-columna {{ $lado }}">
                @foreach ($lugares as $lugar => $titulo)
                <x-casilla-equipada ver :titulo="$titulo" :tipo="$lugar" :objeto="$puestas[$lugar] ?? null" />
                @endforeach
            </div>
            @endforeach
            <div class="equipo-abajo">
                <x-casilla-equipada ver titulo="Poción" tipo="pocion" :objeto="$pociones['pocion'] ?? null" carpeta="images/" />
                <x-casilla-equipada ver titulo="Mascota" tipo="mascota" :objeto="$puestas['mascota'] ?? null" />
                <x-casilla-equipada ver titulo="Reliquia" tipo="reliquia" :objeto="$puestas['reliquia'] ?? null" />
                <x-casilla-equipada ver titulo="Recurso" tipo="recurso" :objeto="$pociones['recurso'] ?? null" carpeta="images/" />
            </div>
        </div>
    </div>

    {{-- El set con el que pelea y sus equipamientos --}}
    <div class="mt-3 text-center text-xs font-bold">
        @if ($setCompleto)<p class="text-yellow-300">Set {{ $combate?->titulo }}</p>@endif
        @foreach (\App\Support\Equipamiento::puestos($jugador) as $equipamiento)
        <p class="{{ $equipamiento['texto'] }}">Equipamiento {{ $equipamiento['nombre'] }} {{ $equipamiento['piezas'] }}/6{{ $equipamiento['porcentaje'] ? " · +{$equipamiento['porcentaje']}%" : '' }}</p>
        @endforeach
        <p class="font-normal text-gray-300">{{ $puestas || $pociones ? 'Tocá una parte para ver sus datos' : 'No tiene nada equipado' }}</p>
    </div>

    {{-- La descripción de cada parte. Va al final de la página para que no la corte la ventana donde está la ficha --}}
    @foreach ($puestas + $pociones as $lugar => $objeto)
    <template x-teleport="body">
        <x-tarjeta-objeto :objeto="$objeto" :personaje="$jugador" :compartir="false" x-show="detalle === '{{ $lugar }}'" x-cloak class="!z-[60]" />
    </template>
    @endforeach

    <x-barra-exp :personaje="$jugador" class="mt-3" />

    {{-- Del personaje propio, o de todos para admins y cuentas con permiso --}}
    @if ($verDatos)
        <div class="mt-3 grid grid-cols-2 gap-2 text-sm font-bold">
            <div class="metal-caja flex items-center justify-center gap-1.5 py-1 rounded-lg">
                <img src="{{ asset('images/oro.png?v=3') }}" alt="Oro" class="w-4 h-4">
                <span class="text-yellow-300">{{ number_format($jugador->oro ?? 0, 0, ',', '.') }}</span>
            </div>
            <div class="metal-caja flex items-center justify-center gap-1.5 py-1 rounded-lg">
                <img src="{{ asset('images/diamante.png?v=3') }}" alt="Esmeraldas" class="w-4 h-4">
                <span class="num-esmeralda">{{ number_format($jugador->diamante ?? 0, 0, ',', '.') }}</span>
            </div>
        </div>
    @endif
</div>
