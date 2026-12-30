<div class="p-4 space-y-6 text-white">

    {{-- ⚠️ Aviso para menores --}}
    <div class="metal-etiqueta bg-gradient-to-b from-red-700 to-red-900 p-3 rounded-lg border-l-4 border-l-red-400 text-sm text-center">
        ⚠️ Si sos menor de edad, <span class="font-bold text-yellow-300">NO OLVIDES consultar a tus padres</span> antes
        de realizar cualquier tipo de compra por internet.
    </div>

    {{-- Recarga diaria de esmeraldas (Personaje::recargarEsmeraldasDiarias): se hace sola al entrar al juego --}}
    @php
        $proximaRecarga = $personaje->proximaRecargaEsmeraldas();
        $segundosRecarga = $proximaRecarga ? max(0, $proximaRecarga->timestamp - now()->timestamp) : 0;
    @endphp
    <div class="metal-panel p-3 rounded-xl border-emerald-500 text-center text-sm space-y-1">
        <h2 class="text-lg font-bold text-emerald-300 flex items-center justify-center gap-2">
            <img src="{{ asset('images/diamante.png?v=3') }}" alt="" class="h-5 w-5"> Recarga diaria de esmeraldas
        </h2>
        <p class="text-gray-300">Cada 24 horas, si tenés menos de {{ \App\Models\Personaje::ESMERALDAS_DIARIAS }}, al entrar al juego se te completan hasta {{ \App\Models\Personaje::ESMERALDAS_DIARIAS }}.</p>
        @if ($segundosRecarga > 0)
            <p class="font-bold text-yellow-300"
               x-data="{ fin: Date.now() / 1000 + {{ $segundosRecarga }}, s: {{ $segundosRecarga }} }"
               x-init="const t = setInterval(() => { s = Math.max(0, Math.ceil(fin - Date.now() / 1000)); if (s <= 0) clearInterval(t); }, 1000)">
                Próxima recarga: <span x-text="s > 0 ? String(Math.floor(s / 3600)).padStart(2, '0') + ':' + String(Math.floor(s % 3600 / 60)).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0') : 'disponible (volvé a entrar)'">{{ gmdate('H:i:s', $segundosRecarga) }}</span>
            </p>
        @elseif ((int) $personaje->diamante >= \App\Models\Personaje::ESMERALDAS_DIARIAS)
            <p class="font-bold text-emerald-300">Tenés {{ \App\Models\Personaje::ESMERALDAS_DIARIAS }} o más: cuando bajes de {{ \App\Models\Personaje::ESMERALDAS_DIARIAS }}, la recarga ya está disponible.</p>
        @else
            <p class="font-bold text-emerald-300">Disponible: se te da al volver a entrar al juego.</p>
        @endif
    </div>



    <div class="metal-panel p-4 rounded-xl border-yellow-500 space-y-4">
        <h2 class="text-xl font-bold text-center text-yellow-400">💰 Comprar Oro</h2>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-center">
            @foreach ($costos as $cantidad => $costo)
            <div class="metal-caja p-3 rounded-lg border-yellow-600">
                <p class="text-yellow-300 text-lg font-bold flex justify-center items-center gap-2">
                    <img src="{{ asset('images/oro.png?v=3') }}" alt="Oro" class="h-5 w-5">
                    {{ number_format($cantidad, 0, ',', '.') }} Oro
                </p>
                <p class="text-white text-sm">Costo: <img src="{{ asset('images/diamante.png?v=3') }}" alt="Esmeraldas" class="inline-block h-4 w-4 align-[-0.2em]"> <span class="font-bold bg-gradient-to-r from-[#6ee7b7] via-[#34d399] to-[#10b981] bg-clip-text text-transparent [filter:drop-shadow(1px_1px_0_#000)]">{{ number_format($costo, 0, ',', '.')
                        }}</span></p>
                <button wire:click="comprarOro({{ $cantidad }})"
                    class="metal-boton mt-2 px-3 py-1 bg-gradient-to-b from-green-500 to-green-800 text-white font-bold rounded disabled:opacity-50">Comprar</button>
            </div>
            @endforeach
        </div>
    </div>


    {{-- Gemas para forjar en la Herrería (App\Support\Gemas) --}}
    <div class="metal-panel p-4 rounded-xl border-purple-500 space-y-4">
        <div class="text-center">
            <h2 class="text-xl font-bold text-purple-300 [text-shadow:0_2px_0_#000]">Gemas para la Herrería</h2>
            <p class="mt-1 text-sm text-gray-300">Se gastan al forjar: cada parte usa las de su tipo y los anillos, las de Accesorio. También caen en las expediciones, las da el jefe de la semana y salen en el Casino.</p>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-center">
            @foreach (\App\Support\Gemas::TIPOS as $tipoGema => $datosGema)
            <div wire:key="gema-{{ $tipoGema }}" class="metal-caja p-3 rounded-lg {{ $datosGema['borde'] }}">
                <x-gema :tipo="$tipoGema" class="!w-11 !h-11" />
                <h4 class="font-bold {{ $datosGema['texto'] }}">{{ $datosGema['nombre'] }}</h4>
                <p class="text-xs text-gray-400">Tenés {{ number_format(\App\Support\Gemas::tiene($personaje, $tipoGema), 0, ',', '.') }}</p>
                <div class="mt-2 space-y-1.5">
                    @foreach (\App\Support\Gemas::PAQUETES as $cantidadGemas => $costoGemas)
                    <button wire:click="comprarGemas('{{ $tipoGema }}', {{ $cantidadGemas }})" wire:loading.attr="disabled" @disabled($personaje->diamante < $costoGemas)
                        class="metal-boton w-full flex items-center justify-between px-3 py-1.5 rounded text-sm font-bold text-white bg-gradient-to-b from-green-500 to-green-800 disabled:opacity-50">
                        <span>×{{ $cantidadGemas }}</span>
                        <span class="flex items-center gap-1"><img src="{{ asset('images/diamante.png?v=3') }}" alt="Esmeraldas" class="h-4 w-4">{{ number_format($costoGemas, 0, ',', '.') }}</span>
                    </button>
                    @endforeach
                </div>
            </div>
            @endforeach
        </div>
    </div>


    {{-- ✨ Cosméticos: efectos de chat, efectos de nombre y auras (catálogo en App\Support\Cosmeticos) --}}
    @php
        $tiposCos = \App\Support\Cosmeticos::TIPOS;
        $heroes = \App\Support\Cosmeticos::heroes();
        if (! $heroes) unset($tiposCos['heroe']); // sin los dibujos, la pestaña no va
        $alas = array_filter(\App\Support\Cosmeticos::alas(), fn ($a, $claveAlas) => empty($a['exclusivo']) || in_array($claveAlas, $cosmeticosComprados, true), ARRAY_FILTER_USE_BOTH);
        if (! $alas) unset($tiposCos['alas']);
        $tipoCos = $tiposCos[$tipoCosmetico] ?? $tiposCos['chat'];
        $equipadoCos = $personaje->{$tipoCos['columna']};
        $postPreview = $personaje->postDeCombate();
        $gifPreview = $postPreview?->gif ?? $personaje->post?->gif;
        // Los personajes gigantes se achican en la vista previa para que entren con su aura
        $factorPreview = round(0.8 * \App\Models\Post::AURA_ALTO / max(\App\Models\Post::AURA_ALTO, \App\Models\Post::medidaAura($gifPreview)['alto']), 2);
    @endphp
    {{-- En el celular la sección es un botón que abre los cosméticos a pantalla completa (así no hay que bajar tanto);
         en PC se ve siempre --}}
    <div x-data="{ abierto: false }">
    <button type="button" x-show="! abierto" @click="abierto = true"
        class="metal-boton lg:hidden w-full flex items-center justify-between gap-3 px-4 py-3 rounded-xl border-fuchsia-500 text-left bg-gradient-to-b from-[#1c2533] to-[#0a0e14]">
        <span>
            <span class="block text-xl font-bold text-fuchsia-300 [text-shadow:0_2px_0_#000]">✨ Cosméticos</span>
            <span class="block text-xs text-gray-300">{{ collect($tiposCos)->pluck('titulo')->implode(' · ') }}</span>
        </span>
        <i class="fa-solid fa-chevron-right text-fuchsia-300"></i>
    </button>
    <div :class="abierto ? 'fixed inset-0 z-50 overflow-y-auto rounded-none' : 'hidden lg:block rounded-xl'"
        class="metal-panel p-4 border-fuchsia-500 space-y-4">
        <div class="relative">
            {{-- Volver (solo celular) --}}
            <button type="button" @click="abierto = false" aria-label="Volver"
                class="lg:hidden absolute left-0 top-0 w-8 h-8 flex items-center justify-center rounded-full border-2 border-black text-white
                       bg-gradient-to-b from-red-600 to-red-900 shadow-[0_2px_0_#000]">
                <i class="fa-solid fa-arrow-left text-sm"></i>
            </button>
            <h2 class="text-xl font-bold text-center text-fuchsia-300 [text-shadow:0_2px_0_#000]">✨ Cosméticos</h2>
        </div>

        {{-- Pestañas --}}
        <div class="flex flex-wrap justify-center gap-2">
            @foreach ($tiposCos as $claveTipo => $datosTipo)
            <button wire:click="$set('tipoCosmetico', '{{ $claveTipo }}')"
                class="metal-boton px-4 py-1.5 rounded-lg text-sm font-bold {{ $tipoCosmetico === $claveTipo ? 'bg-gradient-to-b from-fuchsia-500 to-fuchsia-800 text-white' : 'bg-gradient-to-b from-[#2a3240] to-[#10141b] text-gray-300 hover:brightness-125' }}">
                {{ $datosTipo['icono'] }} {{ $datosTipo['titulo'] }}
            </button>
            @endforeach
        </div>
        <p class="text-center text-sm text-gray-300">{{ $tipoCos['descripcion'] }} {{ isset($tipoCos['como']) ? $tipoCos['como'] : (isset($tipoCos['gana']) ? 'Se ganan jugando y los podés poner o sacar cuando quieras.' : 'Se compran una vez y los podés poner o sacar cuando quieras.') }}</p>

        <div wire:key="cosmeticos-{{ $tipoCosmetico }}" class="grid grid-cols-2 lg:grid-cols-3 gap-2 sm:gap-3">
            @foreach (['heroe' => $heroes, 'alas' => $alas][$tipoCosmetico] ?? \App\Support\Cosmeticos::delTipo($tipoCosmetico) as $claveCos => $cos)
            @php
                $comprado = in_array($claveCos, $cosmeticosComprados, true);
                $puesto = $equipadoCos === $claveCos;
            @endphp
            <div class="metal-caja p-3 rounded-lg {{ $puesto ? 'border-fuchsia-400' : 'border-black' }} flex flex-col items-center gap-2 text-center">
                <h4 class="font-bold text-white">{{ $cos['nombre'] }}</h4>

                {{-- Vista previa --}}
                <div class="w-full {{ in_array($cos['tipo'], ['aura', 'alas'], true) ? 'h-48' : ($cos['tipo'] === 'heroe' ? 'h-40' : 'h-28') }} rounded-lg border-2 border-black bg-black/50 shadow-[inset_0_4px_10px_rgba(0,0,0,0.9)] flex items-center justify-center overflow-hidden px-3">
                    @if ($cos['tipo'] === 'chat')
                        <div class="max-w-[85%] text-left">
                            <p class="text-xs font-semibold text-white">{{ $personaje->nombre }}</p>
                            <div class="rounded-lg px-2.5 py-1.5 text-xs bg-gray-700 text-white {{ $cos['clase'] }}">¡Hola! ¿Quién se anima a pelear? ⚔️</div>
                        </div>
                    @elseif ($cos['tipo'] === 'ranking')
                        <div class="w-full flex items-center gap-2 p-2 rounded-lg border border-gray-600 bg-gray-800 text-left {{ $cos['clase'] }}">
                            <span class="text-yellow-400 font-extrabold">1°</span>
                            <img src="{{ asset('storage/' . $personaje->fotoRanking()) }}" alt="" class="w-9 h-9 rounded-full object-cover">
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-white truncate">{{ $personaje->nombre }}</p>
                                <p class="text-xs font-bold text-yellow-400">Nivel {{ $personaje->nivel }}</p>
                            </div>
                        </div>
                    @elseif ($cos['tipo'] === 'nombre')
                        <span class="text-2xl font-extrabold tracking-wide {{ $cos['clase'] }}">{{ $personaje->nombre }}</span>
                    @elseif ($cos['tipo'] === 'titulo')
                        <div>
                            <p class="text-sm font-bold text-white">{{ $personaje->nombre }}</p>
                            <p class="titulo-puesto text-sm">{{ $cos['nombre'] }}</p>
                        </div>
                    @elseif ($cos['tipo'] === 'marco')
                        <img src="{{ asset('storage/' . $personaje->fotoChat()) }}" alt="" class="w-16 h-16 rounded-full object-cover {{ $cos['clase'] }}">
                    @elseif ($cos['tipo'] === 'heroe')
                        <x-heroe :clave="$claveCos" class="h-36 w-32 {{ $comprado ? '' : 'heroe-cerrado' }}" />
                    @elseif ($cos['tipo'] === 'alas')
                        {{-- En su muñeco; si faltan los dibujos, solas --}}
                        @if (\App\Support\Muneco::hay())
                        <x-heroe :jugador="$personaje" sin-skin :alas="$cos['dibujo']" class="h-44 w-full" />
                        @else
                        <img src="{{ asset("storage/alas/{$cos['dibujo']}-mini.webp") }}" alt="" loading="lazy" class="max-h-full">
                        @endif
                    @else
                        @if ($gifPreview)
                        <div class="self-end pb-1">
                            <x-con-aura :aura="$cos['dibujo']" :gif="$gifPreview" :factor="$factorPreview" mini><img src="{{ asset('storage/' . $gifPreview) }}" alt="" style="{{ \App\Models\Post::estiloGif($gifPreview, $factorPreview) }}" class="block max-w-none"></x-con-aura>
                        </div>
                        @endif
                    @endif
                </div>

                @if ($comprado)
                    @if ($puesto)
                        <span class="text-xs font-bold text-fuchsia-300">✔ Puesto</span>
                        <button wire:click="quitarCosmetico('{{ $cos['tipo'] }}')"
                            class="metal-boton w-full px-3 py-1 rounded text-white text-sm font-bold bg-gradient-to-b from-gray-500 to-gray-800">
                            Quitar
                        </button>
                    @else
                        <span class="text-xs font-bold text-emerald-300">{{ ! empty($cos['exclusivo']) ? 'Solo tuyo' : (isset($cos['precio']) ? 'Comprado' : 'Ganado') }}</span>
                        <button wire:click="equiparCosmetico('{{ $claveCos }}')"
                            class="metal-boton w-full px-3 py-1 rounded text-white text-sm font-bold bg-gradient-to-b from-fuchsia-500 to-fuchsia-800">
                            Poner
                        </button>
                    @endif
                @elseif (! isset($cos['precio']))
                    <p class="text-xs text-gray-300">{{ \App\Support\Cosmeticos::comoSeGana($cos) }}</p>
                @else
                    <div class="font-bold text-sm"><img src="{{ asset('images/diamante.png?v=3') }}" alt="Esmeraldas" class="inline-block h-4 w-4 align-[-0.2em]"> <span class="font-bold bg-gradient-to-r from-[#6ee7b7] via-[#34d399] to-[#10b981] bg-clip-text text-transparent [filter:drop-shadow(1px_1px_0_#000)]">{{ number_format($cos['precio'], 0, ',', '.') }}</span></div>
                    <button wire:click="comprarCosmetico('{{ $claveCos }}')" wire:loading.attr="disabled"
                        class="metal-boton w-full px-3 py-1 rounded text-white text-sm font-bold bg-gradient-to-b from-green-500 to-green-800 disabled:opacity-50">
                        Comprar
                    </button>
                @endif
            </div>
            @endforeach
        </div>
    </div>
    </div>

    {{-- Mascotas por esmeraldas (App\Support\Mascota::EXTRAS) --}}
    <div class="metal-panel p-4 mt-6 rounded-xl border-amber-500 space-y-4">
        <div class="text-center">
            <h2 class="text-xl font-bold text-amber-300 [text-shadow:0_2px_0_#000]">Mascotas</h2>
            <p class="mt-1 text-sm text-gray-300">Te acompañan en la ciudad y suman Poder de Batalla. Además, puesta, cada una te ayuda en las expediciones con lo que dice en verde. También salen peleando. En las expediciones: {{ \App\Support\Mascota::nombres('expedicion') }}. En el jefe de la semana: {{ \App\Support\Mascota::nombres('jefe') }}.</p>
        </div>
        @php $suNivel = \App\Support\Botin::nivelDeZona((int) $personaje->nivel); @endphp
        <div class="metal-caja mx-auto max-w-md rounded-lg p-3 text-center">
            <label for="nivel-mascota" class="block font-bold text-amber-300">¿De qué nivel la querés?</label>
            <div class="mt-2 flex items-center justify-center gap-2">
                <button type="button" wire:click="$set('nivelMascota', {{ $nivelMascota - 5 }})" @disabled($nivelMascota <= 5) aria-label="Menos nivel" class="metal-boton h-10 w-10 rounded bg-gradient-to-b from-slate-500 to-slate-800 text-lg font-bold text-white disabled:opacity-30">‹</button>
                <select id="nivel-mascota" wire:model.live="nivelMascota" class="admin-campo !w-44 text-center">
                    @foreach (range(5, 100, 5) as $nivel)
                    <option value="{{ $nivel }}">Nivel {{ $nivel }}{{ $nivel === $suNivel ? ' (el tuyo)' : '' }}</option>
                    @endforeach
                </select>
                <button type="button" wire:click="$set('nivelMascota', {{ $nivelMascota + 5 }})" @disabled($nivelMascota >= 100) aria-label="Más nivel" class="metal-boton h-10 w-10 rounded bg-gradient-to-b from-slate-500 to-slate-800 text-lg font-bold text-white disabled:opacity-30">›</button>
            </div>
            <p class="mt-2 text-xs text-gray-300">Cuestan lo mismo en todos los niveles, y cuanto más alto, más Poder.
                @if ($nivelMascota > $suNivel)<b class="text-orange-300">Vas a poder ponértela recién en el nivel {{ $nivelMascota }}: hasta entonces queda guardada.</b>@endif
            </p>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 text-center">
            @foreach (\App\Support\Mascota::enVenta() as $claveMascota => $oferta)
            @php $enVenta = new \App\Models\Objeto(\App\Support\Mascota::objeto($claveMascota, (int) $nivelMascota, $oferta['rareza'])); @endphp
            <div wire:key="mascota-{{ $claveMascota }}-{{ $nivelMascota }}" class="metal-caja p-3 rounded-lg">
                <div class="mascota-escena">
                    @if ($personaje->ciudadActual?->gif)
                    <img src="{{ asset('storage/posts/' . $personaje->ciudadActual->gif) }}" alt="" class="absolute inset-0 h-full w-full object-cover object-bottom">
                    @endif
                    <x-mascota :objeto="$enVenta" />
                </div>
                <h4 class="font-bold {{ \App\Support\Mascota::TODAS[$claveMascota]['texto'] }}">{{ $enVenta->nombre }}</h4>
                <p class="text-xs {{ \App\Support\Botin::RAREZAS[$oferta['rareza']]['texto'] }}">{{ $enVenta->etiqueta() }} · Nivel {{ $enVenta->nivel }} · Poder +{{ \App\Support\PoderBatalla::total($enVenta->stats) }}</p>
                {{-- Lo que hace en las expediciones --}}
                @if ($habilidad = \App\Support\Exploracion::habilidad($enVenta))
                <p class="mt-1 text-xs text-gray-300"><b class="text-green-400">{{ $habilidad['nombre'] }}:</b> {{ $habilidad['porcentaje'] }}% más de chance de {{ $habilidad['texto'] }}</p>
                @endif
                @php $alcanza = $personaje->diamante >= $oferta['precio']; $precioMascota = number_format($oferta['precio'], 0, ',', '.'); @endphp
                @if ($alcanza)
                <x-confirmar :titulo="'¿Comprar ' . $enVenta->nombre . '?'" :texto="'De nivel ' . $nivelMascota . '. Cuesta <b>' . $precioMascota . ' esmeraldas</b> y va a tu inventario.' . ($nivelMascota > $suNivel ? '<br><b>Te la vas a poder poner recién en el nivel ' . $nivelMascota . '.</b>' : '')" accion="comprarMascota" :parametros="[$claveMascota, (int) $nivelMascota]" boton="Comprar" color="from-green-500 to-green-800">
                    <x-slot:arriba><img src="{{ asset('storage/posts/' . $enVenta->imagen) }}" alt="" class="mx-auto my-2 h-24 w-24 object-contain"></x-slot:arriba>
                    <button type="button" wire:loading.attr="disabled" class="metal-boton mt-2 w-full flex items-center justify-center gap-2 px-3 py-1.5 rounded text-sm font-bold text-white bg-gradient-to-b from-green-500 to-green-800 disabled:opacity-50">
                        Comprar <span class="flex items-center gap-1"><img src="{{ asset('images/diamante.png?v=3') }}" alt="Esmeraldas" class="h-4 w-4">{{ $precioMascota }}</span>
                    </button>
                </x-confirmar>
                @else
                <button type="button" disabled title="No tenés suficientes esmeraldas" class="metal-boton mt-2 w-full flex items-center justify-center gap-2 px-3 py-1.5 rounded text-sm font-bold text-white bg-gradient-to-b from-green-500 to-green-800 disabled:opacity-50">
                    Comprar <span class="flex items-center gap-1"><img src="{{ asset('images/diamante.png?v=3') }}" alt="Esmeraldas" class="h-4 w-4">{{ $precioMascota }}</span>
                </button>
                @endif
            </div>
            @endforeach
        </div>
    </div>

    {{-- Pociones de Poder por esmeraldas --}}

    <div class="metal-panel p-4 mt-6 rounded-xl border-red-500 space-y-4">
        <h2 class="text-xl font-bold text-red-400 text-center">🧪 Pociones de Poder</h2>
        <div wire:key="extra-{{ $reloadExtra}}">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-center">
                @forelse ($superPociones as $pocion)
                @php
                $stats = is_string($pocion->stats) ? json_decode($pocion->stats, true) : ($pocion->stats ?? []);
                $usosTotales = $stats['usos_totales'] ?? 1;
                $usosRestantes = $stats['usos_restantes'] ?? $usosTotales;
                @endphp

                <div class="metal-caja p-3 rounded-lg border-red-600">
                    <h4 class="text-pink-300 font-bold text-lg mb-2">{{ $pocion->nombre }}</h4>
                    <img src="{{ asset('images/' . $pocion->imagen) }}" alt="{{ $pocion->nombre }}"
                        class="w-20 h-20 mx-auto rounded mb-2">
                    <p class="text-xs text-white mb-1">Nivel: {{ $pocion->nivel }}</p>
                    <p class="text-xs text-pink-400 mb-1">Usos: {{ $usosRestantes }}/{{ $usosTotales }}</p>
                    <p class="text-xs text-gray-300 italic mb-2">{{ $pocion->descripcion }}</p>

                    <div class="font-bold text-sm mb-2"><img src="{{ asset('images/diamante.png?v=3') }}" alt="Esmeraldas" class="inline-block h-4 w-4 align-[-0.2em]"> <span class="font-bold bg-gradient-to-r from-[#6ee7b7] via-[#34d399] to-[#10b981] bg-clip-text text-transparent [filter:drop-shadow(1px_1px_0_#000)]">{{ number_format($pocion->precio) }}</span></div>

                    <button wire:click="comprarSuperPocion({{ $pocion->id }})"
                        class="metal-boton mt-1 px-3 py-1 bg-gradient-to-b from-green-500 to-green-800 text-white font-bold rounded w-full text-sm disabled:opacity-50">
                        Comprar
                    </button>
                </div>
                @empty
                <p class="col-span-3 text-center text-gray-400 italic">No hay pociones de poder disponibles.</p>
                @endforelse
            </div>
        </div>
    </div>

@if (session('mensaje'))
<div wire:key="aviso-{{ uniqid() }}" class="fixed top-4 right-4 z-[100] max-w-xs w-full"
    x-data="{ show: true }"
    x-init="setTimeout(() => show = false, 3000)"
    x-show="show"
    x-transition:enter="transition ease-out duration-300"
    x-transition:enter-start="opacity-0 translate-x-8"
    x-transition:enter-end="opacity-100 translate-x-0"
    x-transition:leave="transition ease-in duration-200"
    x-transition:leave-start="opacity-100 translate-x-0"
    x-transition:leave-end="opacity-0 translate-x-8">

    <div
        class="relative px-4 py-3 rounded-lg shadow-2xl text-white w-full border-l-4
            {{ session('error') ? 'bg-red-600 border-red-300' : 'bg-green-600 border-green-300' }}">

        <div class="flex items-center gap-3 pr-5">
            <i class="fas {{ session('error') ? 'fa-times-circle' : 'fa-check-circle' }} text-xl"></i>
            <p class="text-sm font-semibold">{{ session('mensaje') }}</p>
        </div>

        <button @click="show = false"
            class="absolute top-1.5 right-2 text-white/70 hover:text-white transition text-sm">
            <i class="fas fa-times"></i>
        </button>
    </div>
</div>
@endif


<style>
@keyframes shake {
    0% { transform: translateX(0); }
    25% { transform: translateX(-6px); }
    50% { transform: translateX(6px); }
    75% { transform: translateX(-4px); }
    100% { transform: translateX(0); }
}
.animate-shake {
    animation: shake 0.4s ease-in-out;
}
</style>



    {{-- Sección BUFF (siempre para todos) --}}
    @php
        $tiposBuff = [
            'xp'   => ['nombre' => 'Experiencia', 'icono' => 'fa-brain', 'imagen' => 'images/buff-exp.png', 'ajuste' => 'translate-y-1', 'color' => 'text-green-400',  'borde' => 'border-green-400 shadow-[0_0_10px_rgba(74,222,128,0.6)]'],
            'drop' => ['nombre' => 'Drops',       'icono' => 'fa-dice', 'imagen' => 'images/buff-drop.png', 'color' => 'text-orange-500', 'borde' => 'border-orange-400 shadow-[0_0_10px_rgba(251,146,60,0.6)]'],
            'oro'  => ['nombre' => 'Oro',         'icono' => 'fa-coins', 'imagen' => 'images/oro.png?v=3', 'color' => 'text-yellow-400', 'borde' => 'border-yellow-400 shadow-[0_0_10px_rgba(250,204,21,0.6)]'],
        ];
    @endphp
    <div class="mt-6 grid gap-6 md:grid-cols-2 max-w-4xl mx-auto">
    <div class="metal-panel p-4 rounded-xl border-gray-500/70 w-full max-w-md mx-auto space-y-3">
        {{-- Título --}}
        <h2 class="flex items-center justify-center gap-2 text-2xl font-extrabold uppercase tracking-wide bg-gradient-to-b from-yellow-300 via-orange-400 to-red-500 bg-clip-text text-transparent [filter:drop-shadow(1px_1px_0_#000)]">
            <img src="{{ asset('images/buff-combo.png') }}" alt="" class="h-12 w-12 object-contain">
            ¡Comprá buffs!
        </h2>
        <p class="text-sm font-semibold text-white leading-snug">
            Sponsoreá un buff y ayudá a todos los jugadores del servidor a subir más rápido, ganar más oro o conseguir más items!
        </p>

        {{-- Tipo de buff --}}
        <div class="flex justify-center gap-3">
            @foreach ($tiposBuff as $tipo => $info)
                @php $activo = $tipoBuff === $tipo; @endphp
                <button type="button" wire:click="seleccionarTipoBuff('{{ $tipo }}')"
                    class="w-20 h-20 flex flex-col items-center justify-center gap-1 rounded-lg border-2 transition-all duration-150 hover:brightness-125 {{ $activo ? $info['borde'] . ' bg-black/40' : 'border-transparent' }}">
                    @if (isset($info['imagen']))
                        <img src="{{ asset($info['imagen']) }}" alt="{{ $info['nombre'] }}" class="h-9 w-9 {{ $info['ajuste'] ?? '' }} {{ !empty($info['redonda']) ? 'object-cover rounded-md ring-1 ring-orange-400/60' : 'object-contain' }} [filter:drop-shadow(1px_2px_0_#000)]">
                    @else
                        <i class="fa-solid {{ $info['icono'] }} text-3xl {{ $info['color'] }} [filter:drop-shadow(1px_2px_0_#000)]"></i>
                    @endif
                    <span class="text-xs font-bold {{ $info['color'] }} [text-shadow:1px_1px_0_#000]">{{ $info['nombre'] }}</span>
                    <span class="text-[9px] text-gray-400"><img src="{{ asset('images/diamante.png?v=3') }}" alt="Esmeraldas" class="inline-block h-2.5 w-2.5 align-[-0.1em]"><span class="font-bold bg-gradient-to-r from-[#6ee7b7] via-[#34d399] to-[#10b981] bg-clip-text text-transparent [filter:drop-shadow(1px_1px_0_#000)]">{{ \App\Livewire\Extra::COSTO_BUFF_POR_5[$tipo] }}</span> / 5%</span>
                </button>
            @endforeach
        </div>

        {{-- Frase --}}
        <input type="text" wire:model.defer="fraseBuff" maxlength="100"
            class="w-full rounded-md border-2 border-gray-300 bg-white px-3 py-2 text-gray-800 placeholder-gray-500 shadow-[inset_0_2px_3px_rgba(0,0,0,0.3)] focus:border-yellow-400 focus:ring-0"
            placeholder="Una frase para acompañar">

        {{-- Porcentaje + comprar --}}
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center rounded-full border-2 border-red-900 bg-black shadow-[inset_0_2px_4px_rgba(0,0,0,0.9)] overflow-hidden">
                <button type="button" wire:click="cambiarPorcentajeBuff(-1)" {{ $porcentajeBuff <= 5 ? 'disabled' : '' }}
                    class="w-8 h-9 flex items-center justify-center bg-gradient-to-b from-red-700 to-red-950 text-white text-xl font-extrabold hover:brightness-125 disabled:opacity-40">−</button>
                <span class="w-20 text-center text-2xl font-extrabold text-green-400 [text-shadow:0_0_6px_rgba(74,222,128,0.6)]">+{{ $porcentajeBuff }}%</span>
                <button type="button" wire:click="cambiarPorcentajeBuff(1)" {{ $porcentajeBuff >= 100 ? 'disabled' : '' }}
                    class="w-8 h-9 flex items-center justify-center bg-gradient-to-b from-red-700 to-red-950 text-white text-xl font-extrabold hover:brightness-125 disabled:opacity-40">+</button>
            </div>

            <button type="button" wire:click="comprarBuff" wire:loading.attr="disabled" {{ !$tipoBuff || !$porcentajeBuff ? 'disabled' : '' }}
                title="Comprar +{{ $porcentajeBuff }}% de {{ $tiposBuff[$tipoBuff]['nombre'] ?? '' }}"
                class="metal-boton flex items-center gap-2 pl-3 pr-1 py-1 rounded-full border-gray-400 bg-gradient-to-b from-gray-600 to-gray-900 disabled:opacity-50">
                <span class="text-xl">🛒</span>
                <span class="flex items-center gap-1 pl-1 pr-2.5 py-0.5 rounded-full bg-black/60 border border-gray-500">
                    <img src="{{ asset('images/diamante.png?v=3') }}" alt="" class="h-4 w-4">
                    <span class="text-sm font-bold bg-gradient-to-r from-[#6ee7b7] via-[#34d399] to-[#10b981] bg-clip-text text-transparent [filter:drop-shadow(1px_1px_0_#000)]">{{ number_format($costoBuff, 0, ',', '.') }}</span>
                </span>
            </button>
        </div>
    </div>

    {{-- Sección EXPLORACIÓN RÁPIDA (al costado de los buffs) --}}
    @php
        $opcionesRapida = [3 => 300, 5 => 600, 7 => 900];
        $rapidaActiva = \App\Models\ExploracionRapida::activaPara($personaje->id);
    @endphp
    <div x-data="{ dias: 3, costos: @js($opcionesRapida) }"
        class="metal-panel p-4 rounded-xl border-gray-500/70 w-full max-w-md mx-auto space-y-3">
        {{-- Título --}}
        <h2 class="flex items-center justify-center gap-2 text-2xl font-extrabold uppercase tracking-wide bg-gradient-to-b from-sky-200 via-blue-400 to-indigo-500 bg-clip-text text-transparent [filter:drop-shadow(1px_1px_0_#000)]">
            <img src="{{ asset('images/casino/rapida.png') }}" alt="" class="icono-pixel h-8 w-8">
            Expedición rápida
        </h2>
        <p class="text-sm font-semibold text-white leading-snug">
            Activá la expedición rápida y tus expediciones duran menos durante los días que elijas!
        </p>

        @if ($rapidaActiva)
            <div class="flex flex-col items-center justify-center gap-1 py-6 rounded-lg border-2 border-green-400 bg-black/40 shadow-[0_0_10px_rgba(74,222,128,0.6)]">
                <span class="text-lg font-extrabold text-green-400 [text-shadow:1px_1px_0_#000]">¡Activa!</span>
                <span class="text-xs text-gray-300">Termina {{ $rapidaActiva->fin->diffForHumans() }}</span>
            </div>
        @else
            {{-- Duración --}}
            <div class="flex justify-center gap-3">
                @foreach ($opcionesRapida as $dias => $costo)
                    <button type="button" @click="dias = {{ $dias }}"
                        class="w-20 h-20 flex flex-col items-center justify-center gap-0.5 rounded-lg border-2 transition-all duration-150 hover:brightness-125"
                        :class="dias === {{ $dias }} ? 'border-blue-400 shadow-[0_0_10px_rgba(96,165,250,0.6)] bg-black/40' : 'border-transparent'">
                        <span class="text-3xl font-extrabold leading-none text-blue-300 [text-shadow:1px_2px_0_#000]">{{ $dias }}</span>
                        <span class="text-xs font-bold text-blue-300 [text-shadow:1px_1px_0_#000]">días</span>
                        <span class="text-[9px] text-gray-400"><img src="{{ asset('images/diamante.png?v=3') }}" alt="Esmeraldas" class="inline-block h-2.5 w-2.5 align-[-0.1em]"><span class="font-bold bg-gradient-to-r from-[#6ee7b7] via-[#34d399] to-[#10b981] bg-clip-text text-transparent [filter:drop-shadow(1px_1px_0_#000)]">{{ $costo }}</span></span>
                    </button>
                @endforeach
            </div>

            {{-- Duración elegida + comprar --}}
            <div class="flex items-center justify-between gap-3">
                <div class="flex items-center rounded-full border-2 border-blue-900 bg-black shadow-[inset_0_2px_4px_rgba(0,0,0,0.9)] px-4 h-9">
                    <span class="text-2xl font-extrabold text-blue-300 [text-shadow:0_0_6px_rgba(96,165,250,0.6)]" x-text="dias + ' días'"></span>
                </div>

                <button type="button" @click="$wire.comprarExploracionRapida(dias)" wire:loading.attr="disabled"
                    :title="'Activar expedición rápida por ' + dias + ' días'"
                    class="metal-boton flex items-center gap-2 pl-3 pr-1 py-1 rounded-full border-gray-400 bg-gradient-to-b from-gray-600 to-gray-900 disabled:opacity-50">
                    <span class="text-xl">🛒</span>
                    <span class="flex items-center gap-1 pl-1 pr-2.5 py-0.5 rounded-full bg-black/60 border border-gray-500">
                        <img src="{{ asset('images/diamante.png?v=3') }}" alt="" class="h-4 w-4">
                        <span class="text-sm font-bold bg-gradient-to-r from-[#6ee7b7] via-[#34d399] to-[#10b981] bg-clip-text text-transparent [filter:drop-shadow(1px_1px_0_#000)]" x-text="costos[dias]"></span>
                    </span>
                </button>
            </div>
        @endif
    </div>
    </div>
</div>