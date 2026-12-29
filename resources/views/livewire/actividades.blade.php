{{-- Trabajos, minijuegos y profesiones (App\Support\Actividades). Nada de esto toca el entrenamiento: arriba se ve cuánto le falta --}}
@php
    use App\Support\Actividades;
    use App\Livewire\Actividades as Seccion;
    $miles = fn ($n) => number_format($n, 0, ',', '.');
    $tiempo = fn ($m) => $m < 60 ? "{$m} minutos" : intdiv($m, 60) . (intdiv($m, 60) === 1 ? ' hora' : ' horas');
    $horas = fn ($m) => trim(($m >= 60 ? intdiv($m, 60) . ' h ' : '') . ($m % 60 || $m < 60 ? $m % 60 . ' min' : ''));
    $material = [
        'gemas' => ['images/iconos/gema-equipo.png', 'gema', 'gemas'], 'hierbas' => ['images/hallazgos/hierbas.webp', 'hierba', 'hierbas'], 'oro' => ['images/oro.png?v=3', 'de oro', 'de oro'],
        'peces' => ['images/hallazgos/p-1.webp?v=2', 'pez', 'peces'], 'hallazgos' => ['images/hallazgos/mapa.webp', 'hallazgo', 'hallazgos'],
    ];
    $color = ['orange' => 'text-orange-300', 'sky' => 'text-sky-300', 'green' => 'text-green-300', 'yellow' => 'text-yellow-300', 'teal' => 'text-teal-300'];
    $barra = 'h-full bg-gradient-to-r from-yellow-600 to-yellow-300';
    $listo = $actual && now()->gte($actual->fin);
    $entreno = $personaje->estaEntrenando() ? $personaje->segundosEntreno() : null;
