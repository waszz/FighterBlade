{{-- La pestaña Cocina de Actividades (App\Support\Cocina): la comida que hace efecto, la despensa y las recetas de comidas y pociones --}}
@props(['personaje', 'profesiones', 'recetas', 'comida'])
@php
    use App\Support\Actividades;
    use App\Support\Cocina;
    $miles = fn ($n) => number_format($n, 0, ',', '.');
    $guardadas = Cocina::guardadas($personaje);
    $despensa = array_intersect_key(Cocina::COMIDAS, $guardadas);
@endphp
<div wire:key="pestana-cocina" class="mx-auto max-w-5xl">
    <div class="mb-4 text-center text-sm text-gray-300">
        <p>Los peces que pescás están en tu inventario: cortalos acá o tocándolos ahí. Con los cortes cocinás comidas que te dan bonus por un rato y, si los mezclás con hierbas, preparás pociones.</p>
        <div class="mt-2 flex flex-wrap justify-center gap-2 font-semibold text-white">
            <span class="metal-etiqueta flex items-center gap-1.5 rounded-lg bg-[#07090d] px-2.5 py-1"><img src="{{ asset(Cocina::imagen('cortes')) }}" alt="" class="h-6 w-6 object-contain"> {{ $miles($personaje->cortes) }} {{ $personaje->cortes === 1 ? 'corte' : 'cortes' }} de pescado</span>
            <span class="metal-etiqueta flex items-center gap-1.5 rounded-lg bg-[#07090d] px-2.5 py-1"><img src="{{ asset('images/hallazgos/hierbas.webp') }}" alt="" class="h-6 w-6 object-contain"> {{ $miles($personaje->hierbas) }} {{ $personaje->hierbas === 1 ? 'hierba' : 'hierbas' }}</span>
            <x-trofeos class="metal-etiqueta rounded-lg bg-[#07090d] px-2.5 py-0.5" :de="collect(\App\Models\Caza::TROFEOS)->map(fn ($t) => (int) $personaje->{$t['columna']})->all()" />
        </div>
        @if ($peces = Cocina::peces($personaje))
        <button type="button" wire:click="cortarPeces" wire:loading.attr="disabled" class="boton-metal boton-verde mx-auto mt-3">Cortar {{ ($total = array_sum(array_column($peces, 'cantidad'))) === 1 ? 'el pez' : "los {$miles($total)} peces" }} de tu bolsa: +{{ $miles(array_sum(array_map(fn ($pez) => $pez['cantidad'] * $pez['cortes'], $peces))) }} cortes</button>
        @endif
        <p class="mt-2">De un pez común sacás <b class="text-white">{{ Cocina::cortes('comun', $profesiones['pescador']['rango']) }} cortes</b> y de uno legendario, <b class="text-white">{{ Cocina::cortes('legendario', $profesiones['pescador']['rango']) }}</b>. Con más rango de Pescador salen más.</p>
    </div>

    {{-- La que está haciendo efecto --}}
    @if ($comida)
    @php $segundos = $comida['fin'] - now()->timestamp; @endphp
    <section wire:key="comida-{{ $comida['clave'] }}-{{ $comida['fin'] }}" x-data="cuentaActividad({{ $segundos }})" class="metal-panel mx-auto mb-4 flex max-w-3xl flex-wrap items-center gap-3 rounded-xl border-green-600 p-3">
        <x-marco-parte marco tipo="recurso" :rareza="$comida['rareza']" class="h-16 w-16"><img src="{{ asset(Cocina::imagen($comida['clave'])) }}" alt=""></x-marco-parte>
        <div class="min-w-0 flex-1 basis-48">
            <p class="text-xs font-bold text-green-400">Haciendo efecto</p>
            <h3 class="font-bold leading-tight">{{ $comida['nombre'] }}</h3>
            <x-bonus-comida :bonus="$comida['bonus']" class="mt-1.5" />
        </div>
        <p class="w-full text-center text-sm text-gray-300 sm:w-auto">Le queda <b class="font-mono text-yellow-300" x-text="texto">{{ sprintf('%02d:%02d:%02d', intdiv($segundos, 3600), intdiv($segundos % 3600, 60), $segundos % 60) }}</b></p>
    </section>
    @endif

    {{-- Las guardadas --}}
    <section class="metal-panel mx-auto mb-4 max-w-3xl rounded-xl p-3">
        <h3 class="flex items-center justify-center gap-2 font-bold text-yellow-300"><x-icono-seccion nombre="cocina" /> Tu despensa</h3>
        @if ($despensa)
        <p class="mb-3 text-center text-xs text-gray-300">También están en tu inventario: ahí las podés vender, compartir o guardar en el clan. Hace efecto una por vez. Si comés otra igual, se suma el tiempo.</p>
        <div class="flex flex-wrap justify-center gap-3">
            @foreach ($despensa as $clave => $datos)
            <div wire:key="despensa-{{ $clave }}" class="flex w-24 flex-col items-center gap-1 text-center">
                <div class="relative">
                    <x-marco-parte marco tipo="recurso" :rareza="$datos['rareza']" class="h-20 w-20"><img src="{{ asset(Cocina::imagen($clave)) }}" alt=""></x-marco-parte>
                    <b class="absolute bottom-1 right-1.5 z-10 text-lg leading-none text-white [text-shadow:0_0_3px_#000,0_2px_0_#000,1px_0_0_#000,-1px_0_0_#000]">{{ $guardadas[$clave] }}</b>
                </div>
                <span class="text-xs font-semibold leading-tight">{{ $datos['nombre'] }}</span>
                @if ($comida && $comida['clave'] !== $clave)
                <x-confirmar titulo="¿Cambiar de comida?" texto="Perdés lo que le queda a: {{ $comida['nombre'] }}." accion="comer" :parametros="[$clave]" boton="Sí, comer"><button type="button" class="metal-boton mt-auto w-full rounded bg-gradient-to-b from-green-500 to-green-800 px-2 py-1 text-sm font-bold">Comer</button></x-confirmar>
                @else
                <button type="button" wire:click="comer('{{ $clave }}')" wire:loading.attr="disabled" class="metal-boton mt-auto w-full rounded bg-gradient-to-b from-green-500 to-green-800 px-2 py-1 text-sm font-bold disabled:opacity-50">Comer</button>
                @endif
            </div>
            @endforeach
        </div>
        @else
        <p class="mt-1 text-center text-sm text-gray-300">No tenés comidas guardadas. Cociná una y queda acá y en tu inventario hasta que la quieras comer.</p>
        @endif
    </section>

    <div class="mb-2 flex flex-wrap justify-center gap-2">
        @foreach (['comidas' => 'Comidas', 'pociones' => 'Pociones', 'caza' => 'Con trofeos de caza'] as $clave => $nombre)
        <button type="button" wire:click="elegirRecetas('{{ $clave }}')" aria-pressed="{{ $recetas === $clave ? 'true' : 'false' }}" class="boton-metal {{ $recetas === $clave ? 'boton-oro' : '' }}">{{ $nombre }}</button>
        @endforeach
    </div>
    @if ($recetas === 'caza')
    <p class="mb-3 text-center text-sm text-gray-300">Recetas especiales: además de pescado y hierbas, piden los trofeos que dejan las bestias de la Caza. Tu rango de Pescador, para las comidas: <b class="text-white">{{ Actividades::nombreRango($profesiones['pescador']['rango']) }}</b>. De Alquimista, para las pociones: <b class="text-white">{{ Actividades::nombreRango($profesiones['alquimista']['rango']) }}</b>.</p>
    @else
    @php $oficio = $recetas === 'pociones' ? 'alquimista' : 'pescador'; @endphp
    <p class="mb-3 text-center text-sm text-gray-300">Tu rango de {{ Actividades::PROFESIONES[$oficio]['nombre'] }}: <b class="text-white">{{ Actividades::nombreRango($profesiones[$oficio]['rango']) }}</b>. Cada rango abre recetas nuevas, y preparar también suma experiencia. {{ $recetas === 'pociones' ? 'Para las pociones cuenta solo el rango de Alquimista, y para las comidas, el de Pescador.' : 'Para las comidas cuenta solo el rango de Pescador, y para las pociones, el de Alquimista.' }}</p>
    @endif

    <div class="grid gap-3 [grid-template-columns:repeat(auto-fill,minmax(min(100%,17rem),1fr))]">
        @foreach (Cocina::recetas($recetas) as $clave => $receta)
        @php
            $pociones = isset($receta['afecta']);
            $oficio = $pociones ? 'alquimista' : 'pescador';
            $rango = $profesiones[$oficio]['rango'];
            $falta = $rango < $receta['rango'];
            $alcanza = $personaje->cortes >= $receta['cortes'] && $personaje->hierbas >= $receta['hierbas'] && \App\Models\Caza::tieneTrofeos($personaje, $receta['trofeos'] ?? []);
        @endphp
        <section wire:key="receta-{{ $recetas }}-{{ $clave }}" class="metal-panel flex flex-col rounded-xl p-3">
            <div class="flex items-center gap-3 {{ $falta ? 'opacity-60' : '' }}">
                <x-marco-parte marco :tipo="$pociones ? 'pocion' : 'recurso'" :rareza="$receta['rareza']" class="h-20 w-20"><img src="{{ asset($pociones ? 'images/' . $receta['imagen'] : Cocina::imagen($clave)) }}" alt=""></x-marco-parte>
                <div class="min-w-0 leading-tight">
                    <h3 class="font-bold {{ \App\Support\Botin::RAREZAS[$receta['rareza']]['texto'] }}">{{ $receta['nombre'] }}</h3>
                    @if ($pociones)
                    <p class="mt-1 text-xs text-gray-300">{{ $receta['descripcion'] }}. {{ in_array($receta['afecta'], \App\Models\Objeto::POCIONES_DE_UN_USO, true) ? 'Un uso.' : \App\Models\Objeto::USOS_POCION . ' usos.' }}{{ $receta['afecta'] === 'drop_partes' ? ' Se usa desde el nivel ' . \App\Livewire\Inventario::NIVEL_POCION_DROP . '.' : '' }}</p>
                    @else
                    <p class="mt-0.5 text-xs text-gray-400">Dura {{ Cocina::duracion($receta['minutos']) }}</p>
                    @endif
                </div>
            </div>
            @unless ($pociones)
            <x-bonus-comida :bonus="$receta['bonus']" class="mt-3 {{ $falta ? 'opacity-60' : '' }}" />
            @endunless
            <div class="mt-auto pt-3">
                @if ($falta)
                <p class="border-t border-white/10 pt-2 text-center text-xs font-bold text-gray-400">🔒 Necesitás ser {{ Actividades::PROFESIONES[$oficio]['nombre'] }} {{ Actividades::nombreRango($receta['rango']) }} (nivel {{ array_keys(Actividades::RANGOS)[$receta['rango']] }}). Sos {{ Actividades::PROFESIONES[$oficio]['nombre'] }} nivel {{ $profesiones[$oficio]['nivel'] }}.</p>
                @endif
                <button type="button" wire:click="{{ $pociones ? 'mezclar' : 'cocinar' }}('{{ $clave }}')" wire:loading.attr="disabled" @disabled($falta || ! $alcanza)
                    class="metal-boton mt-1 flex w-full flex-wrap items-center justify-center gap-x-3 rounded bg-gradient-to-b from-green-500 to-green-800 px-3 py-1.5 text-sm font-bold disabled:opacity-50">
                    {{ $pociones ? 'Mezclar' : 'Cocinar' }}
                    <span class="flex items-center gap-1 {{ $personaje->cortes < $receta['cortes'] ? 'text-red-300' : '' }}"><img src="{{ asset(Cocina::imagen('cortes')) }}" alt="Cortes" class="h-5 w-5 object-contain">{{ $receta['cortes'] }}</span>
                    @if ($receta['hierbas'])
                    <span class="flex items-center gap-1 {{ $personaje->hierbas < $receta['hierbas'] ? 'text-red-300' : '' }}"><img src="{{ asset('images/hallazgos/hierbas.webp') }}" alt="Hierbas" class="h-5 w-5 object-contain">{{ $receta['hierbas'] }}</span>
                    @endif
                    @isset ($receta['trofeos'])
                    <x-trofeos :de="$receta['trofeos']" :tengo="$personaje" class="!gap-x-2" />
                    @endisset
                </button>
            </div>
        </section>
        @endforeach
    </div>
</div>
