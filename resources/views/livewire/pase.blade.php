{{-- Pase de batalla: arriba el nivel y la compra del premium; abajo los niveles de costado, con el premio premium arriba y el normal abajo --}}
@php
    use App\Support\PaseBatalla;
    $nivel = $pase->nivel();
    $completo = $nivel >= PaseBatalla::NIVELES;
    $enNivel = $completo ? PaseBatalla::PUNTOS_POR_NIVEL : $pase->puntos % PaseBatalla::PUNTOS_POR_NIVEL;
    $pendientes = count($pase->pendientes());
    $falta = max(0, PaseBatalla::PRECIO - (int) $personaje->diamante);
    $nombreEquipo = \App\Support\Equipamiento::TODOS[PaseBatalla::equipamiento(PaseBatalla::temporada())]['nombre'];
    $nombreMascota = \App\Support\Mascota::TODAS[PaseBatalla::mascota(PaseBatalla::temporada())]['nombre'];
    $nivelEquipo = \App\Support\Botin::nivelDeZona(max(PaseBatalla::NIVEL_EQUIPO, (int) $personaje->nivel));
    // [equipo|mascota => [nivel => cómo se muestra]]: el primer premio de esos niveles de la premium
    $destacados = ['equipo' => [], 'mascota' => []];
    foreach (array_keys(PaseBatalla::GRANDES['premium']) as $n) {
        $primero = PaseBatalla::premios('premium', $n)[0];
        if (isset($destacados[$primero['tipo']])) {
            $destacados[$primero['tipo']][$n] = PaseBatalla::describir($primero, $personaje);
        }
    }
    $textoDias = $dias === 1 ? 'Queda 1 día' : "Quedan {$dias} días";
