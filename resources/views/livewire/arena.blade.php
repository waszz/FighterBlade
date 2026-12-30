@php
    use App\Models\Arena;
    $miles = fn ($n) => number_format((int) $n, 0, ',', '.');
    $boton = 'metal-boton rounded-lg px-4 py-2 text-sm font-bold text-white bg-gradient-to-b disabled:opacity-50 disabled:cursor-not-allowed';
    $liga = Arena::liga((int) $arena->puntos);
    $sigue = Arena::ligaSiguiente((int) $arena->puntos);
    $quedan = $arena->peleasQueQuedan();
    $conSigno = fn ($n) => ($n > 0 ? '+' : ($n < 0 ? '−' : '')) . abs($n);
@endphp
<div class="mx-auto max-w-3xl space-y-4 text-white max-lg:px-10">

    @unless ($resultado)
    {{-- Puntos y liga. Con un enfrentamiento en pantalla no se muestran: adelantaban cómo terminó --}}
    <div class="metal-panel rounded-xl p-4">
        <h2 class="flex items-center justify-center gap-2 text-2xl font-bold text-yellow-300 [text-shadow:0_2px_0_#000]"><x-icono-seccion nombre="arena" class="!w-10 !h-10" /> Arena</h2>
        <p class="mt-1 text-center text-sm text-gray-300">Tu equipo de {{ Arena::SETS }} sets contra el de otro jugador. Gana el primero que llega a {{ Arena::VICTORIAS }}.</p>
        <div class="mt-3 grid grid-cols-2 gap-2 text-center sm:grid-cols-4">
            <div class="metal-caja rounded-lg p-2"><span class="block text-xs text-gray-300">Puntos</span><b class="text-lg">{{ $miles($arena->puntos) }}</b></div>
            <div class="metal-caja rounded-lg p-2"><span class="block text-xs text-gray-300">Liga</span><b class="text-lg {{ $liga['texto'] }}">{{ $liga['nombre'] }}</b></div>
            <div class="metal-caja rounded-lg p-2"><span class="block text-xs text-gray-300">Puesto</span><b class="text-lg">{{ $puesto ? $puesto . '.º' : '—' }}</b></div>
            <div class="metal-caja rounded-lg p-2"><span class="block text-xs text-gray-300">Ganadas / perdidas</span><b class="text-lg">{{ \App\Models\Personaje::ganadasPerdidas($arena->ganadas, $arena->perdidas) }}</b></div>
        </div>
        @if ($sigue)
            <p class="mt-2 text-center text-xs text-gray-300">Te faltan {{ $miles($sigue['desde'] - $arena->puntos) }} puntos para la liga {{ $sigue['nombre'] }}.</p>
        @endif
    </div>
    @endunless

    @if ($resultado)
        {{-- ===== El enfrentamiento ===== --}}
        @php
            $ataque = (int) $resultado->atacante_id === (int) $personajeId;
            $gane = $resultado->gano === $ataque;
            [$golesA, $golesB] = $resultado->marcador();
            $cambio = $ataque ? $resultado->cambio_atacante : $resultado->cambio_defensor;
            $duelos = $resultado->duelos;
        @endphp
        <div class="metal-panel rounded-xl p-3 sm:p-4" wire:key="resultado-{{ $resultado->id }}" id="arena-resultado" x-data x-init="$el.scrollIntoView({ block: 'start' })">
            <div class="mb-3 flex items-center gap-2 text-lg font-bold">
                <span class="min-w-0 flex-1 truncate text-right"><span class="{{ $resultado->atacante?->claseNombre() }}">{{ $resultado->atacante?->nombre ?? 'Jugador' }}</span></span>
                <span class="shrink-0 text-sm text-gray-400">contra</span>
                <span class="min-w-0 flex-1 truncate"><span class="{{ $resultado->defensor?->claseNombre() }}">{{ $resultado->defensor?->nombre ?? 'Jugador' }}</span></span>
            </div>
            <ol class="space-y-2">
                @foreach ($duelos as $i => $duelo)
                    <li wire:key="duelo-{{ $resultado->id }}-{{ $i }}" class="metal-caja rounded-lg p-2 {{ $reciente ? 'arena-aparece' : '' }}" style="--turno:{{ $i }}">
                        <div class="flex items-center gap-2 sm:gap-4">
                            <x-set-arena :set="$duelo['a']" tam="w-14 h-14" class="shrink-0 {{ $duelo['gano'] === 'a' ? '' : 'opacity-50' }}" />
                            <div class="min-w-0 flex-1 text-center">
                                <p class="truncate text-xs font-bold {{ $duelo['gano'] === 'a' ? 'text-emerald-300' : 'text-gray-400' }}">{{ $duelo['a']['nombre'] }}</p>
                                <p class="text-sm font-bold"><span class="{{ $duelo['gano'] === 'a' ? 'text-emerald-300' : 'text-gray-400' }}">{{ $miles($duelo['danio'][0]) }}</span> <span class="text-xs text-gray-400">daño</span> <span class="{{ $duelo['gano'] === 'b' ? 'text-emerald-300' : 'text-gray-400' }}">{{ $miles($duelo['danio'][1]) }}</span></p>
                                <p class="truncate text-xs font-bold {{ $duelo['gano'] === 'b' ? 'text-emerald-300' : 'text-gray-400' }}">{{ $duelo['b']['nombre'] }}</p>
                                <button type="button" wire:click="verDuelo({{ $i }})" class="metal-boton mt-1 rounded px-3 py-0.5 text-xs font-bold {{ $dueloAbierto === $i ? 'bg-yellow-500 text-black' : 'bg-gradient-to-b from-[#2f5470] to-[#0a1a26] text-white' }}">{{ $dueloAbierto === $i ? 'Cerrar' : 'Ver pelea' }}</button>
                            </div>
                            <x-set-arena :set="$duelo['b']" tam="w-14 h-14" class="shrink-0 {{ $duelo['gano'] === 'b' ? '' : 'opacity-50' }}" />
                        </div>
                        @if ($dueloAbierto === $i)
                            <div class="mt-2" wire:key="repeticion-{{ $duelo['pelea_id'] }}">
                                @livewire('mis-peleas', ['personajeId' => $personajeId, 'peleaCompartidaId' => $duelo['pelea_id'], 'embebido' => true], key('arena-pelea-' . $duelo['pelea_id']))
                            </div>
                        @endif
                    </li>
                @endforeach
            </ol>
            <div class="mt-4 text-center {{ $reciente ? 'arena-aparece' : '' }}" style="--turno:{{ count($duelos) }}">
                <p class="text-2xl font-extrabold [text-shadow:0_2px_0_#000] {{ $gane ? 'text-emerald-300' : 'text-red-400' }}">{{ $gane ? '¡Ganaste' : 'Perdiste' }} {{ $ataque ? "{$golesA} a {$golesB}" : "{$golesB} a {$golesA}" }}{{ $gane ? '!' : '' }}</p>
                <p class="mt-1 font-bold {{ $cambio < 0 ? 'text-red-300' : 'text-emerald-300' }}">{{ $conSigno($cambio) }} puntos</p>
                <button type="button" wire:click="cerrarResultado" wire:loading.attr="disabled" class="{{ $boton }} mt-3 from-emerald-500 to-emerald-800">Volver a la Arena</button>
            </div>
        </div>
    @else
        {{-- ===== Mi equipo ===== --}}
        <div class="metal-panel rounded-xl p-4" wire:key="equipo">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-lg font-bold text-yellow-300">Tu equipo <span class="text-sm text-gray-300">Poder {{ $miles($lugares->sum('poder')) }}</span></h3>
                @if ($sets->isNotEmpty())
                    <button type="button" wire:click="ponerMejores" wire:loading.attr="disabled" class="{{ $boton }} !px-3 !py-1 from-slate-500 to-slate-800">Poner los mejores</button>
                @endif
            </div>
            <div class="grid grid-cols-3 gap-2 sm:grid-cols-5">
                @foreach ($lugares as $i => $lugar)
                    <div wire:key="lugar-{{ $i }}" class="metal-caja flex min-w-0 flex-col items-center rounded-lg p-2 {{ $eligiendo === $i ? '!border-yellow-400' : '' }}">
                        <span class="mb-1.5 text-xs font-bold text-gray-300">{{ $i + 1 }}.º</span>
                        <button type="button" wire:click="elegirLugar({{ $i }})" class="w-full min-w-0 hover:brightness-125" aria-label="Cambiar el set {{ $i + 1 }}">
                            <x-set-arena :set="Arena::resumen($lugar)" />
                            <span class="block truncate text-xs font-bold">{{ $lugar['post']->titulo }}</span>
                            <span class="block text-xs {{ $lugar['prestado'] ? 'text-orange-300' : 'text-gray-300' }}">{{ $lugar['prestado'] ? 'Prestado' : "Partes +{$lugar['suman']}" }}</span>
                            <span class="block text-xs text-gray-300">Nivel +{{ $lugar['nivel'] }}</span>
                        </button>
                        <span class="mt-1 flex h-7 flex-wrap items-center justify-center gap-1">
                            <x-icono-tipo :tipo="$lugar['post']->tipo ?: 'fisico'" tam="w-6 h-6" class="cursor-pointer" />
                            @foreach (Arena::poderesDe($lugar) as $poder)<x-icono-poder :poder="$poder" tam="w-6 h-6" class="cursor-pointer" />@endforeach
                        </span>
                        <span class="mt-1 flex gap-1">
                            <button type="button" wire:click="mover({{ $i }}, -1)" wire:loading.attr="disabled" @disabled($i === 0) aria-label="Pelea antes" class="metal-boton h-8 w-8 rounded bg-gradient-to-b from-slate-500 to-slate-800 font-bold disabled:opacity-30">‹</button>
                            <button type="button" wire:click="mover({{ $i }}, 1)" wire:loading.attr="disabled" @disabled($i === Arena::SETS - 1) aria-label="Pelea después" class="metal-boton h-8 w-8 rounded bg-gradient-to-b from-slate-500 to-slate-800 font-bold disabled:opacity-30">›</button>
                        </span>
                    </div>
                @endforeach
            </div>
            <p class="mt-3 text-xs text-gray-300">Tocá un set para cambiarlo. Cada uno pelea con el poder de sus 3 partes (rareza, + y bonus de set) más el del nivel del set: si lo mejorás en la Herrería, ya cuenta. Este equipo también te defiende cuando no estás.</p>

            @if ($eligiendo !== null)
                <div class="mt-3 border-t-2 border-[#575e6a] pt-3" wire:key="elegir-{{ $eligiendo }}">
                    <p class="mb-2 font-bold text-yellow-300">Elegí el set {{ $eligiendo + 1 }}</p>
                    @if ($sets->isEmpty())
                        <p class="text-sm text-gray-300">Todavía no tenés ningún set completo para usar. Necesitás el Equipo, el Entrenamiento y el Accesorio del mismo set, y tener su nivel.</p>
                    @else
                        <div class="grid max-h-80 grid-cols-3 gap-2 overflow-y-auto p-1 sm:grid-cols-6">
                            @foreach ($sets as $id => $set)
                                @php $puestoEn = $lugares->search(fn ($l) => ! $l['prestado'] && $l['post']->id === $id); @endphp
                                <button type="button" wire:key="opcion-{{ $id }}" wire:click="ponerSet({{ $id }})" wire:loading.attr="disabled" class="metal-caja min-w-0 rounded-lg p-2 hover:brightness-125 {{ $puestoEn === $eligiendo ? '!border-yellow-400' : '' }}">
                                    <x-set-arena :set="Arena::resumen($set)" tam="w-14 h-14" />
                                    <span class="block truncate text-xs">{{ $set['post']->titulo }}</span>
                                    <span class="block text-xs text-sky-300">{{ $puestoEn === false ? '' : ($puestoEn + 1) . '.º' }}&nbsp;</span>
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif
        </div>

        {{-- ===== Rivales ===== --}}
        <div class="metal-panel rounded-xl p-4" wire:key="rivales">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-lg font-bold text-yellow-300">Rivales</h3>
                <span class="text-sm font-bold {{ $quedan ? 'text-emerald-300' : 'text-red-300' }}">Peleas de hoy: {{ $quedan }}/{{ Arena::PELEAS_POR_DIA }}</span>
            </div>
            @if ($novato)
                <p class="text-center text-sm text-gray-300">La Arena se abre en el nivel {{ \App\Livewire\Explorar::NIVEL_MAX_ENEMIGO_ESPECIAL + 1 }}.</p>
            @elseif ($rivales->isEmpty())
                <p class="text-center text-sm text-gray-300">Todavía no hay rivales.</p>
            @endif
            <div class="space-y-3">
                @foreach ($rivales as $rival)
                    @php $ligaRival = Arena::liga((int) $rival['arena']->puntos); @endphp
                    <div class="metal-caja rounded-lg p-3" wire:key="rival-{{ $rival['personaje']->id }}">
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-bold"><span class="{{ $rival['personaje']->claseNombre() }}">{{ $rival['personaje']->nombre }}</span></p>
                                <p class="text-xs font-bold {{ $ligaRival['texto'] }}">{{ $miles($rival['arena']->puntos) }} · {{ $ligaRival['nombre'] }}</p>
                                <p class="text-xs text-gray-300">Poder <b class="{{ $rival['poder'] > $lugares->sum('poder') ? 'text-red-300' : 'text-emerald-300' }}">{{ $miles($rival['poder']) }}</b></p>
                            </div>
                            <div class="text-center">
                                <button type="button" wire:click="pelear({{ $rival['personaje']->id }})" wire:loading.attr="disabled" @disabled($quedan < 1) class="{{ $boton }} from-red-500 to-red-800">
                                    <span wire:loading.remove wire:target="pelear">Pelear</span><span wire:loading wire:target="pelear">Peleando…</span>
                                </button>
                                <p class="mt-1 text-xs font-bold"><span class="text-emerald-300">+{{ $rival['gana'] }}</span> / <span class="text-red-300">−{{ $rival['pierde'] }}</span></p>
                            </div>
                        </div>
                        <div class="mt-2 grid grid-cols-5 gap-1">
                            @foreach ($rival['sets'] as $set)
                                <x-set-arena :set="Arena::resumen($set)" tam="w-11 h-11 sm:w-14 sm:h-14" />
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
            @unless ($novato)
                <p class="mt-3 text-xs text-gray-300">Ves sus sets, pero no en qué orden los va a usar. Los puntos que ganás o perdés dependen de los que tenga el rival. No gastás nada ni quedás recuperándote.</p>
            @endunless
        </div>

        {{-- ===== Últimos enfrentamientos ===== --}}
        @if ($historial->isNotEmpty())
            <div class="metal-panel rounded-xl p-4" wire:key="historial">
                <h3 class="mb-2 text-lg font-bold text-yellow-300">Tus últimas peleas</h3>
                <ul class="space-y-1.5">
                    @foreach ($historial as $fila)
                        @php
                            $ataque = (int) $fila->atacante_id === (int) $personajeId;
                            $gane = $fila->gano === $ataque;
                            [$ga, $gb] = $fila->marcador();
                            $cambio = $ataque ? $fila->cambio_atacante : $fila->cambio_defensor;
                        @endphp
                        <li wire:key="historial-{{ $fila->id }}">
                            <button type="button" wire:click="verResultado({{ $fila->id }})" class="metal-caja flex w-full items-center gap-2 rounded-lg p-2 text-left text-sm hover:brightness-125">
                                <b class="w-20 shrink-0 {{ $gane ? 'text-emerald-300' : 'text-red-300' }}">{{ $gane ? 'Ganaste' : 'Perdiste' }}</b>
                                <span class="min-w-0 flex-1 truncate">{{ $ataque ? 'Atacaste a' : 'Te atacó' }} <b>{{ ($ataque ? $fila->defensor : $fila->atacante)?->nombre ?? 'un jugador' }}</b></span>
                                <span class="shrink-0 font-bold">{{ $ataque ? "{$ga} a {$gb}" : "{$gb} a {$ga}" }}</span>
                                <span class="w-8 shrink-0 text-right font-bold {{ $cambio < 0 ? 'text-red-300' : 'text-emerald-300' }}">{{ $conSigno($cambio) }}</span>
                            </button>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- ===== Ranking ===== --}}
        <div class="metal-panel rounded-xl p-3 sm:p-4" wire:key="ranking">
            <h3 class="mb-3 text-center text-lg font-bold text-yellow-300">Ranking de la Arena</h3>
            @if ($ranking->isEmpty())
                <p class="text-center text-sm text-gray-300">Todavía no peleó nadie. ¡Podés ser el primero!</p>
            @else
                <x-ranking :filas="$ranking" />
            @endif
        </div>
    @endif
</div>
