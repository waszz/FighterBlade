@php
    use App\Models\Arena;
    use App\Models\ArenaSemana;
    use App\Support\TiendaArena;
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
        <div class="mt-3 grid grid-cols-2 gap-2 text-center sm:grid-cols-5">
            <div class="metal-caja rounded-lg p-2"><span class="block text-xs text-gray-300">Puntos</span><b class="text-lg">{{ $miles($arena->puntos) }}</b></div>
            <div class="metal-caja rounded-lg p-2"><span class="block text-xs text-gray-300">Liga</span><b class="text-lg {{ $liga['texto'] }}">{{ $liga['nombre'] }}</b></div>
            <div class="metal-caja rounded-lg p-2"><span class="block text-xs text-gray-300">Puesto</span><b class="text-lg">{{ $puesto ? $puesto . '.º' : '—' }}</b></div>
            <div class="metal-caja rounded-lg p-2"><span class="block text-xs text-gray-300">Ganadas / perdidas</span><b class="text-lg">{{ \App\Models\Personaje::ganadasPerdidas($arena->ganadas, $arena->perdidas) }}</b></div>
            <div class="metal-caja rounded-lg p-2 max-sm:col-span-2"><span class="block text-xs text-gray-300">Medallas</span><x-medallas :cuantas="$arena->medallas" class="text-lg" /></div>
        </div>
        @if ($sigue)
            <p class="mt-2 text-center text-xs text-gray-300">Te faltan {{ $miles($sigue['desde'] - $arena->puntos) }} puntos para la liga {{ $sigue['nombre'] }}.</p>
        @endif
    </div>

    <div class="grid grid-cols-3 gap-2">
        @foreach (\App\Livewire\Arena::PESTANAS as $clave => $nombre)
            <button type="button" wire:click="ver('{{ $clave }}')" class="{{ $boton }} !px-1 {{ $pestana === $clave ? 'from-emerald-500 to-emerald-800' : 'from-gray-600 to-gray-800' }}">{{ $nombre }}</button>
        @endforeach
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
                <p class="mt-1 flex items-center justify-center gap-3 font-bold">
                    <span class="{{ $cambio < 0 ? 'text-red-300' : 'text-emerald-300' }}">{{ $conSigno($cambio) }} puntos</span>
                    @if ($medallas = $resultado->medallasDe($personajeId))<x-medallas :cuantas="$medallas" />@endif
                </p>
                <div class="mt-3 flex flex-wrap justify-center gap-2">
                    @if ($resultado->daRevancha($personajeId))
                        <button type="button" wire:click="revancha({{ $resultado->id }})" wire:loading.attr="disabled" class="{{ $boton }} from-red-500 to-red-800">Revancha</button>
                    @endif
                    <button type="button" wire:click="cerrarResultado" wire:loading.attr="disabled" class="{{ $boton }} from-emerald-500 to-emerald-800">Volver a la Arena</button>
                </div>
            </div>
        </div>
    @elseif ($pestana === 'tienda')
        {{-- ===== Tienda: se paga con medallas ===== --}}
        <div class="metal-panel rounded-xl p-4" wire:key="tienda">
            <p class="mb-3 text-center text-sm text-gray-300">Cada pelea da medallas: {{ Arena::MEDALLAS['victoria'] }} si ganás, {{ Arena::MEDALLAS['derrota'] }} si perdés y {{ Arena::MEDALLAS['defensa'] }} cuando tu equipo gana defendiendo.</p>
            <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 sm:gap-3">
                @foreach (TiendaArena::PREMIOS + TiendaArena::cosmeticos() as $clave => $premio)
                    @php
                        $cosmetico = $premio['tipo'] ?? null;
                        $tiene = $cosmetico && in_array($clave, $comprados, true);
                        $detalle = match ($cosmetico ?? $clave) {
                            'gemas'  => TiendaArena::GEMAS_CADA_TIPO . ' de cada tipo, para la Herrería.',
                            'piedra' => 'Evita que se rompa lo que forjás.',
                            'cofre'  => "Un cofre de nivel {$personaje->nivel}.",
                            'titulo' => 'Título para debajo de tu nombre.',
                            'marco'  => 'Marco para tu foto.',
                            'aura'   => 'Aura para tu luchador y tu personaje.',
                        };
                    @endphp
                    <div class="metal-caja flex flex-col items-center gap-2 rounded-lg p-3 text-center" wire:key="premio-{{ $clave }}">
                        <div class="flex h-36 w-full items-center justify-center overflow-hidden">
                            @switch ($cosmetico ?? $clave)
                                @case('gemas') <img src="{{ asset('images/iconos/gema-equipo.png?v=2') }}" alt="" loading="lazy" class="h-20 object-contain [filter:drop-shadow(0_4px_4px_#000)]"> @break
                                @case('piedra') <img src="{{ asset('images/hallazgos/piedra.webp?v=2') }}" alt="" loading="lazy" class="h-20 object-contain [filter:drop-shadow(0_4px_4px_#000)]"> @break
                                @case('cofre') <img src="{{ asset('storage/posts/' . \App\Support\RecompensasTorre::cofre(max(1, $personaje->nivel))['imagen']) }}" alt="" loading="lazy" class="h-24 object-contain [filter:drop-shadow(0_4px_4px_#000)]"> @break
                                @case('titulo') <div><p class="font-bold">{{ $personaje->nombre }}</p><p class="titulo-puesto">{{ $premio['nombre'] }}</p></div> @break
                                @case('marco') <img src="{{ asset('storage/' . $personaje->fotoChat()) }}" alt="" class="h-20 w-20 rounded-full object-cover {{ $premio['clase'] }}"> @break
                                @case('aura')
                                    @if ($gif = $personaje->post?->gif)
                                        @php $factor = round(0.62 * \App\Models\Post::AURA_ALTO / max(\App\Models\Post::AURA_ALTO, \App\Models\Post::medidaAura($gif)['alto']), 2); @endphp
                                        <div class="self-end pb-1"><x-con-aura :aura="$premio['dibujo']" :gif="$gif" :factor="$factor" mini><img src="{{ asset('storage/' . $gif) }}" alt="" style="{{ \App\Models\Post::estiloGif($gif, $factor) }}" class="block max-w-none"></x-con-aura></div>
                                    @endif
                                    @break
                            @endswitch
                        </div>
                        <p class="font-bold leading-tight text-yellow-300">{{ $premio['nombre'] }}</p>
                        <p class="text-xs text-gray-300">{{ $detalle }}</p>
                        @if ($tiene)
                            <p class="mt-auto text-sm font-bold text-emerald-300">Ya lo tenés</p>
                            <p class="text-xs text-gray-300">Ponételo en Extras → Cosméticos.</p>
                        @else
                            <x-medallas :cuantas="$premio['medallas']" :tengo="$arena->medallas" class="mt-auto" />
                            <x-confirmar titulo="¿Cambiar tus medallas?" :texto="'Recibís: ' . e($premio['nombre']) . '.'" accion="canjear" :parametros="[$clave]" boton="Cambiar" color="from-emerald-500 to-emerald-800">
                                <button type="button" @disabled($arena->medallas < $premio['medallas']) class="{{ $boton }} w-full !py-1.5 from-emerald-500 to-emerald-800">Cambiar</button>
                            </x-confirmar>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @elseif ($pestana === 'ranking')
        @if ($campeon)
            <p class="metal-panel rounded-xl p-3 text-center font-bold" wire:key="campeon"><span class="titulo-puesto">Campeón de la Arena</span>: <span class="{{ $campeon->claseNombre() }}">{{ $campeon->nombre }}</span></p>
        @endif
        <div class="metal-panel rounded-xl p-3 sm:p-4" wire:key="ranking">
            <h3 class="mb-3 text-center text-lg font-bold text-yellow-300">Ranking de la Arena</h3>
            @if ($ranking->isEmpty())
                <p class="text-center text-sm text-gray-300">Todavía no peleó nadie. ¡Podés ser el primero!</p>
            @else
                <x-ranking :filas="$ranking" accion="verEquipo" />
                <p class="mt-3 text-center text-xs text-gray-300">Tocá a un jugador para ver su equipo y atacarlo.</p>
            @endif
        </div>
        @if ($viendo)
            {{-- El equipo de uno del ranking --}}
            @php $ligaSuya = Arena::liga((int) $viendo['arena']->puntos); $soyYo = $viendo['personaje']->id === $personaje->id; @endphp
            <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-2" wire:key="equipo-de-{{ $viendo['personaje']->id }}" wire:click.self="cerrarEquipo" @keydown.escape.window="$wire.cerrarEquipo()">
                <div class="metal-panel relative max-h-[94dvh] w-full max-w-lg overflow-y-auto rounded-xl p-3 sm:p-4" role="dialog" aria-label="Equipo de {{ $viendo['personaje']->nombre }}">
                    <button type="button" wire:click="cerrarEquipo" aria-label="Cerrar" class="metal-boton absolute right-2 top-2 z-10 h-9 w-9 rounded-md bg-gradient-to-b from-red-500 to-red-800 font-bold text-white">&times;</button>
                    <div class="mb-3 flex items-center gap-3 pr-11">
                        <img src="{{ asset('storage/' . $viendo['personaje']->fotoRanking()) }}" alt="" class="h-14 w-14 shrink-0 rounded-lg object-cover {{ $viendo['personaje']->claseMarco() }}">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-lg font-bold"><span class="{{ $viendo['personaje']->claseNombre() }}">{{ $viendo['personaje']->nombre }}</span></p>
                            <p class="text-xs font-bold {{ $ligaSuya['texto'] }}">{{ $miles($viendo['arena']->puntos) }} · {{ $ligaSuya['nombre'] }}</p>
                            <p class="text-xs text-gray-300">Poder <b class="{{ ! $soyYo && $viendo['poder'] > $lugares->sum('poder') ? 'text-red-300' : 'text-emerald-300' }}">{{ $miles($viendo['poder']) }}</b>{{ $soyYo ? '' : ' · el tuyo ' . $miles($lugares->sum('poder')) }}</p>
                        </div>
                    </div>
                    <div class="arena-escena arena-escena-rival" style="background-image:url('{{ asset('images/arena-piso.webp') }}')">
                        @foreach ($viendo['sets'] as $i => $set)
                            @php
                                $gif = $set['post']->gif ?: $set['post']->imagen;
                                [$x, $y] = [[73, 36], [29, 49], [73, 67], [29, 84], [73, 98]][$i]; // al revés que el propio: miran para el otro lado
                            @endphp
                            <div class="arena-lugar" style="left:{{ $x }}%;top:{{ $y }}%;z-index:{{ $y }}">
                                <div class="arena-luchador" title="{{ $set['post']->titulo }}">
                                    <span class="relative z-[1] block -scale-x-100"><img src="{{ asset('storage/' . $gif) }}" alt="{{ $set['post']->titulo }}" style="{{ \App\Models\Post::estiloGif($gif, 0.65) }}" class="block max-w-none"></span>
                                    <span class="arena-cartel">
                                        <x-icono-tipo :tipo="$set['post']->tipo ?: 'fisico'" tam="w-7 h-7" />
                                        <span class="leading-tight">
                                            <b class="block">Nv {{ $set['post']->nivel }}{{ $set['forja'] ? ' · +' . $set['forja'] : '' }}</b>
                                            <span class="block text-yellow-300">{{ $miles($set['poder']) }}</span>
                                        </span>
                                    </span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    @unless ($soyYo)
                        @if ($viendo['motivo'])
                            <p class="metal-caja mt-3 rounded-lg p-2 text-center text-sm font-bold text-gray-300">{{ $viendo['motivo'] }}</p>
                        @else
                            <button type="button" wire:click="pelear({{ $viendo['personaje']->id }})" wire:loading.attr="disabled" class="{{ $boton }} mt-3 w-full from-red-500 to-red-800 !text-base">
                                <span wire:loading.remove wire:target="pelear">Atacar</span><span wire:loading wire:target="pelear">Peleando…</span>
                            </button>
                            <p class="mt-2 text-center text-xs font-bold"><span class="text-emerald-300">+{{ $viendo['gana'] }}</span> si ganás · <span class="text-red-300">−{{ $viendo['pierde'] }}</span> si perdés · Peleas de hoy: {{ $quedan }}/{{ Arena::PELEAS_POR_DIA }}</p>
                        @endif
                    @endunless
                </div>
            </div>
        @endif
        <div class="metal-panel rounded-xl p-4" wire:key="premios">
            <h3 class="mb-2 text-lg font-bold text-yellow-300">Premios del lunes</h3>
            @foreach (['1.º' => ArenaSemana::PREMIOS[1], '2.º' => ArenaSemana::PREMIOS[2], '3.º' => ArenaSemana::PREMIOS[3], '4.º al 10.º' => ArenaSemana::PREMIOS[10], 'Los demás, con ' . ArenaSemana::PELEAS_RESTO . ' peleas' => ArenaSemana::PREMIO_RESTO] as $lugar => $premio)
                <div class="metal-caja mb-1.5 flex items-center gap-3 rounded-lg px-3 py-1 text-sm">
                    <b class="min-w-0 flex-1 text-gray-200">{{ $lugar }}</b>
                    @if ($premio['esmeraldas'])
                        <span class="flex items-center gap-1 font-bold"><img src="{{ asset('images/diamante.png?v=3') }}" alt="Esmeraldas" class="h-5 w-5"><span class="num-esmeralda">{{ $premio['esmeraldas'] }}</span></span>
                    @endif
                    <x-medallas :cuantas="$premio['medallas']" class="w-12" />
                </div>
            @endforeach
            <p class="mt-2 text-xs text-gray-300">Cuentan los que atacaron al menos una vez en la semana. El primero lleva el título «Campeón de la Arena» hasta el lunes siguiente. Después de los premios, los puntos de todos se acercan un poco a {{ $miles(Arena::PUNTOS) }}.</p>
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
            {{-- La formación sobre el piso de la arena. Se arrastra un luchador hasta el lugar de otro y se cambian entre ellos --}}
            <div class="arena-escena" style="background-image:url('{{ asset('images/arena-piso.webp') }}')"
                x-data="{
                    toque: null, de: null, a: null, dx: 0, dy: 0, arrastro: false,
                    baja(e, i) {
                        this.arrastro = false;
                        if (e.button) return;
                        const lugares = [...$el.querySelectorAll('[data-lugar]')].map(el => { const r = el.getBoundingClientRect(); return { x: r.x + r.width / 2, y: r.y + r.height / 2 }; });
                        this.toque = { i, x: e.clientX, y: e.clientY, lugares };
                    },
                    mueve(e) {
                        if (! this.toque) return;
                        this.dx = e.clientX - this.toque.x; this.dy = e.clientY - this.toque.y;
                        if (this.de === null && Math.hypot(this.dx, this.dy) < 8) return;
                        this.de = this.toque.i; this.arrastro = true;
                        const l = this.toque.lugares, x = l[this.de].x + this.dx, y = l[this.de].y + this.dy;
                        const cerca = l.map((p, i) => [Math.hypot(p.x - x, p.y - y), i]).sort((p, q) => p[0] - q[0])[0];
                        this.a = cerca[1] !== this.de && cerca[0] < 110 ? cerca[1] : null;
                    },
                    suelta(vale) {
                        if (vale && this.de !== null && this.a !== null) $wire.cambiarLugar(this.de, this.a);
                        this.toque = this.de = this.a = null;
                    },
                }"
                @pointermove.window="mueve($event)" @pointerup.window="suelta(true)" @pointercancel.window="suelta(false)" @dragstart.prevent
                @click.capture="if (arrastro) { $event.stopPropagation(); $event.preventDefault(); arrastro = false }">
                @foreach ($lugares as $i => $lugar)
                    @php
                        $gif = $lugar['post']->gif ?: $lugar['post']->imagen;
                        [$x, $y] = [[27, 36], [71, 49], [27, 67], [71, 84], [27, 98]][$i]; // dónde va el borde de abajo del cartel, en % de la escena
                    @endphp
                    <div wire:key="lugar-{{ $i }}" data-lugar="{{ $i }}" class="arena-lugar" style="left:{{ $x }}%;top:{{ $y }}%;z-index:{{ $y }}" @pointerdown="baja($event, {{ $i }})"
                        :class="{ 'arena-agarrado': de === {{ $i }}, 'arena-destino': a === {{ $i }}, 'arena-elegido': {{ $eligiendo === $i ? 'true' : 'false' }} }">
                        <button type="button" wire:click="elegirLugar({{ $i }})" class="arena-luchador" aria-label="Cambiar el set {{ $i + 1 }}: {{ $lugar['post']->titulo }}" :style="de === {{ $i }} ? `transform:translate(${dx}px,${dy}px)` : ''">
                            <img src="{{ asset('storage/' . $gif) }}" alt="{{ $lugar['post']->titulo }}" draggable="false" style="{{ \App\Models\Post::estiloGif($gif, 0.72) }}" class="block max-w-none">
                            <span class="arena-cartel">
                                <x-icono-tipo :tipo="$lugar['post']->tipo ?: 'fisico'" tam="w-7 h-7" class="pointer-events-none" />
                                <span class="text-left leading-tight">
                                    <b class="block">{{ $i + 1 }}.º · Nv {{ $lugar['post']->nivel }}</b>
                                    <span class="block {{ $lugar['prestado'] ? 'text-orange-300' : 'text-yellow-300' }}">{{ $lugar['prestado'] ? 'Prestado' : $miles($lugar['poder']) }}</span>
                                </span>
                            </span>
                        </button>
                    </div>
                @endforeach
            </div>
            <p class="mt-3 text-xs text-gray-300">Arrastrá un luchador hasta el lugar de otro para cambiar el orden en que pelean. Tocalo para ver su poder o elegir otro set. Este equipo también te defiende cuando no estás.</p>

            @if ($eligiendo !== null)
                <div class="mt-3 border-t-2 border-[#575e6a] pt-3" wire:key="elegir-{{ $eligiendo }}">
                    @php $lugar = $lugares[$eligiendo]; @endphp
                    <div class="metal-caja mb-3 flex items-center gap-3 rounded-lg p-3" wire:key="detalle-{{ $eligiendo }}">
                        <x-set-arena :set="Arena::resumen($lugar)" tam="w-14 h-14" class="shrink-0" />
                        <div class="min-w-0 flex-1 text-sm">
                            <p class="truncate font-bold">{{ $eligiendo + 1 }}.º · {{ $lugar['post']->titulo }}</p>
                            <p class="{{ $lugar['prestado'] ? 'text-orange-300' : 'text-gray-300' }}">{{ $lugar['prestado'] ? 'Prestado, sin mejoras' : "Partes +{$lugar['suman']}" }}</p>
                            <p class="text-gray-300">Nivel +{{ $lugar['nivel'] }}</p>
                            <span class="mt-1 flex flex-wrap gap-1">
                                <x-icono-tipo :tipo="$lugar['post']->tipo ?: 'fisico'" tam="w-7 h-7" class="cursor-pointer" />
                                @foreach (Arena::poderesDe($lugar) as $poder)<x-icono-poder :poder="$poder" tam="w-7 h-7" class="cursor-pointer" />@endforeach
                            </span>
                        </div>
                    </div>
                    <p class="mb-2 font-bold text-yellow-300">Elegí el set {{ $eligiendo + 1 }}</p>
                    <p class="mb-2 text-xs text-gray-300">Cada uno pelea con el poder de sus 3 partes (rareza, + y bonus de set) más el del nivel del set: si lo mejorás en la Herrería, ya cuenta.</p>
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
                        <li wire:key="historial-{{ $fila->id }}" class="flex gap-1.5">
                            <button type="button" wire:click="verResultado({{ $fila->id }})" class="metal-caja flex min-w-0 flex-1 items-center gap-2 rounded-lg p-2 text-left max-sm:flex-wrap max-sm:gap-y-0.5 text-sm hover:brightness-125">
                                <b class="w-20 shrink-0 max-sm:flex-1 {{ $gane ? 'text-emerald-300' : 'text-red-300' }}">{{ $gane ? 'Ganaste' : 'Perdiste' }}</b>
                                <span class="min-w-0 flex-1 truncate max-sm:order-last max-sm:flex-none max-sm:w-full">{{ $ataque ? ($fila->es_revancha ? 'Tu revancha contra' : 'Atacaste a') : ($fila->es_revancha ? 'Su revancha:' : 'Te atacó') }} <b>{{ ($ataque ? $fila->defensor : $fila->atacante)?->nombre ?? 'un jugador' }}</b></span>
                                <span class="shrink-0 font-bold">{{ $ataque ? "{$ga} a {$gb}" : "{$gb} a {$ga}" }}</span>
                                <span class="w-8 shrink-0 text-right font-bold {{ $cambio < 0 ? 'text-red-300' : 'text-emerald-300' }}">{{ $conSigno($cambio) }}</span>
                            </button>
                            @if ($fila->daRevancha($personajeId))
                                <button type="button" wire:click="revancha({{ $fila->id }})" wire:loading.attr="disabled" class="{{ $boton }} shrink-0 !px-3 !py-1 from-red-500 to-red-800">Revancha</button>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    @endif
</div>