@endphp
<div class="mx-auto max-w-4xl space-y-3 text-white max-lg:px-11">
    <div class="metal-panel rounded-xl border-yellow-600 p-3 sm:p-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="flex items-center gap-2 text-2xl font-bold text-yellow-300 [text-shadow:0_2px_0_#000]"><x-icono-seccion nombre="pase" /> Pase de batalla</h2>
            <span class="panel-dato">{{ PaseBatalla::nombreTemporada(PaseBatalla::temporada()) }} · {{ $textoDias }}</span>
        </div>
        <p class="mt-1 text-sm text-gray-300">Ganá peleas para sumar puntos y subir de nivel. Cada nivel tiene un premio, y cada 5 niveles uno grande: tocalos para verlos. Todos los meses empieza un pase nuevo.</p>

        <div class="mt-3 flex items-center gap-3">
            <div class="pase-nivel {{ $nivel ? 'pase-nivel-listo' : '' }} !w-12 !h-12 !text-xl shrink-0">{{ $nivel }}</div>
            <div class="flex-1 min-w-0">
                <div class="flex justify-between gap-2 text-xs font-bold">
                    <span>Nivel {{ $nivel }} de {{ PaseBatalla::NIVELES }}</span>
                    <span class="text-yellow-300">{{ $completo ? '¡Pase completo!' : $enNivel . ' / ' . PaseBatalla::PUNTOS_POR_NIVEL . ' puntos' }}</span>
                </div>
                <div class="mt-1 h-3.5 overflow-hidden rounded border border-black bg-black/70">
                    <div class="h-full bg-gradient-to-b from-yellow-300 to-amber-600" style="width: {{ $enNivel / PaseBatalla::PUNTOS_POR_NIVEL * 100 }}%"></div>
                </div>
            </div>
        </div>

        {{-- Lo mejor de la fila Premium de este mes: tocándolo se ve cada cosa --}}
        <div class="metal-caja mt-3 rounded-lg p-2 text-center">
            <p class="text-sm font-bold text-yellow-300">Completando el Premium de este mes</p>
            <div class="mt-1 flex flex-wrap items-start justify-center gap-x-5 gap-y-2 text-xs font-bold">
                <span class="flex flex-col items-center gap-0.5">
                    <span class="flex">
                        @foreach ($destacados['equipo'] as $n => $pieza)
                            <button type="button" wire:click="ver('premium', {{ $n }})" title="{{ $pieza['nombre'] }}" aria-label="Ver {{ $pieza['nombre'] }}" class="pase-ver"><img src="{{ asset($pieza['imagen']) }}" alt="" loading="lazy" class="h-10 w-10 object-contain"></button>
                        @endforeach
                    </span>
                    Equipamiento {{ $nombreEquipo }} completo, Épico, nivel {{ $nivelEquipo }}
                </span>
                @foreach ($destacados['mascota'] as $n => $mascota)
                <button type="button" wire:click="ver('premium', {{ $n }})" title="{{ $mascota['nombre'] }}" class="pase-ver flex flex-col items-center gap-0.5">
                    <img src="{{ asset($mascota['imagen']) }}" alt="" loading="lazy" class="h-10 w-10 object-contain">
                    Mascota {{ $nombreMascota }}, Épica, nivel {{ $nivelEquipo }}
                </button>
                @endforeach
                <span class="flex flex-col items-center gap-0.5">
                    <img src="{{ asset('images/diamante.png?v=3') }}" alt="" class="h-10 w-10 object-contain">
                    Recuperás las {{ PaseBatalla::PRECIO }} esmeraldas
                </span>
            </div>
        </div>

        <div class="mt-3 flex flex-wrap items-center justify-center gap-2">
            @if ($pase->premium)
                <span class="metal-etiqueta border-yellow-400 rounded px-3 py-1.5 text-sm font-extrabold text-yellow-300 bg-black/50">⭐ Pase Premium activo</span>
            @elseif ($falta)
                <button type="button" disabled class="boton-metal boton-oro">Pase Premium · <img src="{{ asset('images/diamante.png?v=3') }}" alt="esmeraldas" class="h-4"> {{ PaseBatalla::PRECIO }}</button>
                <span class="text-xs text-gray-300">Te faltan {{ number_format($falta, 0, ',', '.') }} esmeraldas</span>
            @else
                @php
                    $textoCompra = 'Cuesta ' . PaseBatalla::PRECIO . ' esmeraldas y vale solo para este mes (' . mb_strtolower($textoDias) . '). '
                        . ($nivel ? "También recibís los premios premium de los {$nivel} niveles que ya alcanzaste." : 'Abre todos los premios de la fila Premium.');
                @endphp
                <x-confirmar titulo="¿Comprar el Pase Premium?" :texto="$textoCompra" accion="comprarPremium" boton="Comprar" color="from-yellow-500 to-amber-800">
                    <button type="button" wire:loading.attr="disabled" class="boton-metal boton-oro">Pase Premium · <img src="{{ asset('images/diamante.png?v=3') }}" alt="esmeraldas" class="h-4"> {{ PaseBatalla::PRECIO }}</button>
                </x-confirmar>
            @endif
            @if ($pendientes)
                <button type="button" wire:click="reclamarTodo" wire:loading.attr="disabled" class="boton-metal boton-verde">Reclamar todo ({{ $pendientes }})</button>
            @endif
        </div>
    </div>

    @if ($anterior)
        <div class="metal-caja border-green-500 rounded-lg p-3 flex flex-wrap items-center justify-center gap-3 text-sm">
            <span>Te quedaron {{ count($anterior->pendientes()) }} premios del pase de {{ PaseBatalla::nombreTemporada($anterior->temporada) }}. Podés reclamarlos hasta fin de mes.</span>
            <button type="button" wire:click="reclamarAnterior" wire:loading.attr="disabled" class="boton-metal boton-verde">Reclamar</button>
        </div>
    @endif

    {{-- Los niveles: se corre de costado y arranca en el que va --}}
    <div class="metal-panel rounded-xl p-2">
        <div class="flex">
            <div class="pase-pistas shrink-0">
                <span class="text-yellow-300">Premium</span><span></span><span class="text-sky-200">Normal</span>
            </div>
            <div class="pase-tira" x-data x-init="$nextTick(() => { const n = $el.querySelector('[data-actual]'); if (n) $el.scrollLeft = n.offsetLeft - $el.clientWidth / 2 + n.offsetWidth / 2 })">
                @for ($n = 1; $n <= PaseBatalla::NIVELES; $n++)
                    <div wire:key="pase-{{ $n }}" class="pase-columna {{ $n % PaseBatalla::NIVEL_GRANDE === 0 ? 'pase-grande' : '' }}" @if ($n === max(1, $nivel)) data-actual @endif>
                        @foreach (PaseBatalla::PISTAS as $pista)
                            @php
                                $premios = array_map(fn ($p) => PaseBatalla::describir($p, $personaje), PaseBatalla::premios($pista, $n));
                                $listo = $pase->puedeReclamar($pista, $n);
                                $cobrado = $pase->reclamado($pista, $n);
                            @endphp
                            @if ($pista === 'normal')
                                <div class="pase-camino {{ $n <= $nivel ? 'pase-camino-listo' : '' }}"><span class="pase-nivel {{ $n <= $nivel ? 'pase-nivel-listo' : '' }}">{{ $n }}</span></div>
                            @endif
                            {{-- Tocar un premio lo muestra; se cobra con su botón Reclamar --}}
                            <div class="pase-premio pase-{{ $pista }} {{ $listo ? 'pase-listo' : '' }} {{ $cobrado ? 'pase-cobrado' : '' }}">
                                <span class="flex items-start justify-center gap-1.5">
                                    @foreach ($premios as $i => $premio)
                                        <button type="button" wire:click="ver('{{ $pista }}', {{ $n }}, {{ $i }})" title="{{ $premio['nombre'] }}" aria-label="Nivel {{ $n }}, {{ $pista }}: ver {{ $premio['nombre'] }}" class="pase-ver flex flex-col items-center">
                                            <img src="{{ asset($premio['imagen']) }}" alt="" loading="lazy" class="icono-pixel object-contain {{ count($premios) > 2 ? 'w-6 h-6' : 'w-9 h-9' }}">
                                            <span class="max-w-[4rem] text-center text-[10px] leading-tight font-bold">{{ $premio['corto'] }}</span>
                                        </button>
                                    @endforeach
                                </span>
                                @if ($cobrado)
                                    <span class="pase-marca text-green-400"><i class="fa-solid fa-check"></i></span>
                                @elseif ($listo)
                                    <button type="button" wire:click="reclamar('{{ $pista }}', {{ $n }})" wire:loading.attr="disabled" aria-label="Reclamar nivel {{ $n }}, {{ $pista }}: {{ implode(' + ', array_column($premios, 'nombre')) }}" class="pase-reclamar">Reclamar</button>
                                @elseif ($pista === 'premium' && ! $pase->premium)
                                    <span class="pase-marca text-gray-300"><i class="fa-solid fa-lock"></i></span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endfor
            </div>
        </div>
    </div>

    <div class="metal-panel rounded-xl p-3">
        <h3 class="mb-2 text-center font-bold text-yellow-300">Puntos por cada victoria</h3>
        <div class="grid grid-cols-[repeat(auto-fit,minmax(9.5rem,1fr))] gap-1.5 text-xs">
            @foreach ([
                ['expedicion', 'Expedición', PaseBatalla::puntos('explorar', 5) . ' a ' . PaseBatalla::puntos('explorar', 15)], ['guerra', 'PvP', PaseBatalla::PUNTOS['pvp']],
                ['misiones', 'Misión', PaseBatalla::PUNTOS['mision']], ['torre', 'Piso de la Torre', PaseBatalla::PUNTOS['torre']],
                ['caza', 'Caza', PaseBatalla::PUNTOS['caza']], ['mazmorra', 'Mazmorra', PaseBatalla::PUNTOS['mazmorra']],
                ['mazmorra', 'Jefe de mazmorra', PaseBatalla::PUNTOS_JEFE_MAZMORRA], ['jefe', 'Jefe de la semana', PaseBatalla::PUNTOS['jefe']],
            ] as [$icono, $nombre, $puntos])
                <div class="flex items-center gap-2 rounded border border-black bg-black/40 px-2 py-1">
                    <x-icono-seccion :nombre="$icono" class="!w-6 !h-6 shrink-0" />
                    <span class="min-w-0 flex-1 leading-tight">{{ $nombre }}</span><b class="text-yellow-300">{{ $puntos }}</b>
                </div>
            @endforeach
        </div>
    </div>

    {{-- El premio que tocó, como se vería en el inventario --}}
    @if ($abierto)
        <x-tarjeta-premio :premio="$abierto" :personaje="$personaje" cerrar="cerrarPremio" wire:key="premio-{{ $abierto['pista'] }}-{{ $abierto['nivel'] }}"
            :detalle="'Nivel ' . $abierto['nivel'] . ' del pase, ' . ($abierto['pista'] === 'premium' ? 'Premium' : 'Normal')" />
    @endif
</div>
