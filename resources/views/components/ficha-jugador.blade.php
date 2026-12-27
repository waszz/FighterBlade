{{-- Ficha de un jugador (Ciudad, Ranking y Conectados del chat): el personaje en su zona con lo que tiene equipado a los costados.
     Tocando una parte se ve abajo su nombre, nivel, + y poder. El Poder de Batalla total lo ven todos; el oro y las esmeraldas, solo con $verDatos --}}
@props(['jugador', 'gif' => null, 'stats' => [], 'verDatos' => false])
@php
    $combate = $jugador->postDeCombate();
    $gif ??= $combate?->gif ?? $jugador->post?->gif;
    $zona = $jugador->ciudadActual?->gif;
    $tipoDanio = $combate?->tipo ?? $jugador->post?->tipo;

    $nombres = ['equipo' => 'Equipo', 'entrenamiento' => 'Entrenam.', 'accesorio' => 'Accesorio', 'joya' => 'Joya'] + array_map(fn ($l) => $l['nombre'], \App\Support\Botin::LUGARES);
    $puestas = array_filter(['equipo' => $jugador->equipo, 'entrenamiento' => $jugador->entrenamiento, 'accesorio' => $jugador->accesorio, 'joya' => $jugador->joya]);
    $botin = array_filter(collect(\App\Support\Botin::LUGARES)->map(fn ($l, $lugar) => $jugador->$lugar)->all());
    $colorForja = ['' => 'text-gray-300', 'brillo-25' => 'text-sky-300', 'brillo-50' => 'text-purple-300', 'brillo-75' => 'text-orange-400', 'brillo-100' => 'text-yellow-300'];

    // Las 3 partes del mismo personaje: pelea como ese set
    $origenes = array_map(fn ($p) => $p->origen_post_id, array_diff_key($puestas, ['joya' => 1]));
    $bonusSet = $jugador->bonusSet();
    $setCompleto = count($origenes) === 3 && reset($origenes) && count(array_unique($origenes)) === 1;
