@php
    $panel3d = 'metal-panel';
    $caja3d = 'metal-caja';
    $boton3d = 'metal-boton bg-gradient-to-b disabled:opacity-50';
    $porciento = fn ($centesimas) => rtrim(rtrim(number_format($centesimas / 100, 2, ',', ''), '0'), ',') . '%';
    $esFusion = $pestana === 'fusion';
    $coloresParte = ['equipo' => ['border-indigo-500', 'text-indigo-300'], 'entrenamiento' => ['border-yellow-400', 'text-yellow-300'], 'accesorio' => ['border-pink-500', 'text-pink-300'], 'joya' => ['border-orange-500', 'text-orange-300'],
        'arma' => ['border-transparent', 'text-red-300'], 'casco' => ['border-transparent', 'text-sky-300'], 'armadura' => ['border-transparent', 'text-green-300'], 'guantes' => ['border-transparent', 'text-orange-300'], 'botas' => ['border-transparent', 'text-teal-300'], 'reliquia' => ['border-transparent', 'text-purple-300'], 'mascota' => ['border-transparent', 'text-rose-300']];
    $puestas = $personaje->idsEquipados();
    $forjaActual = (int) $parte?->forja;
    $tipoGema = $parte ? \App\Support\Gemas::tipoDe($parte->tipo) : null; // la que gasta la parte elegida
    $datosGema = $tipoGema ? \App\Support\Gemas::TIPOS[$tipoGema] : null;
    $gemasTengo = $tipoGema ? \App\Support\Gemas::tiene($personaje, $tipoGema) : 0;
    $varios = ! $esFusion && $subir > 1; // subir varios + de una
    $colorResultado = ['exito' => 'text-green-400 border-green-500', 'fallo' => 'text-yellow-300 border-yellow-600', 'roto' => 'text-red-400 border-red-500', 'error' => 'text-red-300 border-red-700'];
@endphp

