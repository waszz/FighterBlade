{{-- Fusionar un set con el personaje (Herrería): qué le pasa, qué se pierde y cuánto cuesta. Las reglas están en App\Support\Herreria::fusionarPersonaje --}}
@php
    use App\Support\Gemas;
    use App\Support\Herreria;
    $fusiones = (int) $personaje->fusion_nivel;
    $costo = Herreria::costoPersonaje($fusiones);
    $nivelSet = (int) $set['partes']->max('nivel');
    $propios = $personaje->poderes_propios ?? [];
    $elige = $pasa['todos']->count() > Herreria::PODERES_PROPIOS;
    $faltanGemas = collect(array_keys(Gemas::TIPOS))->contains(fn ($tipo) => Gemas::tiene($personaje, $tipo) < $costo['gemas']);
    $problema = match (true) {
        ! $pasa['sirve'] => 'Este set no tiene ninguna mejora para pasarle: forjalo o fusionale un poder primero.',
        $nivelSet > $personaje->nivel => "Necesitás ser nivel {$nivelSet}, como el set.",
        count($seQueda) !== min(Herreria::PODERES_PROPIOS, $pasa['todos']->count()) => 'Elegí con qué ' . Herreria::PODERES_PROPIOS . ' poderes se queda tu personaje.',
        $personaje->oro < $costo['oro'] => 'No te alcanza el oro.',
        $faltanGemas => 'Te faltan gemas. Caen en las expediciones, las da el jefe de la semana y se compran en Extras.',
        default => null,
    };
    $numero = fn ($n) => number_format($n, 0, ',', '.');
    $columnas = [
        ['Ahora', $fusiones, (int) $personaje->poder_fusion, $pasa['todos']->whereIn('id', $propios)],
        ['Después', $fusiones + 1, (int) $personaje->poder_fusion + $pasa['poder'], $pasa['todos']->whereIn('id', $seQueda)],
    ];
@endphp
@include('livewire.partials.forja-sets')

