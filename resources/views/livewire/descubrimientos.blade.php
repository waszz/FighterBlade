@php
    use App\Support\Exploracion;
    $miles = fn ($n) => number_format($n, 0, ',', '.');
    $misionesListas = count(array_filter($misiones, fn ($m) => $m['lista']));
    $avisos = ['zonas' => count($porCobrar), 'misiones' => $misionesListas];
@endphp
<div class="mx-auto max-w-6xl p-2 text-white">
    <div class="metal-panel mx-auto mb-4 max-w-2xl rounded-xl p-3 text-center">
        <h2 class="flex items-center justify-center gap-2 text-lg font-bold text-yellow-300 [text-shadow:0_2px_0_#000]"><x-icono-seccion nombre="descubrimientos" /> Hallazgos</h2>
        <p class="mt-1 text-sm text-gray-300">En las expediciones podés cruzarte con criaturas, cofres, hierbas, minerales, reliquias y tesoros. Cada zona tiene los suyos.</p>
        <div class="mt-3 flex flex-wrap justify-center gap-2 text-sm font-bold">
            <span class="metal-etiqueta flex items-center gap-1.5 rounded-lg bg-[#07090d] px-2.5 py-1" title="Para preparar pociones"><img src="{{ asset('images/hallazgos/hierbas.webp') }}" alt="" class="h-5 w-5"> {{ $miles($personaje->hierbas) }} hierbas</span>
            <span class="metal-etiqueta flex items-center gap-1.5 rounded-lg bg-[#07090d] px-2.5 py-1" title="Evitan que se rompa lo que forjás"><img src="{{ asset('images/hallazgos/piedra.webp?v=2') }}" alt="" class="h-5 w-5"> {{ $miles($personaje->piedras_protectoras) }} {{ $personaje->piedras_protectoras === 1 ? 'piedra protectora' : 'piedras protectoras' }}</span>
            <span class="metal-etiqueta flex items-center gap-1.5 rounded-lg bg-[#07090d] px-2.5 py-1" title="Lo que ganaste completando zonas">Poder +{{ $miles($personaje->poder_explorador) }}</span>
        </div>
        <div class="mt-3 flex flex-wrap justify-center gap-2">
            @foreach (\App\Livewire\Descubrimientos::PESTANAS as $clave => $nombre)
            <button type="button" wire:click="elegirPestana('{{ $clave }}')" class="boton-metal relative {{ $pestana === $clave ? 'boton-oro' : '' }}">{{ $nombre }}@if ($avisos[$clave] ?? 0)<span class="aviso-numero" title="Premios para reclamar">{{ $avisos[$clave] }}</span>@endif</button>
            @endforeach
        </div>
    </div>

    @if ($pestana === 'zonas')
    <div wire:key="pestana-zonas">
        <p class="mb-3 text-center text-sm text-gray-300">Zonas completas: <b class="text-white">{{ count($cuenta['zonas']) }} de {{ count($zonas) }}</b>. Cada una da un premio y Poder de Batalla para siempre.</p>
        <div class="grid gap-3 [grid-template-columns:repeat(auto-fill,minmax(min(100%,270px),1fr))]">
            @foreach ($zonas as $zona => $ciudad)
            @php
                $datos = Exploracion::deZona($zona);
                $tiene = count(array_filter($datos, fn ($d) => isset($descubiertos[$d['clave']])));
                $premio = Exploracion::premioZona($zona);
            @endphp
            {{-- content-visibility: los marcos que no están en pantalla no se dibujan --}}
            <section wire:key="zona-{{ $zona }}" class="metal-panel flex flex-col rounded-xl p-3 [content-visibility:auto] [contain-intrinsic-size:auto_340px] {{ in_array($zona, $porCobrar, true) ? ' border-yellow-500' : '' }}">
                <div class="mb-3 flex items-center justify-between gap-2">
                    <div class="min-w-0 leading-tight">
                        <h3 class="truncate font-bold text-sky-300 [text-shadow:0_2px_0_#000]">{{ $ciudad->nombre }}</h3>
                        <p class="text-xs text-gray-400">Nivel {{ $ciudad->nivel }}@if ($zona === $aca) · <b class="text-green-400">Estás acá</b>@elseif ($ciudad->nivel > $personaje->nivel) · Todavía no podés ir @endif</p>
                    </div>
                    <span class="shrink-0 text-sm font-bold {{ $tiene === 6 ? 'text-green-400' : 'text-gray-300' }}">{{ $tiene }} de 6</span>
                </div>
                <div class="grid grid-cols-3 gap-x-1.5 gap-y-3">
                    @foreach ($datos as $dato)
                    <x-descubrimiento :dato="$dato" :veces="$descubiertos[$dato['clave']] ?? 0" />
                    @endforeach
                </div>
                <div class="mt-auto pt-3 text-center">
                    @if (in_array($zona, $porCobrar, true))
                    <button type="button" wire:click="cobrarZona('{{ $zona }}')" wire:loading.attr="disabled" class="boton-metal boton-oro w-full">Reclamar premio</button>
                    @elseif ($tiene === 6)
                    <p class="border-t border-white/10 pt-2 text-xs font-bold text-green-400">Zona completa: +{{ $premio['poder'] }} de poder</p>
                    @endif
                    @if ($tiene < 6 || in_array($zona, $porCobrar, true))
                    <p class="mt-1 text-xs text-gray-300">Premio: {{ $miles($premio['oro']) }} de oro, {{ $premio['gemas'] }} gemas de cada tipo, 1 piedra protectora y +{{ $premio['poder'] }} de poder</p>
                    @endif
                </div>
            </section>
            @endforeach
        </div>
    </div>
    @elseif ($pestana === 'coleccion')
    <div wire:key="pestana-coleccion">
        <div class="mb-3 flex flex-wrap justify-center gap-2">
            @foreach (\App\Livewire\Descubrimientos::COLECCIONES as $clave => [$nombre])
            <button type="button" wire:click="elegirColeccion('{{ $clave }}')" class="boton-metal {{ $coleccion === $clave ? 'boton-oro' : '' }}">{{ $nombre }}</button>
            @endforeach
        </div>
        @php
            $datos = match ($coleccion) {
                'extraordinarios' => array_map(fn ($n) => Exploracion::dato("x-{$n}"), array_keys(Exploracion::EXTRAORDINARIOS)),
                'peces' => array_map(fn ($n) => Exploracion::dato("p-{$n}"), array_merge(...array_values(\App\Support\Actividades::PECES))),
                default => $zonas->sortBy('nivel')->keys()->flatMap(fn ($zona) => array_map(fn ($n) => Exploracion::dato("{$zona}-{$n}"), \App\Livewire\Descubrimientos::COLECCIONES[$coleccion][1]))->all(),
            };
            $tiene = count(array_filter($datos, fn ($d) => isset($descubiertos[$d['clave']])));
        @endphp
        <section wire:key="coleccion-{{ $coleccion }}" class="metal-panel rounded-xl p-3">
            <p class="mb-3 text-center text-sm text-gray-300">
                @if ($coleccion === 'extraordinarios') Pueden aparecer en cualquier zona, pero casi nunca pasa. @endif
                @if ($coleccion === 'peces') Se pescan en Actividades, con los trabajos de Pescador y el minijuego Reflejos. @endif
                Descubriste <b class="text-white">{{ $tiene }} de {{ count($datos) }}</b>
            </p>
            <div class="grid gap-y-1 [grid-template-columns:repeat(auto-fill,minmax(6.25rem,1fr))]">
                @foreach ($datos as $dato)
                <div wire:key="d-{{ $dato['clave'] }}" class="[content-visibility:auto] [contain-intrinsic-size:auto_120px] p-2.5"><x-descubrimiento :dato="$dato" :veces="$descubiertos[$dato['clave']] ?? 0" /></div>
                @endforeach
            </div>
        </section>
    </div>
    @elseif ($pestana === 'misiones')
    <div wire:key="pestana-misiones" class="mx-auto max-w-2xl space-y-3">
        <p class="text-center text-sm text-gray-300">Avanzan solas con tus expediciones.</p>
        @foreach ($misiones as $clave => $mision)
        <section wire:key="mision-{{ $clave }}" class="metal-panel flex items-center gap-3 rounded-xl p-3 {{ $mision['lista'] ? ' border-yellow-500' : '' }}">
            <img src="{{ asset('images/' . $mision['imagen']) }}" alt="" class="h-12 w-12 shrink-0 object-contain">
            <div class="min-w-0 flex-1">
                <p class="flex items-baseline justify-between gap-2 font-bold">
                    <span>{{ $mision['nombre'] }}</span>
                    <span class="shrink-0 text-sm {{ $mision['meta'] ? 'text-yellow-300' : 'text-green-400' }}">{{ $mision['meta'] ? $miles(min($mision['avance'], $mision['meta'])) . ' / ' . $miles($mision['meta']) : 'Terminada (' . $miles($mision['avance']) . ')' }}</span>
                </p>
                @if ($mision['meta'])
                <div class="mt-1.5 h-2.5 overflow-hidden rounded-full border border-black bg-black/60"><div class="h-full bg-gradient-to-b from-green-400 to-green-700" style="width: {{ min(100, intdiv($mision['avance'] * 100, $mision['meta'])) }}%"></div></div>
                <p class="mt-1.5 text-xs text-gray-300">Premio: {{ Exploracion::textoPremio($mision['premio']) }}</p>
                @if ($mision['lista'])
                <button type="button" wire:click="cobrarMision('{{ $clave }}')" wire:loading.attr="disabled" class="boton-metal boton-oro mt-2 w-full">Reclamar premio</button>
                @endif
                @endif
            </div>
        </section>
        @endforeach
    </div>
    @else
    <div wire:key="pestana-pociones">
        <p class="mb-3 text-center text-sm text-gray-300">Tenés <b class="text-white">{{ $miles($personaje->hierbas) }} hierbas</b>. Se juntan en las expediciones y con los trabajos de Alquimista, en Actividades. La poción va a tu inventario. Si además usás cortes de pescado, gastás la mitad: están en Actividades, en Cocina.</p>
        <div class="mx-auto grid max-w-4xl gap-3 [grid-template-columns:repeat(auto-fill,minmax(min(100%,15rem),1fr))]">
            @foreach (Exploracion::recetas() as $clave => $receta)
            <section wire:key="receta-{{ $clave }}" class="metal-panel flex flex-col items-center rounded-xl p-3 text-center">
                <x-marco-parte marco tipo="pocion" class="mb-2 h-20 w-20"><img src="{{ asset('images/' . $receta['imagen']) }}" alt=""></x-marco-parte>
                <h3 class="font-bold">{{ $receta['nombre'] }}</h3>
                <p class="mb-3 text-sm text-gray-300">{{ $receta['descripcion'] }}. {{ in_array($receta['afecta'], \App\Models\Objeto::POCIONES_DE_UN_USO, true) ? 'Un uso, desde el nivel ' . \App\Livewire\Inventario::NIVEL_POCION_DROP . '.' : \App\Models\Objeto::USOS_POCION . ' usos.' }}</p>
                <button type="button" wire:click="prepararPocion('{{ $clave }}')" wire:loading.attr="disabled" @disabled($personaje->hierbas < $receta['hierbas'])
                    class="metal-boton mt-auto flex w-full items-center justify-center gap-2 rounded bg-gradient-to-b from-green-500 to-green-800 px-3 py-1.5 text-sm font-bold disabled:opacity-50">
                    Preparar <span class="flex items-center gap-1"><img src="{{ asset('images/hallazgos/hierbas.webp') }}" alt="Hierbas" class="h-5 w-5">{{ $receta['hierbas'] }}</span>
                </button>
            </section>
            @endforeach
        </div>
    </div>
    @endif

    {{-- El que se tocó, en grande --}}
    @if ($viendo)
    @php
        $dato = Exploracion::dato($viendo);
        $veces = $descubiertos[$viendo] ?? 0;
        $rareza = \App\Support\Botin::RAREZAS[$dato['rareza']];
        $lugar = $zonas[$dato['zona']] ?? null;
    @endphp
    <div wire:key="viendo" class="fixed inset-0 z-50 flex justify-center overflow-y-auto bg-black/70 p-3" wire:click.self="cerrar" wire:keydown.escape.window="cerrar">
        <div class="tarjeta-objeto panel-metal marco-recurso rareza-{{ $dato['rareza'] }} {{ $rareza['brillo'] }} text-center" role="dialog" aria-label="{{ $veces ? $dato['nombre'] : 'Sin descubrir' }}">
            <button type="button" wire:click="cerrar" aria-label="Cerrar" class="metal-boton absolute right-2 top-2 z-10 flex h-7 w-7 items-center justify-center rounded-md bg-gradient-to-b from-red-500 to-red-800 font-bold text-white">&times;</button>
            <p class="px-8 text-lg font-extrabold leading-tight [text-shadow:0_1px_0_#000]">{{ $veces ? $dato['nombre'] : '???' }}</p>
            <p class="mt-1 text-xs font-bold {{ $rareza['texto'] }}">{{ $dato['tipo'] }}{{ $dato['zona'] === 'x' ? '' : ' · ' . $rareza['nombre'] }}</p>
            <div class="flex justify-center py-8">
                <x-marco-parte marco vitrina tipo="recurso" :rareza="$dato['rareza']" class="h-44 w-44">
                    <img src="{{ asset($dato['imagen']) }}" alt="" @class(['sin-descubrir' => ! $veces])>
                </x-marco-parte>
            </div>
            <p class="text-sm text-gray-200">{{ $lugar ? "Se encuentra en {$lugar->nombre} (nivel {$lugar->nivel})." : ($dato['zona'] === 'p' ? 'Se pesca en Actividades, con los trabajos de Pescador y el minijuego Reflejos.' : 'Puede aparecer en cualquier zona.') }}</p>
            <p class="mt-1 text-sm {{ $veces ? 'text-yellow-300' : 'text-gray-400' }}">{{ $veces ? 'Lo encontraste ' . ($veces === 1 ? 'una vez.' : $miles($veces) . ' veces.') : 'Todavía no lo encontraste.' }}</p>
        </div>
    </div>
    @endif
</div>
