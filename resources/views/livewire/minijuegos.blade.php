{{-- Los minijuegos (App\Support\Minijuegos). El tablero lo dibuja resources/js/minijuegos.js con lo que contesta el servidor --}}
@php
    use App\Support\Minijuegos;
    $cartas = ['forja', 'caza', 'torre', 'jefe', 'mazmorra', 'casino', 'ranking', 'alquimista', 'inventario', 'guerra', 'pase', 'comerciante'];
@endphp
<div>
    @if ($vista)
    @php $juego = $vista['juego']; @endphp
    <div wire:key="partida-{{ $partida }}" wire:ignore x-data="minijuego(@js($vista))" class="metal-panel mx-auto max-w-2xl rounded-xl p-3 text-center">
        <div class="flex items-center justify-between gap-2">
            <h3 class="flex items-center gap-2 font-bold text-yellow-300 [text-shadow:0_2px_0_#000]"><x-icono-seccion :nombre="$juego" class="!h-9 !w-9" /> {{ Minijuegos::JUEGOS[$juego]['nombre'] }} · Nivel {{ $vista['nivel'] }}</h3>
            <button type="button" wire:click="salir" class="boton-metal shrink-0">Salir</button>
        </div>
        @unless ($vista['premio'])<p class="mt-1 text-xs text-gray-400">Práctica: no da premios, pero si ganás podés abrir el nivel que sigue.</p>@endunless

        <div x-show="! final">
        @if ($juego === 'memoria')
            <p class="my-2 text-sm text-gray-200">Intentos que te quedan: <b class="text-yellow-300" x-text="v.errores"></b>. Se pierde uno al repetir una carta que no era.</p>
            <div class="mx-auto grid max-w-lg grid-cols-4 gap-2 {{ count($vista['cartas']) > 12 ? 'sm:grid-cols-6' : '' }}">
                @foreach ($vista['cartas'] as $i => $_)
                <button type="button" x-on:click="destapar({{ $i }})" :disabled="carta({{ $i }}) !== null" :aria-label="carta({{ $i }}) === null ? 'Carta {{ $i + 1 }} tapada' : 'Carta {{ $i + 1 }} destapada'"
                    class="metal-boton flex aspect-square items-center justify-center rounded-lg bg-gradient-to-b transition"
                    :class="v.hechas.includes({{ $i }}) ? 'from-green-700 to-green-950 opacity-60' : carta({{ $i }}) !== null ? 'from-slate-500 to-slate-800 border-yellow-400' : 'from-slate-800 to-slate-950 hover:brightness-125'">
                    <img x-show="carta({{ $i }}) === null" src="{{ asset('images/iconos/memoria.png?v=3') }}" alt="" class="h-3/5 w-3/5 object-contain opacity-60">
                    @foreach ($cartas as $n => $icono)
                    <template x-if="carta({{ $i }}) === {{ $n }}"><img src="{{ asset("images/iconos/{$icono}.png?v=3") }}" alt="" class="h-4/5 w-4/5 object-contain"></template>
                    @endforeach
                </button>
                @endforeach
            </div>
        @elseif ($juego === 'ganzuas')
            <p class="my-2 text-sm text-gray-200">Elegí la posición y girá. Cuanto más gira la cerradura, más cerca estás. Si no abre, perdés una ganzúa.</p>
            <div class="flex items-center justify-center gap-4 text-sm font-bold">
                <span class="flex items-center gap-1" :aria-label="`${v.abiertas} de ${v.trabas} trabas abiertas`"><template x-for="n in v.trabas"><span class="h-4 w-4 rounded-full border-2 border-black" :class="n <= v.abiertas ? 'bg-green-500' : 'bg-slate-600'"></span></template></span>
                <span>Ganzúas: <b class="text-yellow-300" x-text="v.ganzuas"></b></span>
            </div>
            <svg viewBox="0 0 220 175" class="mx-auto mt-2 w-full max-w-sm" role="img" aria-label="Cerradura">
                <path d="M20 110a90 90 0 0 1 180 0" fill="none" stroke="#1e293b" stroke-width="16"/><path d="M20 110a90 90 0 0 1 180 0" fill="none" stroke="#94a3b8" stroke-width="1.5" stroke-dasharray="1.5 7.9"/>
                {{-- Las posiciones ya probadas en esta traba (dentro de un svg no andan los template de Alpine) --}}
                @for ($i = 0; $i < max(Minijuegos::GANZUAS['ganzuas']); $i++)
                <circle x-show="v.pruebas[{{ $i }}]" :cx="110 - 90 * Math.cos((v.pruebas[{{ $i }}]?.angulo ?? 0) * Math.PI / 180)" :cy="110 - 90 * Math.sin((v.pruebas[{{ $i }}]?.angulo ?? 0) * Math.PI / 180)" r="7" stroke="#000" :fill="colorPrueba(v.pruebas[{{ $i }}]?.gira)"/>
                @endfor
                <circle cx="110" cy="110" r="56" fill="#334155" stroke="#0b0f16" stroke-width="5"/><circle cx="110" cy="110" r="49" fill="#475569" stroke="#94a3b8" stroke-width="1.5"/>
                <g style="transform-origin:110px 110px;transition:transform .45s" :style="`transform: rotate(${giro * .9}deg)`"><circle cx="110" cy="110" r="32" fill="#1e293b" stroke="#facc15" stroke-width="2.5"/><path d="M110 92a9 9 0 0 1 5 16.5l4 20h-18l4-20a9 9 0 0 1 5-16.5z" fill="#020617"/></g>
                <g :style="`transform-origin: 110px 110px; transform: rotate(${angulo - 90}deg)`"><path d="M110 108V14" stroke="#0b0f16" stroke-width="8" stroke-linecap="round"/><path d="M110 108V14" stroke="#e2e8f0" stroke-width="4" stroke-linecap="round"/></g>
            </svg>
            <input type="range" min="0" max="180" step="1" x-model.number="angulo" :disabled="ocupado" aria-label="Posición de la ganzúa" class="w-full max-w-sm accent-yellow-400">
            <div class="mt-2 flex justify-center gap-2">
                <button type="button" x-on:click="angulo = Math.max(0, angulo - 1)" :disabled="ocupado" class="boton-metal" aria-label="Un poco a la izquierda">◀</button>
                <button type="button" x-on:click="girar()" :disabled="ocupado" class="boton-metal boton-oro px-8">Girar</button>
                <button type="button" x-on:click="angulo = Math.min(180, angulo + 1)" :disabled="ocupado" class="boton-metal" aria-label="Un poco a la derecha">▶</button>
            </div>
        @elseif ($juego === 'reflejos')
            <p class="my-2 text-sm text-gray-200">Tocá el botón (o la barra espaciadora) cuando la marca esté en la zona verde.</p>
            <p class="text-sm font-bold">Ronda <span class="text-yellow-300" x-text="`${v.ronda} de ${v.rondas}`"></span> · Errores que podés tener: <span class="text-yellow-300" x-text="v.errores"></span></p>
            <div x-on:keydown.space.window.prevent="$event.repeat || tocar()" class="metal-caja relative mx-auto mt-4 h-14 max-w-lg overflow-hidden rounded-lg !bg-[#07090d]">
                <span class="absolute inset-y-0 bg-gradient-to-b from-green-400 to-green-700" :style="`left:${v.zona}%;width:${v.ancho}%`"></span>
                <span class="absolute inset-y-0 w-1.5 -translate-x-1/2 border-x border-black" :class="golpe === 'bien' ? 'bg-green-200' : golpe === 'mal' ? 'bg-red-500' : 'bg-yellow-300'" :style="`left:${marca}%`"></span>
            </div>
            <button type="button" x-on:pointerdown.prevent="tocar()" :disabled="golpe !== null" class="boton-metal boton-oro mt-4 w-full max-w-xs touch-manipulation !py-4 text-lg">¡Ahora!</button>
        @else
            <p class="my-2 text-sm text-gray-200">Hay una combinación secreta de {{ $vista['largo'] }} runas. Tocá runas para armar la fila y después <b>Probar</b>: cada una te dice si acertaste.</p>
            <ul class="flex flex-wrap items-center justify-center gap-x-4 gap-y-1 text-xs font-bold">
                @foreach (['bien' => 'En su lugar', 'esta' => 'Está, pero va en otro lugar', 'no' => 'No está'] as $marca => $texto)
                <li class="flex items-center gap-1.5"><span class="runa h-8 w-7" data-marca="{{ $marca }}"><x-runa :n="0" /></span> {{ $texto }}</li>
                @endforeach
            </ul>
            <div class="mt-3 md:flex md:items-center md:justify-center md:gap-5">
            <div class="runas-altar mx-auto w-fit max-w-full shrink-0 rounded-xl px-3 py-3 md:mx-0">
                <template x-for="fila in v.pruebas.length + v.intentos" :key="fila">
                    <div class="flex justify-center gap-1.5 py-0.5" :class="fila - 1 > v.pruebas.length && 'opacity-40'">
                        <template x-for="i in v.largo" :key="i">
                            <button type="button" x-on:click="fila - 1 === v.pruebas.length && sacar(i - 1)" :disabled="fila - 1 !== v.pruebas.length" class="runa runa-lugar h-14 w-12" :style="`--i:${i}`" :data-marca="celda(fila - 1, i - 1).marca"
                                :class="{ 'runa-turno': fila - 1 === v.pruebas.length && i - 1 === prueba.length }"
                                :aria-label="celda(fila - 1, i - 1).runa === undefined ? 'Lugar vacío' : @js(Minijuegos::NOMBRES_RUNAS)[celda(fila - 1, i - 1).runa] + ({ bien: ': en su lugar', esta: ': va en otro lugar', no: ': no está' }[celda(fila - 1, i - 1).marca] ?? ': tocá para sacarla')"
                                x-html="$root.querySelector(`template[data-runa='${celda(fila - 1, i - 1).runa ?? 'vacia'}']`).innerHTML"></button>
                        </template>
                    </div>
                </template>
            </div>
            <div class="md:max-w-[17rem]">
            <p class="mt-2 text-sm text-gray-200">Te quedan <b class="text-yellow-300" x-text="v.intentos"></b> <span x-text="v.intentos === 1 ? 'intento' : 'intentos'"></span>. @if ($vista['pistas'])<span class="text-violet-200"><b>Pistas:</b> {{ implode(' ', $vista['pistas']) }}</span>@endif</p>
            <div class="mx-auto mt-3 flex max-w-md flex-wrap justify-center gap-2">
                @foreach (range(0, $vista['runas'] - 1) as $n)
                <button type="button" x-on:click="poner({{ $n }})" class="runa runa-poner flex w-14 flex-col items-center gap-0.5 text-[11px] font-bold" :data-marca="sabe({{ $n }})"><span class="h-14 w-12"><x-runa :n="$n" /></span> {{ Minijuegos::NOMBRES_RUNAS[$n] }}</button>
                <template data-runa="{{ $n }}"><x-runa :n="$n" /></template>
                @endforeach
                <template data-runa="vacia"><x-runa /></template>
            </div>
            <div class="mt-3 flex justify-center gap-2">
                <button type="button" x-on:click="sacar(prueba.length - 1)" :disabled="ocupado || ! prueba.length" class="boton-metal disabled:opacity-50">Borrar</button>
                <button type="button" x-on:click="probar()" :disabled="ocupado || prueba.length !== v.largo" class="boton-metal boton-oro w-full max-w-[14rem] disabled:opacity-50">Probar</button>
            </div>
            </div>
            </div>
        @endif
            <p class="mt-3 min-h-5 text-sm font-bold text-sky-200" role="status" x-text="dicho"></p>
        </div>

        {{-- El final --}}
        <template x-if="final">
            <div class="mx-auto max-w-sm py-3">
                <p class="text-2xl font-extrabold [text-shadow:0_2px_0_#000]" :class="final.gano ? 'text-green-400' : 'text-red-400'" x-text="final.gano ? '¡Ganaste!' : 'Perdiste'"></p>
                @if ($juego === 'runas')
                <div class="mt-2 text-sm" x-show="! final.gano">La combinación era: <span class="mt-1 flex justify-center gap-1"><template x-for="(r, j) in v.clave ?? []" :key="j"><span class="runa h-14 w-12" x-html="$root.querySelector(`template[data-runa='${r}']`).innerHTML"></span></template></span></div>
                @endif
                <ul class="mt-3 space-y-2 text-left">
                    <template x-for="(p, i) in final.premios" :key="i">
                        <li class="metal-caja flex items-center gap-3 rounded-lg p-2"><img :src="@js(asset('')) + p.imagen" alt="" class="h-10 w-10 object-contain"><span class="flex-1 leading-tight"><b class="block text-sm" x-text="p.nombre"></b><span class="text-xs text-gray-300" x-text="p.da"></span></span><span x-show="p.nuevo" class="rounded bg-green-700 px-1.5 py-0.5 text-[11px] font-bold">Nuevo</span></li>
                    </template>
                </ul>
                <p class="mt-3 text-sm text-gray-200" x-show="final.exp"><span x-text="`+${final.exp?.exp} de experiencia`"></span> <b class="text-green-400" x-show="final.exp?.subio" x-text="`· ¡Nivel ${final.exp?.nivel} de la profesión!`"></b></p>
                <p class="mt-1 text-sm font-bold text-yellow-300" x-show="final.abre" x-text="`Abriste el nivel ${final.abre}`"></p>
                <button type="button" x-ref="final" wire:click="salir" class="boton-metal boton-oro mt-4 w-full">Continuar</button>
            </div>
        </template>
    </div>
    @else
    <div wire:key="lista">
        <p class="mb-3 text-center text-sm text-gray-300">Cada juego da premio {{ Minijuegos::PREMIOS_POR_DIA }} veces por día. Después podés practicar todo lo que quieras.</p>
        <div class="grid gap-3 sm:grid-cols-2">
            @foreach (Minijuegos::JUEGOS as $juego => $datos)
            @php $a = $avance[$juego]; @endphp
            <section wire:key="juego-{{ $juego }}-{{ $a['nivel'] }}" x-data="{ nivel: {{ $a['nivel'] }}, profesion: '{{ $datos['profesiones'][0] }}', premios: @js(collect($datos['profesiones'])->mapWithKeys(fn ($p) => [$p => array_map(fn ($n) => Minijuegos::premioTexto($juego, $n, $p), range(1, Minijuegos::NIVEL_MAXIMO))])) }" class="metal-panel flex flex-col rounded-xl p-3">
                <div class="flex items-center gap-3">
                    <x-icono-seccion :nombre="$juego" class="shrink-0 !h-16 !w-16" />
                    <div class="min-w-0 leading-tight">
                        <h3 class="text-lg font-bold text-yellow-300 [text-shadow:0_2px_0_#000]">{{ $datos['nombre'] }}</h3>
                        <p class="text-sm text-gray-300">{{ $datos['texto'] }}</p>
                    </div>
                </div>
                <div class="mt-3 flex items-center justify-between gap-2 text-sm">
                    <span class="flex items-center gap-2">
                        <button type="button" x-on:click="nivel--" :disabled="nivel <= 1" class="boton-metal !px-2 disabled:opacity-40" aria-label="Nivel anterior">◀</button>
                        <b>Nivel <span x-text="nivel">{{ $a['nivel'] }}</span></b>
                        <button type="button" x-on:click="nivel++" :disabled="nivel >= {{ $a['nivel'] }}" class="boton-metal !px-2 disabled:opacity-40" aria-label="Nivel siguiente">▶</button>
                    </span>
                    <span class="text-xs text-gray-400">{{ $a['nivel'] === Minijuegos::NIVEL_MAXIMO ? 'Todos los niveles abiertos' : 'Ganá para abrir el ' . ($a['nivel'] + 1) }}</span>
                </div>
                @if (count($datos['profesiones']) > 1)
                <div class="mt-2 flex items-center gap-2 text-sm">Premio de:
                    @foreach ($datos['profesiones'] as $p)
                    <button type="button" x-on:click="profesion = '{{ $p }}'" class="boton-metal !px-2 text-xs" :class="profesion === '{{ $p }}' && 'boton-oro'">{{ $p === 'herrero' ? 'Herrero' : 'Pescador' }}</button>
                    @endforeach
                </div>
                @endif
                <p class="mt-2 text-sm text-gray-200">Premio: <b x-text="premios[profesion][nivel - 1]"></b>. Suma experiencia de {{ mb_strtolower(collect($datos['profesiones'])->map(fn ($p) => \App\Support\Actividades::PROFESIONES[$p]['nombre'])->implode(' o ')) }}.</p>
                <div class="mt-auto grid gap-2 pt-3 grid-cols-2">
                    @if ($a['jugando'])
                    <button type="button" wire:click="seguir('{{ $juego }}')" class="boton-metal boton-oro">Seguir tu partida</button>
                    <button type="button" wire:click="dejar('{{ $juego }}')" class="boton-metal">Dejarla</button>
                    @else
                    <button type="button" x-on:click="$wire.empezar('{{ $juego }}', nivel, true, profesion)" wire:loading.attr="disabled" @disabled(! $a['quedan']) class="boton-metal boton-oro disabled:opacity-50">{{ $a['quedan'] ? "Jugar ({$a['quedan']} de " . Minijuegos::PREMIOS_POR_DIA . ')' : 'Mañana hay más' }}</button>
                    <button type="button" x-on:click="$wire.empezar('{{ $juego }}', nivel, false, profesion)" wire:loading.attr="disabled" class="boton-metal">Practicar</button>
                    @endif
                </div>
            </section>
            @endforeach
        </div>
    </div>
    @endif
</div>