<div class="p-2 sm:p-4 max-w-3xl mx-auto space-y-4 text-white">
    <div class="p-4 rounded-xl text-center {{ $panel3d }}">
        <h2 class="flex items-center justify-center gap-2 text-2xl font-bold text-yellow-400 [text-shadow:0_2px_0_#000]"><x-icono-seccion nombre="forja" /> Herrería</h2>
        <div class="mt-3 flex flex-wrap justify-center gap-2">
            @foreach (\App\Livewire\Forja::PESTANAS as $clave => $nombre)
                <button type="button" wire:click="elegirPestana('{{ $clave }}')"
                        class="px-4 py-1.5 rounded font-bold text-sm {{ $boton3d }} {{ $pestana === $clave ? 'from-yellow-300 to-yellow-600 text-black' : 'from-gray-600 to-gray-800 text-white' }}">{{ $nombre }}</button>
            @endforeach
        </div>
        <p class="mt-3 text-xs text-gray-300">
            @if ($esFusion)
                Los sets no traen poderes: fusionalos con oro y esmeraldas para que les salga uno al azar.
                Desde el nivel {{ \App\Support\Herreria::FUSION_NIVEL_DOS_PODERES }} pueden salir 2. Si falla, perdés solo lo que invertiste.
            @elseif ($pestana === 'pasar')
                ¿Conseguiste algo mejor? Pasale el + de lo que usabas a otro objeto del mismo lugar: de un casco a otro casco, de unas botas a otras botas.
                Cuesta {{ \App\Support\Herreria::PASAR_ORO }} de oro por cada + y <b class="text-green-400">no puede fallar</b>. Los dos cambian su +: no se pierde ninguno.
            @elseif ($pestana === 'destruir')
                Destruí lo que no uses y recibí oro según su nivel, su rareza y su forja. También tiene chance de darte gemas del tipo que gasta para forjarse: más chance cuanto más raro y más forjado.
                Lo destruido <b class="text-red-400">se pierde para siempre</b>. Lo que llevás puesto y lo que está en venta no aparece.
            @else
                Subí cada parte, anillo, arma, casco, armadura, guantes, botas, reliquia y mascota hasta +{{ \App\Support\Herreria::FORJA_MAX }}: cada + le suma 1 de poder. En +25, +50, +75 y +100 gana una estrella y reflejos nuevos.
                Hasta +{{ \App\Support\Herreria::FORJA_SEGURA }} es seguro; después <b class="text-red-400">se puede romper y lo perdés</b>.
                Cada intento gasta gemas: del tipo de la parte; de Equipo para cascos, armaduras, guantes y botas, de Entrenamiento para armas y de Accesorio para anillos, reliquias y mascotas. Cuanto más alto el +, más gemas.
            @endif
        </p>
        <x-gemas-personaje :personaje="$personaje" class="mt-3 max-w-xs mx-auto" />
        {{-- Se guarda en el navegador; la lee resources/js/forja.js --}}
        <label wire:ignore x-data="{ ver: localStorage.getItem('forja-animacion') !== '0' }" class="mt-2 inline-flex items-center gap-1.5 text-xs text-gray-400 cursor-pointer">
            <input type="checkbox" x-model="ver" x-on:change="localStorage.setItem('forja-animacion', ver ? '1' : '0')" class="rounded bg-black/50 border-gray-600 text-yellow-500 focus:ring-yellow-500">
            Ver la animación
        </label>
    </div>

    @if ($ultimo)
        <p class="p-3 rounded-lg text-center font-bold border-2 bg-black/60 {{ $colorResultado[$ultimo['resultado']] ?? '' }}">{{ $ultimo['mensaje'] }}</p>
        {{-- El poder que tocó en la fusión --}}
        @if (! empty($ultimo['poderes']))
            <div class="flex flex-wrap justify-center gap-3">
                @foreach ($ultimo['poderes'] as $i => $poder)
                    <div wire:key="toco-{{ $i }}-{{ $poder['nombre'] }}" class="flex items-center gap-3 w-full sm:w-80 p-3 rounded-xl metal-caja border-purple-500">
                        <x-icono-poder :poder="$poder" tam="w-16 h-16" class="shrink-0" />
                        <div class="min-w-0">
                            <p class="font-bold text-yellow-300">{{ $poder['nombre'] }}</p>
                            <p class="text-xs text-gray-300">{{ $poder['descripcion'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    @endif

    @if ($pestana === 'destruir')
        @include('livewire.partials.forja-destruir')
    @elseif ($pestana === 'pasar')
        @include('livewire.partials.forja-pasar')
    @elseif (! $esFusion && ! $parte)
        <p class="p-6 rounded-xl text-center text-gray-300 {{ $panel3d }}">No tenés nada para forjar (lo que está en venta no aparece).</p>
    @elseif ($esFusion && ! $set)
        <p class="p-6 rounded-xl text-center text-gray-300 {{ $panel3d }}">Necesitás un set completo: las 3 partes del mismo personaje, equipadas o en tu inventario (sin estar en venta).</p>
    @else
        {{-- Partes para forjar --}}
        @if (! $esFusion)
        <div class="flex flex-wrap justify-center gap-3 max-h-72 overflow-y-auto p-3">
            @foreach ($partes as $opcion)
                @php [$bordeParte, $textoParte] = $coloresParte[$opcion->tipo]; @endphp
                <button type="button" wire:key="parte-{{ $opcion->id }}" wire:click="elegirParte({{ $opcion->id }})"
                        class="w-24 p-2 rounded-lg text-center hover:brightness-125 {{ $caja3d }} {{ $parteId === $opcion->id ? 'ring-2 ring-yellow-400' : '' }}">
                    <x-marco-parte :tipo="$opcion->tipo" :forja="$opcion->forja" :rareza="$opcion->rareza" :nivel="$opcion->nivel" class="w-16 h-16 mt-1 mb-2.5 mx-auto">
                        <img src="{{ asset('storage/posts/' . $opcion->imagen) }}" alt="" loading="lazy" class="w-full h-full rounded object-cover border-2 {{ $bordeParte }}">
                    </x-marco-parte>
                    <p class="mt-1.5 text-[11px] font-bold truncate" title="{{ $opcion->nombre }}">{{ $opcion->nombre }}</p>
                    <p class="text-[10px] uppercase {{ $textoParte }}">{{ $opcion->tipo === 'joya' ? 'Anillo' : $opcion->tipo }}</p>
                    <p class="text-[10px] text-gray-400">Nv {{ $opcion->nivel }} · <span class="text-yellow-300 font-bold">+{{ $opcion->forja }}</span></p>
                    @if (in_array($opcion->id, $puestas))<p class="text-[10px] text-green-400">Equipado</p>@endif
                </button>
            @endforeach
        </div>
        @endif

        {{-- Sets completos para fusionar --}}
        @if ($esFusion)
        <div class="flex flex-wrap justify-center gap-3 max-h-72 overflow-y-auto p-3">
            @foreach ($sets as $postId => $opcion)
                <button type="button" wire:key="set-{{ $postId }}" wire:click="elegirSet({{ $postId }})"
                        class="w-28 p-2 rounded-lg text-center hover:brightness-125 {{ $caja3d }} {{ $setId === $postId ? 'ring-2 ring-yellow-400' : '' }}">
                    @if ($opcion['post']->imagen)
                        <x-marco-parte tipo="neutro" marco :nivel="$opcion['post']->nivel" class="w-16 h-16 mt-1 mb-2.5 mx-auto">
                            <img src="{{ asset('storage/' . $opcion['post']->imagen) }}" alt="" loading="lazy">
                        </x-marco-parte>
                    @endif
                    <p class="mt-1 text-[11px] font-bold truncate" title="{{ $opcion['post']->titulo }}">{{ $opcion['post']->titulo }}</p>
                    <p class="text-[10px] {{ $opcion['poderes']->isEmpty() ? 'text-gray-400' : 'text-purple-300' }} truncate">{{ $opcion['poderes']->isEmpty() ? 'Sin poderes' : $opcion['poderes']->pluck('nombre')->join(', ') }}</p>
                    @if ($opcion['equipado'])<p class="text-[10px] text-green-400">Equipado</p>@endif
                </button>
            @endforeach
        </div>
        @endif

        {{-- Lo elegido --}}
        <div class="p-4 rounded-xl {{ $panel3d }}">
            @if ($esFusion)
            {{-- Las 3 partes que se fusionan y los lugares de los poderes --}}
            <div class="my-4 flex justify-center items-center gap-2 sm:gap-4">
                @foreach ($set['partes'] as $pieza)
                    @unless ($loop->first)<span class="text-2xl font-black text-purple-300 [text-shadow:0_2px_0_#000]">+</span>@endunless
                    <x-marco-parte :tipo="$pieza->tipo" :forja="$pieza->forja" :nivel="$pieza->nivel" vitrina wire:key="pieza-{{ $pieza->id }}" class="w-20 h-20 sm:w-28 sm:h-28">
                        <img src="{{ asset('storage/posts/' . $pieza->imagen) }}" alt="{{ $pieza->nombre }}">
                    </x-marco-parte>
                @endforeach
            </div>
            <h3 class="text-center text-xl font-bold [text-shadow:0_2px_0_#000]">{{ $set['post']->titulo }}</h3>
            <p class="text-center text-sm text-gray-300">Suma <b class="text-yellow-300">{{ $set['poder'] }}</b> de Poder de Batalla <span class="text-emerald-300">(incluye {{ $set['bonus'] }}% por set completo)</span></p>
            @php $dosPoderes = $set['post']->nivel >= \App\Support\Herreria::FUSION_NIVEL_DOS_PODERES; @endphp
            <div class="mt-3 flex justify-center items-start gap-4">
                @for ($i = 0; $i < 2; $i++)
                    @php $poder = $set['poderes']->values()->get($i); @endphp
                    <div wire:key="lugar-{{ $setId }}-{{ $i }}-{{ $poder?->id }}" class="w-28 text-center {{ $poder || $i === 0 || $dosPoderes ? '' : 'opacity-50' }}">
                        <div class="w-16 h-16 mx-auto flex items-center justify-center rounded-xl metal-caja {{ $poder ? 'border-purple-500' : '' }}">
                            @if ($poder)
                                <x-icono-poder :poder="$poder" tam="w-12 h-12" class="cursor-pointer" />
                            @else
                                <span class="text-2xl font-black text-gray-500">?</span>
                            @endif
                        </div>
                        <p class="mt-1 text-[11px] font-bold {{ $poder ? 'text-yellow-300' : 'text-gray-400' }}">{{ $poder?->nombre ?? ($i === 0 || $dosPoderes ? 'Sin poder' : 'Desde nivel ' . \App\Support\Herreria::FUSION_NIVEL_DOS_PODERES) }}</p>
                    </div>
                @endfor
            </div>
            @else
            <x-marco-parte :tipo="$parte->tipo" :forja="$forjaActual" :rareza="$parte->rareza" :nivel="$parte->nivel" vitrina class="w-36 h-36 my-4 mx-auto">
                <img src="{{ asset('storage/posts/' . $parte->imagen) }}" alt="{{ $parte->nombre }}" class="w-full h-full rounded-lg object-cover border-2 {{ $coloresParte[$parte->tipo][0] }}">
            </x-marco-parte>
            <h3 class="mt-3 text-center text-xl font-bold [text-shadow:0_2px_0_#000]">{{ $parte->nombre }} <span class="text-yellow-300">+{{ $forjaActual }}</span></h3>
            <p class="text-center text-sm text-gray-300">Suma <b class="text-yellow-300">{{ $parte->stats['poder'] }}</b> de Poder de Batalla</p>
            @php $proximoBrillo = collect(\App\Support\Herreria::BRILLOS)->sort()->first(fn ($b) => $b > $forjaActual); @endphp
            @if ($proximoBrillo)
                <p class="text-center text-xs text-sky-300">✨ Próxima estrella en +{{ $proximoBrillo }}</p>
            @endif
            @endif

            @if (! $esFusion && $forjaActual >= \App\Support\Herreria::FORJA_MAX)
                <p class="mt-3 text-center font-bold text-green-400">¡Ya está al máximo!</p>
            @else
                @if (! $esFusion)
                {{-- Cuántos + subir de una --}}
                @php
                    $hasta   = $forjaActual + $subir;
                    $opciones = collect([1 => '+1', 5 => '+5', 10 => '+10', 25 => '+25'])->filter(fn ($t, $n) => $forjaActual + $n <= \App\Support\Herreria::FORJA_MAX);
                @endphp
                <div class="mt-4 p-3 rounded-lg {{ $caja3d }}">
                    <p class="mb-2 text-center text-xs font-bold uppercase text-gray-300">¿Cuánto querés subir?</p>
                    <div class="flex flex-wrap items-center justify-center gap-2">
                        @foreach ($opciones as $cuanto => $texto)
                            <button type="button" wire:key="subir-{{ $cuanto }}" wire:click="elegirNiveles({{ $cuanto }})" class="boton-metal {{ $subir === $cuanto ? 'boton-oro' : '' }}">{{ $texto }}</button>
                        @endforeach
                        @if ($proximoBrillo)
                            <button type="button" wire:key="subir-brillo" wire:click="elegirNiveles({{ $proximoBrillo - $forjaActual }})" class="boton-metal {{ $hasta === $proximoBrillo ? 'boton-oro' : '' }}">✨ Hasta +{{ $proximoBrillo }}</button>
                        @endif
                        <label class="flex items-center gap-1.5 text-xs text-gray-300">Llegar a +
                            <input type="number" wire:key="hasta-{{ $parteId }}-{{ $hasta }}" value="{{ $hasta }}" min="{{ $forjaActual + 1 }}" max="{{ \App\Support\Herreria::FORJA_MAX }}"
                                   wire:change="elegirNiveles($event.target.value - {{ $forjaActual }})" class="campo-metal w-20 text-center font-bold">
                        </label>
                    </div>
                </div>
                @endif

                {{-- Cuánto invertir: más oro y esmeraldas, más probabilidad --}}
                <div class="mt-3 grid gap-2" style="grid-template-columns: repeat({{ count($cuentas) }}, minmax(0, 1fr))">
                    @foreach ($cuentas as $clave => $cuenta)
                        <button type="button" wire:key="inversion-{{ $clave }}" wire:click="elegirInversion('{{ $clave }}')"
                                class="p-2 rounded-lg text-center text-xs hover:brightness-125 {{ $caja3d }} {{ $inversion === $clave ? 'ring-2 ring-yellow-400' : '' }}">
                            <span class="block font-bold text-yellow-300">{{ $cuenta['nombre'] }}</span>
                            <span class="block text-lg font-bold text-green-400">{{ $porciento($cuenta['exito']) }}</span>
                            <span class="flex items-center justify-center gap-1"><img src="{{ asset('images/oro.png?v=3') }}" alt="oro" class="h-3.5 w-3.5">{{ $varios ? '≈ ' : '' }}{{ number_format($cuenta['oro'], 0, ',', '.') }}</span>
                            <span class="flex items-center justify-center gap-1"><img src="{{ asset('images/diamante.png?v=3') }}" alt="esmeraldas" class="h-3.5 w-3.5"><span class="num-esmeralda">{{ $varios && $cuenta['esmeraldas'] ? '≈ ' : '' }}{{ number_format($cuenta['esmeraldas'], 0, ',', '.') }}</span></span>
                            @if (! $esFusion)
                                <span class="flex items-center justify-center gap-1 {{ $datosGema['texto'] }}"><x-gema :tipo="$tipoGema" />{{ $varios ? '≈ ' : '' }}{{ number_format($cuenta['gemas'], 0, ',', '.') }}</span>
                            @endif
                        </button>
                    @endforeach
                </div>

                @if (! $esFusion && count($cuentas) < count(\App\Support\Herreria::FORJA_INVERSION))
                    <p class="mt-2 text-center text-[11px] text-gray-400">Las inversiones que acá casi no sumarían probabilidad no aparecen.</p>
                @endif

                @php
                    $elegida = $cuentas[$inversion];
                    // Con piedra protectora: si se iba a romper se gasta una y no se pierde
                    $conPiedra = ! $esFusion && $piedra && $personaje->piedras_protectoras > 0;
                    $puedePagar = fn ($cuenta) => $personaje->oro >= $cuenta['oro'] && $personaje->diamante >= $cuenta['esmeraldas'] && $gemasTengo >= ($cuenta['gemas'] ?? 0);
                    $alcanzaTodo = $puedePagar($elegida);
                    // Subiendo varios alcanza con poder pagar el primer intento: si se acaba, se frena ahí
                    $primero = $varios ? \App\Support\Herreria::forja($forjaActual, $inversion) : $elegida;
                    $alcanza = $puedePagar($primero);
                @endphp
                <ul class="mt-3 text-sm text-center space-y-0.5">
                    <li>{{ $esFusion ? 'Probabilidad de obtener poder' : ($varios ? 'Probabilidad de llegar a +' : 'Probabilidad de subir a +') . $hasta }}: <b class="text-green-400">{{ $porciento($elegida['exito']) }}</b></li>
                    @if ($esFusion)
                        @if ($elegida['doble'] > 0)
                            <li>Si sale, probabilidad de que sean 2 poderes: <b class="text-sky-300">{{ $porciento($elegida['doble']) }}</b></li>
                        @endif
                    @else
                        <li>Probabilidad de que se rompa{{ $varios ? ' antes de llegar' : '' }}: <b class="{{ $elegida['rotura'] > 0 ? 'text-red-400' : 'text-gray-300' }}">{{ $porciento($elegida['rotura']) }}</b></li>
                        @if ($varios)
                            <li class="text-xs text-gray-400">Se intenta cada + hasta que salga, así que el costo es un promedio: puede ser más o menos según cuántos fallen.</li>
                        @endif
                    @endif
                </ul>

                {{-- Piedras protectoras (se encuentran explorando): solo cuando se puede romper --}}
                @if (! $esFusion && $elegida['rotura'] > 0)
                <label wire:key="piedra-{{ $personaje->piedras_protectoras > 0 ? 'si' : 'no' }}" class="mt-3 flex items-center gap-3 rounded-lg p-2 text-sm {{ $caja3d }} {{ $personaje->piedras_protectoras > 0 ? 'cursor-pointer' : '' }}">
                    <img src="{{ asset('images/hallazgos/piedra.webp') }}" alt="" class="h-9 w-9 shrink-0">
                    <span class="min-w-0 flex-1 leading-tight"><b>Usar piedra protectora</b> (tenés {{ $personaje->piedras_protectoras }})<br>
                        <span class="text-xs text-gray-300">{{ $personaje->piedras_protectoras > 0 ? 'Si se iba a romper, gastás una y no lo perdés.' : 'Evita que se rompa. Se encuentran en las expediciones.' }}</span></span>
                    @if ($personaje->piedras_protectoras > 0)<input type="checkbox" wire:model.live="piedra" class="h-5 w-5 shrink-0 rounded border-gray-600 bg-black/50 text-yellow-500 focus:ring-yellow-500">@endif
                </label>
                @endif

                {{-- Si se puede perder algo, primero pregunta (x-confirmar); si no, va directo --}}
                @php
                    $pregunta = match (true) {
                        $esFusion && $set['poderes']->isNotEmpty() => 'Si sale, reemplaza a <b class="text-sky-300">' . e($set['poderes']->pluck('nombre')->join(' y ')) . '</b>.',
                        ! $esFusion && $elegida['rotura'] > 0 => ($varios ? 'Llega: ' : 'Sube: ') . '<b class="text-green-400">' . $porciento($elegida['exito']) . '</b> · Se rompe: <b class="text-red-400">' . $porciento($elegida['rotura']) . '</b><br>' . ($conPiedra ? 'Si se iba a romper, se gasta una piedra protectora y no lo perdés.' . ($varios ? ' Si se te acaban, se frena.' : '') : 'Si se rompe, ' . ($parte?->tipo === 'joya' ? 'perdés el anillo.' : 'perdés la parte.'))
                            . ($varios ? '<br>Gasto aproximado: <b class="text-yellow-300">' . number_format($elegida['oro'], 0, ',', '.') . ' de oro</b>' . ($elegida['esmeraldas'] ? ', <b class="text-emerald-300">' . number_format($elegida['esmeraldas'], 0, ',', '.') . ' esmeraldas</b>' : '') . ' y <b class="' . $datosGema['texto'] . '">' . number_format($elegida['gemas'], 0, ',', '.') . ' gemas</b>.' : ''),
                        default => null,
                    };
                    $accion = $esFusion ? 'fusionar' : 'forjar';
                    $parametros = $esFusion ? [] : [$forjaActual, $subir, $conPiedra];
                    $textoBoton = $esFusion ? 'Fusionar' : 'Forjar a +' . $hasta;
                    $colorBoton = $esFusion ? 'from-purple-500 to-purple-800' : 'from-red-500 to-red-800';
                    $claseBoton = "mt-3 w-full py-2 rounded font-bold uppercase text-white {$boton3d} {$colorBoton}";
                @endphp
                <div wire:key="trabajar-{{ $pestana }}-{{ $esFusion ? $setId . '-' . $set['poderes']->pluck('id')->join('-') : $parteId . '-' . $forjaActual . '-' . $subir . '-' . (int) $conPiedra }}-{{ $inversion }}">
                @if ($pregunta)
                    <x-confirmar :titulo="'¿' . $textoBoton . '?'" :texto="$pregunta" :accion="$accion" :parametros="$parametros" :boton="$esFusion ? 'Fusionar' : 'Forjar'" :color="$colorBoton">
                        @if (! $esFusion)
                        <x-slot:arriba>
                            <x-marco-parte :tipo="$parte->tipo" :forja="$forjaActual" :rareza="$parte->rareza" :nivel="$parte->nivel" vitrina class="w-24 h-24 mt-5 mb-5 mx-auto">
                                <img src="{{ asset('storage/posts/' . $parte->imagen) }}" alt="{{ $parte->nombre }}">
                            </x-marco-parte>
                        </x-slot:arriba>
                        @endif
                        <button type="button" wire:loading.attr="disabled" @disabled(! $alcanza) class="{{ $claseBoton }}">{{ $textoBoton }}</button>
                    </x-confirmar>
                @else
                    <button type="button" wire:click="{{ $accion }}({{ implode(',', array_map('intval', $parametros)) }})" wire:loading.attr="disabled" @disabled(! $alcanza) class="{{ $claseBoton }}">{{ $textoBoton }}</button>
                @endif
                </div>
                @if ($esFusion)
                    {{-- Todos salen con la misma probabilidad --}}
                    <div wire:key="posibles-{{ $set['post']->tipo }}" x-data="{ abierto: false }" class="mt-4">
                        <button type="button" x-on:click="abierto = ! abierto" :aria-expanded="abierto" class="boton-metal w-full">Poderes que te pueden tocar ({{ $posibles->count() }}) <span x-text="abierto ? '▲' : '▼'">▼</span></button>
                        <div x-show="abierto" x-cloak class="mt-2 p-3 rounded-lg {{ $caja3d }}">
                            <div class="flex flex-wrap justify-center gap-2">
                                @foreach ($posibles as $poder)
                                    <x-icono-poder :poder="$poder" tam="w-9 h-9" class="cursor-pointer" />
                                @endforeach
                            </div>
                            <p class="mt-2 text-center text-[11px] text-gray-400">Todos tienen la misma probabilidad. Tocá uno para ver qué hace.</p>
                        </div>
                    </div>
                @endif
                @if ($alcanza && ! $alcanzaTodo)
                    <p class="mt-2 text-center text-xs text-yellow-300">Puede que no te alcance para llegar: si se acaba, se frena y te quedás con lo que subió.</p>
                @endif
                @if (! $alcanza)
                    <p class="mt-2 text-center text-xs text-red-300">{{ $gemasTengo < ($primero['gemas'] ?? 0) ? "Te faltan gemas: hacen falta {$primero['gemas']} ({$datosGema['nombre']}) y tenés {$gemasTengo}. Caen en las expediciones, las da el jefe de la semana y se compran en Extras." : 'No te alcanza el oro o las esmeraldas para esta inversión.' }}</p>
                @endif
            @endif
        </div>
    @endif
</div>
