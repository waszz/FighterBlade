<div class="text-white">

    <h2
        class="text-4xl md:text-5xl font-extrabold text-center mb-6 uppercase tracking-widest text-gradient bg-clip-text text-transparent bg-gradient-to-r from-yellow-600 via-yellow-500 to-red-500 drop-shadow-lg">
        Mercado
    </h2>
    <p class="text-lg text-white text-center mb-6 font-semibold drop-shadow-md">
        Explora objetos en venta
    </p>

    {{-- Cuándo se renueva: la hora se muestra en la zona horaria de cada jugador --}}
    <div wire:ignore class="flex justify-center mb-6"
         x-data="{ fin: {{ \App\Livewire\Mercado::proximaRotacion()->timestamp }}, s: 0,
                   get fecha() { return new Date(this.fin * 1000).toLocaleString('es', { weekday: 'long', day: 'numeric', month: 'numeric', hour: '2-digit', minute: '2-digit' }); } }"
         x-init="const tick = () => s = Math.max(0, Math.floor(fin - Date.now() / 1000)); tick(); setInterval(tick, 1000)">
        <div class="metal-caja px-4 py-2 rounded-lg text-center font-mono">
            <p class="text-xs text-gray-300">⏳ El mercado se renueva los lunes y los sábados</p>
            <template x-if="s > 0">
                <p class="text-sm font-bold">
                    <span class="text-yellow-300">Próxima: <span class="capitalize" x-text="fecha"></span></span>
                    <span class="block text-emerald-300"
                          x-text="'Faltan ' + (Math.floor(s / 86400) ? Math.floor(s / 86400) + 'd ' : '') + String(Math.floor(s % 86400 / 3600)).padStart(2, '0') + ':' + String(Math.floor(s % 3600 / 60)).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0')"></span>
                </p>
            </template>
            <template x-if="s <= 0">
                <p class="text-sm font-bold text-emerald-300">¡Mercado renovado! Recargá la página para verlo.</p>
            </template>
        </div>
    </div>
    @if ($esAdmin)
    <div class="flex justify-center mb-4">
        <button wire:click="forzarActualizacion" class="metal-boton bg-gradient-to-b from-red-500 to-red-800 px-3 py-1 rounded text-white font-bold text-center text-sm disabled:opacity-50">
            🛒 Actualizar Mercado
        </button>
    </div>
    @endif

    @php
    $abreviaturas = [
    'fuerza' => 'FUE',
    'ataque' => 'ATQ',
    'velocidad' => 'VEL',
    'resistencia' => 'RES',
    'defensa' => 'DEF',
    'energia' => 'ENE',
    ];
    @endphp
    <div wire:key="mercado-{{ $reloadMercado }}">
        <div class="flex flex-wrap gap-6 p-4 mb-6">
            @foreach($postsDisponibles as $post)
            @php
            // Algunos campos vienen casteados como array desde el modelo y otros como string JSON
            $decodificar = fn($valor) => is_array($valor) ? $valor : (json_decode($valor ?? '{}', true) ?: []);

            $ajustesEquipo = $post->statsDeParte();
            $ajustesEntrenamiento = $post->statsDeParte();
            $ajustesAccesorio = $post->statsDeParte();

            $requisitosEquipo = [];
            $requisitosEntrenamiento = [];
            $requisitosAccesorio = [];

            $poderes = $post->poderes ?? collect();

            // Ajusta según tu estructura real para stats del personaje
            $statsPersonaje = is_string($post->stats_personaje) ? json_decode($post->stats_personaje, true) :
            ($post->stats_personaje ?? []);

            $items = [
            [
            'tipo' => 'Equipo',
            'imagen' => $post->equipo_imagen,
            'ajustes' => $ajustesEquipo,
            'requisitos' => $requisitosEquipo,
            ],
            [
            'tipo' => 'Entrenamiento',
            'imagen' => $post->entrenamiento_imagen,
            'ajustes' => $ajustesEntrenamiento,
            'requisitos' => $requisitosEntrenamiento,
            ],
            [
            'tipo' => 'Accesorio',
            'imagen' => $post->accesorio_imagen,
            'ajustes' => $ajustesAccesorio,
            'requisitos' => $requisitosAccesorio,
            ],
            ];
            @endphp

            <div class="metal-panel flex-shrink-0 w-60 p-3 text-white transition rounded-lg">
                {{-- Imagen principal --}}
                {{-- Misma escala que en las peleas (según el alto del personaje en el gif): todos quedan del mismo tamaño --}}
                <div class="h-24 mb-2 flex items-end justify-center overflow-hidden">
                    <img src="{{ asset('storage/' . $post->gif) }}" alt="{{ $post->nombre }}" loading="lazy"
                        style="{{ \App\Models\Post::estiloGif($post->gif, 0.65) }}" class="block max-w-none">
                </div>

                {{-- Nombre y nivel --}}
                <p class="text-center font-bold text-lg text-yellow-400 truncate">{{ $post->nombre }}</p>
                <p class="text-center text-sm text-white mb-0.5">Nivel {{ $post->nivel ?? 1 }}</p>
                {{-- Tipo de daño y poderes: solo iconos, al pasar el mouse o tocarlos muestran nombre y descripción --}}
                <div class="flex flex-wrap items-center justify-center gap-1.5 mb-3">
                    @if ($post->tipo)
                        <x-icono-tipo :tipo="$post->tipo" tam="w-8 h-8" class="cursor-pointer" />
                    @endif
                    @foreach ($poderes as $poder)
                        <x-icono-poder :poder="$poder" tam="w-8 h-8" class="cursor-pointer" />
                    @endforeach
                </div>

                <div class="flex justify-center gap-2 mb-3">
                    @foreach ($items as $item)
                    {{-- Icono de la parte: cuadrado 3D con el borde y el texto del color de su ranura (como en el inventario y Mis Drops) --}}
                    @php [$bordeParte, $textoParte] = ['Equipo' => ['border-indigo-500', 'text-indigo-300'], 'Entrenamiento' => ['border-yellow-400', 'text-yellow-300'], 'Accesorio' => ['border-pink-500', 'text-pink-300']][$item['tipo']]; @endphp
                    <div class="text-center w-[4.5rem]">
                        <x-marco-parte :tipo="strtolower($item['tipo'])" :nivel="$post->nivel" class="w-14 h-14 mx-auto mb-2">
                            <img src="{{ asset('storage/posts/' . $item['imagen']) }}" alt="{{ $item['tipo'] }}" loading="lazy"
                            class="w-12 h-12 rounded-md object-cover mx-auto mb-1 bg-black/50 border-2 {{ $bordeParte }} shadow-[inset_0_0_0_1px_rgba(0,0,0,0.6),0_3px_0_#000,0_4px_6px_rgba(0,0,0,0.6)]">
                        </x-marco-parte>

                        {{-- Texto con tipo debajo de la imagen --}}
                        <p class="text-[10px] font-bold {{ $textoParte }} mb-1.5 select-none">
                            {{ $item['tipo'] }}
                        </p>

                        {{-- Ajustes Manuales --}}
                        @if(!empty($item['ajustes']))
                        <div class="mb-2 flex flex-wrap justify-center gap-1 text-[10px] font-semibold text-green-600">
                            @foreach($item['ajustes'] as $stat => $valor)
                            @if($valor > 0)
                            <span class="metal-etiqueta bg-gradient-to-b from-green-600 to-green-900 text-white px-2 py-0.5 rounded">
                                {{ $abreviaturas[$stat] ?? strtoupper($stat) }} +{{ $valor }}
                            </span>
                            @endif
                            @endforeach
                        </div>
                        @endif

                        {{-- Requisitos --}}
                        @if(!empty($item['requisitos']))
                        <div class="text-purple-400 italic text-[10px] mt-2">
                            Requisitos:
                            @foreach($item['requisitos'] as $stat => $valor)
                            <span>
                                {{ $valor }} {{ $abreviaturas[$stat] ?? strtoupper($stat) }}@if(!$loop->last), @endif
                            </span>
                            @endforeach
                        </div>
                        @endif
                    </div>
                    @endforeach
                </div>
                @php
                    $costo = \App\Livewire\Mercado::costoSet((int) $post->nivel);
                @endphp


                {{-- Botón Comprar --}}
                <button wire:click="comprarPersonaje({{ $post->id }})" wire:loading.attr="disabled"
                    class="metal-boton w-full bg-gradient-to-b from-blue-500 to-blue-800 text-white font-bold text-xs py-1.5 rounded disabled:opacity-50 disabled:cursor-not-allowed">
                    <span wire:loading.remove wire:target="comprarPersonaje({{ $post->id }})">
                      
                        <span>Comprar por <img src="{{ asset('images/diamante.png?v=3') }}" alt="Esmeraldas" class="inline-block h-4 w-4 align-[-0.2em]"> <span class="num-esmeralda">{{ $costo }}</span> </span>
                    </span>
                    <span wire:loading wire:target="comprarPersonaje({{ $post->id }})">
                        Comprando...
                    </span>
                </button>
            </div>
            @endforeach
        </div>
        @if (session()->has('mensaje'))
        <div class="fixed top-4 right-4 z-[100] max-w-xs w-full" x-data="{ show: true }"
            x-init="setTimeout(() => show = false, 3000)" x-show="show"
            x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-x-8"
            x-transition:enter-end="opacity-100 translate-x-0" x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100 translate-x-0" x-transition:leave-end="opacity-0 translate-x-8">
            <div class="bg-green-600 border-l-4 border-green-300 text-white px-4 py-3 rounded-lg shadow-2xl flex items-center gap-3 w-full">
                <i class="fas fa-check-circle text-xl"></i>
                <span class="text-sm font-semibold">
                    {{ session('mensaje') }}
                </span>
            </div>
        </div>
        @endif

    </div>


    <h3 class="text-2xl text-center font-bold text-white mt-10 mb-4">Mercado de Pociones</h3>
    <livewire:mercado-pociones :personajeId="$personaje->id" />

    <h3 class="mt-10 text-center text-2xl font-bold text-white">Objetos de la Semana</h3>
    <p class="mb-4 text-center text-sm text-gray-300">El botín, los equipamientos y la mascota salen de tu nivel. Tocá un objeto para verlo.</p>
    <div wire:key="semana-{{ $reloadMercado }}" class="grid grid-cols-2 gap-3 px-4 sm:grid-cols-3 lg:grid-cols-4">
        @foreach ($semana as $oferta)
        <x-articulo-mercado wire:key="semana-{{ $oferta['clave'] }}" :objeto="$oferta['objeto']" :precio="$oferta['precio']" :moneda="$oferta['moneda']" :personaje="$personaje"
            :ver="'ver(\'semana\', \'' . $oferta['clave'] . '\')'" comprar="comprarDeLaSemana" :parametros="[$oferta['clave']]" />
        @endforeach
    </div>

    <h3 class="mt-10 text-center text-2xl font-bold text-white">Vendidos por jugadores</h3>
    <p class="mb-4 text-center text-sm text-gray-300">Para vender lo tuyo, tocalo en el inventario y elegí el precio, en oro o en esmeraldas.</p>
    @if ($enVenta->isEmpty())
    <p class="text-center text-sm text-gray-400">No hay objetos en venta por ahora.</p>
    @else
    <div wire:key="jugadores-{{ $reloadMercado }}" class="grid grid-cols-2 gap-3 px-4 sm:grid-cols-3 lg:grid-cols-4">
        @foreach ($enVenta as $objeto)
        <x-articulo-mercado wire:key="jugador-{{ $objeto->id }}" :objeto="$objeto" :precio="$objeto->precio_venta" :moneda="$objeto->moneda_venta" :personaje="$personaje"
            :vendedor="$objeto->personaje?->nombre ?? 'Desconocido'" :propio="$objeto->personaje_id === $personaje->id"
            :ver="'ver(\'jugador\', \'' . $objeto->id . '\')'" comprar="comprarObjeto" :parametros="[$objeto->id, $objeto->precio_venta, $objeto->moneda_venta]" />
        @endforeach
    </div>
    @endif

    @if ($viendoObjeto)
    <x-tarjeta-objeto :objeto="$viendoObjeto" :personaje="$personaje" cerrar="cerrarObjeto" :compartir="false" wire:key="viendo-{{ implode('-', $viendo) }}" />
    @endif
</div>