@endphp
<div class="mx-auto max-w-6xl p-2 text-white">
    <div class="metal-panel mx-auto mb-4 max-w-3xl rounded-xl p-3 text-center">
        <h2 class="flex items-center justify-center gap-2 text-lg font-bold text-yellow-300 [text-shadow:0_2px_0_#000]"><x-icono-seccion nombre="actividades" /> Actividades</h2>
        <p class="mt-1 text-sm text-gray-300">Trabajá, cociná y jugá para conseguir oro, materiales y bonus. Podés hacerlo mientras entrenás o estás de expedición.</p>
        @if ($entreno !== null)
        <p wire:key="entreno-{{ $personaje->entreno_fin }}" x-data="cuentaActividad({{ $entreno }})" class="metal-etiqueta mx-auto mt-2 flex w-fit items-center gap-1.5 rounded-lg bg-[#07090d] px-2.5 py-1 text-sm">
            <x-icono-seccion nombre="entrenar" class="!h-5 !w-5" />
            <span x-show="s > 0">Tu entrenamiento sigue: faltan <b class="font-mono text-yellow-300" x-text="texto">{{ gmdate('H:i:s', $entreno) }}</b></span>
            <span x-show="s <= 0" x-cloak>Terminó tu entrenamiento: reclamá la experiencia en Entrenar.</span>
        </p>
        @endif
        <div class="mt-3 flex flex-wrap justify-center gap-2">
            @foreach (Seccion::PESTANAS as $clave => $nombre)
            <button type="button" wire:click="elegirPestana('{{ $clave }}')" class="boton-metal relative {{ $pestana === $clave ? 'boton-oro' : '' }}">{{ $nombre }}@if ($clave === 'trabajos' && $listo)<span class="aviso-numero" title="Terminaste un trabajo">1</span>@endif</button>
            @endforeach
        </div>
    </div>

    @if ($pestana === 'trabajos')
    <div wire:key="pestana-trabajos">
        {{-- El trabajo que está haciendo --}}
        @if ($actual)
        @php
            $segundos = max(0, \Carbon\Carbon::parse($actual->fin)->timestamp - now()->timestamp);
            $total = Actividades::datos($actual->trabajo)['minutos'] * 60;
        @endphp
        <section wire:key="actual-{{ $actual->id }}-{{ (int) $listo }}" x-data="cuentaActividad({{ $segundos }}, {{ $total }})" class="metal-panel mx-auto mb-4 flex max-w-3xl flex-wrap items-center gap-3 rounded-xl p-3 {{ $listo ? 'border-yellow-500' : '' }}">
            <x-icono-seccion :nombre="$actual->profesion" class="!h-14 !w-14" />
            <div class="min-w-0 flex-1 basis-48">
                <p class="text-xs text-gray-400">{{ Actividades::PROFESIONES[$actual->profesion]['nombre'] }}</p>
                <h3 class="font-bold leading-tight">{{ Actividades::nombre($actual->profesion, $actual->trabajo) }}</h3>
                @if ($listo)
                <p class="mt-1 text-sm font-bold text-green-400">¡Terminaste! Ya podés cobrar.</p>
                @else
                <div class="mt-1.5 h-2.5 overflow-hidden rounded-full border border-black bg-black/60"><div class="{{ $barra }}" style="width: {{ round(100 - $segundos / $total * 100, 1) }}%" :style="`width: ${avance}%`"></div></div>
                <p class="mt-1 text-sm text-gray-300">Falta <b class="font-mono text-yellow-300" x-text="texto">{{ gmdate('H:i:s', $segundos) }}</b></p>
                @endif
            </div>
            @if ($listo)
            <button type="button" wire:click="cobrar" wire:loading.attr="disabled" class="boton-metal boton-oro w-full sm:w-auto">Cobrar</button>
            @else
            <x-confirmar titulo="¿Dejar el trabajo?" texto="No cobrás nada. Se descuentan del día solo las horas que ya trabajaste." accion="dejar" boton="Sí, dejar"><button type="button" class="text-xs text-gray-300 underline hover:text-white">Dejar el trabajo</button></x-confirmar>
            @endif
        </section>
        @endif

        {{-- Las profesiones --}}
        <div class="mx-auto mb-4 grid max-w-4xl grid-cols-3 gap-2 sm:grid-cols-5">
            @foreach (Actividades::PROFESIONES as $clave => $datos)
            @php $p = $profesiones[$clave]; @endphp
            <button type="button" wire:key="prof-{{ $clave }}" wire:click="elegirProfesion('{{ $clave }}')" aria-pressed="{{ $profesion === $clave ? 'true' : 'false' }}"
                class="metal-boton flex flex-col items-center gap-1 rounded-lg bg-gradient-to-b p-2 text-center {{ $profesion === $clave ? 'border-yellow-400 from-slate-600 to-slate-800' : 'from-slate-800 to-slate-950' }}">
                <x-icono-seccion :nombre="$clave" class="!h-12 !w-12" />
                <span class="text-xs font-bold leading-tight {{ $color[$datos['color']] }}">{{ $datos['nombre'] }}</span>
                <span class="mt-auto text-[11px] text-gray-300">{{ Actividades::nombreRango($p['rango']) }} · nivel {{ $p['nivel'] }}</span>
                <span class="block h-1.5 w-full overflow-hidden rounded-full border border-black bg-black/60"><span class="block {{ $barra }}" style="width: {{ $p['progreso'] }}%"></span></span>
            </button>
            @endforeach
        </div>

        @php
            $datos = Actividades::PROFESIONES[$profesion];
            $p = $profesiones[$profesion];
            $deComida = $comida['bonus']['trabajo'] ?? 0;
            $quedan = max(0, Actividades::MINUTOS_POR_DIA - $usado['minutos']);
        @endphp
        <div class="mb-3 text-center text-sm text-gray-300">
            <p>{{ $datos['texto'] }}@if ($mascota) <b class="text-green-400">Tu mascota ayuda: +{{ $mascota }}%.</b>@endif @if ($deComida) <b class="text-green-400">Tu comida suma: +{{ $deComida }}%.</b>@endif</p>
            <p class="mt-1">Nivel {{ $p['nivel'] }}: <b class="text-green-400">conseguís {{ Actividades::bonusNivel($p['nivel']) }}% más</b>.@if ($p['falta']) Al nivel {{ $p['nivel'] + 1 }}, {{ Actividades::bonusNivel($p['nivel'] + 1) }}% más.@endif</p>
            <p class="mt-1">Hoy te quedan <b class="{{ $quedan ? 'text-white' : 'text-red-400' }}">{{ $quedan ? $horas($quedan) : '0 horas' }}</b> de trabajo, entre todas las profesiones.</p>
        </div>

        <div class="grid gap-3 [grid-template-columns:repeat(auto-fill,minmax(min(100%,260px),1fr))]">
            @foreach ([...array_map('strval', array_keys(Actividades::TRABAJOS)), 'encargo'] as $trabajo)
            @php
                $t = Actividades::datos($trabajo);
                $encargo = $trabajo === 'encargo';
                $falta = $p['rango'] < $t['rango'];
                $sinHoras = $encargo ? $usado['encargo'] : $t['minutos'] > $quedan;
            @endphp
            <section wire:key="trabajo-{{ $profesion }}-{{ $trabajo }}" class="metal-panel flex flex-col rounded-xl p-3 {{ $encargo && ! $falta ? 'border-yellow-500' : '' }}">
                <div class="flex items-center gap-2.5 {{ $falta ? 'opacity-60' : '' }}">
                    <x-icono-seccion :nombre="$encargo ? 'encargo' : $profesion" class="shrink-0 !h-11 !w-11" />
                    <div class="min-w-0 leading-tight">
                        <h3 class="font-bold">{{ Actividades::nombre($profesion, $trabajo) }}</h3>
                        <p class="text-xs {{ $encargo ? 'font-bold text-yellow-300' : 'text-gray-400' }}">{{ $encargo ? 'Encargo especial, uno por día · ' : '' }}{{ $tiempo($t['minutos']) }}</p>
                    </div>
                </div>
                <ul class="mt-3 flex flex-wrap gap-1.5 text-sm font-semibold {{ $falta ? 'opacity-60' : '' }}">
                    @foreach (Actividades::rinde($profesion, $trabajo, $p['nivel'], $mascota + $deComida) as $que => [$desde, $hasta])
                    <li class="metal-etiqueta flex items-center gap-1.5 rounded-lg bg-[#07090d] px-2 py-1"><img src="{{ asset($material[$que][0]) }}" alt="" class="h-5 w-5 object-contain"> {{ $desde ? ($desde === $hasta ? $miles($desde) : $miles($desde) . ' a ' . $miles($hasta)) : 'Hasta ' . $hasta }} {{ $material[$que][$hasta === 1 ? 1 : 2] }}</li>
                    @endforeach
                </ul>
                <p class="mt-2 text-xs text-gray-300 {{ $falta ? 'opacity-60' : '' }}">Suma {{ Actividades::exp($trabajo) }} de experiencia. Con suerte ({{ str_replace('.', ',', Actividades::chanceRaro($profesion, $trabajo)) }}%), también {{ $datos['raro'][2] }}.{{ isset($datos['fondo']) ? ' Y otro ' . str_replace('.', ',', Actividades::chanceRaro($profesion, $trabajo, 'fondo')) . '% de hallar ' . $datos['fondo'][2] . '.' : '' }}</p>
                <div class="mt-auto pt-3">
                    @if ($falta)
                    <p class="border-t border-white/10 pt-2 text-center text-xs font-bold text-gray-400">🔒 Desde el rango {{ Actividades::nombreRango($t['rango']) }} (nivel {{ array_keys(Actividades::RANGOS)[$t['rango']] }})</p>
                    @else
                    <button type="button" wire:click="empezar('{{ $trabajo }}')" wire:loading.attr="disabled" @disabled($actual || $sinHoras)
                        class="metal-boton w-full rounded bg-gradient-to-b from-green-500 to-green-800 px-3 py-1.5 text-sm font-bold disabled:opacity-50">{{ $sinHoras ? ($encargo ? 'Mañana hay otro' : 'No te alcanzan las horas') : ($actual ? 'Ya tenés un trabajo' : 'Empezar') }}</button>
                    @endif
                </div>
            </section>
            @endforeach
        </div>
    </div>
    @elseif ($pestana === 'cocina')
    <x-cocina :$personaje :$profesiones :$recetas :$comida />
    @elseif ($pestana === 'minijuegos')
    <div wire:key="pestana-minijuegos">
        @livewire('minijuegos', ['personaje' => $personaje], key('minijuegos-' . $personaje->id))
    </div>
    @else
    <div wire:key="pestana-profesiones" class="mx-auto max-w-3xl space-y-3">
        <p class="text-center text-sm text-gray-300">Suben trabajando y jugando, no dependen de tu nivel. Cada nivel te da un {{ Actividades::BONUS_POR_NIVEL }}% más de peces, gemas, hierbas y oro (un {{ Actividades::BONUS_NIVEL_ALTO }}% más desde el nivel {{ Actividades::NIVEL_ALTO + 1 }}), y cada rango abre trabajos que pagan más. Los de Pescador y Alquimista también abren recetas en la Cocina.</p>
        @foreach (Actividades::PROFESIONES as $clave => $datos)
        @php $p = $profesiones[$clave]; @endphp
        <section wire:key="oficio-{{ $clave }}" class="metal-panel rounded-xl p-3">
            <div class="flex flex-wrap items-center gap-3">
                <x-icono-seccion :nombre="$clave" class="!h-14 !w-14" />
                <div class="min-w-0 flex-1 basis-48">
                    <div class="flex flex-wrap items-baseline justify-between gap-x-2">
                        <h3 class="font-bold {{ $color[$datos['color']] }}">{{ $datos['nombre'] }}</h3>
                        <span class="text-sm">Nivel <b class="text-yellow-300">{{ $p['nivel'] }}</b></span>
                    </div>
                    <div class="mt-1 h-2.5 overflow-hidden rounded-full border border-black bg-black/60"><div class="{{ $barra }}" style="width: {{ $p['progreso'] }}%"></div></div>
                    <p class="mt-1 text-xs text-gray-300">{{ $p['falta'] ? 'Te faltan ' . $miles($p['falta']) . ' de experiencia para el nivel ' . ($p['nivel'] + 1) . '.' : 'Llegaste al nivel máximo.' }} Trabajos terminados: {{ $miles($p['trabajos']) }}.</p>
                </div>
                <button type="button" wire:click="elegirProfesion('{{ $clave }}')" class="boton-metal w-full sm:w-auto">Ver trabajos</button>
            </div>
            <ol class="mt-3 grid grid-cols-5 gap-1 text-center text-[10px] font-bold leading-tight tracking-tight sm:text-xs">
                @foreach (array_values(Actividades::RANGOS) as $i => $rango)
                <li class="min-w-0 rounded border px-0.5 py-1 {{ $i === $p['rango'] ? 'border-yellow-400 bg-yellow-500/20 text-yellow-200' : ($i < $p['rango'] ? 'border-green-700 text-green-400' : 'border-white/10 text-gray-400') }}"><span class="block truncate">{{ $rango }}</span><span class="font-normal">nivel {{ array_keys(Actividades::RANGOS)[$i] }}</span></li>
                @endforeach
            </ol>
        </section>
        @endforeach
        <p class="text-center text-xs text-gray-400">Con los rangos altos también ganás títulos: se ven en Extras, en Cosméticos.</p>
    </div>
    @endif

    {{-- Lo que dio el trabajo --}}
    @if ($resultado)
    <div wire:key="resultado" class="fixed inset-0 z-50 flex justify-center overflow-y-auto bg-black/80 p-3" wire:click.self="cerrar" wire:keydown.escape.window="cerrar">
        <div class="tarjeta-objeto panel-metal text-center" role="dialog" aria-label="Lo que conseguiste">
            <p class="text-xs text-gray-400">{{ Actividades::PROFESIONES[$resultado['profesion']]['nombre'] }}</p>
            <h3 class="mb-3 text-lg font-extrabold leading-tight text-yellow-300 [text-shadow:0_2px_0_#000]">{{ $resultado['titulo'] }}</h3>
            <x-premios-actividad :premios="$resultado['premios']" />
            <p class="mt-3 text-sm text-gray-200">+{{ $resultado['exp']['exp'] }} de experiencia @if ($resultado['exp']['subio']) · <b class="text-green-400">¡Subiste al nivel {{ $resultado['exp']['nivel'] }}! Ahora conseguís {{ Actividades::bonusNivel($resultado['exp']['nivel']) }}% más.</b>@endif</p>
            @if ($resultado['exp']['rango'])<p class="mt-1 text-sm font-bold text-yellow-300">Nuevo rango: {{ $resultado['exp']['rango'] }}</p>@endif
            <button type="button" wire:click="cerrar" class="boton-metal boton-oro mt-4 w-full">Listo</button>
        </div>
    </div>
    @endif
</div>