<div class="p-4 rounded-xl {{ $panel3d }}">
    {{-- Las 3 partes y a quién van --}}
    <div class="my-4 flex flex-wrap justify-center items-center gap-2 sm:gap-4">
        @foreach ($set['partes'] as $pieza)
            <x-marco-parte :tipo="$pieza->tipo" :forja="$pieza->forja" :rareza="$pieza->rareza" :nivel="$pieza->nivel" wire:key="pasa-{{ $pieza->id }}" class="w-16 h-16 sm:w-24 sm:h-24">
                <img src="{{ asset('storage/posts/' . $pieza->imagen) }}" alt="{{ $pieza->nombre }}">
            </x-marco-parte>
        @endforeach
        <span class="text-3xl font-black text-yellow-300 [text-shadow:0_2px_0_#000]">➜</span>
        <x-marco-parte tipo="neutro" marco class="w-20 h-20 sm:w-28 sm:h-28">
            @if ($personaje->post?->imagen)<img src="{{ asset('storage/' . $personaje->post->imagen) }}" alt="{{ $personaje->post->titulo }}">@endif
        </x-marco-parte>
    </div>
    <h3 class="text-center text-lg font-bold [text-shadow:0_2px_0_#000]">{{ $set['post']->titulo }} <span class="text-yellow-300">➜</span> {{ $personaje->post?->titulo ?? $personaje->nombre }}</h3>

    <div class="mt-3 grid grid-cols-2 gap-2">
        @foreach ($columnas as [$titulo, $nivelFusion, $poder, $suyos])
            <div class="p-3 rounded-lg text-center {{ $caja3d }} {{ $loop->last ? 'border-green-500' : '' }}">
                <p class="text-[11px] font-bold uppercase {{ $loop->last ? 'text-green-400' : 'text-gray-400' }}">{{ $titulo }}</p>
                <p class="text-sm">Fusión nivel <b class="text-yellow-300">{{ $nivelFusion }}</b></p>
                <p class="text-lg font-bold text-orange-400">+{{ $numero($poder) }}</p>
                <p class="text-[11px] text-gray-300">de Poder de Batalla</p>
                <div class="mt-2 flex min-h-10 flex-wrap items-center justify-center gap-2">
                    @forelse ($suyos as $poder)
                        <x-icono-poder :poder="$poder" tam="w-10 h-10" class="cursor-pointer" wire:key="{{ $titulo }}-{{ $poder->id }}" />
                    @empty
                        <span class="text-xs text-gray-400">Sin poderes propios</span>
                    @endforelse
                </div>
            </div>
        @endforeach
    </div>

    {{-- Solo si no entran todos --}}
    @if ($elige)
        <div class="mt-3 p-3 rounded-lg {{ $caja3d }}">
            <p class="mb-2 text-center text-xs font-bold uppercase text-gray-300">Tu personaje puede tener {{ Herreria::PODERES_PROPIOS }} poderes: elegí con cuáles se queda</p>
            <div class="grid gap-2 sm:grid-cols-2">
                @foreach ($pasa['todos'] as $poder)
                    @php $elegido = in_array($poder->id, $seQueda, true); @endphp
                    <button type="button" wire:key="queda-{{ $poder->id }}" wire:click="elegirPoder({{ $poder->id }})" aria-pressed="{{ $elegido ? 'true' : 'false' }}"
                            class="flex items-center gap-2 p-2 rounded-lg text-left hover:brightness-125 {{ $caja3d }} {{ $elegido ? 'ring-2 ring-yellow-400' : 'opacity-60' }}">
                        <x-icono-poder :poder="$poder" tam="w-10 h-10" class="shrink-0" />
                        <span class="min-w-0">
                            <span class="block text-sm font-bold text-yellow-300">{{ $elegido ? '✅ ' : '' }}{{ $poder->nombre }}</span>
                            <span class="block text-[11px] text-gray-300">{{ in_array($poder->id, $propios) ? 'Ya lo tiene tu personaje' : 'Del set' }}</span>
                        </span>
                    </button>
                @endforeach
            </div>
        </div>
    @endif

    <p class="mt-3 text-center text-xs text-gray-300">Pasan <b class="text-orange-400">+{{ $numero($pasa['mejora']) }}</b> por los + y la rareza, y <b class="text-orange-400">+{{ $numero($pasa['poder'] - $pasa['mejora']) }}</b> por el nivel del set (el {{ Herreria::PERSONAJE_NIVEL }}% de lo que trae). El bonus por set completo no pasa. Los poderes propios valen siempre, y se suman a los del set que lleves puesto (en el Torneo no cuentan).</p>

    {{-- Lo que cuesta: en rojo lo que falta --}}
    <div class="mt-3 flex flex-wrap items-center justify-center gap-x-4 gap-y-1 text-sm font-bold">
        <span class="flex items-center gap-1 {{ $personaje->oro < $costo['oro'] ? 'text-red-400' : 'text-yellow-300' }}"><img src="{{ asset('images/oro.png?v=3') }}" alt="oro" class="h-4 w-4">{{ $numero($costo['oro']) }}</span>
        @foreach (Gemas::TIPOS as $tipo => $datos)
            <span title="{{ $datos['nombre'] }}" class="flex items-center gap-1 {{ Gemas::tiene($personaje, $tipo) < $costo['gemas'] ? 'text-red-400' : $datos['texto'] }}"><x-gema :tipo="$tipo" />{{ $numero($costo['gemas']) }}</span>
        @endforeach
    </div>

    <div wire:key="personaje-{{ $setId }}-{{ $set['partes']->pluck('id')->join('-') }}-{{ $fusiones }}-{{ $pasa['poder'] }}-{{ implode('-', $seQueda) }}">
        <x-confirmar titulo="¿Fusionar con tu personaje?" :texto="'<b>' . e($set['post']->titulo) . '</b>' . ($set['equipado'] ? ', que llevás puesto,' : '') . ' se rompe: <b class=\'text-red-400\'>perdés sus 3 partes para siempre</b>.'"
                     accion="fusionarPersonaje" :parametros="[$set['partes']->pluck('id')->values()->all(), $fusiones, $seQueda]" boton="Fusionar">
            <button type="button" wire:loading.attr="disabled" @disabled($problema) class="mt-3 w-full py-2 rounded font-bold uppercase text-white {{ $boton3d }} from-purple-500 to-purple-800">Fusionar con tu personaje</button>
        </x-confirmar>
    </div>
    @if ($problema)
        <p class="mt-2 text-center text-xs text-red-300">{{ $problema }}</p>
    @endif
</div>
