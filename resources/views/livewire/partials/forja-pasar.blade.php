{{-- Pasar + (Herrería): se elige cuál lo da y cuál, del mismo lugar, lo recibe. Las reglas están en App\Support\Herreria::pasar --}}
@php
    use App\Support\Herreria;
    $tarjeta = fn ($o) => \App\Support\Botin::RAREZAS[$o->rareza ?? ''] ?? null;
    $base = fn ($o) => \App\Support\PoderBatalla::total($o->stats) - (int) $o->forja; // su poder sin contar el +
@endphp
@if (! $da)
    <p class="p-6 rounded-xl text-center text-gray-300 {{ $panel3d }}">Necesitás dos objetos del mismo lugar (por ejemplo, dos cascos) y que uno tenga más + que el otro. Lo que está en venta no aparece.</p>
@else
    @foreach (['da' => ['1. ¿Cuál da su +?', $dan, $da, 'elegirPasaDe'], 'recibe' => ['2. ¿Cuál lo recibe?', $reciben, $recibe, 'elegirPasaA']] as $lado => [$tituloLado, $opciones, $elegido, $accionLado])
    <div class="rounded-xl p-3 {{ $panel3d }}">
        <h3 class="text-center font-bold text-yellow-300">{{ $tituloLado }}</h3>
        <div class="flex flex-wrap justify-center gap-3 max-h-60 overflow-y-auto p-3">
            @foreach ($opciones as $opcion)
                @php [$bordeParte, $textoParte] = $coloresParte[$opcion->tipo]; @endphp
                <button type="button" wire:key="{{ $lado }}-{{ $opcion->id }}" wire:click="{{ $accionLado }}({{ $opcion->id }})"
                        class="w-24 p-2 rounded-lg text-center hover:brightness-125 {{ $caja3d }} {{ $elegido->id === $opcion->id ? 'ring-2 ring-yellow-400' : '' }}">
                    <x-marco-parte :tipo="$opcion->tipo" :forja="$opcion->forja" :rareza="$opcion->rareza" :nivel="$opcion->nivel" class="w-16 h-16 mt-1 mb-2.5 mx-auto">
                        <img src="{{ asset('storage/posts/' . $opcion->imagen) }}" alt="" loading="lazy" class="w-full h-full rounded object-cover border-2 {{ $bordeParte }}">
                    </x-marco-parte>
                    <span class="mt-1.5 block text-[11px] font-bold truncate" title="{{ $opcion->nombre }}">{{ $opcion->nombre }}</span>
                    <span class="block text-[10px] uppercase {{ $textoParte }}">{{ $opcion->tipo === 'joya' ? 'Anillo' : $opcion->tipo }}</span>
                    @if ($rareza = $tarjeta($opcion))<span class="block text-[10px] font-bold {{ $rareza['texto'] }}">{{ $rareza['nombre'] }}</span>@endif
                    <span class="block text-[10px] text-gray-400">Nv {{ $opcion->nivel }} · <b class="text-yellow-300">+{{ (int) $opcion->forja }}</b></span>
                    @if (in_array($opcion->id, $puestas))<span class="block text-[10px] text-green-400">Equipado</span>@endif
                </button>
            @endforeach
        </div>
    </div>
    @endforeach

    @php
        $costo = Herreria::costoPasar((int) $da->forja);
        $alcanza = $personaje->oro >= $costo;
    @endphp
    <div class="p-4 rounded-xl {{ $panel3d }}">
        <div class="flex items-center justify-center gap-3 sm:gap-8">
            @foreach ([[$da, $recibe], [$recibe, $da]] as [$pieza, $otra])
                @unless ($loop->first)<span class="text-3xl font-black text-yellow-300 [text-shadow:0_2px_0_#000]">⇄</span>@endunless
                <div wire:key="cambia-{{ $loop->index }}-{{ $pieza->id }}" class="w-32 text-center">
                    <x-marco-parte :tipo="$pieza->tipo" :forja="$otra->forja" :rareza="$pieza->rareza" :nivel="$pieza->nivel" vitrina class="w-24 h-24 my-4 mx-auto">
                        <img src="{{ asset('storage/posts/' . $pieza->imagen) }}" alt="{{ $pieza->nombre }}">
                    </x-marco-parte>
                    <p class="text-sm font-bold leading-tight">{{ $pieza->nombre }}</p>
                    <p class="mt-1 text-sm">+{{ (int) $pieza->forja }} → <b class="{{ $otra->forja > $pieza->forja ? 'text-green-400' : 'text-red-300' }}">+{{ (int) $otra->forja }}</b></p>
                    <p class="text-xs text-gray-300">Poder: <b class="text-yellow-300">{{ $base($pieza) + (int) $otra->forja }}</b></p>
                </div>
            @endforeach
        </div>
        <p class="mt-3 flex items-center justify-center gap-1 text-sm">Cuesta <img src="{{ asset('images/oro.png?v=3') }}" alt="" class="h-4 w-4"><b class="text-yellow-300">{{ number_format($costo, 0, ',', '.') }}</b> de oro</p>
        <button type="button" wire:key="pasar-{{ $da->id }}-{{ $recibe->id }}-{{ $da->forja }}" wire:click="pasar({{ $da->id }}, {{ $recibe->id }}, {{ (int) $da->forja }})" wire:loading.attr="disabled" @disabled(! $alcanza)
                class="mt-3 w-full py-2 rounded font-bold uppercase text-white {{ $boton3d }} from-green-600 to-green-900">Pasar el +{{ (int) $da->forja }}</button>
        @unless ($alcanza)<p class="mt-2 text-center text-xs text-red-300">No te alcanza el oro.</p>@endunless
    </div>
@endif