@endphp
<div wire:key="ficha-{{ $jugador->id }}" x-data="{ parte: null }" {{ $attributes }}>
    <h2 class="px-8 text-xl font-bold text-center truncate [text-shadow:0_2px_0_#000]"><span class="{{ $jugador->claseNombre() }}">{{ $jugador->nombre }}</span></h2>
    <p class="mt-1 mb-3 flex justify-center items-center gap-2 text-xs font-bold">
        <span class="metal-etiqueta px-2 py-0.5 rounded-full text-yellow-300 bg-gradient-to-b from-[#2f5470] to-[#0a1a26]"><span class="{{ $jugador->claseNivel() }}">Nivel {{ $jugador->nivel }}</span></span>
        @if ($jugador->clan)
            <span class="text-sky-300" title="Clan {{ $jugador->clan->nombre }}">[{{ $jugador->clan->tag ?? $jugador->clan->nombre }}]</span>
        @endif
    </p>

    <div class="flex items-stretch gap-2">
        @foreach ([['equipo', 'entrenamiento'], null, ['accesorio', 'joya']] as $columna)
            @if ($columna === null)
                {{-- El personaje sobre la zona en la que está --}}
                <div class="relative flex-1 min-w-0 min-h-[12rem] flex items-end justify-center overflow-hidden rounded-lg border-2 border-black bg-black/50 shadow-[inset_0_4px_10px_rgba(0,0,0,0.9)]">
                    @if ($zona)
                        <img src="{{ asset('storage/posts/' . $zona) }}" alt="{{ $jugador->ciudadActual->nombre }}" class="absolute inset-0 w-full h-full object-cover object-bottom">
                    @endif
                    @if ($gif)
                        <x-con-aura :aura="$jugador->dibujoAura()" :gif="$gif"><x-gif-personaje :jugador="$jugador" :gif="$gif" :alt="$jugador->nombre" class="relative z-10 block max-w-none scale-x-[-1]" /></x-con-aura>
                    @endif
                </div>
            @else
                <div class="w-[4.5rem] shrink-0 flex flex-col justify-between gap-2">
                    @foreach ($columna as $lugar)
                        @php
                            $objeto = $puestas[$lugar] ?? null;
                            $forja = (int) $objeto?->forja;
                        @endphp
                        <button type="button" @if ($objeto) @click="parte = parte === '{{ $lugar }}' ? null : '{{ $lugar }}'" title="{{ $objeto->nombre }}" @else disabled title="Vacío" @endif
                                class="flex min-w-0 flex-col items-center rounded-md p-1 text-[11px] font-bold leading-tight {{ $objeto ? 'hover:bg-white/10' : 'cursor-default' }}"
                                :class="parte === '{{ $lugar }}' ? 'bg-white/15' : ''">
                            @if ($objeto)
                                <x-marco-parte marco :tipo="$lugar" :forja="$forja" :nivel="$objeto->nivel" class="w-14 h-14 mb-1.5">
                                    <img src="{{ asset('storage/posts/' . $objeto->imagen) }}" alt="{{ $objeto->nombre }}">
                                </x-marco-parte>
                            @else
                                <x-marco-parte marco vacio :tipo="$lugar" class="w-14 h-14 mb-1.5"></x-marco-parte>
                            @endif
                            <span class="{{ $objeto ? 'text-white' : 'text-gray-500' }}">{{ $nombres[$lugar] }}</span>
                            <span class="{{ $objeto ? $colorForja[\App\Support\Herreria::brillo($forja)] : 'text-gray-500' }}">{{ $objeto ? '+' . $forja : 'Vacío' }}</span>
                        </button>
                    @endforeach
                </div>
            @endif
        @endforeach
    </div>

    {{-- Botín (App\Support\Botin) --}}
    <div class="mt-2 grid grid-cols-7 gap-1">
        @foreach (\App\Support\Botin::LUGARES as $lugar => $datosLugar)
            @php $objeto = $botin[$lugar] ?? null; @endphp
            <button type="button" @if ($objeto) @click="parte = parte === '{{ $lugar }}' ? null : '{{ $lugar }}'" title="{{ $objeto->nombre }}" @else disabled title="Vacío" @endif
                    class="flex min-w-0 flex-col items-center rounded-md p-1 text-[11px] font-bold leading-tight {{ $objeto ? 'hover:bg-white/10' : 'cursor-default' }}"
                    :class="parte === '{{ $lugar }}' ? 'bg-white/15' : ''">
                <x-marco-parte marco :vacio="! $objeto" :tipo="$lugar" :forja="$objeto?->forja" :rareza="$objeto?->rareza" :nivel="$objeto?->nivel" class="w-9 h-9 sm:w-11 sm:h-11 mb-1.5">
                    <img src="{{ asset($objeto ? 'storage/posts/' . $objeto->imagen : "images/botin/ranura-{$lugar}.webp") }}" alt="">
                </x-marco-parte>
                <span class="{{ $objeto ? \App\Support\Botin::RAREZAS[$objeto->rareza]['texto'] : 'text-gray-500' }}">{{ $datosLugar['nombre'] }}</span>
                @if ($objeto)<span class="{{ $colorForja[\App\Support\Herreria::brillo((int) $objeto->forja)] }}">+{{ (int) $objeto->forja }}</span>@endif
            </button>
        @endforeach
    </div>

    {{-- El Poder de Batalla con el que pelea --}}
    <x-poder-batalla :stats="$stats ?: $jugador->statsDeCombate()" class="metal-caja mt-3 rounded-lg p-2" />

    {{-- Detalle de la parte tocada; sin elegir ninguna, el set con el que pelea --}}
    <div class="metal-caja mt-3 min-h-[4rem] flex flex-col justify-center rounded-lg px-3 py-2 text-center text-sm">
        <div x-show="parte === null">
            <p class="font-bold text-yellow-300">{{ $setCompleto ? 'Set completo: ' . $combate?->titulo : ($puestas ? 'Sin set completo' : 'No tiene nada equipado') }}</p>
            @if ($bonusSet)<p class="text-xs font-bold text-emerald-300">+{{ $bonusSet['porcentaje'] }}% por set completo · {{ $combate?->poderes->isNotEmpty() ? $combate->poderes->pluck('nombre')->join(', ') : 'Sin poderes fusionados' }}</p>@endif
            @foreach (\App\Support\Equipamiento::puestos($jugador) as $equipamiento)
            <p class="text-xs font-bold {{ $equipamiento['texto'] }}">Equipamiento {{ $equipamiento['nombre'] }} {{ $equipamiento['piezas'] }}/6{{ $equipamiento['porcentaje'] ? " · +{$equipamiento['porcentaje']}%" : '' }}</p>
            @endforeach
            @if ($puestas)<p class="text-xs text-gray-300">Tocá una parte para ver sus datos</p>@endif
        </div>
        @foreach ($puestas + $botin as $lugar => $objeto)
            <div x-show="parte === '{{ $lugar }}'" x-cloak>
                <p class="font-bold text-white">{{ $objeto->nombre }} @if ($objeto->rareza)<span class="{{ \App\Support\Botin::RAREZAS[$objeto->rareza]['texto'] }}">{{ \App\Support\Botin::RAREZAS[$objeto->rareza]['nombre'] }}</span>@endif <span class="{{ $colorForja[$objeto->brillo()] }}">+{{ (int) $objeto->forja }}</span></p>
                <p class="text-xs text-gray-300">Nivel {{ $objeto->nivel }} · <span class="font-bold text-yellow-300">⚔️ +{{ number_format(\App\Support\PoderBatalla::total($objeto->stats), 0, ',', '.') }} de poder</span></p>
            </div>
        @endforeach
    </div>

    {{-- Tipo de daño, poderes y poción: solo iconos, al pasar el mouse o tocarlos dicen qué hacen --}}
    @if ($tipoDanio || $combate?->poderes->isNotEmpty() || $jugador->objeto_consumible)
        <div class="mt-3 flex flex-wrap justify-center gap-2">
            @if ($tipoDanio)
                <x-icono-tipo :tipo="$tipoDanio" tam="w-10 h-10" class="cursor-pointer" />
            @endif
            @foreach ($combate?->poderes ?? [] as $poder)
                <x-icono-poder :poder="$poder" tam="w-10 h-10" class="cursor-pointer" />
            @endforeach
            @if ($jugador->objeto_consumible)
                <x-icono-pocion :pocion="$jugador->objeto_consumible" tam="w-10 h-10" class="cursor-pointer" />
            @endif
        </div>
    @endif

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
