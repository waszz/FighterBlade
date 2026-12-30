@php
    use App\Models\Caza as CazaModel;
    use App\Support\Botin;
    use App\Support\CanjeCaza;
    use App\Support\PoderBatalla;

    $boton = 'metal-boton font-bold rounded-lg text-white bg-gradient-to-b disabled:opacity-50 disabled:cursor-not-allowed';
    $fondo = asset('storage/posts/' . ($ciudad->gif ?? ''));
    $formatoTiempo = fn ($s) => $s >= 3600 ? floor($s / 3600) . 'h ' . floor($s % 3600 / 60) . 'm' : floor($s / 60) . 'm ' . ($s % 60) . 's';
    $colorRareza = ['comun' => 'text-gray-200', 'rara' => 'text-sky-300', 'legendaria' => 'text-yellow-300'];
    $miles = fn ($n) => number_format($n, 0, ',', '.');
@endphp

<div class="text-white p-4 max-lg:px-11 max-w-3xl mx-auto space-y-4"
     x-init="setInterval(() => recup = Math.max(0, Math.ceil(finRecup - Date.now() / 1000)), 500)"
     x-data="{
        recup: {{ $recuperacion }},
        finRecup: Date.now() / 1000 + {{ $recuperacion }},
        fmt(s) { s = Math.max(0, s); const h = Math.floor(s / 3600), m = Math.floor(s % 3600 / 60), x = s % 60;
                 return h > 0 ? `${h}h ${m}m` : `${m}m ${String(x).padStart(2, '0')}s`; }
     }">

    <x-aviso-recuperacion />

    {{-- Encabezado: cacerías que quedan y trofeos --}}
    <div class="metal-panel rounded-xl border border-emerald-600 p-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="text-center sm:text-left">
                <h2 class="text-2xl font-bold text-emerald-300 [text-shadow:0_2px_0_#000]"><x-icono-seccion nombre="caza" class="align-middle" /> Cacería de Bestias</h2>
                <p class="text-sm text-gray-300">Seguí su rastro, vencela y quedate con sus trofeos.</p>
                <x-trofeos class="mt-2 justify-center sm:justify-start text-lg" :de="collect(CazaModel::TROFEOS)->map(fn ($t) => (int) $personaje->{$t['columna']})->all()" />
            </div>

            <div class="flex flex-col items-center sm:items-end gap-1">
                <p class="text-sm font-bold text-emerald-200">Cacerías: {{ $personaje->caza_cargas }}/{{ CazaModel::CARGAS_MAX }}</p>
                @if ($proximaCarga !== null)
                    <p class="text-xs text-gray-300">
                        Vuelve una en
                        <span wire:key="carga-{{ $proximaCarga }}" x-data="{ s: {{ $proximaCarga }} }" x-init="setInterval(() => { if (s > 0 && --s === 0) $wire.$refresh() }, 1000)"
                              x-text="fmt(s)">{{ $formatoTiempo($proximaCarga) }}</span>
                    </p>
                @endif
                <x-confirmar titulo="¿Comprar una cacería?" :texto="'Cuesta ' . CazaModel::COSTO_CARGA_DIAMANTES . ' esmeraldas.'" accion="comprarCarga" boton="Comprar" color="from-emerald-500 to-emerald-800">
                    <button type="button" class="{{ $boton }} px-3 py-1 text-xs from-purple-500 to-purple-800 flex items-center gap-1">
                        +1 cacería
                        <img src="{{ asset('images/diamante.png?v=3') }}" alt="Esmeraldas" class="h-4 w-4">
                        <span class="num-esmeralda">{{ CazaModel::COSTO_CARGA_DIAMANTES }}</span>
                    </button>
                </x-confirmar>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-2">
        @foreach (['caceria' => 'Cacería', 'canje' => 'Cambiar trofeos'] as $clave => $nombre)
            <button type="button" wire:click="ver('{{ $clave }}')" class="{{ $boton }} py-2 {{ $pestana === $clave ? 'from-emerald-500 to-emerald-800' : 'from-gray-600 to-gray-800' }}">{{ $nombre }}</button>
        @endforeach
    </div>

    @if ($pestana === 'canje')
        {{-- ===== Cambiar trofeos ===== --}}
        @php $costo = CanjeCaza::PARTES[$rareza]; $datosParte = $set ? CanjeCaza::parte($set, $parte, $rareza) : null; @endphp
        <div class="metal-panel rounded-xl p-4 space-y-4" wire:key="canje">
            <h3 class="text-lg font-bold text-yellow-300">La parte de set que elijas</h3>
            @if ($set)
                <div class="flex flex-col sm:flex-row gap-4">
                    <div class="mx-auto shrink-0 text-center">
                        <x-marco-parte wire:key="canje-{{ $set->id }}-{{ $parte }}-{{ $rareza }}" :tipo="$parte" :rareza="$datosParte['rareza']" :nivel="$set->nivel" vitrina class="mx-auto mb-3 h-32 w-32">
                            <img src="{{ asset('storage/posts/' . $datosParte['imagen']) }}" alt="{{ $datosParte['nombre'] }}">
                        </x-marco-parte>
                        <p class="max-w-[12rem] font-bold leading-tight">{{ $datosParte['nombre'] }}</p>
                        <p class="text-sm font-bold text-yellow-300">Poder +{{ $datosParte['stats']['poder'] }}</p>
                    </div>
                    <div class="min-w-0 flex-1 space-y-3">
                        <label class="block text-sm font-bold text-gray-300">Set
                            <select wire:model.live="setId" class="admin-campo mt-1">
                                @foreach ($sets as $opcion)
                                    <option value="{{ $opcion->id }}">Nivel {{ $opcion->nivel }} · {{ $opcion->titulo }}</option>
                                @endforeach
                            </select>
                        </label>
                        <div class="grid grid-cols-3 gap-1.5">
                            @foreach (CanjeCaza::TIPOS as $clave => $nombre)
                                <button type="button" wire:click="$set('parte', '{{ $clave }}')" class="{{ $boton }} py-1.5 text-[11px] sm:text-xs {{ $parte === $clave ? 'from-emerald-500 to-emerald-800' : 'from-gray-600 to-gray-800' }}">{{ $nombre }}</button>
                            @endforeach
                        </div>
                        <div class="grid grid-cols-2 gap-1.5">
                            @foreach (CanjeCaza::PARTES as $clave => $precio)
                                <button type="button" wire:click="$set('rareza', '{{ $clave }}')" class="metal-caja rounded-lg p-2 text-left {{ $rareza === $clave ? '!border-yellow-400' : '' }}">
                                    <span class="block text-xs font-bold {{ Botin::RAREZAS[$clave]['texto'] }}">{{ $clave === 'comun' ? 'Normal' : Botin::RAREZAS[$clave]['nombre'] }}</span>
                                    <x-trofeos :de="$precio" :tengo="$personaje" class="!gap-x-1.5 text-sm" />
                                </button>
                            @endforeach
                        </div>
                        <x-confirmar wire:key="cambiar-{{ $set->id }}-{{ $parte }}-{{ $rareza }}" titulo="¿Cambiar tus trofeos?" :texto="'Recibís ' . e($datosParte['nombre']) . ' (' . ($rareza === 'comun' ? 'normal' : mb_strtolower(Botin::RAREZAS[$rareza]['nombre'])) . ').'" accion="canjear" :parametros="['parte']" boton="Cambiar" color="from-emerald-500 to-emerald-800">
                            <button type="button" @disabled(! CazaModel::tieneTrofeos($personaje, $costo)) class="{{ $boton }} mt-3 w-full py-2.5 from-emerald-500 to-emerald-800">Cambiar</button>
                        </x-confirmar>
                    </div>
                </div>
            @else
                <p class="text-gray-300">Todavía no hay sets de tu nivel.</p>
            @endif
        </div>

        <div class="grid gap-3 sm:grid-cols-3">
            @foreach (CanjeCaza::PREMIOS as $clave => $premio)
                @php
                    [$imagen, $detalle] = match ($clave) {
                        'gemas'   => [asset('images/iconos/gema-equipo.png?v=2'), CanjeCaza::GEMAS_CADA_TIPO . ' de cada tipo, para la Herrería.'],
                        'cofre'   => [asset('storage/posts/' . \App\Support\RecompensasTorre::cofre($personaje->nivel)['imagen']), "Un cofre de nivel {$personaje->nivel}."],
                        'mascota' => [\App\Support\Mascota::dibujo(CanjeCaza::MASCOTA), 'Épica y Rastreadora. Solo se consigue acá.'],
                    };
                    $nombrePremio = $clave === 'mascota' ? \App\Support\Mascota::TODAS[CanjeCaza::MASCOTA]['nombre'] : $premio['nombre'];
                @endphp
                <div class="metal-panel rounded-xl p-3 flex flex-col items-center text-center gap-2">
                    <img src="{{ $imagen }}" alt="" loading="lazy" class="h-24 object-contain [filter:drop-shadow(0_4px_4px_#000)]">
                    <p class="font-bold text-yellow-300 leading-tight">{{ $nombrePremio }}</p>
                    <p class="text-xs text-gray-300">{{ $detalle }}</p>
                    <x-trofeos :de="$premio['costo']" :tengo="$personaje" class="mt-auto justify-center text-sm" />
                    <x-confirmar titulo="¿Cambiar tus trofeos?" :texto="'Recibís: ' . e($nombrePremio) . '.'" accion="canjear" :parametros="[$clave]" boton="Cambiar" color="from-emerald-500 to-emerald-800">
                        <button type="button" @disabled(! CazaModel::tieneTrofeos($personaje, $premio['costo'])) class="{{ $boton }} w-full py-1.5 text-sm from-emerald-500 to-emerald-800">Cambiar</button>
                    </x-confirmar>
                </div>
            @endforeach
        </div>
    @elseif (! $caza)
        {{-- ===== Antes de salir: las bestias y la preparación ===== --}}
        <div class="metal-panel rounded-xl p-3 sm:p-4" wire:key="bestias" x-data="{ cual: @js(array_rand(CazaModel::BESTIAS)) }">
            <div class="caza-escena" style="--fondo:url('{{ $fondo }}')">
                @foreach (CazaModel::BESTIAS as $clave => $bestia)
                    <template x-if="cual === '{{ $clave }}'">
                        <div>
                            <div class="mazmorra-placa"><b style="color:{{ $bestia['color'] }}">{{ $bestia['nombre'] }}</b>
                                <span class="block text-xs text-gray-300">{{ ($vencidas[$clave] ?? 0) ? 'La venciste ' . $vencidas[$clave] . ($vencidas[$clave] == 1 ? ' vez' : ' veces') : 'Todavía no la venciste' }}</span></div>
                            <img src="{{ CazaModel::imagen($clave) }}" alt="{{ $bestia['nombre'] }}" class="caza-bestia" style="--luz:{{ $bestia['color'] }}">
                        </div>
                    </template>
                @endforeach
            </div>
            <div class="mt-3 grid grid-cols-5 gap-1.5 sm:gap-2">
                @foreach (CazaModel::BESTIAS as $clave => $bestia)
                    <button type="button" x-on:click="cual = '{{ $clave }}'" class="caza-ficha" x-bind:class="cual === '{{ $clave }}' && 'caza-ficha-elegida'" style="--luz:{{ $bestia['color'] }}" title="{{ $bestia['nombre'] }}">
                        <img src="{{ CazaModel::imagen($clave, '') }}" alt="{{ $bestia['nombre'] }}" loading="lazy">
                    </button>
                @endforeach
            </div>
        </div>

        <div class="metal-panel rounded-xl p-4 space-y-3" wire:key="preparacion">
            <h3 class="text-lg font-bold text-yellow-300">Preparate</h3>
            <div class="grid gap-3 sm:grid-cols-2">
                @foreach ([
                    ['carnada', 'Carnada', CazaModel::COSTO_CARNADA . ' peces', $peces, CazaModel::COSTO_CARNADA, 'Vienen bestias más raras: ' . CazaModel::RAREZAS['rara']['carnada'] . '% rara y ' . CazaModel::RAREZAS['legendaria']['carnada'] . '% legendaria (sin carnada, ' . CazaModel::RAREZAS['rara']['chance'] . '% y ' . CazaModel::RAREZAS['legendaria']['chance'] . '%).'],
                    ['trampa', 'Trampa', CazaModel::COSTO_TRAMPA . ' hierbas', $personaje->hierbas, CazaModel::COSTO_TRAMPA, 'La bestia pierde ' . CazaModel::TRAMPA . '% de Poder de Batalla.'],
                ] as [$campo, $nombre, $pide, $tiene, $hacen, $texto])
                    <label class="metal-caja rounded-lg p-3 flex items-start gap-3 {{ $tiene < $hacen ? 'opacity-60' : 'cursor-pointer' }} {{ $$campo ? '!border-yellow-400' : '' }}">
                        <img src="{{ CazaModel::icono($campo) }}" alt="" class="h-12 w-12 shrink-0">
                        <span class="min-w-0 flex-1">
                            <span class="flex items-center justify-between gap-2 font-bold">{{ $nombre }} <input type="checkbox" wire:model.live="{{ $campo }}" @disabled($tiene < $hacen) class="h-5 w-5 rounded border-black bg-black/60 text-emerald-500"></span>
                            <span class="block text-xs text-gray-300">{{ $texto }}</span>
                            <span class="block text-xs font-bold {{ $tiene < $hacen ? 'text-red-400' : 'text-emerald-300' }}">Gasta {{ $pide }} (tenés {{ $miles($tiene) }})</span>
                        </span>
                    </label>
                @endforeach
            </div>
            <p class="text-xs {{ $rastreadora ? 'text-emerald-300' : 'text-gray-300' }}">
                {{ $rastreadora ? "🐾 {$personaje->mascota->nombre} va a oler una pista en cada paso." : '🐾 Con una mascota Rastreadora puesta (Gato Ninja, Tigrillo, Halcón Rojo, Águila Esmeralda u Ojo Errante) sabés cómo va a salir una pista de cada paso.' }}
            </p>
            <button type="button" wire:click="salir" wire:loading.attr="disabled" wire:target="salir" x-bind:disabled="recup > 0" @disabled($personaje->caza_cargas < 1)
                    class="{{ $boton }} w-full py-3 text-lg from-emerald-500 to-emerald-800">{{ $personaje->caza_cargas < 1 ? 'No te quedan cacerías' : 'Salir a cazar' }}</button>
        </div>
    @else
        {{-- ===== En la cacería ===== --}}
        @php
            $enRastro = $caza->estado === 'rastro';
            $info = $caza->bestiaInfo();
            $porcentaje = $caza->porcentajePoder();
        @endphp
        <div class="metal-panel rounded-xl p-3 sm:p-4 space-y-4" wire:key="caceria-{{ $caza->id }}">
            <div class="caza-escena" style="--fondo:url('{{ $fondo }}')">
                <div class="mazmorra-placa">
                    @if ($enRastro)
                        <b class="text-yellow-300">Paso {{ $caza->paso + 1 }} de {{ CazaModel::PASOS }}</b>
                    @else
                        <b style="color:{{ $info['color'] }}">{{ $info['nombre'] }}</b>
                        <span class="block text-xs font-bold {{ $colorRareza[$caza->rareza] }}">{{ $caza->rarezaInfo()['nombre'] }} · Nivel {{ $caza->nivel }}</span>
                    @endif
                </div>
                @if ($enRastro)
                    {{-- Entre la niebla, cada vez más cerca --}}
                    <img wire:key="sombra-{{ $caza->paso }}" src="{{ CazaModel::imagen($caza->bestia, '') }}" alt="" class="caza-bestia caza-sombra" style="--cerca:{{ .55 + .13 * $caza->paso }};--niebla:{{ 4 - $caza->paso }}px">
                    <div class="caza-niebla"></div>
                @else
                    <img src="{{ CazaModel::imagen($caza->bestia) }}" alt="{{ $info['nombre'] }}" class="caza-bestia caza-aparece {{ $caza->rareza === 'comun' ? '' : 'caza-' . $caza->rareza }}" style="--luz:{{ $info['color'] }}">
                @endif
            </div>

            {{-- El camino: lo que ya pasó en cada paso --}}
            <div class="caza-camino">
                @for ($i = 0; $i < CazaModel::PASOS; $i++)
                    @php $paso = $caza->elegidas[$i] ?? null; @endphp
                    <div class="caza-paso {{ $paso ? ($paso['ruido'] ? 'caza-paso-mal' : ($paso['bien'] ? 'caza-paso-bien' : '')) : ($enRastro && $i === $caza->paso ? 'caza-paso-actual' : '') }}" @if ($paso) title="{{ CazaModel::relato($paso) }}" @endif>
                        @if ($paso)<img src="{{ CazaModel::icono($paso['ruido'] ? 'ruido' : $paso['tipo']) }}" alt="">@else<span>{{ $i + 1 }}</span>@endif
                    </div>
                @endfor
            </div>

            {{-- Con cuánto Poder va a pelear --}}
            <div class="metal-caja rounded-lg p-3">
                <div class="flex items-center justify-between text-sm font-bold"><span>Poder de la bestia</span><span class="{{ $porcentaje < 100 ? 'text-emerald-300' : ($porcentaje > 100 ? 'text-red-400' : 'text-white') }}">{{ $porcentaje }}%</span></div>
                <div class="caza-barra"><i style="width:{{ min(100, $porcentaje / 1.32) }}%;background:{{ $porcentaje > 100 ? '#ef4444' : '#22c55e' }}"></i></div>
                <p class="mt-1.5 text-xs text-gray-300">
                    @if ($caza->trampa)<span class="text-emerald-300">Trampa −{{ CazaModel::TRAMPA }}%.</span> @endif
                    @if ($caza->heridas)<span class="text-emerald-300">Herida −{{ $caza->heridas }}%.</span> @endif
                    @if ($caza->ruidos)<span class="text-red-300">Furiosa +{{ $caza->ruidos * CazaModel::RUIDO }}%, y deja {{ $caza->ruidos }} {{ $caza->ruidos === 1 ? 'garra' : 'garras' }} más.</span> @endif
                    @if (! $caza->trampa && ! $caza->heridas && ! $caza->ruidos)Elegí bien las pistas para que llegue herida. @endif
                </p>
            </div>

            @if ($ultimo)
                <p wire:key="ultimo-{{ $caza->paso }}" class="caza-relato text-center font-bold {{ $ultimo['ruido'] ? 'text-red-300' : ($ultimo['bien'] ? 'text-emerald-300' : 'text-gray-300') }}">{{ CazaModel::relato($ultimo) }}</p>
            @elseif ($enRastro)
                <p class="text-center italic text-gray-300">{{ $info['rastro'] }}</p>
            @endif

            @if ($enRastro)
                <div class="grid gap-3 sm:grid-cols-3" wire:key="pistas-{{ $caza->paso }}">
                    @foreach ($pistas as $i => $pista)
                        <button type="button" wire:click="seguir({{ $caza->paso }}, {{ $i }})" wire:loading.attr="disabled" wire:target="seguir" class="caza-pista {{ $pista['huele'] === null ? '' : ($pista['huele'] ? 'caza-pista-buena' : 'caza-pista-mala') }}">
                            <img src="{{ CazaModel::icono($pista['tipo']) }}" alt="">
                            <span class="min-w-0 flex-1 sm:flex-none">
                                <b class="block text-white">{{ $pista['nombre'] }}</b>
                                <span class="block text-xs text-gray-300">{{ $pista['texto'] }}</span>
                                <span class="mt-1 block text-xs font-bold text-yellow-300">{{ $pista['bien'] === 100 ? 'Siempre sale bien' : $pista['bien'] . '% de salir bien' }}{{ $pista['hiere'] ? " · −{$pista['hiere']}% de Poder" : ' · premio' }}</span>
                                @if ($pista['huele'] !== null)
                                    <span class="mt-1 block text-xs font-bold {{ $pista['huele'] ? 'text-emerald-300' : 'text-red-300' }}">🐾 {{ $pista['huele'] ? 'Tu mascota dice que sí' : 'Tu mascota dice que no' }}</span>
                                @endif
                            </span>
                        </button>
                    @endforeach
                </div>
                <div class="text-center">
                    <x-confirmar titulo="¿Dejar la cacería?" texto="La bestia se escapa y no recuperás la cacería ni lo que gastaste." accion="abandonar" boton="Dejar"><button type="button" class="text-xs text-gray-300 underline hover:text-white">Dejar la cacería</button></x-confirmar>
                </div>
            @else
                @php $poderBestia = PoderBatalla::total($caza->stats(true)); @endphp
                <div class="grid grid-cols-2 gap-3 text-center">
                    <div class="metal-caja rounded-lg p-2"><p class="text-xs text-gray-300">Su Poder de Batalla</p><p class="text-xl font-extrabold text-white">⚔️ {{ $miles($poderBestia) }}</p></div>
                    <div class="metal-caja rounded-lg p-2"><p class="text-xs text-gray-300">Si le ganás</p><x-trofeos :de="$caza->trofeosAlGanar()" class="justify-center text-lg" /></div>
                </div>
                <button type="button" wire:click="enfrentar" x-bind:disabled="recup > 0" class="{{ $boton }} w-full py-3 text-lg from-red-500 to-red-800">⚔️ Pelear</button>
                @if ($caza->estado === 'encontrada')
                    <div class="text-center">
                        <x-confirmar titulo="¿Dejarla ir?" texto="La bestia se escapa y no recuperás la cacería ni lo que gastaste." accion="abandonar" boton="Dejarla ir"><button type="button" class="text-xs text-gray-300 underline hover:text-white">Dejarla ir</button></x-confirmar>
                    </div>
                @endif
            @endif
        </div>
    @endif
</div>
